<?php

/**
 * ElevateStore - Delivery and Pickup Date Time Display
 * Version: 1.0.4
 * Shows delivery and pickup date/time details in WooCommerce.
 */

if (! defined('ABSPATH')) {
    exit;
}

class ESFW_DATE_TIME_SCHEDULING_DISPLAY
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
        $total_minutes = (int) round($gmt_offset * 60);
        $sign = $total_minutes < 0 ? '-' : '+';
        $total_minutes = abs($total_minutes);
        $hours = (int) floor($total_minutes / 60);
        $minutes = $total_minutes % 60;

        return new DateTimeZone(
            sprintf('%s%02d:%02d', $sign, $hours, $minutes)
        );
    }

    public function __construct()
    {

        // Check whether Delivery & Pickup Scheduling is enabled.
        if (
            'yes' !== get_option(
                'esfw_delivery_pickup_scheduling',
                'no'
            )
        ) {
            return;
        }


        //Product page.
        add_action(
            'woocommerce_single_product_summary',
             array($this, 'render_product'),
            25
         );

    

        // Cart.
        add_filter(
            'woocommerce_get_item_data',
            array($this, 'render_cart'),
            20,
            2
        );


        // Checkout Block.
        add_action(
            'wp_footer',
            array($this, 'render_checkout_block'),
            100
        );

        add_action(
            'wp_footer',
            array($this, 'render_frontend_scripts'),
            101
        );


        // My Account.
        add_filter(
            'woocommerce_account_orders_columns',
            array($this, 'add_my_account_delivery_columns'),
            20
        );

        add_action(
            'woocommerce_my_account_my_orders_column_esfw_delivery_date',
            array($this, 'render_my_account_delivery_date')
        );

        add_action(
            'woocommerce_my_account_my_orders_column_esfw_delivery_time',
            array($this, 'render_my_account_delivery_time')
        );


        // Show Delivery Date under product details.
        add_action(
            'woocommerce_order_item_meta_end',
            array($this, 'render_item_delivery_date'),
            20,
            3
        );


        // Admin Order.
        add_action(
            'woocommerce_admin_order_item_headers',
            array($this, 'admin_order_item_header')
        );

        add_action(
            'woocommerce_admin_order_item_values',
            array($this, 'admin_order_item_value'),
            20,
            3
        );


        // Show Delivery Date and Time in legacy orders.
        add_filter(
            'manage_edit-shop_order_columns',
            array($this, 'add_admin_order_columns'),
            20
        );

        add_action(
            'manage_shop_order_posts_custom_column',
            array($this, 'render_admin_order_columns'),
            20,
            2
        );


        // Show Delivery Date and Time in HPOS orders.
        add_filter(
            'manage_woocommerce_page_wc-orders_columns',
            array($this, 'add_admin_order_columns'),
            20
        );

        add_action(
            'manage_woocommerce_page_wc-orders_custom_column',
            array($this, 'render_admin_order_columns_hpos'),
            20,
            2
        );


        // Add Delivery Date and Time to customer emails.
        add_action(
            'woocommerce_email_order_meta',
            array($this, 'render_email_delivery_datetime'),
            20,
            4
        );


        // Add Delivery Date and Time to invoices and packing slips.
        add_action(
            'wpo_wcpdf_after_order_data',
            array($this, 'render_invoice_delivery_datetime'),
            20,
            2
        );
    }


    // Product page.
    public function render_product()
    {
        if (
            'yes' !== get_option(
                'esfw_delivery_location_product',
                'yes'
            )
        ) {
            return;
        }

        $this->render_delivery_datetime();
    }


    // Cart.
    public function render_cart($item_data)
    {
        if (! is_array($item_data)) {
            $item_data = array();
        }

        if (
            'yes' !== get_option(
                'esfw_delivery_location_cart',
                'yes'
            )
        ) {
            return $item_data;
        }

        $data = $this->get_delivery_datetime_data();

        if (
            empty($data['date']) &&
            empty($data['time'])
        ) {
            return $item_data;
        }


        $is_pickup = ! empty($data['type']) && 'pickup' === $data['type'];

        // Date.
        if (! empty($data['date'])) {

            $item_data[] = array(
                'key'   => $is_pickup
                    ? esc_html__('Pickup Date', 'elevatestore-for-woocommerce')
                    : esc_html__('Delivery Date', 'elevatestore-for-woocommerce'),
                'value' => esc_html(
                    $data['date']
                ),
            );
        }


        // Time.
        if (! empty($data['time'])) {

            $item_data[] = array(
                'key'   => $is_pickup
                    ? esc_html__('Pickup Time', 'elevatestore-for-woocommerce')
                    : esc_html__('Delivery Time', 'elevatestore-for-woocommerce'),
                'value' => esc_html(
                    $data['time']
                ),
            );
        }


        return $item_data;
    }


    // Checkout Block.
    public function render_checkout_block()
    {
        if (! is_checkout() || is_order_received_page()) {
            return;
        }

        if ('yes' !== get_option('esfw_delivery_location_checkout', 'no')) {
            return;
        }

        $delivery_enabled = 'yes' === get_option('esfw_delivery_date_enabled', 'yes');
        $delivery_data = $delivery_enabled
            ? $this->get_delivery_datetime_data(null, 'delivery')
            : array('date' => '', 'time' => '');
        $date = $delivery_data['date'];
        $delivery_time = $delivery_data['time'];

        $pickup_enabled = 'yes' === get_option('esfw_pickup_enabled', 'no');
        $pickup_data = $pickup_enabled
            ? $this->get_delivery_datetime_data(null, 'pickup')
            : array('date' => '', 'time' => '');

        $pickup_date = $pickup_data['date'];
        $pickup_time = $pickup_data['time'];
        $pickup_date_raw = '';
        $pickup_rules = array();

        if ($pickup_enabled && class_exists('ESFW_Date_Time_Scheduling')) {
            $pickup_rules = ESFW_Date_Time_Scheduling::get_pickup_date_rules();
            $pickup_date_raw = ! empty($pickup_rules['min_date'])
                ? $pickup_rules['min_date']
                : '';

            if (function_exists('WC') && WC()->session) {
                $selected_pickup_date = WC()->session->get('esfw_selected_pickup_date', '');

                if (! empty($selected_pickup_date)) {
                    $selected_object = DateTime::createFromFormat(
                        '!Y-m-d',
                        $selected_pickup_date,
                        self::get_timezone()
                    );

                    if ($selected_object && ESFW_Date_Time_Scheduling::is_pickup_date_allowed($selected_object->getTimestamp())) {
                        $pickup_date_raw = $selected_pickup_date;
                    }
                }
            }
        }

        // Make sure the calendar always gets a valid minimum date.
        if ($pickup_enabled && empty($pickup_date_raw)) {
            $pickup_date_raw = $this->get_default_pickup_date_ymd();
        }

        // Show Pickup when the admin setting and pickup rules are enabled.
        $show_pickup_block = $pickup_enabled && ! empty($pickup_rules['enabled']);

        $selected_type = $delivery_enabled ? 'delivery' : '';

        if (
            $pickup_enabled &&
            function_exists('WC') &&
            WC()->session &&
            'pickup' === WC()->session->get('esfw_delivery_type')
        ) {
            $selected_type = 'pickup';
        }

        // Save the default pickup date for checkout and Order Summary.
        if ($pickup_enabled && function_exists('WC') && WC()->session && 'pickup' === $selected_type) {
            $selected_pickup_date = WC()->session->get('esfw_selected_pickup_date', '');

            if (empty($selected_pickup_date)) {
                $default_ymd = $this->get_default_pickup_date_ymd();

                if (! empty($default_ymd)) {
                    WC()->session->set('esfw_selected_pickup_date', $default_ymd);
                }
            }
        }
?>

        <div
            id="esfw-checkout-delivery-datetime-template"
            class="esfw-checkout-datetime esfw-checkout-datetime-template"
            data-pickup-enabled="<?php echo $pickup_enabled ? 'yes' : 'no'; ?>"
            data-delivery-enabled="<?php echo $delivery_enabled ? 'yes' : 'no'; ?>"
            data-selected-type="<?php echo esc_attr($selected_type); ?>"
            style="display:none;">

            <?php if (! empty($date)) : ?>
                <div
                    class="esfw-checkout-delivery-date esfw-type-block esfw-type-delivery"
                    style="<?php echo 'pickup' === $selected_type ? 'display:none;' : ''; ?>">

                    <div class="esfw-delivery-date">
                        <strong>
                            <?php esc_html_e('Delivery Date:', 'elevatestore-for-woocommerce'); ?>
                        </strong>
                        <span id="esfw-final-delivery-date">
                            <?php echo esc_html($date); ?>
                        </span>
                    </div>

                    <?php $this->render_change_delivery_date_control($date); ?>

                    <?php if (! empty($delivery_time)) : ?>
                        <div class="esfw-checkout-delivery-time">
                            <strong>
                                <?php esc_html_e('Delivery Time:', 'elevatestore-for-woocommerce'); ?>
                            </strong>
                            <span><?php echo esc_html($delivery_time); ?></span>
                        </div>
                    <?php endif; ?>

                    <?php $this->render_quick_delivery_options(); ?>
                </div>
            <?php endif; ?>

            <?php if ($show_pickup_block) : ?>
                <div
                    class="esfw-checkout-delivery-date esfw-type-block esfw-type-pickup"
                    style="<?php echo 'pickup' === $selected_type ? '' : 'display:none;'; ?>">

                    <div class="esfw-pickup-date">
                        <strong>
                            <?php esc_html_e('Pickup Date:', 'elevatestore-for-woocommerce'); ?>
                        </strong>
                        <span id="esfw-final-pickup-date">
                            <?php echo esc_html($pickup_date); ?>
                        </span>
                    </div>

                    <?php $this->render_change_pickup_date_control($pickup_date_raw, $pickup_rules); ?>

                    <?php if (! empty($pickup_time)) : ?>
                        <div class="esfw-checkout-delivery-time esfw-checkout-pickup-time">
                            <strong>
                                <?php esc_html_e('Pickup Time:', 'elevatestore-for-woocommerce'); ?>
                            </strong>
                            <span id="esfw-final-pickup-time">
                                <?php echo esc_html($pickup_time); ?>
                            </span>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        </div>

    <?php
    }


    // Show the delivery date change link and calendar.
    private function render_change_delivery_date_control(
        $current_date,
        $order = null
    ) {

        if (! class_exists('ESFW_Date_Time_Scheduling')) {
            return;
        }

        $rules =
            ESFW_Date_Time_Scheduling::get_allowed_date_rules();

        if (! $rules['enabled']) {
            return;
        }

        $nonce =
            wp_create_nonce(
                'esfw_delivery_date_nonce'
            );


        // Get raw date for the calendar.
        if ($order instanceof WC_Order) {

            $current_date_raw =
                $order->get_meta(
                    '_esfw_delivery_date_ymd'
                );

            if (empty($current_date_raw)) {

                $order_display_date =
                    $order->get_meta(
                        '_esfw_delivery_date'
                    );

                $order_timestamp =
                    $order_display_date
                    ? strtotime($order_display_date)
                    : false;

                $current_date_raw =
                    $order_timestamp
                    ? date_i18n(
                        'Y-m-d',
                        $order_timestamp
                    )
                    : $this->get_delivery_date(
                        'Y-m-d'
                    );
            }
        } else {

            $current_date_raw =
                $this->get_final_delivery_date(
                    'Y-m-d'
                );
        }


        $calculated_date_raw =
            $this->get_delivery_date(
                'Y-m-d'
            );

        // Build Quick Delivery prices from the calculated date.
        $quick_delivery_prices = array();
        $quick_delivery_options = get_option('esfw_quick_delivery_options', array());

        if (
            'yes' === get_option('esfw_quick_delivery', 'no') &&
            is_array($quick_delivery_options) &&
            ! empty($calculated_date_raw)
        ) {
            $calculated_date_object = DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $calculated_date_raw,
                self::get_timezone()
            );

            if ($calculated_date_object) {
                foreach ($quick_delivery_options as $quick_option) {
                    if (! is_array($quick_option)) {
                        continue;
                    }
                    $quick_day = isset($quick_option['days'])
                        ? absint($quick_option['days'])
                        : 0;

                    $quick_charge = isset($quick_option['charge'])
                        ? wc_format_decimal($quick_option['charge'])
                        : '';

                    if ($quick_day < 1 || '' === $quick_charge) {
                        continue;
                    }

                    $rules = ESFW_Date_Time_Scheduling::get_allowed_date_rules();

                    $previous_days = isset($rules['previous_delivery_days'])
                        ? absint($rules['previous_delivery_days'])
                        : 0;

                    if ($previous_days < 1) {
                        continue;
                    }

                    $first_previous_date = $calculated_date_object->modify(
                        '-' . $previous_days . ' days'
                    );

                    $quick_date = $first_previous_date->modify(
                        '+' . ($quick_day - 1) . ' days'
                    )->format('Y-m-d');

                    $quick_delivery_prices[$quick_date] = $quick_charge;
                }
            }
        }

    ?>


        <div class="esfw-change-delivery-date-wrap">

            <button
                type="button"
                class="esfw-change-delivery-date-link">

                <svg
                    class="esfw-cal-icon"
                    width="14"
                    height="14"
                    viewBox="0 0 24 24"
                    fill="none"
                    xmlns="http://www.w3.org/2000/svg"
                    aria-hidden="true">

                    <rect
                        x="3.5"
                        y="5"
                        width="17"
                        height="16"
                        rx="2"
                        stroke="currentColor"
                        stroke-width="1.6" />

                    <path
                        d="M3.5 9.5H20.5"
                        stroke="currentColor"
                        stroke-width="1.6" />

                    <path
                        d="M8 3V6.5"
                        stroke="currentColor"
                        stroke-width="1.6"
                        stroke-linecap="round" />

                    <path
                        d="M16 3V6.5"
                        stroke="currentColor"
                        stroke-width="1.6"
                        stroke-linecap="round" />

                </svg>

                <?php
                esc_html_e(
                    'Change delivery date',
                    'elevatestore-for-woocommerce'
                );
                ?>

            </button>


            <div
                class="esfw-delivery-date-calendar-modal"
                style="display:none;"
                data-nonce="<?php echo esc_attr($nonce); ?>"
                data-min-date="<?php echo esc_attr($rules['min_date']); ?>"
                data-max-date="<?php echo esc_attr($rules['max_date']); ?>"
                data-disabled-weekdays="<?php echo esc_attr(implode(',', $rules['disabled_weekdays'])); ?>"
                data-current-date="<?php echo esc_attr($current_date_raw); ?>"
                data-calculated-date="<?php echo esc_attr($calculated_date_raw); ?>"
                data-quick-delivery-prices="<?php echo esc_attr(wp_json_encode($quick_delivery_prices)); ?>"
                <?php if ($order instanceof WC_Order) : ?>
                data-order-id="<?php echo esc_attr($order->get_id()); ?>"
                <?php endif; ?>>

                <div class="esfw-delivery-date-calendar-inner">

                    <div class="esfw-delivery-date-calendar-header">

                        <button
                            type="button"
                            class="esfw-cal-nav esfw-cal-prev"
                            aria-label="<?php esc_attr_e('Previous month', 'elevatestore-for-woocommerce'); ?>">

                            <svg
                                width="16"
                                height="16"
                                viewBox="0 0 24 24"
                                fill="none">

                                <path
                                    d="M15 6L9 12L15 18"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round" />

                            </svg>

                        </button>


                        <span class="esfw-cal-month-label"></span>


                        <button
                            type="button"
                            class="esfw-cal-nav esfw-cal-next"
                            aria-label="<?php esc_attr_e('Next month', 'elevatestore-for-woocommerce'); ?>">

                            <svg
                                width="16"
                                height="16"
                                viewBox="0 0 24 24"
                                fill="none">

                                <path
                                    d="M9 6L15 12L9 18"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round" />

                            </svg>

                        </button>

                    </div>


                    <div class="esfw-cal-weekdays">

                        <?php
                        foreach (
                            array(
                                'Su',
                                'Mo',
                                'Tu',
                                'We',
                                'Th',
                                'Fr',
                                'Sa'
                            ) as $esfw_wd
                        ) :
                        ?>

                            <span>
                                <?php
                                echo esc_html($esfw_wd);
                                ?>
                            </span>

                        <?php endforeach; ?>

                    </div>


                    <div
                        class="esfw-delivery-date-calendar-grid">
                    </div>


                    <p
                        class="esfw-delivery-date-error"
                        style="display:none;">
                    </p>


                    <div
                        class="esfw-delivery-date-calendar-actions">

                        <button
                            type="button"
                            class="esfw-cal-cancel-btn">

                            <?php
                            esc_html_e(
                                'Cancel',
                                'elevatestore-for-woocommerce'
                            );
                            ?>

                        </button>


                        <button
                            type="button"
                            class="esfw-cal-apply-btn"
                            disabled>

                            <?php
                            esc_html_e(
                                'Apply date',
                                'elevatestore-for-woocommerce'
                            );
                            ?>

                        </button>

                    </div>

                </div>

            </div>

        </div>

    <?php
    }


    private function render_change_pickup_date_control($current_date, $rules)
    {
        if (empty($rules) || empty($rules['enabled'])) {
            return;
        }

        $nonce = wp_create_nonce('esfw_pickup_date_nonce');

    ?>

        <div class="esfw-change-delivery-date-wrap esfw-change-pickup-date-wrap">

            <button
                type="button"
                class="esfw-change-delivery-date-link esfw-change-pickup-date-link">

                <svg
                    class="esfw-cal-icon"
                    width="14"
                    height="14"
                    viewBox="0 0 24 24"
                    fill="none"
                    xmlns="http://www.w3.org/2000/svg"
                    aria-hidden="true">
                    <rect x="3.5" y="5" width="17" height="16" rx="2" stroke="currentColor" stroke-width="1.6" />
                    <path d="M3.5 9.5H20.5" stroke="currentColor" stroke-width="1.6" />
                    <path d="M8 3V6.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
                    <path d="M16 3V6.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
                </svg>

                <?php esc_html_e('Change pickup date', 'elevatestore-for-woocommerce'); ?>

            </button>

            <div
                class="esfw-delivery-date-calendar-modal esfw-pickup-date-calendar-modal"
                style="display:none;"
                data-fulfillment-type="pickup"
                data-type="pickup"
                data-nonce="<?php echo esc_attr($nonce); ?>"
                data-min-date="<?php echo esc_attr($rules['min_date']); ?>"
                data-max-date="<?php echo esc_attr($rules['max_date']); ?>"
                data-disabled-weekdays="<?php echo esc_attr(implode(',', $rules['disabled_weekdays'])); ?>"
                data-current-date="<?php echo esc_attr($current_date); ?>">

                <div class="esfw-delivery-date-calendar-inner">
                    <div class="esfw-delivery-date-calendar-header">
                        <button type="button" class="esfw-cal-nav esfw-pickup-cal-prev" aria-label="<?php esc_attr_e('Previous month', 'elevatestore-for-woocommerce'); ?>">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                <path d="M15 6L9 12L15 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </button>
                        <span class="esfw-cal-month-label esfw-pickup-cal-month-label"></span>
                        <button type="button" class="esfw-cal-nav esfw-pickup-cal-next" aria-label="<?php esc_attr_e('Next month', 'elevatestore-for-woocommerce'); ?>">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                <path d="M9 6L15 12L9 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </button>
                    </div>

                    <div class="esfw-cal-weekdays">
                        <?php foreach (array('Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa') as $esfw_wd) : ?>
                            <span><?php echo esc_html($esfw_wd); ?></span>
                        <?php endforeach; ?>
                    </div>

                    <div class="esfw-delivery-date-calendar-grid esfw-pickup-date-calendar-grid"></div>
                    <p class="esfw-delivery-date-error esfw-pickup-date-error" style="display:none;"></p>

                    <div class="esfw-delivery-date-calendar-actions">
                        <button type="button" class="esfw-cal-cancel-btn esfw-pickup-cal-cancel"><?php esc_html_e('Cancel', 'elevatestore-for-woocommerce'); ?></button>
                        <button type="button" class="esfw-cal-apply-btn esfw-pickup-cal-apply" disabled><?php esc_html_e('Apply', 'elevatestore-for-woocommerce'); ?></button>
                    </div>
                </div>

            </div>
        </div>

    <?php
    }

    public function render_frontend_scripts()
    {
        if (! is_checkout() || is_order_received_page()) {
            return;
        }

        if ('yes' !== get_option('esfw_delivery_location_checkout', 'no')) {
            return;
        }

    ?>
        <script>
            
        </script>
    <?php
    }

    // Show the common Delivery Date and Time.
    private function render_delivery_datetime($order = null)
    {

        $data =
            $this->get_delivery_datetime_data(
                $order
            );


        if (
            empty($data['date']) &&
            empty($data['time']) &&
            empty($data['message'])
        ) {
            return;
        }


        echo '<div class="esfw-delivery-datetime">';


        $is_pickup = ! empty($data['type']) && 'pickup' === $data['type'];

        // Date.
        if (! empty($data['date'])) {

            echo '<div class="esfw-delivery-date">';

            echo '<strong>';

            $label = $is_pickup
                ? __('Pickup Date:', 'elevatestore-for-woocommerce')
                : __('Delivery Date:', 'elevatestore-for-woocommerce');

            echo esc_html($label);

            echo '</strong> ';

            echo esc_html(
                $data['date']
            );

            echo '</div>';
        }


        // Time.
        if (! empty($data['time'])) {

            echo '<div class="esfw-delivery-time">';

            echo '<strong>';

            $label = $is_pickup
                ? __('Pickup Time:', 'elevatestore-for-woocommerce')
                : __('Delivery Time:', 'elevatestore-for-woocommerce');

            echo esc_html($label);

            echo '</strong> ';

            echo esc_html(
                $data['time']
            );

            echo '</div>';
        }


        echo '</div>';
    }

    private function get_delivery_datetime_data($order = null, $forced_type = null)
    {
        $data = array(
            'message' => '',
            'date'    => '',
            'start'   => '',
            'end'     => '',
            'time'    => '',
            'type'    => 'delivery',
        );

        if (null !== $forced_type && in_array($forced_type, array('delivery', 'pickup'), true)) {
            $data['type'] = $forced_type;
        } elseif ($order instanceof WC_Order) {
            $order_type = $order->get_meta('_esfw_delivery_type');
            $data['type'] = ('pickup' === $order_type) ? 'pickup' : 'delivery';
            $data['date'] = $order->get_meta('_esfw_delivery_date');
            $data['start'] = $order->get_meta('_esfw_delivery_start_time');
            $data['end']   = $order->get_meta('_esfw_delivery_end_time');
        } elseif (function_exists('WC') && WC()->session) {
            $session_type = WC()->session->get('esfw_delivery_type');

            if ('pickup' === $session_type && 'yes' === get_option('esfw_pickup_enabled', 'no')) {
                $data['type'] = 'pickup';
            }
        }

        if ('pickup' === $data['type']) {

            $pickup_date_ymd = '';

            // Use the date selected by the customer first.
            if (empty($data['date']) && function_exists('WC') && WC()->session) {
                $selected_pickup_date = WC()->session->get('esfw_selected_pickup_date', '');

                if (! empty($selected_pickup_date)) {
                    $selected_object = DateTime::createFromFormat(
                        '!Y-m-d',
                        $selected_pickup_date,
                        self::get_timezone()
                    );

                    $is_allowed = $selected_object && class_exists('ESFW_Date_Time_Scheduling')
                        ? ESFW_Date_Time_Scheduling::is_pickup_date_allowed($selected_object->getTimestamp())
                        : (bool) $selected_object;

                    if ($selected_object && $is_allowed) {
                        $pickup_date_ymd = $selected_pickup_date;
                    }
                }
            }

            // If no date was selected, use the calculated pickup date.
            if (empty($pickup_date_ymd) && empty($data['date'])) {
                $pickup_date_ymd = $this->get_default_pickup_date_ymd();
            }

            if (empty($data['date']) && ! empty($pickup_date_ymd)) {
                $pickup_object = DateTime::createFromFormat(
                    '!Y-m-d',
                    $pickup_date_ymd,
                    self::get_timezone()
                );

                $data['date'] = $pickup_object
                    ? date_i18n(
                        get_option('date_format', 'F j, Y'),
                        strtotime($pickup_date_ymd . ' 12:00:00')
                    )
                    : $pickup_date_ymd;
            }

            $time_enabled = get_option('esfw_pickup_custom_time', 'no');
            $start_option = 'esfw_pickup_custom_start_time';
            $end_option   = 'esfw_pickup_custom_end_time';
        } else {
            if (empty($data['date'])) {
                $data['date'] = $this->get_final_delivery_date();
            }

            $time_enabled = get_option('esfw_custom_delivery_time', 'no');
            $start_option = 'esfw_delivery_custom_start_time';
            $end_option   = 'esfw_delivery_custom_end_time';
        }

        if (
            empty($data['start']) &&
            empty($data['end']) &&
            'yes' === $time_enabled
        ) {
            $data['start'] = get_option($start_option, '');
            $data['end']   = get_option($end_option, '');
        }

        if (! empty($data['start']) && ! empty($data['end'])) {
            $data['time'] =
                $this->format_delivery_time($data['start']) .
                ' - ' .
                $this->format_delivery_time($data['end']);
        }

        return $data;
    }


    // Calculate the default pickup date using the pickup settings.
    private function get_default_pickup_date_ymd()
    {
        if (class_exists('ESFW_Date_Time_Scheduling')) {
            $rules = ESFW_Date_Time_Scheduling::get_pickup_date_rules();

            if (! empty($rules['min_date'])) {
                return $rules['min_date'];
            }
        }

        $pickup_days_option = get_option('esfw_pickup_days', 1);

        // An empty saved value (blank settings field) defaults to 1 day,
        // never 0.
        $pickup_days = ('' === $pickup_days_option || null === $pickup_days_option)
            ? 1
            : absint($pickup_days_option);

        $disabled_weekdays = get_option('esfw_pickup_disabled_weekdays', array());

        if (! is_array($disabled_weekdays)) {
            $disabled_weekdays = array();
        }

        $disabled_weekdays = array_map('strval', $disabled_weekdays);

        $timestamp = time();

        // Skip a disabled starting day.
        $guard = 0;

        while (in_array((string) date_i18n('w', $timestamp), $disabled_weekdays, true) && $guard < 14) {
            $timestamp = strtotime('+1 day', $timestamp);
            $guard++;
        }

        $count = 0;
        $guard = 0;

        while ($count < $pickup_days && $guard < 60) {
            $timestamp = strtotime('+1 day', $timestamp);
            $guard++;

            if (in_array((string) date_i18n('w', $timestamp), $disabled_weekdays, true)) {
                continue;
            }

            $count++;
        }

        return date_i18n('Y-m-d', $timestamp);
    }


    // Format the delivery time.
    private function format_delivery_time($time)
    {

        if (empty($time)) {
            return '';
        }

        $parsed = DateTime::createFromFormat('H:i', $time);

        if (false === $parsed) {
            $parsed = DateTime::createFromFormat('g:i A', $time);
        }

        if (false === $parsed) {
            return $time;
        }

        return $parsed->format('g:i A');
    }


    // Calculate the normal Delivery Date.
    private function get_delivery_date($format = null)
    {
        if (class_exists('ESFW_Date_Time_Scheduling')) {
            $rules = ESFW_Date_Time_Scheduling::get_allowed_date_rules();

            if (! empty($rules['calculated_date'])) {
                $timestamp = strtotime(
                    $rules['calculated_date'] . ' 12:00:00'
                );

                $date_format = $format
                    ? $format
                    : get_option('date_format', 'F j, Y');

                return date_i18n($date_format, $timestamp);
            }
        }

        $processing_days = absint(get_option('esfw_processing_days', 0));
        $shipping_days = absint(get_option('esfw_shipping_days', 0));
        $total_days = $processing_days + $shipping_days;

        $timestamp = time();

        if ($total_days > 0) {
            $timestamp = strtotime(
                '+' . $total_days . ' days',
                $timestamp
            );
        }

        $date_format = $format
            ? $format
            : get_option('date_format', 'F j, Y');

        return date_i18n($date_format, $timestamp);
    }

    // Get the final date for checkout and display.
    private function get_final_delivery_date($format = null)
    {

        $calculated_date =
            $this->get_delivery_date(
                $format
            );


        // Use Quick Delivery only when it is active.
        if (
            function_exists('WC') &&
            WC()->session &&
            'yes' === WC()->session->get(
                'esfw_quick_delivery_choice',
                'no'
            ) &&
            class_exists('ESFW_Date_Time_Scheduling')
        ) {

            $quick_timestamp =
                ESFW_Date_Time_Scheduling::get_quick_delivery_date_timestamp();


            if (false !== $quick_timestamp) {

                $date_format =
                    $format
                    ? $format
                    : get_option(
                        'date_format',
                        'F j, Y'
                    );


                return date_i18n(
                    $date_format,
                    $quick_timestamp
                );
            }
        }


        // Use normal calculated date when date change is disabled.
        if (
            'yes' !== get_option(
                'esfw_allow_delivery_date_change',
                'no'
            )
        ) {
            return $calculated_date;
        }


        if (
            ! function_exists('WC') ||
            ! WC()->session
        ) {
            return $calculated_date;
        }


        // Get customer selected date.
        $selected_date =
            WC()->session->get(
                'esfw_selected_delivery_date',
                ''
            );


        if (empty($selected_date)) {
            return $calculated_date;
        }


        $timestamp =
            strtotime($selected_date);


        if (
            false === $timestamp ||
            ! class_exists(
                'ESFW_Date_Time_Scheduling'
            )
        ) {
            return $calculated_date;
        }


        $rules =
            ESFW_Date_Time_Scheduling::get_allowed_date_rules();


        $date_str =
            date_i18n(
                'Y-m-d',
                $timestamp
            );


        $weekday =
            date_i18n(
                'w',
                $timestamp
            );


        $is_valid =
            $date_str >= $rules['min_date'] &&
            $date_str <= $rules['max_date'] &&
            ! in_array(
                (string) $weekday,
                $rules['disabled_weekdays'],
                true
            );


        if (! $is_valid) {
            return $calculated_date;
        }


        $date_format =
            $format
            ? $format
            : get_option(
                'date_format',
                'F j, Y'
            );


        return date_i18n(
            $date_format,
            $timestamp
        );
    }


    // Add Delivery Date and Time to My Account orders.
    public function add_my_account_delivery_columns($columns)
    {

        if (
            'yes' !== get_option(
                'esfw_delivery_location_my_account',
                'yes'
            )
        ) {
            return $columns;
        }


        $new_columns = array();


        foreach ($columns as $key => $label) {

            $new_columns[$key] = $label;


            if ('order-date' === $key) {

                $new_columns['esfw_delivery_date'] = __(
                    'Delivery Date',
                    'elevatestore-for-woocommerce'
                );


                $new_columns['esfw_delivery_time'] = __(
                    'Delivery Time',
                    'elevatestore-for-woocommerce'
                );
            }
        }


        return $new_columns;
    }


    // Show the delivery time in My Account.
    public function render_my_account_delivery_time($order)
    {

        $data =
            $this->get_delivery_datetime_data(
                $order
            );


        if (! empty($data['time'])) {

            echo esc_html(
                $data['time']
            );
        } else {

            echo '&mdash;';
        }
    }


    // Show the delivery date and change option in My Account.
    public function render_my_account_delivery_date($order)
    {
        $delivery_date = $order->get_meta('_esfw_delivery_date');

        if (empty($delivery_date)) {
            echo '&mdash;';
            return;
        }

        $type = $order->get_meta('_esfw_delivery_type');

        $label = ('pickup' === $type)
            ? __('Pickup', 'elevatestore-for-woocommerce')
            : __('Delivery', 'elevatestore-for-woocommerce');

        echo '<div>';
        echo esc_html($label . ': ' . $delivery_date);
        echo '</div>';
    }


    // Show the Delivery Date on order details.
    public function render_item_delivery_date(
        $item_id,
        $item,
        $order
    ) {

        if (
            'yes' !== get_option(
                'esfw_delivery_location_order_details',
                'no'
            )
        ) {
            return;
        }


        if (! $order instanceof WC_Order) {
            return;
        }


        $delivery_date =
            $order->get_meta(
                '_esfw_delivery_date'
            );


        if (empty($delivery_date)) {
            return;
        }


        echo '<p class="esfw-item-delivery-date"><strong>';

        esc_html_e(
            'Delivery Date:',
            'elevatestore-for-woocommerce'
        );

        echo '</strong> ' .
            esc_html(
                $delivery_date
            ) .
            '</p>';
    }


    // Add the Delivery column to admin order items.
    public function admin_order_item_header()
    {

        if (
            'yes' !== get_option(
                'esfw_delivery_location_admin',
                'no'
            )
        ) {
            return;
        }

    ?>

        <th class="esfw-delivery-date-time">

            <?php
            esc_html_e(
                'Delivery',
                'elevatestore-for-woocommerce'
            );
            ?>

        </th>

    <?php
    }


    // Show Delivery Date and Time in admin order items.
    public function admin_order_item_value(
        $product,
        $item,
        $item_id
    ) {

        if (
            'yes' !== get_option(
                'esfw_delivery_location_admin',
                'no'
            )
        ) {
            return;
        }


        $order =
            $item->get_order();


        if (! $order instanceof WC_Order) {

            echo '<td>&mdash;</td>';

            return;
        }


        $delivery_date =
            $order->get_meta(
                '_esfw_delivery_date'
            );


        $data =
            $this->get_delivery_datetime_data(
                $order
            );

        $delivery_time = $data['time'];

    ?>

        <td class="esfw-delivery-date-time">

            <?php if (! empty($delivery_date)) : ?>

                <div>

                    <strong>

                        <?php
                        esc_html_e(
                            'Date:',
                            'elevatestore-for-woocommerce'
                        );
                        ?>

                    </strong>

                    <?php
                    echo esc_html(
                        $delivery_date
                    );
                    ?>

                </div>

            <?php endif; ?>


            <?php if (! empty($delivery_time)) : ?>

                <div>

                    <strong>

                        <?php
                        esc_html_e(
                            'Time:',
                            'elevatestore-for-woocommerce'
                        );
                        ?>

                    </strong>

                    <?php
                    echo esc_html(
                        $delivery_time
                    );
                    ?>

                </div>

            <?php endif; ?>


            <?php if (
                empty($delivery_date) &&
                empty($delivery_time)
            ) : ?>

                &mdash;

            <?php endif; ?>

        </td>

    <?php
    }


    // Add Delivery Date and Time to admin orders.
    public function add_admin_order_columns($columns)
    {

        if (
            'yes' !== get_option(
                'esfw_delivery_location_admin',
                'no'
            )
        ) {
            return $columns;
        }


        $new_columns = array();


        foreach ($columns as $key => $label) {

            $new_columns[$key] = $label;


            if (
                'order_date' === $key ||
                'date' === $key
            ) {

                $new_columns['esfw_delivery_date'] = __(
                    'Delivery Date',
                    'elevatestore-for-woocommerce'
                );


                $new_columns['esfw_delivery_time'] = __(
                    'Delivery Time',
                    'elevatestore-for-woocommerce'
                );
            }
        }


        return $new_columns;
    }


    // Show Delivery Date and Time in legacy orders.
    public function render_admin_order_columns(
        $column,
        $post_id
    ) {

        $order =
            wc_get_order(
                $post_id
            );


        $this->output_admin_order_column(
            $column,
            $order
        );
    }


    // Show Delivery Date and Time in HPOS orders.
    public function render_admin_order_columns_hpos(
        $column,
        $order
    ) {

        $this->output_admin_order_column(
            $column,
            $order
        );
    }


    // Render Delivery Date and Time in admin order columns.
    private function output_admin_order_column(
        $column,
        $order
    ) {

        if (
            'yes' !== get_option(
                'esfw_delivery_location_admin',
                'no'
            )
        ) {
            return;
        }


        if (! $order instanceof WC_Order) {
            return;
        }


        if (
            'esfw_delivery_date' === $column
        ) {

            $delivery_date =
                $order->get_meta(
                    '_esfw_delivery_date'
                );


            echo ! empty($delivery_date)
                ? esc_html($delivery_date)
                : '&mdash;';
        }


        if (
            'esfw_delivery_time' === $column
        ) {

            $data =
                $this->get_delivery_datetime_data(
                    $order
                );


            echo ! empty($data['time'])
                ? esc_html($data['time'])
                : '&mdash;';
        }
    }


    // Add Delivery Date and Time to customer emails.
    public function render_email_delivery_datetime(
        $order,
        $sent_to_admin,
        $plain_text,
        $email
    ) {

        if ($sent_to_admin) {
            return;
        }





        if (! $order instanceof WC_Order) {
            return;
        }


        $data =
            $this->get_delivery_datetime_data(
                $order
            );


        if (
            empty($data['date']) &&
            empty($data['time'])
        ) {
            return;
        }


        // Plain text email.
        if ($plain_text) {

            echo "\n";


            if (! empty($data['message'])) {

                echo esc_html(
                    $data['message']
                );

                echo "\n";
            }


            if (! empty($data['date'])) {

                echo 'Delivery Date: ' .
                    esc_html(
                        $data['date']
                    ) .
                    "\n";
            }


            if (! empty($data['time'])) {

                echo 'Delivery Time: ' .
                    esc_html(
                        $data['time']
                    ) .
                    "\n";
            }


            echo "\n";

            return;
        }

    ?>

        <h2>

            <?php
            esc_html_e(
                'Delivery Information',
                'elevatestore-for-woocommerce'
            );
            ?>

        </h2>


        <?php if (! empty($data['message'])) : ?>

            <p>

                <strong>

                    <?php
                    echo esc_html(
                        $data['message']
                    );
                    ?>

                </strong>

            </p>

        <?php endif; ?>


        <?php if (! empty($data['date'])) : ?>

            <p>

                <strong>

                    <?php
                    esc_html_e(
                        'Delivery Date:',
                        'elevatestore-for-woocommerce'
                    );
                    ?>

                </strong>

                <?php
                echo esc_html(
                    $data['date']
                );
                ?>

            </p>

        <?php endif; ?>


        <?php if (! empty($data['time'])) : ?>

            <p>

                <strong>

                    <?php
                    esc_html_e(
                        'Delivery Time:',
                        'elevatestore-for-woocommerce'
                    );
                    ?>

                </strong>

                <?php
                echo esc_html(
                    $data['time']
                );
                ?>

            </p>

        <?php endif; ?>

    <?php
    }


    // Add Delivery Date and Time to invoices and packing slips.
    public function render_invoice_delivery_datetime(
        $document_type,
        $order
    ) {

        if (
            'yes' !== get_option(
                'esfw_delivery_location_invoice',
                'no'
            )
        ) {
            return;
        }


        if (! $order instanceof WC_Order) {
            return;
        }


        $data =
            $this->get_delivery_datetime_data(
                $order
            );


        if (
            empty($data['date']) &&
            empty($data['time'])
        ) {
            return;
        }

    ?>

        <div class="esfw-invoice-delivery-datetime">

            <?php if (! empty($data['message'])) : ?>

                <p>

                    <strong>

                        <?php
                        echo esc_html(
                            $data['message']
                        );
                        ?>

                    </strong>

                </p>

            <?php endif; ?>


            <?php if (! empty($data['date'])) : ?>

                <p>

                    <strong>

                        <?php
                        esc_html_e(
                            'Delivery Date:',
                            'elevatestore-for-woocommerce'
                        );
                        ?>

                    </strong>

                    <?php
                    echo esc_html(
                        $data['date']
                    );
                    ?>

                </p>

            <?php endif; ?>


            <?php if (! empty($data['time'])) : ?>

                <p>

                    <strong>

                        <?php
                        esc_html_e(
                            'Delivery Time:',
                            'elevatestore-for-woocommerce'
                        );
                        ?>

                    </strong>

                    <?php
                    echo esc_html(
                        $data['time']
                    );
                    ?>

                </p>

            <?php endif; ?>

        </div>

    <?php
    }


    // Show the earlier-delivery fee on Checkout.
    private function render_quick_delivery_options()
    {
        if (
            'yes' !== get_option(
                'esfw_quick_delivery',
                'no'
            ) ||
            ! function_exists('WC') ||
            ! WC()->session ||
            ! class_exists('ESFW_Date_Time_Scheduling')
        ) {
            return;
        }

        $selected_date = WC()->session->get(
            'esfw_selected_delivery_date',
            ''
        );

        $option = ESFW_Date_Time_Scheduling::get_quick_delivery_option_for_date(
            $selected_date
        );

        $message = '';

        if ($option) {
            $message = sprintf(
                /* translators: %s = formatted delivery fee. */
                __('Earlier Delivery Fee: %s', 'elevatestore-for-woocommerce'),
                wc_price($option['charge'])
            );
        }
    ?>

        <div
            class="esfw-quick-delivery"
            data-nonce="<?php echo esc_attr(wp_create_nonce('esfw_quick_delivery_nonce')); ?>"
            data-calculated-date="<?php
                                    $rules = ESFW_Date_Time_Scheduling::get_allowed_date_rules();
                                    echo esc_attr($rules['calculated_date'] ?? '');
                                    ?>">

            <div
                class="esfw-quick-delivery-message"
                <?php echo '' === $message ? 'style="display:none;"' : ''; ?>>
                <?php echo wp_kses_post($message); ?>
            </div>

        </div>

<?php
    }
}
