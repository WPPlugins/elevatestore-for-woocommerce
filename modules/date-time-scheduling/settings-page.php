<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Delivery & Pickup Scheduling settings — Version 1.0.4.
 */
$esfw_delivery_pickup_scheduling = get_option(
    'esfw_delivery_pickup_scheduling',
    'no'
);

$esfw_delivery_date_enabled = get_option(
    'esfw_delivery_date_enabled',
    'yes'
);

$esfw_processing_days = get_option(
    'esfw_processing_days',
    1
);

$esfw_shipping_days = get_option(
    'esfw_shipping_days',
    1
);

$esfw_custom_delivery_time = get_option(
    'esfw_custom_delivery_time',
    'no'
);

$esfw_allow_delivery_date_change = get_option(
    'esfw_allow_delivery_date_change',
    'no'
);

$esfw_earlier_date_limit = get_option(
    'esfw_earlier_date_limit',
    2
);

$esfw_later_date_limit = get_option(
    'esfw_later_date_limit',
    5
);

$esfw_disabled_weekdays = get_option(
    'esfw_disabled_weekdays',
    array()
);
$esfw_quick_delivery = get_option('esfw_quick_delivery', 'no');
$esfw_quick_delivery_options = get_option(
    'esfw_quick_delivery_options',
    array()
);

if (! is_array($esfw_quick_delivery_options)) {
    $esfw_quick_delivery_options = array();
}

$esfw_wp_date_format = get_option('date_format', 'F j, Y');

$esfw_quick_delivery_date_options = array();
$esfw_quick_delivery_effective_limit = absint($esfw_earlier_date_limit);
$esfw_quick_delivery_calculated_date = '';

if (class_exists('ESFW_Date_Time_Scheduling')) {
    $esfw_quick_delivery_rules = ESFW_Date_Time_Scheduling::get_allowed_date_rules();
    $esfw_quick_delivery_calculated_date = isset($esfw_quick_delivery_rules['calculated_date'])
        ? $esfw_quick_delivery_rules['calculated_date']
        : '';
    $esfw_quick_delivery_effective_limit = isset($esfw_quick_delivery_rules['effective_earlier_limit'])
        ? absint($esfw_quick_delivery_rules['effective_earlier_limit'])
        : $esfw_quick_delivery_effective_limit;
}

if ('' !== $esfw_quick_delivery_calculated_date && $esfw_quick_delivery_effective_limit > 0) {

    $esfw_timezone_string = get_option('timezone_string');

    if ('' !== $esfw_timezone_string) {
        $esfw_timezone = new DateTimeZone($esfw_timezone_string);
    } else {
        $esfw_timezone = new DateTimeZone('UTC');
    }

    $esfw_quick_delivery_date_object = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $esfw_quick_delivery_calculated_date,
        $esfw_timezone
    );

    if ($esfw_quick_delivery_date_object) {

        for (
            $esfw_qd_day = 1;
            $esfw_qd_day <= $esfw_quick_delivery_effective_limit;
            $esfw_qd_day++
        ) {

            if ($esfw_quick_delivery_date_object) {

                /*
                * Build Quick Delivery options from available dates only.
                * OFF weekdays are skipped and do not use a day number.
               */
                $esfw_qd_day = 0;
                $esfw_qd_cursor = $esfw_quick_delivery_date_object;

                $esfw_qd_today = new DateTimeImmutable(
                    'today',
                    $esfw_timezone
                );

                while (
                    $esfw_qd_day < $esfw_quick_delivery_effective_limit
                ) {

                    $esfw_qd_cursor = $esfw_qd_cursor->modify('-1 day');

                    if ($esfw_qd_cursor < $esfw_qd_today) {
                        break;
                    }

                    $esfw_qd_weekday = $esfw_qd_cursor->format('w');

                    if (
                        in_array(
                            (string) $esfw_qd_weekday,
                            (array) $esfw_disabled_weekdays,
                            true
                        )
                    ) {
                        continue;
                    }

                    $esfw_qd_day++;

                    $esfw_qd_date = $esfw_qd_cursor->format('Y-m-d');

                    $esfw_quick_delivery_date_options[$esfw_qd_day] = array(
                        'date' => $esfw_qd_date,

                        'label' => date_i18n(
                            $esfw_wp_date_format,
                            $esfw_qd_cursor->getTimestamp()
                        ),

                        'disabled' => false,
                    );
                }
            }
        }
    }
}

$esfw_delivery_location_product = get_option(
    'esfw_delivery_location_product',
    'yes'
);

$esfw_delivery_location_cart = get_option(
    'esfw_delivery_location_cart',
    'yes'
);

$esfw_delivery_location_checkout = get_option(
    'esfw_delivery_location_checkout',
    'yes'
);

$esfw_delivery_location_my_account = get_option(
    'esfw_delivery_location_my_account',
    'yes'
);

$esfw_delivery_location_order_details = get_option(
    'esfw_delivery_location_order_details',
    'yes'
);
$esfw_delivery_location_product = get_option(
    'esfw_delivery_location_product',
    'yes'
);

$esfw_delivery_location_cart = get_option(
    'esfw_delivery_location_cart',
    'yes'
);

$esfw_delivery_location_checkout = get_option(
    'esfw_delivery_location_checkout',
    'yes'
);
$esfw_delivery_location_my_account = get_option(
    'esfw_delivery_location_my_account',
    'yes'
);
$esfw_delivery_location_order_details = get_option(
    'esfw_delivery_location_order_details',
    'yes'
);



