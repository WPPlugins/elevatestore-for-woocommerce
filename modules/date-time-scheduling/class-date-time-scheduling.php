<?php

if (!defined('ABSPATH')) {
    exit;
}

// Version: 1.0.4
class ESFW_Date_Time_Scheduling
{

    private static function get_timezone()
    {
        $timezone_string = get_option('timezone_string');

        if (! empty($timezone_string)) {
            try {
                return new DateTimeZone($timezone_string);
            } catch (Exception $e) {
            }
        }

        $gmt_offset = (float) get_option('gmt_offset', 0);
        $hours = (int) $gmt_offset;
        $minutes = abs((int) round(($gmt_offset - $hours) * 60));

        return new DateTimeZone(sprintf('%+03d:%02d', $hours, $minutes));
    }

    public function __construct()
    {
        // Save settings even when the module is disabled.
        add_action('admin_init', array($this, 'save_settings'));

        if ('yes' !== get_option('esfw_delivery_pickup_scheduling', 'no')) {
            return;
        }

        // Save delivery details from classic checkout.
        add_action(
            'woocommerce_checkout_create_order',
            array($this, 'save_delivery_datetime_to_order'),
            20,
            2
        );

        // Save delivery details from block checkout.
        add_action(
            'woocommerce_store_api_checkout_order_processed',
            array($this, 'save_delivery_datetime_to_order_block'),
            20,
            1
        );

        // Store the selected Delivery or Pickup option.
        add_action(
            'wp_ajax_esfw_set_delivery_type',
            array($this, 'ajax_set_delivery_type')
        );
        add_action(
            'wp_ajax_nopriv_esfw_set_delivery_type',
            array($this, 'ajax_set_delivery_type')
        );

        // Store the customer's selected delivery date.
        add_action(
            'wp_ajax_esfw_set_delivery_date',
            array($this, 'ajax_set_delivery_date')
        );
        add_action(
            'wp_ajax_nopriv_esfw_set_delivery_date',
            array($this, 'ajax_set_delivery_date')
        );
        // Store the customer's selected pickup date.
        add_action(
            'wp_ajax_esfw_set_pickup_date',
            array($this, 'ajax_set_pickup_date')
        );
        add_action(
            'wp_ajax_nopriv_esfw_set_pickup_date',
            array($this, 'ajax_set_pickup_date')
        );


        // Update the delivery date for an existing order.
        add_action(
            'wp_ajax_esfw_change_order_delivery_date',
            array($this, 'ajax_change_order_delivery_date')
        );

        // Handle Quick Delivery selection and charge.
        add_action(
            'wp_ajax_esfw_set_quick_delivery',
            array($this, 'ajax_set_quick_delivery')
        );
        add_action(
            'wp_ajax_nopriv_esfw_set_quick_delivery',
            array($this, 'ajax_set_quick_delivery')
        );
        add_action(
            'woocommerce_cart_calculate_fees',
            array($this, 'add_quick_delivery_fee')
        );

        // Clear an earlier date when the cart products change.
        add_action(
            'woocommerce_add_to_cart',
            array($this, 'clear_stale_delivery_selection')
        );
        add_action(
            'woocommerce_cart_item_removed',
            array($this, 'clear_stale_delivery_selection')
        );
        add_action(
            'woocommerce_cart_item_restored',
            array($this, 'clear_stale_delivery_selection')
        );
        add_action(
            'woocommerce_after_cart_item_quantity_update',
            array($this, 'clear_stale_delivery_selection')
        );
        add_action(
            'woocommerce_cart_updated',
            array($this, 'clear_stale_delivery_selection')
        );
    }

    // Convert a Y-m-d date to a site-timezone timestamp.
    private static function date_to_timestamp($date)
    {
        if (! is_string($date) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }

        $date_object = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $date,
            self::get_timezone()
        );

        if (! $date_object || $date_object->format('Y-m-d') !== $date) {
            return false;
        }