$esfw_delivery_location_admin = get_option(
    'esfw_delivery_location_admin',
    'no'
);

$esfw_delivery_location_invoice = get_option(
    'esfw_delivery_location_invoice',
    'no'
);

/* Pickup settings. */
$esfw_pickup_enabled = get_option(
    'esfw_pickup_enabled',
    'no'
);

$esfw_pickup_disabled_weekdays = get_option(
    'esfw_pickup_disabled_weekdays',
    array()
);

$esfw_pickup_days = get_option(
    'esfw_pickup_days',
    1
);

$esfw_pickup_additional_days = get_option(
    'esfw_pickup_additional_days',
    0
);

$esfw_pickup_custom_time = get_option(
    'esfw_pickup_custom_time',
    'no'
);
?>

<!-- Feature header. -->
<div class="esfw-feature-header">

    <div class="esfw-feature-head">

        <div class="heading-two">
            <?php
            esc_html_e(
                'Delivery & Pickup Scheduling',
                'elevatestore-for-woocommerce'
            );
            ?>
        </div>

        <p>
            <?php
            esc_html_e(
                'Manage delivery and pickup dates and times.',
                'elevatestore-for-woocommerce'
            );
            ?>
        </p>

    </div>

    <div class="esfw-feature-right-toggle">

        <label class="esfw-switch">

            <input
                type="checkbox"
                name="esfw_delivery_pickup_scheduling"
                data-module="delivery_pickup_scheduling"
                class="esfw-delivery-pickup-scheduling-toggle"
                <?php checked($esfw_delivery_pickup_scheduling, 'yes'); ?>>

            <span class="esfw-slider"></span>

        </label>

    </div>

</div>

<div class="esfw-module-body">

    <!-- Settings tabs -->
    <div class="esfw-tabs">

        <button
            type="button"
            class="esfw-tab<?php echo isset($esfw_active_tab) && $esfw_active_tab === 'delivery-date-time' ? ' active' : ''; ?>"
            data-tab="delivery-date-time">

            <?php
            esc_html_e(
                'Delivery Date & Time',
                'elevatestore-for-woocommerce'
            );
            ?>

        </button>

        <button
            type="button"
            class="esfw-tab<?php echo isset($esfw_active_tab) && $esfw_active_tab === 'pickup-date-time' ? ' active' : ''; ?>"
            data-tab="pickup-date-time">

            <?php
            esc_html_e(
                'Pickup Date & Time',
                'elevatestore-for-woocommerce'
            );
            ?>

        </button>

        <button
            type="button"
            class="esfw-tab<?php echo isset($esfw_active_tab) && $esfw_active_tab === 'delivery-display-locations' ? ' active' : ''; ?>"
            data-tab="delivery-display-locations">

            <?php
            esc_html_e(
                'Display Settings',
                'elevatestore-for-woocommerce'
            );
            ?>

        </button>

    </div>

    <!-- Delivery Date & Time   -->

    <div
        class="esfw-settings-box esfw-tab-content<?php echo isset($esfw_active_tab) && $esfw_active_tab === 'delivery-date-time' ? ' active' : ''; ?>"
        id="delivery-date-time">

        <div class="esfw-display-card esfw-delivery-config">

            <div class="heading-three">

                <?php
                esc_html_e(
                    'Delivery Date',
                    'elevatestore-for-woocommerce'
                );
                ?>

            </div>

            <p>
                <?php
                esc_html_e(
                    'Configure delivery date requirements and estimated delivery settings.',
                    'elevatestore-for-woocommerce'
                );
                ?>

            </p>

            <div class="esfw-display-list">

                <!-- Enable Delivery Date -->

                <div class="esfw-display-item esfw-delivery-enable-disable">

                    <label for="esfw-delivery-date-enabled">
                        <?php esc_html_e('Enable Delivery Date', 'elevatestore-for-woocommerce'); ?>
                    </label>

                    <label class="esfw-switch">
                        <input
                            type="checkbox"
                            id="esfw-delivery-date-enabled"
                            name="esfw_delivery_date_enabled"
                            value="yes"
                            <?php checked($esfw_delivery_date_enabled, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>

                </div>
            </div>

            <div class="esfw-display-list">

                <!-- Date Format -->

                <div class="esfw-display-item esfw-date-format-item">

                    <label for="esfw-date-format-preview">

                        <?php
                        esc_html_e(
                            'Date Format',
                            'elevatestore-for-woocommerce'
                        );
                        ?>

                        <span
                            class="tooltip"
                            data-tooltip="<?php echo esc_attr__(
                                                'The frontend will use the date format configured in WordPress General Settings.',
                                                'elevatestore-for-woocommerce'
                                            ); ?>"
                            data-tooltip-pos="right"
                            data-tooltip-length="medium">

                            <span class="dashicons dashicons-editor-help help-icon"></span>

                        </span>

                    </label>

                    <div class="esfw-date-format-field">

                        <a
                            class="esfw-date-format-link"
                            href="<?php echo esc_url(
                                        admin_url('options-general.php#date_format')
                                    ); ?>"
                            target="_blank"
                            rel="noopener noreferrer">

                            <?php
                            esc_html_e(
                                'Change Date Format',
                                'elevatestore-for-woocommerce'
                            );
                            ?>

                        </a>

                    </div>

                </div>

                <!-- Delivery Calculation Settings -->

                <div class="esfw-delivery-calculation-row">

                    <!-- Packaging Time -->

                    <div class="esfw-delivery-calculation-field">

                        <label for="esfw-processing-days">

                            <?php
                            esc_html_e(
                                'Packaging',
                                'elevatestore-for-woocommerce'
                            );
                            ?>

                            <span
                                class="tooltip"
                                data-tooltip="<?php echo esc_attr__(
                                                    'Number of working days required to process and package the order.',
                                                    'elevatestore-for-woocommerce'
                                                ); ?>"
                                data-tooltip-pos="right"
                                data-tooltip-length="medium">

                                <span class="dashicons dashicons-editor-help help-icon"></span>

                            </span>

                        </label>

                        <div class="esfw-days-input">

                            <input
                                type="number"
                                id="esfw-processing-days"
                                name="esfw_processing_days"
                                value="<?php echo esc_attr($esfw_processing_days); ?>"
                                min="0"
                                step="1"
                                placeholder="1">

                            <span>
                                <?php esc_html_e('Days', 'elevatestore-for-woocommerce'); ?>
                            </span>

                        </div>

                    </div>

                    <!-- Shipping Time -->

                    <div class="esfw-delivery-calculation-field">

                        <label for="esfw-shipping-days">

                            <?php
                            esc_html_e(
                                'Shipping Time',
                                'elevatestore-for-woocommerce'
                            );
                            ?>

                            <span
                                class="tooltip"
                                data-tooltip="<?php echo esc_attr__(
                                                    'Number of working days required to deliver the order after processing.',
                                                    'elevatestore-for-woocommerce'
                                                ); ?>"
                                data-tooltip-pos="right"
                                data-tooltip-length="medium">

                                <span class="dashicons dashicons-editor-help help-icon"></span>

                            </span>

                        </label>

                        <div class="esfw-days-input">

                            <input
                                type="number"
                                id="esfw-shipping-days"
                                name="esfw_shipping_days"
                                value="<?php echo esc_attr($esfw_shipping_days); ?>"
                                min="0"
                                step="1"
                                placeholder="3">

                            <span>
                                <?php esc_html_e('Days', 'elevatestore-for-woocommerce'); ?>
                            </span>

                        </div>

                    </div>

                </div>
                <!-- Disabled Weekdays -->



                <div class="esfw-disabled-weekdays-row">

                    <div class="esfw-delivery-calculation-field">

                        <label>

                            <?php
                            esc_html_e(
                                'Unavailable Days',
                                'elevatestore-for-woocommerce'
                            );
                            ?>

                            <span
                                class="tooltip"
                                data-tooltip="<?php echo esc_attr__(
                                                    'Select the weekdays when delivery is not available.',
                                                    'elevatestore-for-woocommerce'
                                                ); ?>"
                                data-tooltip-pos="right"
                                data-tooltip-length="medium">

                                <span class="dashicons dashicons-editor-help help-icon"></span>

                            </span>

                        </label>

                        <div class="esfw-weekday-checkboxes">

                            <?php
                            $esfw_weekday_labels = array(
                                '0' => __('Sunday', 'elevatestore-for-woocommerce'),
                                '1' => __('Monday', 'elevatestore-for-woocommerce'),
                                '2' => __('Tuesday', 'elevatestore-for-woocommerce'),
                                '3' => __('Wednesday', 'elevatestore-for-woocommerce'),
                                '4' => __('Thursday', 'elevatestore-for-woocommerce'),
                                '5' => __('Friday', 'elevatestore-for-woocommerce'),
                                '6' => __('Saturday', 'elevatestore-for-woocommerce'),
                            );

                            foreach ($esfw_weekday_labels as $esfw_day_value => $esfw_day_label) :
                            ?>

                                <label class="esfw-weekday-checkbox">

                                    <input
                                        type="checkbox"
                                        name="esfw_disabled_weekdays[]"
                                        class="esfw_disbled_weekeday"
                                        id="esfw-disabled-weekday-<?php echo esc_attr($esfw_day_value); ?>"
                                        value="<?php echo esc_attr($esfw_day_value); ?>"
                                        <?php checked(
                                            in_array(
                                                (string) $esfw_day_value,
                                                (array) $esfw_disabled_weekdays,
                                                true
                                            )
                                        ); ?>>

                                    <?php echo esc_html($esfw_day_label); ?>

                                </label>

                            <?php endforeach; ?>

                        </div>

                    </div>

                </div>

                <div
                    class="esfw-delivery-working-days-note"
                    style="display:none;">

                    <p>
                        <strong>
                            <?php
                            esc_html_e(
                                'Note:',
                                'elevatestore-for-woocommerce'
                            );
                            ?>
                        </strong>

                        <span class="esfw-delivery-working-days-message"></span>
                    </p>

                </div>

            </div>

        </div>

        <!-- Change delivery date  -->

        <div class="esfw-display-card esfw-delivery-config esfw-date-change-card">

            <div class="heading-three">

                <?php
                esc_html_e(
                    'Change Delivery Date',
                    'elevatestore-for-woocommerce'
                );
                ?>

            </div>

            <p>
                <?php
                esc_html_e(
                    'Allow customers to change their calculated delivery date within a defined date range.',
                    'elevatestore-for-woocommerce'
                );
                ?>
            </p>

            <div class="esfw-display-list">

                <!-- Enable Date Change -->

                <div class="esfw-display-item">

                    <label for="esfw-allow-delivery-date-change">

                        <?php
                        esc_html_e(
                            'Allow Customer to Change Date',
                            'elevatestore-for-woocommerce'
                        );
                        ?>

                        <span
                            class="tooltip"
                            data-tooltip="<?php echo esc_attr__(
                                                'Allow customers to change their delivery date within the available date range',
                                                'elevatestore-for-woocommerce'
                                            ); ?>"
                            data-tooltip-pos="right"
                            data-tooltip-length="medium">

                            <span class="dashicons dashicons-editor-help help-icon"></span>

                        </span>

                    </label>

                    <label class="esfw-switch">

                        <input
                            type="checkbox"
                            id="esfw-allow-delivery-date-change"
                            name="esfw_allow_delivery_date_change"
                            value="yes"
                            <?php checked($esfw_allow_delivery_date_change, 'yes'); ?>>

                        <span class="esfw-slider"></span>

                    </label>

                </div>

                <!-- Date Change Limits -->

                <div class="esfw-delivery-calculation-row esfw-date-change-limits">

                    <!-- Earlier Date -->

                    <div class="esfw-delivery-calculation-field esfw-delivery-date-limit">

                        <label for="esfw-earlier-date-limit">

                            <?php
                            esc_html_e(
                                'Previous Delivery Days',
                                'elevatestore-for-woocommerce'
                            );
                            ?>

                            <span
                                class="tooltip"
                                data-tooltip="<?php echo esc_attr__(
                                                    'Maximum number of days before the calculated delivery date that the customer can select.',
                                                    'elevatestore-for-woocommerce'
                                                ); ?>"
                                data-tooltip-pos="right"
                                data-tooltip-length="medium">

                                <span class="dashicons dashicons-editor-help help-icon"></span>

                            </span>

                        </label>
                        <?php
                        $esfw_earlier_warning_key =
                            'esfw_earlier_date_limit_warning_' . get_current_user_id();

                        $esfw_earlier_warning =
                            get_transient($esfw_earlier_warning_key);

                        if ($esfw_earlier_warning) {
                            delete_transient($esfw_earlier_warning_key);
                        }
                        ?>

                        <p
                            id="esfw-earlier-date-warning"
                            class="description"
                            style="<?php echo $esfw_earlier_warning ? 'display:block; color:#b32d2e;' : 'display:none; color:#b32d2e;'; ?>">
                            <?php echo $esfw_earlier_warning ? esc_html($esfw_earlier_warning) : ''; ?>
                        </p>
                        <div class="esfw-days-input">

                            <input
                                type="number"
                                id="esfw-earlier-date-limit"
                                name="esfw_earlier_date_limit"
                                value="<?php echo esc_attr($esfw_earlier_date_limit); ?>"
                                min="0"
                                step="1"
                                placeholder="2">

                            <span>
                                <?php
                                esc_html_e(
                                    'Days',
                                    'elevatestore-for-woocommerce'
                                );
                                ?>
                            </span>

                        </div>

                    </div>

                    <!-- Later Date -->

                    <div class="esfw-delivery-calculation-field esfw-delivery-date-limit">

                        <label for="esfw-later-date-limit">

                            <?php
                            esc_html_e(
                                'Delivery Date Limit',
                                'elevatestore-for-woocommerce'
                            );
                            ?>

                            <span
                                class="tooltip"
                                data-tooltip="<?php echo esc_attr__(
                                                    'Maximum number of days after the calculated delivery date that the customer can select.',
                                                    'elevatestore-for-woocommerce'
                                                ); ?>"
                                data-tooltip-pos="left"
                                data-tooltip-length="medium">

                                <span class="dashicons dashicons-editor-help help-icon"></span>

                            </span>

                        </label>

                        <div class="esfw-days-input">

                            <input
                                type="number"
                                id="esfw-later-date-limit"
                                name="esfw_later_date_limit"
                                value="<?php echo esc_attr($esfw_later_date_limit); ?>"
                                min="0"
                                step="1"
                                placeholder="5">

                            <span>
                                <?php
                                esc_html_e(
                                    'Days',
                                    'elevatestore-for-woocommerce'
                                );
                                ?>
                            </span>

                        </div>

                    </div>

                </div>

            </div>

        </div>

        <!-- Quick Delivery -->


        <div class="esfw-display-card esfw-delivery-config">

            <div class="heading-three">
                <?php
                esc_html_e(
                    'Quick Delivery',
                    'elevatestore-for-woocommerce'
                );
                ?>
            </div>

            <p>
                <?php
                esc_html_e(
                    'Set an extra fee for delivery dates before the calculated delivery date.',
                    'elevatestore-for-woocommerce'
                );
                ?>
            </p>

            <div class="esfw-display-list">

                <div class="esfw-display-item">
                    <label>
                        <?php
                        esc_html_e(
                            'Enable Quick Delivery',
                            'elevatestore-for-woocommerce'
                        );
                        ?>
                    </label>

                    <label class="esfw-switch">
                        <input
                            type="checkbox"
                            id="esfw-quick-delivery"
                            name="esfw_quick_delivery"
                            value="yes"
                            <?php checked($esfw_quick_delivery, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>

                <div class="esfw-quick-delivery-options-wrap">

                    <div class="esfw-quick-delivery-title">

                        <span>
                            <?php
                            esc_html_e(
                                'Quick Delivery Options',
                                'elevatestore-for-woocommerce'
                            );
                            ?>
                        </span>

                        <span
                            class="tooltip"
                            data-tooltip="<?php echo esc_attr__(
                                                'Choose an earlier delivery date and enter its extra fee. Quick Delivery dates are based on the Previous Delivery Days setting. For example, if Previous Delivery Days is set to 5, the previous 5 available delivery days will be shown, excluding disabled weekdays.',
                                                'elevatestore-for-woocommerce'
                                            ); ?>"
                            data-tooltip-pos="right"
                            data-tooltip-length="medium">

                            <span class="dashicons dashicons-editor-help help-icon"></span>

                        </span>

                    </div>

                    <div
                        id="esfw-quick-delivery-options"
                        data-max-days="<?php echo esc_attr($esfw_quick_delivery_effective_limit); ?>"
                        data-calculated-date="<?php echo esc_attr($esfw_quick_delivery_calculated_date); ?>"
                        data-date-options="<?php echo esc_attr(wp_json_encode($esfw_quick_delivery_date_options)); ?>">

                        <?php foreach ($esfw_quick_delivery_options as $esfw_index => $esfw_option) : ?>

                            <?php
                            if (! is_array($esfw_option)) {
                                continue;
                            }

                            $esfw_days = isset($esfw_option['days'])
                                ? absint($esfw_option['days'])
                                : 0;

                            if (
                                $esfw_days < 1 ||
                                $esfw_days > $esfw_quick_delivery_effective_limit ||
                                ! isset($esfw_quick_delivery_date_options[$esfw_days])
                            ) {
                                continue;
                            }

                            $esfw_charge = isset($esfw_option['charge'])
                                ? $esfw_option['charge']
                                : '';
                            ?>

                            <div class="esfw-display-item esfw-quick-delivery-row">

                                <select
                                    name="esfw_quick_delivery_options[<?php echo esc_attr($esfw_index); ?>][days]"
                                    class="esfw-quick-delivery-days">

                                    <?php foreach ($esfw_quick_delivery_date_options as $esfw_day => $esfw_date_option) : ?>

                                        <option
                                            value="<?php echo esc_attr($esfw_day); ?>"
                                            <?php selected($esfw_days, $esfw_day); ?>
                                            <?php disabled(! empty($esfw_date_option['disabled'])); ?>>

                                            <?php echo esc_html($esfw_date_option['label']); ?>

                                            <?php
                                            if (! empty($esfw_date_option['disabled'])) {
                                                esc_html_e(
                                                    '(Unavailable)',
                                                    'elevatestore-for-woocommerce'
                                                );
                                            }
                                            ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                                <span class="esfw-quick-delivery-charge-wrap">

                                    <span class="esfw-quick-delivery-currency">
                                        &#8377;
                                    </span>

                                    <input
                                        type="number"
                                        name="esfw_quick_delivery_options[<?php echo esc_attr($esfw_index); ?>][charge]"
                                        value="<?php echo esc_attr($esfw_charge); ?>"
                                        min="0"
                                        step="0.01"
                                        placeholder="<?php esc_attr_e('Price', 'elevatestore-for-woocommerce'); ?>"
                                        class="esfw-quick-delivery-charge">

                                </span>

                                <button
                                    type="button"
                                    class="button esfw-remove-quick-delivery">

                                    <?php
                                    esc_html_e(
                                        'Remove',
                                        'elevatestore-for-woocommerce'
                                    );
                                    ?>

                                </button>

                            </div>

                        <?php endforeach; ?>

                    </div>

                    <p
                        class="esfw-quick-delivery-limit-msg"
                        style="display:none; color:#b32d2e; margin-bottom:8px;">

                        <?php
                        echo esc_html(
                            sprintf(
                                /* translators: %d = Previous Delivery Days. */
                                __(
                                    'You can add a maximum of %d delivery options.',
                                    'elevatestore-for-woocommerce'
                                ),
                                $esfw_quick_delivery_effective_limit
                            )
                        );
                        ?>

                    </p>

                    <button
                        type="button"
                        class="button"
                        id="esfw-add-quick-delivery">

                        + <?php
                            esc_html_e(
                                'Add Delivery Option',
                                'elevatestore-for-woocommerce'
                            );
                            ?>

                    </button>

                </div>

            </div>

        </div>

        <!-- Delivery time -->

        <div class="esfw-display-card esfw-delivery-config">

            <div class="heading-three">

                <?php
                esc_html_e(
                    'Delivery Time',
                    'elevatestore-for-woocommerce'
                );
                ?>

            </div>

            <p>

                <?php
                esc_html_e(
                    'Configure default and custom delivery time ranges.',
                    'elevatestore-for-woocommerce'
                );
                ?>

            </p>

            <div class="esfw-display-list">

                <!-- Custom Time -->

                <div class="esfw-display-item">

                    <label>

                        <?php
                        esc_html_e(
                            'Add Time',
                            'elevatestore-for-woocommerce'
                        );
                        ?>

                        <span
                            class="tooltip"
                            data-tooltip="<?php echo esc_attr__(
                                                'Add a specific delivery time for this delivery date.',
                                                'elevatestore-for-woocommerce'
                                            ); ?>"
                            data-tooltip-pos="right"
                            data-tooltip-length="medium">

                            <span class="dashicons dashicons-editor-help help-icon"></span>

                        </span>

                    </label>

                    <label class="esfw-switch">

                        <input
                            type="checkbox"
                            id="esfw-custom-delivery-time"
                            name="esfw_custom_delivery_time"
                            value="yes"
                            <?php checked($esfw_custom_delivery_time, 'yes'); ?>>

                        <span class="esfw-slider"></span>

                    </label>

                </div>

                <!-- Custom Time -->

                <div class="esfw-time-range esfw-custom-time-range">

                    <!-- Custom Start -->

                    <div class="esfw-time-field">

                        <label>

                            <?php
                            esc_html_e(
                                'Start Time',
                                'elevatestore-for-woocommerce'
                            );
                            ?>

                        </label>

                        <input
                            type="time"
                            name="esfw_delivery_custom_start_time"
                            value="<?php echo esc_attr(get_option('esfw_delivery_custom_start_time', '')); ?>">

                    </div>

                    <!-- Custom End -->

                    <div class="esfw-time-field">

                        <label>

                            <?php
                            esc_html_e(
                                'End Time',
                                'elevatestore-for-woocommerce'
                            );
                            ?>

                        </label>

                        <input
                            type="time"
                            name="esfw_delivery_custom_end_time"
                            value="<?php echo esc_attr(get_option('esfw_delivery_custom_end_time', '')); ?>">

                    </div>

                </div>

            </div>

        </div>

    </div>

    <!-- Pickup Date & Time  -->

    <div
        class="esfw-settings-box esfw-tab-content<?php echo isset($esfw_active_tab) && $esfw_active_tab === 'pickup-date-time' ? ' active' : ''; ?>"
        id="pickup-date-time">

        <!-- Pickup Date  -->

        <div class="esfw-display-card esfw-pickup-config">


            <div class="heading-three">

                <?php
                esc_html_e(
                    'Pickup Date',
                    'elevatestore-for-woocommerce'
                );
                ?>

            </div>

            <p>

                <?php
                esc_html_e(
                    'Configure pickup date requirements and estimated pickup settings.',
                    'elevatestore-for-woocommerce'
                );
                ?>

            </p>

            <div class="esfw-display-list">
                <div class="esfw-display-item esfw-pickup-enable-desable">
                    <label>
                        <?php esc_html_e('Enable Pickup Date & Time', 'elevatestore-for-woocommerce'); ?>
                    </label>


                    <label class="esfw-switch">
                        <input
                            type="checkbox"
                            id="esfw-pickup-enabled"
                            name="esfw_pickup_enabled"
                            value="yes"
                            <?php checked($esfw_pickup_enabled, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>
            </div>

            <div class="esfw-display-list">


                <!-- Pickup Location -->

                <div class="esfw-display-item esfw-pickup-location-item">

                    <label for="esfw-pickup-location-link">
                        <?php
                        esc_html_e(
                            'Pickup Location',
                            'elevatestore-for-woocommerce'
                        );
                        ?>

                        <span
                            class="tooltip"
                            data-tooltip="<?php echo esc_attr__(
                                                'Manage the pickup locations available to customers from WooCommerce settings.',
                                                'elevatestore-for-woocommerce'
                                            ); ?>"
                            data-tooltip-pos="right"
                            data-tooltip-length="medium">

                            <span class="dashicons dashicons-editor-help help-icon"></span>

                        </span>
                    </label>

                    <div class="esfw-date-format-field">

                        <a
                            class="esfw-date-format-link"
                            href="<?php echo esc_url(
                                        admin_url('admin.php?page=wc-settings&tab=shipping&section=pickup_location')
                                    ); ?>">

                            <?php
                            esc_html_e(
                                'Manage Pickup Locations',
                                'elevatestore-for-woocommerce'
                            );
                            ?>

                        </a>

                    </div>

                </div>
                <!-- Date Format -->

                <div class="esfw-display-item esfw-date-format-item">

                    <label for="esfw-pickup-date-format-preview">

                        <?php
                        esc_html_e(
                            'Date Format',
                            'elevatestore-for-woocommerce'
                        );
                        ?>

                        <span
                            class="tooltip"
                            data-tooltip="<?php echo esc_attr__(
                                                'The frontend will use the date format configured in WordPress General Settings.',
                                                'elevatestore-for-woocommerce'
                                            ); ?>"
                            data-tooltip-pos="right"
                            data-tooltip-length="medium">

                            <span class="dashicons dashicons-editor-help help-icon"></span>

                        </span>

                    </label>

                    <div class="esfw-date-format-field">

                        <a
                            class="esfw-date-format-link"
                            href="<?php echo esc_url(
                                        admin_url('options-general.php#date_format')
                                    ); ?>"
                            target="_blank"
                            rel="noopener noreferrer">

                            <?php
                            esc_html_e(
                                'Change Date Format',
                                'elevatestore-for-woocommerce'
                            );
                            ?>

                        </a>

                    </div>

                </div>

                <!-- Pickup Calculation Settings -->

                <div class="esfw-delivery-calculation-row">

                    <!-- Processing Time -->

                    <div class="esfw-delivery-calculation-field">

                        <label for="esfw-pickup-days">

                            <?php
                            esc_html_e(
                                'Processing',
                                'elevatestore-for-woocommerce'
                            );
                            ?>

                            <span
                                class="tooltip"
                                data-tooltip="<?php echo esc_attr__(
                                                    'Number of working days required to prepare the order before it is ready for pickup.',
                                                    'elevatestore-for-woocommerce'
                                                ); ?>"
                                data-tooltip-pos="right"
                                data-tooltip-length="medium">

                                <span class="dashicons dashicons-editor-help help-icon"></span>

                            </span>

                        </label>

                        <div class="esfw-days-input">

                            <input
                                type="number"
                                id="esfw-pickup-days"
                                name="esfw_pickup_days"
                                value="<?php echo esc_attr($esfw_pickup_days); ?>"
                                min="0"
                                step="1"
                                placeholder="1">

                            <span>
                                <?php
                                esc_html_e(
                                    'Days',
                                    'elevatestore-for-woocommerce'
                                );
                                ?>
                            </span>

                        </div>

                    </div>

                </div>

                <!-- Additional Pickup Days -->

                <div class="esfw-delivery-calculation-row">
                    <div class="esfw-delivery-calculation-field">
                        <label for="esfw-pickup-additional-days">
                            <?php
                            esc_html_e(
                                'Pickup Date Limit',
                                'elevatestore-for-woocommerce'
                            );
                            ?>

                            <span
                                class="tooltip"
                                data-tooltip="<?php echo esc_attr__(
                                                    'Number of extra days after the calculated pickup date that the customer can select.',
                                                    'elevatestore-for-woocommerce'
                                                ); ?>"
                                data-tooltip-pos="right"
                                data-tooltip-length="medium">
                                <span class="dashicons dashicons-editor-help help-icon"></span>
                            </span>
                        </label>
                        <div class="esfw-days-input">
                            <input
                                type="number"
                                id="esfw-pickup-additional-days"
                                name="esfw_pickup_additional_days"
                                value="<?php echo esc_attr($esfw_pickup_additional_days); ?>"
                                min="0"
                                step="1"
                                placeholder="5">

                            <span>
                                <?php
                                esc_html_e(
                                    'Days',
                                    'elevatestore-for-woocommerce'
                                );
                                ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Disabled Weekdays -->

                <div class="esfw-disabled-weekdays-row">

                    <div class="esfw-delivery-calculation-field">

                        <label>

                            <?php
                            esc_html_e(
                                'Unavailable Days',
                                'elevatestore-for-woocommerce'
                            );
                            ?>

                            <span
                                class="tooltip"
                                data-tooltip="<?php echo esc_attr__(
                                                    'Select the weekdays when delivery is not available.',
                                                    'elevatestore-for-woocommerce'
                                                ); ?>"
                                data-tooltip-pos="right"
                                data-tooltip-length="medium">

                                <span class="dashicons dashicons-editor-help help-icon"></span>

                            </span>

                        </label>

                        <div class="esfw-weekday-checkboxes">

                            <?php
                            $esfw_pickup_weekday_labels = array(
                                '0' => __('Sunday', 'elevatestore-for-woocommerce'),
                                '1' => __('Monday', 'elevatestore-for-woocommerce'),
                                '2' => __('Tuesday', 'elevatestore-for-woocommerce'),
                                '3' => __('Wednesday', 'elevatestore-for-woocommerce'),
                                '4' => __('Thursday', 'elevatestore-for-woocommerce'),
                                '5' => __('Friday', 'elevatestore-for-woocommerce'),
                                '6' => __('Saturday', 'elevatestore-for-woocommerce'),
                            );

                            foreach (
                                $esfw_pickup_weekday_labels
                                as $esfw_day_value => $esfw_day_label
                            ) :
                            ?>

                                <label class="esfw-weekday-checkbox">

                                    <input
                                        type="checkbox"
                                        name="esfw_pickup_disabled_weekdays[]"
                                        class="esfw_pickup_disabled_weekday"
                                        value="<?php echo esc_attr($esfw_day_value); ?>"
                                        <?php
                                        checked(
                                            in_array(
                                                (string) $esfw_day_value,
                                                (array) $esfw_pickup_disabled_weekdays,
                                                true
                                            )
                                        );
                                        ?>>

                                    <?php
                                    echo esc_html($esfw_day_label);
                                    ?>

                                </label>

                            <?php endforeach; ?>

                        </div>

                    </div>

                </div>

            </div>

        </div>

        <!-- Pickup Time -->

        <div class="esfw-display-card esfw-pickup-config">

            <div class="heading-three">

                <?php
                esc_html_e(
                    'Pickup Time',
                    'elevatestore-for-woocommerce'
                );
                ?>

            </div>

            <p>

                <?php
                esc_html_e(
                    'Configure default and custom pickup time ranges.',
                    'elevatestore-for-woocommerce'
                );
                ?>

            </p>

            <div class="esfw-display-list">

                <!-- Custom Time -->

                <div class="esfw-display-item">

                    <label>

                        <?php
                        esc_html_e(
                            'Add Time',
                            'elevatestore-for-woocommerce'
                        );
                        ?>

                        <span
                            class="tooltip"
                            data-tooltip="<?php echo esc_attr__(
                                                'Add a specific pickup time for the selected pickup date.',
                                                'elevatestore-for-woocommerce'
                                            ); ?>"
                            data-tooltip-pos="right"
                            data-tooltip-length="medium">

                            <span class="dashicons dashicons-editor-help help-icon"></span>

                        </span>

                    </label>

                    <label class="esfw-switch">

                        <input
                            type="checkbox"
                            id="esfw-pickup-custom-time"
                            name="esfw_pickup_custom_time"
                            value="yes"
                            <?php checked($esfw_pickup_custom_time, 'yes'); ?>>

                        <span class="esfw-slider"></span>

                    </label>

                </div>

                <!-- Custom Time Range -->

                <div class="esfw-time-range esfw-pickup-custom-time-range">

                    <!-- Custom Start -->

                    <div class="esfw-time-field">

                        <label>

                            <?php
                            esc_html_e(
                                'Start Time',
                                'elevatestore-for-woocommerce'
                            );
                            ?>

                        </label>

                        <input
                            type="time"
                            name="esfw_pickup_custom_start_time"
                            value="<?php echo esc_attr(
                                        get_option(
                                            'esfw_pickup_custom_start_time',
                                            ''
                                        )
                                    ); ?>">

                    </div>

                    <!-- Custom End -->

                    <div class="esfw-time-field">

                        <label>

                            <?php
                            esc_html_e(
                                'End Time',
                                'elevatestore-for-woocommerce'
                            );
                            ?>

                        </label>

                        <input
                            type="time"
                            name="esfw_pickup_custom_end_time"
                            value="<?php echo esc_attr(
                                        get_option(
                                            'esfw_pickup_custom_end_time',
                                            ''
                                        )
                                    ); ?>">

                    </div>

                </div>

            </div>

        </div>

    </div>

    <!-- Display Locations -->
    <div
        class="esfw-settings-box esfw-tab-content<?php echo isset($esfw_active_tab) && $esfw_active_tab === 'delivery-display-locations' ? ' active' : ''; ?>"
        id="delivery-display-locations">

        <div class="esfw-display-card">

            <div class="heading-three">
                <?php
                esc_html_e(
                    'Where to Show Delivery Information',
                    'elevatestore-for-woocommerce'
                );
                ?>
            </div>

            <p>
                <?php
                esc_html_e(
                    'Choose where delivery date and time information should appear.',
                    'elevatestore-for-woocommerce'
                );
                ?>
            </p>

            <div class="esfw-display-list">

                <!-- Product Page -->
                <div class="esfw-display-item">

                    <label>
                        <?php
                        esc_html_e(
                            'Product Page',
                            'elevatestore-for-woocommerce'
                        );
                        ?>
                    </label>

                    <label class="esfw-switch">

                        <input
                            type="checkbox"
                            name="esfw_delivery_location_product"
                            value="yes"
                            <?php checked($esfw_delivery_location_product, 'yes'); ?>>

                        <span class="esfw-slider"></span>

                    </label>

                </div>

                <!-- Cart Page -->
                <div class="esfw-display-item">

                    <label>
                        <?php
                        esc_html_e(
                            'Cart Page',
                            'elevatestore-for-woocommerce'
                        );
                        ?>
                    </label>

                    <label class="esfw-switch">

                        <input
                            type="checkbox"
                            name="esfw_delivery_location_cart"
                            value="yes"
                            <?php checked($esfw_delivery_location_cart, 'yes'); ?>>

                        <span class="esfw-slider"></span>

                    </label>

                </div>

                <!-- Checkout Page -->
                <div class="esfw-display-item">

                    <label>
                        <?php
                        esc_html_e(
                            'Checkout Page',
                            'elevatestore-for-woocommerce'
                        );
                        ?>
                    </label>

                    <label class="esfw-switch">

                        <input
                            type="checkbox"
                            name="esfw_delivery_location_checkout"
                            value="yes"
                            <?php checked($esfw_delivery_location_checkout, 'yes'); ?>>

                        <span class="esfw-slider"></span>

                    </label>

                </div>

                <!-- My Account Page -->
                <div class="esfw-display-item">

                    <label>
                        <?php
                        esc_html_e(
                            'My Account Page',
                            'elevatestore-for-woocommerce'
                        );
                        ?>
                    </label>

                    <label class="esfw-switch">

                        <input
                            type="checkbox"
                            name="esfw_delivery_location_my_account"
                            value="yes"
                            <?php checked($esfw_delivery_location_my_account, 'yes'); ?>>

                        <span class="esfw-slider"></span>

                    </label>

                </div>

                <!-- Order Details -->
                <div class="esfw-display-item">

                    <label>
                        <?php
                        esc_html_e(
                            'Order Details',
                            'elevatestore-for-woocommerce'
                        );
                        ?>

                        <span
                            class="tooltip"
                            data-tooltip="<?php echo esc_attr__(
                                                'Shows the delivery or pickup date and time on the My Account → Orders → View Order page.',
                                                'elevatestore-for-woocommerce'
                                            ); ?>"
                            data-tooltip-pos="right"
                            data-tooltip-length="medium">

                            <span class="dashicons dashicons-editor-help help-icon"></span>

                        </span>

                    </label>

                    <label class="esfw-switch">

                        <input
                            type="checkbox"
                            name="esfw_delivery_location_order_details"
                            value="yes"
                            <?php checked($esfw_delivery_location_order_details, 'yes'); ?>>

                        <span class="esfw-slider"></span>

                    </label>

                </div>

                <!-- Admin Order -->
                <div class="esfw-display-item">

                    <label>
                        <?php
                        esc_html_e(
                            'Admin Order',
                            'elevatestore-for-woocommerce'
                        );
                        ?>
                    </label>

                    <label class="esfw-switch">

                        <input
                            type="checkbox"
                            name="esfw_delivery_location_admin"
                            value="yes"
                            <?php checked($esfw_delivery_location_admin, 'yes'); ?>>

                        <span class="esfw-slider"></span>

                    </label>

                </div>
                <!-- Invoice/Packing -->
                <div class="esfw-display-item">
                    <label><?php esc_html_e('Invoice / Packing Slip', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_delivery_location_invoice" value="yes" <?php checked($esfw_delivery_location_invoice, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>
            </div>

        </div>

    </div>



    <!-- Save settings. -->

    <div class="esfw-actions">

        <?php
        wp_nonce_field(
            'esfw_save_settings',
            'esfw_setting_nonce'
        );
        ?>

        <input
            type="submit"
            name="esfw_save"
            class="button button-primary"
            value="<?php echo esc_attr__(
                        'Save Changes',
                        'elevatestore-for-woocommerce'
                    ); ?>">

    </div>

</div>