        return $date_object->getTimestamp();
    }

    // Get a stable key for the current cart products.
    private static function get_delivery_selection_cart_key()
    {
        if (
            ! function_exists('WC') ||
            ! WC()->cart
        ) {
            return '';
        }

        $cart_data = WC()->cart->get_cart_for_session();

        return md5(
            wp_json_encode($cart_data)
        );
    }

    // Check whether the saved delivery date belongs to this cart.
    private static function has_current_delivery_selection()
    {
        if (
            ! function_exists('WC') ||
            ! WC()->session
        ) {
            return false;
        }

        $saved_key = WC()->session->get(
            'esfw_delivery_selection_cart_key',
            ''
        );

        $current_key = self::get_delivery_selection_cart_key();

        if (
            empty($saved_key) ||
            empty($current_key)
        ) {
            return false;
        }

        return hash_equals(
            (string) $saved_key,
            (string) $current_key
        );
    }

    // Clear an earlier date when the cart products change.
    public function clear_stale_delivery_selection()
    {
        if (
            ! function_exists('WC') ||
            ! WC()->session
        ) {
            return;
        }

        $saved_key = WC()->session->get(
            'esfw_delivery_selection_cart_key',
            ''
        );

        $current_key = self::get_delivery_selection_cart_key();

        if (
            empty($saved_key) ||
            empty($current_key) ||
            ! hash_equals(
                (string) $saved_key,
                (string) $current_key
            )
        ) {
            WC()->session->set(
                'esfw_selected_delivery_date',
                ''
            );
            WC()->session->set(
                'esfw_quick_delivery_days',
                ''
            );
            WC()->session->set(
                'esfw_quick_delivery_choice',
                'no'
            );
            WC()->session->set(
                'esfw_delivery_selection_cart_key',
                $current_key
            );
        }
    }

    // Get the Quick Delivery option for a selected earlier date.
    // Quick Delivery days are counted as working days, not calendar days.
    public static function get_quick_delivery_option_for_date($date)
    {
        if (
            ! is_string($date) ||
            ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
        ) {
            return false;
        }

        $date_timestamp = self::date_to_timestamp($date);

        if (false === $date_timestamp) {
            return false;
        }

        $rules = self::get_allowed_date_rules();

        if (empty($rules['calculated_date'])) {
            return false;
        }

        $calculated_timestamp = self::date_to_timestamp(
            $rules['calculated_date']
        );

        if (false === $calculated_timestamp) {
            return false;
        }

        $options = get_option(
            'esfw_quick_delivery_options',
            array()
        );

        if (! is_array($options) || empty($options)) {
            return false;
        }

        foreach ($options as $option) {
            if (! is_array($option)) {
                continue;
            }

            $days = isset($option['days'])
                ? absint($option['days'])
                : 0;

            if ($days < 1) {
                continue;
            }

            // Calculate the Quick Delivery date using working days.
            $quick_timestamp = self::subtract_working_days(
                $calculated_timestamp,
                $days
            );

            $quick_date = (new DateTimeImmutable('@' . (int) $quick_timestamp))
                ->setTimezone(self::get_timezone())
                ->format('Y-m-d');

            if ($quick_date !== $date) {
                continue;
            }

            $charge = isset($option['charge'])
                ? wc_format_decimal($option['charge'])
                : '0';

            return array(
                'days'   => $days,
                'charge' => $charge,
            );
        }

        return false;
    }

    public function ajax_set_delivery_date()
    {
        check_ajax_referer(
            'esfw_delivery_date_nonce',
            'nonce'
        );

        if (
            'yes' !== get_option(
                'esfw_allow_delivery_date_change',
                'no'
            )
        ) {
            wp_send_json_error(
                array(
                    'message' => __(
                        'Changing the delivery date is not allowed.',
                        'elevatestore-for-woocommerce'
                    ),
                )
            );
        }

        // Use the same calendar action for Pickup on Block Checkout.
        $active_type = 'delivery';
        if (function_exists('WC') && WC()->session) {
            $session_type = WC()->session->get('esfw_delivery_type', 'delivery');
            if ('pickup' === $session_type) {
                $active_type = 'pickup';
            }
        }

        $selected_date = isset($_POST['date'])
            ? sanitize_text_field(
                wp_unslash($_POST['date'])
            )
            : '';

        // Use Pickup date rules when Pickup is selected.
        if ('pickup' === $active_type) {
            $pickup_date_object = DateTime::createFromFormat(
                '!Y-m-d',
                $selected_date,
                self::get_timezone()
            );

            $pickup_timestamp = $pickup_date_object
                ? $pickup_date_object->getTimestamp()
                : false;

            if (
                false === $pickup_timestamp ||
                $pickup_date_object->format('Y-m-d') !== $selected_date ||
                ! self::is_pickup_date_allowed($pickup_timestamp)
            ) {
                wp_send_json_error(
                    array(
                        'message' => __('That pickup date is not available. Please choose another date.', 'elevatestore-for-woocommerce'),
                    )
                );
            }

            if (function_exists('WC') && WC()->session) {
                WC()->session->set('esfw_delivery_type', 'pickup');
                WC()->session->set('esfw_selected_pickup_date', $selected_date);
                WC()->session->set('esfw_selected_delivery_date', '');
                WC()->session->set('esfw_quick_delivery_days', '');
                WC()->session->set('esfw_quick_delivery_choice', 'no');
                WC()->session->set('esfw_delivery_selection_cart_key', '');
            }

            $date_format = get_option('date_format', 'F j, Y');

            wp_send_json_success(
                array(
                    'date' => $selected_date,
                    'display_date' => date_i18n(
                        $date_format,
                        strtotime($selected_date . ' 12:00:00')
                    ),
                    'type' => 'pickup',
                    'pickup' => true,
                )
            );
        }

        $timestamp = self::date_to_timestamp($selected_date);

        if (
            false === $timestamp ||
            ! $this->is_date_allowed($timestamp)
        ) {
            // Reject invalid or outdated delivery dates without an extra message.
            wp_send_json_error(
                array(
                    'invalid_date' => true,
                )
            );
        }

        $normalized = $selected_date;

        $quick_option = self::get_quick_delivery_option_for_date(
            $normalized
        );

        $quick_delivery = false;
        $quick_delivery_days = '';
        $quick_delivery_charge = '0';

        if ($quick_option) {
            $quick_delivery = true;
            $quick_delivery_days = $quick_option['days'];
            $quick_delivery_charge = $quick_option['charge'];
        }

        // Save the selected Delivery date and its optional earlier-delivery price.
        if (function_exists('WC') && WC()->session) {
            WC()->session->set('esfw_delivery_type', 'delivery');
            WC()->session->set(
                'esfw_quick_delivery_days',
                $quick_delivery_days
            );
            WC()->session->set(
                'esfw_quick_delivery_choice',
                $quick_delivery ? 'yes' : 'no'
            );
            WC()->session->set('esfw_selected_pickup_date', '');
            WC()->session->set('esfw_selected_delivery_date', $normalized);
            WC()->session->set(
                'esfw_delivery_selection_cart_key',
                self::get_delivery_selection_cart_key()
            );
        }

        $date_format = get_option(
            'date_format',
            'F j, Y'
        );

        $display_object = DateTimeImmutable::createFromFormat(
            '!Y-m-d H:i:s',
            $normalized . ' 12:00:00',
            self::get_timezone()
        );

        wp_send_json_success(
            array(
                'date' => $normalized,
                'display_date' => $display_object
                    ? date_i18n($date_format, $display_object->getTimestamp())
                    : $normalized,
                'today' => false,
                'quick_delivery' => $quick_delivery,
                'quick_delivery_days' => $quick_delivery_days,
                'quick_delivery_charge' => $quick_delivery_charge,
            )
        );
    }

    // Change the delivery date of an existing order.
    public function ajax_set_pickup_date()
    {
        check_ajax_referer('esfw_pickup_date_nonce', 'nonce');

        if ('yes' !== get_option('esfw_pickup_enabled', 'no')) {
            wp_send_json_error(
                array(
                    'message' => __('Pickup is not available.', 'elevatestore-for-woocommerce'),
                )
            );
        }

        $selected_date = isset($_POST['date'])
            ? sanitize_text_field(wp_unslash($_POST['date']))
            : '';

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $selected_date)) {
            wp_send_json_error(
                array(
                    'message' => __('That date is not available. Please choose another date.', 'elevatestore-for-woocommerce'),
                )
            );
        }

        $timestamp = self::date_to_timestamp($selected_date);

        if (
            false === $timestamp ||
            ! self::is_pickup_date_ymd_allowed($selected_date)
        ) {
            wp_send_json_error(
                array(
                    'message' => __('That date is not available. Please choose another date.', 'elevatestore-for-woocommerce'),
                )
            );
        }

        if (function_exists('WC') && WC()->session) {
            WC()->session->set('esfw_delivery_type', 'pickup');
            WC()->session->set('esfw_selected_pickup_date', $selected_date);
            WC()->session->set('esfw_selected_delivery_date', '');
            WC()->session->set('esfw_quick_delivery_days', '');
            WC()->session->set('esfw_quick_delivery_choice', 'no');
            WC()->session->set('esfw_delivery_selection_cart_key', '');
        }

        $date_format = get_option('date_format', 'F j, Y');
        $display_timestamp = DateTimeImmutable::createFromFormat(
            '!Y-m-d H:i:s',
            $selected_date . ' 12:00:00',
            self::get_timezone()
        );

        wp_send_json_success(
            array(
                'date' => $selected_date,
                'display_date' => $display_timestamp
                    ? date_i18n($date_format, $display_timestamp->getTimestamp())
                    : $selected_date,
            )
        );
    }

    public function ajax_change_order_delivery_date()
    {
        check_ajax_referer('esfw_delivery_date_nonce', 'nonce');

        if (! is_user_logged_in()) {
            wp_send_json_error(
                array('message' => __('You must be logged in to change this order.', 'elevatestore-for-woocommerce'))
            );
        }

        if ('yes' !== get_option('esfw_allow_delivery_date_change', 'no')) {
            wp_send_json_error(
                array('message' => __('Changing the delivery date is not allowed.', 'elevatestore-for-woocommerce'))
            );
        }

        $order_id = isset($_POST['order_id']) ? absint($_POST['order_id']) : 0;
        $order    = $order_id ? wc_get_order($order_id) : false;

        if (! $order instanceof WC_Order || $order->get_customer_id() !== get_current_user_id()) {
            wp_send_json_error(
                array('message' => __('This order could not be found.', 'elevatestore-for-woocommerce'))
            );
        }

        $selected_date = isset($_POST['date'])
            ? sanitize_text_field(wp_unslash($_POST['date']))
            : '';

        $timestamp = self::date_to_timestamp($selected_date);

        if (
            false === $timestamp ||
            ! $this->is_date_allowed($timestamp)
        ) {
            wp_send_json_error(
                array(
                    'invalid_date' => true,
                )
            );
        }

        $result = $this->update_order_delivery_date($order, $timestamp);

        wp_send_json_success(
            array(
                'date'         => $result['date'],
                'display_date' => $result['display_date'],
            )
        );
    }


    // Add Pickup working days and skip disabled weekdays.
    public static function add_pickup_working_days($timestamp, $days)
    {
        $disabled_weekdays = get_option(
            'esfw_pickup_disabled_weekdays',
            array()
        );

        if (! is_array($disabled_weekdays)) {
            $disabled_weekdays = array();
        }

        $disabled_weekdays = array_values(
            array_unique(
                array_map(
                    'strval',
                    $disabled_weekdays
                )
            )
        );

        $days = absint($days);

        $timezone = self::get_timezone();

        $date = (new DateTimeImmutable('@' . (int) $timestamp))
            ->setTimezone($timezone)
            ->setTime(0, 0, 0);

        // If today is disabled, move to the next available day.
        while (
            in_array(
                $date->format('w'),
                $disabled_weekdays,
                true
            )
        ) {
            $date = $date->modify('+1 day');
        }

        $count = 0;

        // Count only available Pickup working days.
        while ($count < $days) {
            $date = $date->modify('+1 day');

            if (
                in_array(
                    $date->format('w'),
                    $disabled_weekdays,
                    true
                )
            ) {
                continue;
            }

            $count++;
        }

        // Final safety check.
        while (
            in_array(
                $date->format('w'),
                $disabled_weekdays,
                true
            )
        ) {
            $date = $date->modify('+1 day');
        }

        return $date
            ->setTime(12, 0, 0)
            ->getTimestamp();
    }

    // Add working days and skip every unavailable weekday.
    public static function add_working_days($timestamp, $days)
    {
        $days = absint($days);

        $disabled_weekdays = get_option(
            'esfw_disabled_weekdays',
            array()
        );

        if (! is_array($disabled_weekdays)) {
            $disabled_weekdays = array();
        }

        $disabled_weekdays = array_map(
            'strval',
            $disabled_weekdays
        );

        $timezone = self::get_timezone();

        $date = (new DateTimeImmutable('@' . (int) $timestamp))
            ->setTimezone($timezone)
            ->setTime(0, 0, 0);

        // Keep moving forward until the required working days are complete.
        // Any number of disabled days can be skipped automatically.
        $count = 0;

        while ($count < $days) {
            $date = $date->modify('+1 day');

            if (in_array($date->format('w'), $disabled_weekdays, true)) {
                continue;
            }

            $count++;
        }

        // If no lead time is set, do not return an unavailable day.
        while (
            in_array($date->format('w'), $disabled_weekdays, true)
        ) {
            $date = $date->modify('+1 day');
        }

        return $date
            ->setTime(12, 0, 0)
            ->getTimestamp();
    }

    // Move back by normal calendar days.
    // Move back by working days and skip disabled weekdays.
    public static function subtract_working_days($timestamp, $days)
    {
        $days = absint($days);

        $disabled_weekdays = get_option(
            'esfw_disabled_weekdays',
            array()
        );

        if (! is_array($disabled_weekdays)) {
            $disabled_weekdays = array();
        }

        $disabled_weekdays = array_map(
            'strval',
            $disabled_weekdays
        );

        $timezone = self::get_timezone();

        $date = (new DateTimeImmutable('@' . (int) $timestamp))
            ->setTimezone($timezone)
            ->setTime(0, 0, 0);

        $count = 0;

        while ($count < $days) {
            $date = $date->modify('-1 day');

            if (
                in_array(
                    $date->format('w'),
                    $disabled_weekdays,
                    true
                )
            ) {
                continue;
            }

            $count++;
        }

        return $date
            ->setTime(12, 0, 0)
            ->getTimestamp();
    }

    public static function get_pickup_date_rules()
    {
        $enabled = 'yes' === get_option(
            'esfw_pickup_enabled',
            'no'
        );

        $disabled_weekdays = get_option(
            'esfw_pickup_disabled_weekdays',
            array()
        );

        if (! is_array($disabled_weekdays)) {
            $disabled_weekdays = array();
        }

        $disabled_weekdays = array_values(
            array_unique(
                array_map(
                    'strval',
                    $disabled_weekdays
                )
            )
        );

        if (! $enabled) {
            return array(
                'enabled' => false,
                'min_date' => '',
                'max_date' => '',
                'calculated_date' => '',
                'additional_days' => 0,
                'disabled_weekdays' => $disabled_weekdays,
            );
        }

        $pickup_days_option = get_option(
            'esfw_pickup_days',
            1
        );

        $pickup_days = (
            '' === $pickup_days_option ||
            null === $pickup_days_option
        )
            ? 1
            : absint($pickup_days_option);

        /*
     * Calculate the default Pickup date using
     * working days only.
     */
        $calculated_timestamp = self::add_pickup_working_days(
            current_time('timestamp'),
            $pickup_days
        );

        $timezone = self::get_timezone();

        $calculated_date = (new DateTimeImmutable('@' . (int) $calculated_timestamp))
            ->setTimezone($timezone)
            ->setTime(0, 0, 0);

        $additional_days = absint(
            get_option(
                'esfw_pickup_additional_days',
                0
            )
        );

        /*
     * Additional Pickup days also use working-day logic.
     * Disabled weekdays never reduce the available range.
     */
        $max_timestamp = $calculated_timestamp;

        if ($additional_days > 0) {
            $max_timestamp = self::add_pickup_working_days(
                $calculated_timestamp,
                $additional_days
            );
        }

        $max_date = (new DateTimeImmutable('@' . (int) $max_timestamp))
            ->setTimezone($timezone)
            ->setTime(0, 0, 0);

        return array(
            'enabled' => true,
            'min_date' => $calculated_date->format('Y-m-d'),
            'max_date' => $max_date->format('Y-m-d'),
            'calculated_date' => $calculated_date->format('Y-m-d'),
            'additional_days' => $additional_days,
            'disabled_weekdays' => $disabled_weekdays,
        );
    }

    public static function is_pickup_date_allowed($timestamp)
    {
        $rules = self::get_pickup_date_rules();

        if (! $rules['enabled']) {
            return false;
        }

        $date_object = (new DateTimeImmutable('@' . (int) $timestamp))
            ->setTimezone(self::get_timezone());

        $date_str = $date_object->format('Y-m-d');

        if (
            $date_str < $rules['min_date'] ||
            (
                ! empty($rules['max_date']) &&
                $date_str > $rules['max_date']
            )
        ) {
            return false;
        }

        return ! in_array(
            $date_object->format('w'),
            $rules['disabled_weekdays'],
            true
        );
    }

    // Validate a Pickup date using the same rules as the calendar.
    public static function is_pickup_date_ymd_allowed($date)
    {
        if (
            ! is_string($date) ||
            ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
        ) {
            return false;
        }

        $date_object = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $date,
            self::get_timezone()
        );

        if (
            ! $date_object ||
            $date_object->format('Y-m-d') !== $date
        ) {
            return false;
        }

        return self::is_pickup_date_allowed(
            $date_object->setTime(12, 0, 0)->getTimestamp()
        );
    }

    public static function get_allowed_date_rules()
    {
        $processing_days = absint(
            get_option('esfw_processing_days', 0)
        );

        $shipping_days = absint(
            get_option('esfw_shipping_days', 0)
        );

        $total_days = $processing_days + $shipping_days;

        // Use the current site time to calculate the delivery date.
        $now = current_time('timestamp');

        $calculated_timestamp = self::add_working_days(
            $now,
            $total_days
        );

        $earlier_limit = absint(
            get_option('esfw_earlier_date_limit', 0)
        );

        $later_limit = absint(
            get_option('esfw_later_date_limit', 0)
        );

        $timezone = self::get_timezone();


        $today_date = (new DateTimeImmutable('@' . (int) $now))
            ->setTimezone($timezone)
            ->setTime(0, 0, 0);

        $calculated_date = (new DateTimeImmutable('@' . (int) $calculated_timestamp))
            ->setTimezone($timezone)
            ->setTime(0, 0, 0);


        $available_earlier_limit = max(
            0,
            (int) $today_date->diff($calculated_date)->days
        );

        $effective_earlier_limit = min(
            $earlier_limit,
            $available_earlier_limit
        );

        $min_date = $calculated_date;

        if ($effective_earlier_limit > 0) {
            $min_timestamp = self::subtract_working_days(
                $calculated_timestamp,
                $effective_earlier_limit
            );

            $min_date = (new DateTimeImmutable('@' . (int) $min_timestamp))
                ->setTimezone($timezone)
                ->setTime(0, 0, 0);
        }

        if ($min_date < $today_date) {
            $min_date = $today_date;
        }

        $max_date = $calculated_date;

        if ($later_limit > 0) {
            $max_date = $calculated_date->modify(
                '+' . $later_limit . ' days'
            );
        }

        $disabled_weekdays = get_option(
            'esfw_disabled_weekdays',
            array()
        );

        if (! is_array($disabled_weekdays)) {
            $disabled_weekdays = array();
        }

        $disabled_weekdays = array_map(
            'strval',
            $disabled_weekdays
        );

        /*
         * Keep the full Previous/Additional Days range.
         * Disabled weekdays are blocked individually by the calendar,
         * so one disabled day must not reduce the configured range.
         */
        if ($min_date > $max_date) {
            $max_date = $min_date;
        }

        return array(
            'enabled' => 'yes' === get_option(
                'esfw_allow_delivery_date_change',
                'no'
            ),

            'calculated_date' => $calculated_date->format('Y-m-d'),

            'min_date' => $min_date->format('Y-m-d'),

            'max_date' => $max_date->format('Y-m-d'),

            'disabled_weekdays' => $disabled_weekdays,

            'earlier_limit' => $earlier_limit,

            'effective_earlier_limit' => $effective_earlier_limit,

            'earlier_limit_exceeded' =>
            $earlier_limit > $available_earlier_limit,

            'available_earlier_limit' =>
            $available_earlier_limit,
        );
    }

    // Check whether the calculated date is a disabled weekday.
    public static function is_calculated_delivery_date_unavailable()
    {
        $rules = self::get_allowed_date_rules();

        if (empty($rules['calculated_date'])) {
            return false;
        }

        $date_object = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $rules['calculated_date'],
            self::get_timezone()
        );

        if (! $date_object) {
            return false;
        }

        return in_array(
            $date_object->format('w'),
            $rules['disabled_weekdays'],
            true
        );
    }

    // Check whether a delivery date is allowed.
    private static function is_date_allowed($timestamp)
    {
        $rules = self::get_allowed_date_rules();

        if (!$rules['enabled']) {
            return false;
        }

        // Convert the timestamp to the site timezone for date-only checks.
        $date_object = (new DateTimeImmutable('@' . (int) $timestamp))
            ->setTimezone(self::get_timezone());

        $date_str = $date_object->format('Y-m-d');
        $weekday  = $date_object->format('w');

        // Check the allowed Previous and Later Delivery Days range.
        if (
            $date_str < $rules['min_date'] ||
            $date_str > $rules['max_date']
        ) {
            return false;
        }

        // Block only the weekdays selected in Disabled Weekdays.
        if (
            in_array(
                (string) $weekday,
                $rules['disabled_weekdays'],
                true
            )
        ) {
            return false;
        }

        return true;
    }

    // Get the final delivery date for the current checkout.
    public function get_final_delivery_date_timestamp()
    {
        $processing_days = absint(get_option('esfw_processing_days', 0));
        $shipping_days   = absint(get_option('esfw_shipping_days', 0));
        $total_days      = $processing_days + $shipping_days;

        $calculated_timestamp = self::add_working_days(
            current_time('timestamp'),
            $total_days
        );

        if ('yes' !== get_option('esfw_allow_delivery_date_change', 'no')) {
            return $calculated_timestamp;
        }

        if (! function_exists('WC') || ! WC()->session) {
            return $calculated_timestamp;
        }

        // Do not reuse a date selected for a different cart.
        if (! self::has_current_delivery_selection()) {
            WC()->session->set(
                'esfw_selected_delivery_date',
                ''
            );
            WC()->session->set(
                'esfw_quick_delivery_days',
                ''
            );
            WC()->session->set(
                'esfw_quick_delivery_choice',
                'no'
            );
            WC()->session->set(
                'esfw_delivery_selection_cart_key',
                self::get_delivery_selection_cart_key()
            );

            return $calculated_timestamp;
        }

        // Use the Quick Delivery date when that option is active.
        if ('yes' === WC()->session->get('esfw_quick_delivery_choice', 'no')) {
            $quick_timestamp = self::get_quick_delivery_date_timestamp();

            if (false !== $quick_timestamp) {
                return $quick_timestamp;
            }
        }

        $selected_date = WC()->session->get(
            'esfw_selected_delivery_date',
            ''
        );

        if (empty($selected_date)) {
            return $calculated_timestamp;
        }

        $selected_timestamp = self::date_to_timestamp($selected_date);

        if (false === $selected_timestamp) {
            WC()->session->set(
                'esfw_selected_delivery_date',
                ''
            );

            return $calculated_timestamp;
        }

        /*
         * The admin can change unavailable weekdays after the customer
         * has selected a date. If the saved date becomes unavailable,
         * automatically move it to the next available date.
         */
        if (! $this->is_date_allowed($selected_timestamp)) {
            $timezone = self::get_timezone();

            $next_date = (new DateTimeImmutable(
                '@' . (int) $selected_timestamp
            ))
                ->setTimezone($timezone)
                ->setTime(12, 0, 0);

            $rules = self::get_allowed_date_rules();
            $max_date = $rules['max_date'];
            $found_date = false;

            for ($i = 0; $i < 366; $i++) {
                $next_date = $next_date->modify('+1 day');
                $next_timestamp = $next_date->getTimestamp();

                if ($next_date->format('Y-m-d') > $max_date) {
                    break;
                }

                if ($this->is_date_allowed($next_timestamp)) {
                    $selected_timestamp = $next_timestamp;
                    $selected_date = $next_date->format('Y-m-d');
                    $found_date = true;
                    break;
                }
            }

            if ($found_date) {
                // Save the new date immediately. Apply is not required.
                WC()->session->set(
                    'esfw_selected_delivery_date',
                    $selected_date
                );

                return $selected_timestamp;
            }

            // No valid date was found in the current delivery range.
            WC()->session->set(
                'esfw_selected_delivery_date',
                ''
            );

            WC()->session->set(
                'esfw_quick_delivery_days',
                ''
            );

            WC()->session->set(
                'esfw_quick_delivery_choice',
                'no'
            );

            return $calculated_timestamp;
        }

        return $selected_timestamp;
    }

    // Store the selected Delivery or Pickup option.
    public function ajax_set_delivery_type()
    {
        check_ajax_referer('esfw_delivery_type_nonce', 'nonce');

        $type = isset($_POST['type'])
            ? sanitize_text_field(wp_unslash($_POST['type']))
            : 'delivery';

        if ('delivery' === $type && 'yes' !== get_option('esfw_delivery_date_enabled', 'yes')) {
            wp_send_json_error(
                array(
                    'message' => __('Delivery Date is not available.', 'elevatestore-for-woocommerce'),
                )
            );
        }

        if ('pickup' === $type && 'yes' !== get_option('esfw_pickup_enabled', 'no')) {
            wp_send_json_error(
                array(
                    'message' => __('Pickup is not available.', 'elevatestore-for-woocommerce'),
                )
            );
        }

        if (! in_array($type, array('delivery', 'pickup'), true)) {
            $type = 'delivery';
        }

        if (function_exists('WC') && WC()->session) {
            WC()->session->set('esfw_delivery_type', $type);

            if ('pickup' === $type) {
                WC()->session->set('esfw_selected_delivery_date', '');
                WC()->session->set('esfw_quick_delivery_days', '');
                WC()->session->set('esfw_quick_delivery_choice', 'no');
            } else {
                WC()->session->set('esfw_selected_pickup_date', '');
            }
        }

        wp_send_json_success(array('type' => $type));
    }

    // Save all Delivery, Quick Delivery and Pickup settings.
    public function save_settings()
    {
        if (!isset($_POST['esfw_save'])) {
            return;
        }

        check_admin_referer('esfw_settings');

        if (!current_user_can('manage_woocommerce')) {
            return;
        }

        // Delivery & Pickup master module status.
        update_option(
            'esfw_delivery_pickup_scheduling',
            isset($_POST['esfw_delivery_pickup_scheduling']) ? 'yes' : 'no'
        );

        // Save the Delivery Date status.
        $delivery_date_enabled = isset($_POST['esfw_delivery_date_enabled'])
            ? 'yes'
            : 'no';

        update_option(
            'esfw_delivery_date_enabled',
            $delivery_date_enabled
        );

        // Save packaging time.
        $processing_days = isset($_POST['esfw_processing_days'])
            ? absint($_POST['esfw_processing_days'])
            : 0;

        update_option(
            'esfw_processing_days',
            $processing_days
        );


        // Save shipping time.
        $shipping_days = isset($_POST['esfw_shipping_days'])
            ? absint($_POST['esfw_shipping_days'])
            : 0;

        update_option(
            'esfw_shipping_days',
            $shipping_days
        );

        // Save the delivery time setting.
        $custom_delivery_time = isset($_POST['esfw_custom_delivery_time'])
            ? 'yes'
            : 'no';

        update_option(
            'esfw_custom_delivery_time',
            $custom_delivery_time
        );


        // Save the delivery start time.
        $custom_start_time = isset($_POST['esfw_delivery_custom_start_time'])
            ? sanitize_text_field(
                wp_unslash($_POST['esfw_delivery_custom_start_time'])
            )
            : '';

        update_option(
            'esfw_delivery_custom_start_time',
            $custom_start_time
        );


        // Save the delivery end time.
        $custom_end_time = isset($_POST['esfw_delivery_custom_end_time'])
            ? sanitize_text_field(
                wp_unslash($_POST['esfw_delivery_custom_end_time'])
            )
            : '';

        update_option(
            'esfw_delivery_custom_end_time',
            $custom_end_time
        );


        // Save the customer date-change setting.

        $allow_delivery_date_change = isset(
            $_POST['esfw_allow_delivery_date_change']
        )
            ? 'yes'
            : 'no';

        // Save the earlier date limit.
        $earlier_date_limit = isset(
            $_POST['esfw_earlier_date_limit']
        )
            ? absint($_POST['esfw_earlier_date_limit'])
            : 0;

        // Keep Previous Delivery Days within the total delivery time.
        $total_delivery_days =
            $processing_days +
            $shipping_days;

        $maximum_earlier_limit =
            max(0, $total_delivery_days);

        if ($earlier_date_limit > $maximum_earlier_limit) {

            set_transient(
                'esfw_earlier_date_limit_warning_' . get_current_user_id(),
                sprintf(
                    /* translators: %d = maximum allowed previous delivery days. */
                    __(
                        'Previous Delivery Days was adjusted to %d days because it cannot be greater than the total delivery time (Packaging + Shipping).',
                        'elevatestore-for-woocommerce'
                    ),
                    $maximum_earlier_limit
                ),
                60
            );

            $earlier_date_limit = $maximum_earlier_limit;
        }

        update_option(
            'esfw_earlier_date_limit',
            $earlier_date_limit
        );

        // Save the later date limit.
        update_option(
            'esfw_later_date_limit',
            isset($_POST['esfw_later_date_limit'])
                ? absint($_POST['esfw_later_date_limit'])
                : 0
        );

        // Disabled Weekdays: 0 = Sunday, 6 = Saturday.
        $disabled_weekdays = array();

        $posted_weekdays = isset($_POST['esfw_disabled_weekdays'])
            ? array_map(
                'absint',
                (array) wp_unslash($_POST['esfw_disabled_weekdays'])
            )
            : array();

        foreach ($posted_weekdays as $weekday) {

            if ($weekday >= 0 && $weekday <= 6) {
                $disabled_weekdays[] = (string) $weekday;
            }
        }

        // Save the disabled delivery weekdays.
        update_option(
            'esfw_disabled_weekdays',
            $disabled_weekdays
        );

        // Save Quick Delivery settings.


        $quick_delivery = isset($_POST['esfw_quick_delivery'])
            ? 'yes'
            : 'no';

        update_option(
            'esfw_quick_delivery',
            $quick_delivery
        );

        /*
 * Quick Delivery needs delivery date change.
 */
        if ('yes' === $quick_delivery) {
            $allow_delivery_date_change = 'yes';
        }

        update_option(
            'esfw_allow_delivery_date_change',
            $allow_delivery_date_change
        );

        $quick_delivery_options = array();

        $previous_delivery_days = absint(
            get_option('esfw_earlier_date_limit', 0)
        );

        $posted_options = isset($_POST['esfw_quick_delivery_options'])
            ? map_deep(
                wp_unslash($_POST['esfw_quick_delivery_options']),
                'sanitize_text_field'
            )
            : array();

        if (is_array($posted_options)) {
            foreach ($posted_options as $option) {
                if (! is_array($option)) {
                    continue;
                }

                $days = isset($option['days'])
                    ? absint($option['days'])
                    : 0;

                if (
                    $days < 1 ||
                    $days > $previous_delivery_days
                ) {
                    continue;
                }

                $charge = isset($option['charge'])
                    ? wc_format_decimal($option['charge'])
                    : '';

                if ('' === $charge) {
                    continue;
                }

                $already_added = false;

                foreach ($quick_delivery_options as $saved_option) {
                    if ((int) $saved_option['days'] === $days) {
                        $already_added = true;
                        break;
                    }
                }

                if ($already_added) {
                    continue;
                }

                $quick_delivery_options[] = array(
                    'days'   => $days,
                    'charge' => $charge,
                );
            }
        }

        usort(
            $quick_delivery_options,
            static function ($first, $second) {
                return (int) $first['days'] <=> (int) $second['days'];
            }
        );

        update_option(
            'esfw_quick_delivery_options',
            $quick_delivery_options
        );


        // Save delivery display locations.

        $delivery_location_product = isset(
            $_POST['esfw_delivery_location_product']
        ) ? 'yes' : 'no';

        // Save the product page display setting.
        update_option(
            'esfw_delivery_location_product',
            $delivery_location_product
        );


        $delivery_location_cart = isset(
            $_POST['esfw_delivery_location_cart']
        ) ? 'yes' : 'no';

        // Save the cart page display setting.
        update_option(
            'esfw_delivery_location_cart',
            $delivery_location_cart
        );


        $delivery_location_checkout = isset(
            $_POST['esfw_delivery_location_checkout']
        ) ? 'yes' : 'no';

        // Save the checkout page display setting.
        update_option(
            'esfw_delivery_location_checkout',
            $delivery_location_checkout
        );


        $delivery_location_my_account = isset(
            $_POST['esfw_delivery_location_my_account']
        ) ? 'yes' : 'no';


        // Save the My Account display setting.
        update_option(
            'esfw_delivery_location_my_account',
            $delivery_location_my_account
        );

        $delivery_location_order_details = isset(
            $_POST['esfw_delivery_location_order_details']
        ) ? 'yes' : 'no';

        // Save the order details display setting.
        update_option(
            'esfw_delivery_location_order_details',
            $delivery_location_order_details
        );




        $delivery_location_admin = isset(
            $_POST['esfw_delivery_location_admin']
        ) ? 'yes' : 'no';

        // Save the admin display setting.
        update_option(
            'esfw_delivery_location_admin',
            $delivery_location_admin
        );

        $delivery_invoice_packing = isset(
            $_POST['esfw_delivery_location_invoice']
        )  ? 'yes' : 'no';

        // Save the invoice display setting.
        update_option(
            'esfw_delivery_location_invoice',
            $delivery_invoice_packing
        );


        // Save Pickup settings.
        $pickup_enabled = isset($_POST['esfw_pickup_enabled'])
            ? 'yes'
            : 'no';

        // Save the Pickup status.
        update_option(
            'esfw_pickup_enabled',
            $pickup_enabled
        );

        $pickup_message = isset($_POST['esfw_pickup_message'])
            ? sanitize_text_field(wp_unslash($_POST['esfw_pickup_message']))
            : 'Ready for pickup by';

        // Save the Pickup message.
        update_option(
            'esfw_pickup_message',
            $pickup_message
        );

        $pickup_days = isset($_POST['esfw_pickup_days'])
            ? absint($_POST['esfw_pickup_days'])
            : 1;

        // Save the Pickup preparation time.
        update_option(
            'esfw_pickup_days',
            $pickup_days
        );

        $pickup_additional_days = isset($_POST['esfw_pickup_additional_days'])
            ? absint($_POST['esfw_pickup_additional_days'])
            : 0;

        // Save the extra days allowed for pickup.
        update_option(
            'esfw_pickup_additional_days',
            $pickup_additional_days
        );

        $pickup_disabled_weekdays = isset($_POST['esfw_pickup_disabled_weekdays'])
            ? array_map(
                'absint',
                (array) wp_unslash($_POST['esfw_pickup_disabled_weekdays'])
            )
            : array();

        $pickup_disabled_weekdays = array_filter(
            $pickup_disabled_weekdays,
            static function ($weekday) {
                return $weekday >= 0 && $weekday <= 6;
            }
        );

        $pickup_disabled_weekdays = array_values(
            array_unique(
                array_map(
                    'strval',
                    $pickup_disabled_weekdays
                )
            )
        );

        // Save the disabled Pickup weekdays.
        update_option(
            'esfw_pickup_disabled_weekdays',
            $pickup_disabled_weekdays
        );

        $pickup_custom_time = isset($_POST['esfw_pickup_custom_time'])
            ? 'yes'
            : 'no';

        // Disable Pickup Time settings when Pickup is turned off.
        if ('yes' !== $pickup_enabled) {
            $pickup_custom_time = 'no';
        }

        // Save the Pickup time setting.
        update_option(
            'esfw_pickup_custom_time',
            $pickup_custom_time
        );

        if ('yes' !== $pickup_enabled) {
            update_option('esfw_pickup_custom_start_time', '');
            update_option('esfw_pickup_custom_end_time', '');

            // Clear any old Pickup session data when Pickup is disabled.
            if (function_exists('WC') && WC()->session) {
                WC()->session->set('esfw_delivery_type', 'delivery');
                WC()->session->set('esfw_selected_pickup_date', '');
            }
        }

        $pickup_custom_start_time = isset($_POST['esfw_pickup_custom_start_time'])
            ? sanitize_text_field(
                wp_unslash($_POST['esfw_pickup_custom_start_time'])
            )
            : '';

        $pickup_custom_end_time = isset($_POST['esfw_pickup_custom_end_time'])
            ? sanitize_text_field(
                wp_unslash($_POST['esfw_pickup_custom_end_time'])
            )
            : '';

        if ('yes' !== $pickup_enabled) {
            $pickup_custom_start_time = '';
            $pickup_custom_end_time = '';
        }

        // Save the Pickup start time.
        update_option(
            'esfw_pickup_custom_start_time',
            $pickup_custom_start_time
        );

        // Save the Pickup end time.
        update_option(
            'esfw_pickup_custom_end_time',
            $pickup_custom_end_time
        );
    }
    // Save delivery details from classic checkout.
    public function save_delivery_datetime_to_order($order, $data)
    {
        $this->save_delivery_datetime($order);
    }


    // Save delivery details from block checkout.

    public function save_delivery_datetime_to_order_block($order)
    {
        if (is_numeric($order)) {
            $order = wc_get_order($order);
        }

        if (! $order instanceof WC_Order) {
            return;
        }

        $this->save_delivery_datetime($order);
    }


    // Get the selected Delivery or Pickup type.
    private function get_selected_fulfillment_type()
    {
        $type = 'delivery';

        if (
            'yes' === get_option('esfw_pickup_enabled', 'no') &&
            function_exists('WC') &&
            WC()->session
        ) {
            $session_type = WC()->session->get('esfw_delivery_type');

            if ('pickup' === $session_type) {
                $type = 'pickup';
            }
        }

        return $type;
    }


    // Save the delivery or pickup date and time.
    private function save_delivery_datetime($order)
    {
        if (! $order instanceof WC_Order) {
            return;
        }

        $type = $this->get_selected_fulfillment_type();
        $selected_date_ymd = '';

        // Use the Quick Delivery date when selected; otherwise use the normal date.
        if ('delivery' === $type) {

            $quick_delivery_days = '';

            if (function_exists('WC') && WC()->session) {
                $quick_delivery_days = WC()->session->get(
                    'esfw_quick_delivery_days',
                    ''
                );
            }

            if (
                '' !== $quick_delivery_days &&
                'no' !== WC()->session->get(
                    'esfw_quick_delivery_choice',
                    'no'
                )
            ) {
                /*
                 * Use the exact date string the customer selected
                 * (and that the Quick Delivery fee was charged for)
                 * instead of re-deriving it from a timestamp.
                 * get_quick_delivery_date_timestamp() builds a
                 * midnight timestamp using the site's real timezone,
                 * and date_i18n() then formats it using the server's
                 * PHP timezone instead - that mismatch is what
                 * silently saved the date one day early.
                 */
                $selected_date_ymd = WC()->session->get(
                    'esfw_selected_delivery_date',
                    ''
                );

                if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $selected_date_ymd)) {
                    $selected_date_ymd = '';
                }

                $timestamp = '' !== $selected_date_ymd
                    ? self::date_to_timestamp($selected_date_ymd)
                    : false;

                if (false === $timestamp) {
                    $timestamp = $this->get_final_delivery_date_timestamp();
                }

                if (empty($selected_date_ymd) && false !== $timestamp) {
                    $selected_date_ymd = date_i18n(
                        'Y-m-d',
                        $timestamp
                    );
                }
            } else {
                $selected_date_ymd = WC()->session->get(
                    'esfw_selected_delivery_date',
                    ''
                );

                if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $selected_date_ymd)) {
                    $selected_date_ymd = '';
                }

                $timestamp = $this->get_final_delivery_date_timestamp();

                if (empty($selected_date_ymd) && false !== $timestamp) {
                    $selected_date_ymd = date_i18n(
                        'Y-m-d',
                        $timestamp
                    );
                }
            }
        } else {

            $timestamp = self::add_pickup_working_days(
                current_time('timestamp'),
                absint(get_option('esfw_pickup_days', 1))
            );

            if (function_exists('WC') && WC()->session) {
                $selected_pickup_date = WC()->session->get(
                    'esfw_selected_pickup_date',
                    ''
                );

                if (
                    ! empty($selected_pickup_date) &&
                    preg_match('/^\d{4}-\d{2}-\d{2}$/', $selected_pickup_date)
                ) {
                    $selected_timestamp = self::date_to_timestamp(
                        $selected_pickup_date
                    );

                    if (
                        false !== $selected_timestamp &&
                        self::is_pickup_date_allowed($selected_timestamp)
                    ) {
                        $timestamp = $selected_timestamp;
                        $selected_date_ymd = $selected_pickup_date;
                    }
                }
            }

            if (empty($selected_date_ymd) && false !== $timestamp) {
                $selected_date_ymd = date_i18n(
                    'Y-m-d',
                    $timestamp
                );
            }
        }

        // Get the configured Delivery or Pickup time.
        $time_enabled_option = ('pickup' === $type)
            ? 'esfw_pickup_custom_time'
            : 'esfw_custom_delivery_time';

        $start_option = ('pickup' === $type)
            ? 'esfw_pickup_custom_start_time'
            : 'esfw_delivery_custom_start_time';

        $end_option = ('pickup' === $type)
            ? 'esfw_pickup_custom_end_time'
            : 'esfw_delivery_custom_end_time';

        $start_time = '';
        $end_time   = '';

        if ('yes' === get_option($time_enabled_option, 'no')) {
            $start_time = get_option($start_option, '');
            $end_time   = get_option($end_option, '');
        }

        // Save the final date and time in the delivery table.
        $this->update_order_delivery_date(
            $order,
            $timestamp,
            $type,
            $start_time,
            $end_time,
            $selected_date_ymd
        );

        // Clear checkout session data after the order is created.
        if (function_exists('WC') && WC()->session) {
            WC()->session->set('esfw_delivery_type', 'delivery');
            WC()->session->set('esfw_selected_delivery_date', '');
            WC()->session->set('esfw_selected_pickup_date', '');
            WC()->session->set('esfw_quick_delivery_days', '');
            WC()->session->set('esfw_quick_delivery_choice', 'no');
            WC()->session->set('esfw_delivery_selection_cart_key', '');
        }
    }


    // Save the delivery or pickup date to the order and table.
    public function update_order_delivery_date(
        $order,
        $timestamp,
        $type = null,
        $start_time = null,
        $end_time = null,
        $date_ymd = null
    ) {
        if (! $order instanceof WC_Order) {
            return false;
        }

        global $wpdb;

        $order_id = $order->get_id();

        // Keep the existing order values when they are not changed.
        if (null === $type) {
            $type = $order->get_meta('_esfw_delivery_type');
            $type = $type ? $type : 'delivery';
        }

        if (null === $start_time) {
            $start_time = $order->get_meta('_esfw_delivery_start_time');
        }

        if (null === $end_time) {
            $end_time = $order->get_meta('_esfw_delivery_end_time');
        }

        $date_format = get_option(
            'date_format',
            'F j, Y'
        );

        // Keep the exact date selected in the calendar.
        if (
            is_string($date_ymd) &&
            preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_ymd)
        ) {
            $db_date = $date_ymd;
        } else {
            $db_date = date_i18n(
                'Y-m-d',
                $timestamp
            );
        }

        // Use noon for display to keep the selected date stable.
        $display_timestamp = strtotime(
            $db_date . ' 12:00:00'
        );

        $display_date = date_i18n(
            $date_format,
            $display_timestamp
        );

        // Save the delivery details to order meta.
        $order->update_meta_data('_esfw_delivery_type', $type);
        $order->update_meta_data('_esfw_delivery_date', $display_date);
        $order->update_meta_data('_esfw_delivery_date_ymd', $db_date);

        if (! empty($start_time) && ! empty($end_time)) {
            $order->update_meta_data('_esfw_delivery_start_time', $start_time);
            $order->update_meta_data('_esfw_delivery_end_time', $end_time);
        }

        $order->save();

        // Save the same delivery details in the custom table.
        $table = $wpdb->prefix . 'esfw_delivery_datetime';
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads or updates the plugin's own delivery date/time table; no WordPress API exists for it.
        $row_id = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}esfw_delivery_datetime WHERE order_id = %d ORDER BY id DESC LIMIT 1",
                $order_id
            )
        );

        $row_data = array(
            'type'              => $type,
            'date'              => $db_date,
            'custom_time_start' => ! empty($start_time) ? $start_time : null,
            'custom_time_end'   => ! empty($end_time) ? $end_time : null,
        );

        if ($row_id) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Updates the plugin's own delivery date/time table.
            $wpdb->update(
                $table,
                $row_data,
                array('id' => $row_id)
            );
        } else {
            $row_data['order_id'] = $order->get_id();
            $wpdb->insert($table, $row_data); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Insert into the plugin's custom table.

        }

        return array(
            'display_date' => $display_date,
            'date'         => $db_date,
        );
    }

    // Save the customer's earlier Delivery selection.
    public function ajax_set_quick_delivery()
    {
        check_ajax_referer(
            'esfw_quick_delivery_nonce',
            'nonce'
        );

        $days = isset($_POST['days'])
            ? absint($_POST['days'])
            : 0;

        if (! function_exists('WC') || ! WC()->session) {
            wp_send_json_error(
                array(
                    'message' => __(
                        'Unable to update delivery option.',
                        'elevatestore-for-woocommerce'
                    ),
                )
            );
        }

        $options = get_option('esfw_quick_delivery_options', array());
        $selected_option = false;

        if (is_array($options)) {
            foreach ($options as $option) {
                if (! is_array($option)) {
                    continue;
                }

                $option_days = isset($option['days'])
                    ? absint($option['days'])
                    : 0;

                if ($option_days === $days) {
                    $selected_option = $option;
                    break;
                }
            }
        }

        if (! $selected_option) {
            wp_send_json_error(
                array(
                    'message' => __(
                        'This delivery option is not available.',
                        'elevatestore-for-woocommerce'
                    ),
                )
            );
        }

        $rules = self::get_allowed_date_rules();
        $calculated_timestamp = self::date_to_timestamp(
            $rules['calculated_date']
        );

        if (false === $calculated_timestamp) {
            wp_send_json_error(
                array(
                    'message' => __(
                        'Unable to calculate the delivery date.',
                        'elevatestore-for-woocommerce'
                    ),
                )
            );
        }

        // Quick Delivery days are working days. Disabled weekdays are skipped.
        $selected_timestamp = self::subtract_working_days(
            $calculated_timestamp,
            $days
        );

        $selected_date_object = (new DateTimeImmutable('@' . (int) $selected_timestamp))
            ->setTimezone(self::get_timezone())
            ->setTime(0, 0, 0);

        $selected_date = $selected_date_object->format('Y-m-d');
        $selected_timestamp = $selected_date_object
            ->setTime(12, 0, 0)
            ->getTimestamp();

        if (! self::is_date_allowed($selected_timestamp)) {
            wp_send_json_error(
                array(
                    'message' => __(
                        'This delivery date is not available.',
                        'elevatestore-for-woocommerce'
                    ),
                )
            );
        }

        $charge = isset($selected_option['charge'])
            ? wc_format_decimal($selected_option['charge'])
            : '0';

        WC()->session->set('esfw_quick_delivery_days', $days);
        WC()->session->set('esfw_quick_delivery_choice', 'yes');
        WC()->session->set('esfw_selected_delivery_date', $selected_date);
        WC()->session->set('esfw_selected_pickup_date', '');
        WC()->session->set('esfw_delivery_type', 'delivery');
        WC()->session->set(
            'esfw_delivery_selection_cart_key',
            self::get_delivery_selection_cart_key()
        );

        $date_format = get_option('date_format', 'F j, Y');

        wp_send_json_success(
            array(
                'days' => $days,
                'charge' => $charge,
                'date' => $selected_date,
                'display_date' => date_i18n(
                    $date_format,
                    $selected_timestamp
                ),
                'quick_delivery' => true,
                'quick_delivery_charge' => $charge,
            )
        );
    }

    // Add the selected Quick Delivery charge.
    public function add_quick_delivery_fee($cart)
    {
        if (is_admin() && ! defined('DOING_AJAX')) {
            return;
        }

        if ('yes' !== get_option('esfw_quick_delivery', 'no')) {
            return;
        }

        if (! function_exists('WC') || ! WC()->session) {
            return;
        }

        $quick_choice = WC()->session->get(
            'esfw_quick_delivery_choice',
            'no'
        );

        if ('yes' !== $quick_choice) {
            return;
        }

        $selected_days = WC()->session->get(
            'esfw_quick_delivery_days',
            ''
        );

        if ('' === $selected_days || null === $selected_days) {
            return;
        }

        $options = get_option('esfw_quick_delivery_options', array());

        if (! is_array($options)) {
            return;
        }

        foreach ($options as $option) {
            if (! is_array($option)) {
                continue;
            }

            $days = isset($option['days'])
                ? absint($option['days'])
                : -1;

            if ($days !== absint($selected_days)) {
                continue;
            }

            $charge = isset($option['charge'])
                ? wc_format_decimal($option['charge'])
                : 0;

            if ($charge > 0) {
                $cart->add_fee(
                    __('Quick Delivery', 'elevatestore-for-woocommerce'),
                    $charge,
                    false
                );
            }

            break;
        }
    }

    // Get the date for the selected Quick Delivery option.
    public static function get_quick_delivery_date_timestamp()
    {
        if (! function_exists('WC') || ! WC()->session) {
            return false;
        }

        if (! self::has_current_delivery_selection()) {
            return false;
        }

        $selected_date = WC()->session->get(
            'esfw_selected_delivery_date',
            ''
        );

        if (
            is_string($selected_date) &&
            preg_match('/^\d{4}-\d{2}-\d{2}$/', $selected_date)
        ) {
            return self::date_to_timestamp($selected_date);
        }

        return false;
    }
}
