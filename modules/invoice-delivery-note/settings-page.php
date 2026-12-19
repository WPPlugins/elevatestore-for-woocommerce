<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Invoice & Delivery Note settings — Version 1.0.6
 */

/********************************* 
 *  Invoice Store Details
 *********************************/

$esfw_display_address = get_option('esfw_invoice_display_address', '');
$esfw_display_phone   = get_option('esfw_invoice_display_phone', '');
$esfw_display_email   = get_option('esfw_invoice_display_email', '');
$esfw_display_website = get_option('esfw_invoice_display_website', '');

$esfw_invoice_enabled = get_option('esfw_invoice_enabled', 'yes');
$esfw_invoice_generate = get_option('esfw_invoice_generate', 'yes');
$esfw_invoice_title = get_option('esfw_invoice_title', 'Tax Invoice');
$esfw_invoice_number_format = get_option('esfw_invoice_number_format', 'INV-{number}');
$esfw_invoice_next_number = get_option('esfw_invoice_next_number', 1);

$esfw_invoice_show_number = get_option('esfw_invoice_show_number', 'yes');
$esfw_invoice_show_date = get_option('esfw_invoice_show_date', 'yes');
$esfw_invoice_show_order_number = get_option('esfw_invoice_show_order_number', 'yes');
$esfw_invoice_show_order_date = get_option('esfw_invoice_show_order_date', 'yes');
$esfw_invoice_show_delivery_date = get_option('esfw_invoice_show_delivery_date', 'yes');
$esfw_invoice_show_delivery_time = get_option('esfw_invoice_show_delivery_time', 'yes');

$esfw_invoice_show_billing = get_option('esfw_invoice_show_billing', 'yes');
$esfw_invoice_show_shipping = get_option('esfw_invoice_show_shipping', 'yes');
$esfw_invoice_show_phone = get_option('esfw_invoice_show_phone', 'yes');
$esfw_invoice_show_email = get_option('esfw_invoice_show_email', 'yes');

$esfw_invoice_show_payment_method = get_option('esfw_invoice_show_payment_method', 'yes');
$esfw_invoice_show_shipping_method = get_option('esfw_invoice_show_shipping_method', 'yes');
$esfw_invoice_show_customer_note = get_option('esfw_invoice_show_customer_note', 'yes');

$esfw_invoice_show_sku = get_option('esfw_invoice_show_sku', 'yes');
$esfw_invoice_show_product_code = get_option('esfw_invoice_show_product_code', 'yes');
$esfw_invoice_show_barcode = get_option('esfw_invoice_show_barcode', 'no');
$esfw_invoice_show_quantity = get_option('esfw_invoice_show_quantity', 'yes');
$esfw_invoice_show_price = get_option('esfw_invoice_show_price', 'yes');
$esfw_invoice_show_discount = get_option('esfw_invoice_show_discount', 'yes');
$esfw_invoice_show_tax = get_option('esfw_invoice_show_tax', 'yes');

$esfw_invoice_show_tax_total = get_option('esfw_invoice_show_tax_total', 'yes');
$esfw_invoice_show_tax_rate = get_option('esfw_invoice_show_tax_rate', 'yes');
$esfw_invoice_show_footer = get_option('esfw_invoice_show_footer', 'yes');
$esfw_invoice_tab_show_terms = get_option('esfw_invoice_tab_show_terms', 'yes');
$esfw_show_return = get_option('esfw_invoice_show_return', 'no');

$esfw_invoice_show_store_details = get_option('esfw_invoice_show_store_details', 'yes');
$esfw_invoice_show_logo = get_option('esfw_invoice_show_logo', 'yes');

$esfw_delivery_note_show_store_details = get_option('esfw_delivery_note_show_store_details', 'yes');
$esfw_delivery_note_show_logo = get_option('esfw_delivery_note_show_logo', 'yes');
/************************
 * Delivery Note Settings
 ************************/

$esfw_delivery_note_enabled = get_option('esfw_delivery_note_enabled', 'yes');
$esfw_delivery_note_title = get_option('esfw_delivery_note_title', 'Delivery Note');
$esfw_delivery_note_number_format = get_option('esfw_delivery_note_number_format', 'Note No.- {number}');
$esfw_delivery_note_number = get_option('esfw_delivery_note_next_number', 1);

$esfw_delivery_note_show_number = get_option('esfw_delivery_note_show_number', 'yes');
$esfw_delivery_note_show_order_number = get_option('esfw_delivery_note_show_order_number', 'yes');
$esfw_delivery_note_show_order_date = get_option('esfw_delivery_note_show_order_date', 'yes');
$esfw_delivery_note_show_shipping_method = get_option('esfw_delivery_note_show_shipping_method');
$esfw_delivery_note_show_payment_method = get_option('esfw_delivery_note_show_payment_method', 'yes');

$esfw_delivery_note_show_billing_address = get_option('esfw_delivery_note_show_billing_address', 'yes');
$esfw_delivery_note_show_shipping_address = get_option('esfw_delivery_note_show_shipping_address', 'yes');
$esfw_delivery_note_show_phone = get_option('esfw_delivery_note_show_phone', 'yes');
$esfw_delivery_note_show_email = get_option('esfw_delivery_note_show_email', 'yes');
$esfw_delivery_note_show_customer_note = get_option('esfw_delivery_note_show_customer_note', 'yes');

$esfw_delivery_note_show_product_code = get_option('esfw_delivery_note_show_product_code', 'yes');
$esfw_delivery_note_show_sku = get_option('esfw_delivery_note_show_sku', 'yes');
$esfw_delivery_note_show_barcode = get_option('esfw_delivery_note_show_barcode', 'no');
$esfw_delivery_note_show_quantity = get_option('esfw_delivery_note_show_quantity', 'yes');

$esfw_delivery_note_show_delivery_date = get_option('esfw_delivery_note_show_delivery_date', 'yes');
$esfw_delivery_note_show_delivery_time = get_option('esfw_delivery_note_show_delivery_time', 'yes');

$esfw_delivery_note_show_price = get_option('esfw_delivery_note_show_price', 'no');
$esfw_delivery_note_show_discount = get_option('esfw_delivery_note_show_discount', 'no');
$esfw_delivery_note_show_tax = get_option('esfw_delivery_note_show_tax', 'no');
$esfw_delivery_note_show_total = get_option('esfw_delivery_note_show_total', 'no');

$esfw_delivery_note_show_footer = get_option('esfw_delivery_note_show_footer', 'yes');

$esfw_invoice_email_attachment_enabled = get_option(
    'esfw_invoice_email_attachment_enabled',
    'no'
);

$esfw_delivery_note_email_attachment_enabled = get_option(
    'esfw_delivery_note_email_attachment_enabled',
    'no'
);



/***************************************************
 *  Display Settings - Company / Store Information
 ****************************************************/
$esfw_display_logo = get_option('esfw_invoice_display_logo', '');
$esfw_display_store_name = get_option('esfw_invoice_display_store_name', get_bloginfo('name'));
$esfw_display_address = get_option('esfw_invoice_display_address', get_option('woocommerce_store_address', ''));
$esfw_display_phone = get_option('esfw_invoice_display_phone', get_option('woocommerce_store_phone', ''));
$esfw_display_email = get_option('esfw_invoice_display_email', get_option('admin_email', ''));
$esfw_display_website = get_option('esfw_invoice_display_website', home_url());
$esfw_logo_position = get_option('esfw_invoice_logo_position', 'left');

/* Header & Design Settings */
$esfw_primary_color = get_option('esfw_invoice_primary_color', '#7c3aed');

/* Paper / PDF Settings */
$esfw_paper_size = get_option('esfw_invoice_paper_size', 'a4');

/* Footer Settings */
$esfw_footer_text = get_option('esfw_invoice_footer_text', 'Thank you for shopping with ElevateStore!');
$esfw_show_terms = get_option('esfw_invoice_show_terms', 'yes');
$esfw_terms = get_option('esfw_invoice_terms', '');
$esfw_show_return = get_option('esfw_invoice_show_return', 'no');
$esfw_return_policy = get_option('esfw_invoice_return_policy', '');

?>

<div class="esfw-feature-header">

    <div class="esfw-feature-head">

        <div class="heading-two">
            <?php
            esc_html_e(
                'Invoice & Delivery Note',
                'elevatestore-for-woocommerce'
            );
            ?>
        </div>

        <p>
            <?php
            esc_html_e(
                'Create and manage invoices and delivery notes for WooCommerce orders.',
                'elevatestore-for-woocommerce'
            );
            ?>
        </p>

    </div>

    <div class="esfw-feature-right-toggle">

        <label class="esfw-switch">

            <input
                type="checkbox"
                name="esfw_invoice_enabled"
                data-module="invoice_delivery_note"
                class="esfw-invoice-toggle"
                <?php checked($esfw_invoice_enabled, 'yes'); ?>
                id="esfw_invoice_enabled">

            <span class="esfw-slider"></span>

        </label>

    </div>

</div>

<div class="esfw-module-body">

    <!-- Settings tabs -->
    <div class="esfw-tabs">

        <button
            type="button"
            class="esfw-tab<?php echo isset($esfw_active_tab) && $esfw_active_tab === 'invoice' ? ' active' : ''; ?>"
            data-tab="invoice">

            <?php
            esc_html_e(
                'Invoice',
                'elevatestore-for-woocommerce'
            );
            ?>

        </button>

        <button
            type="button"
            class="esfw-tab<?php echo isset($esfw_active_tab) && $esfw_active_tab === 'delivery_note' ? ' active' : ''; ?>"
            data-tab="delivery_note">

            <?php
            esc_html_e(
                'Delivery note',
                'elevatestore-for-woocommerce'
            );
            ?>

        </button>

        <button
            type="button"
            class="esfw-tab<?php echo isset($esfw_active_tab) && $esfw_active_tab === 'delivery-note-display-setting' ? ' active' : ''; ?>"
            data-tab="delivery-note-display-setting">

            <?php
            esc_html_e(
                'Display Settings',
                'elevatestore-for-woocommerce'
            );
            ?>

        </button>

    </div>

    <!-- Invoice Settings Tab -->
    <div
        class="esfw-settings-box esfw-tab-content<?php echo isset($esfw_active_tab) && $esfw_active_tab === 'invoice' ? ' active' : ''; ?>"
        id="invoice">

        <div class="esfw-invoice-layout">

            <!-- LEFT SETTINGS COLUMN -->
            <div class="esfw-invoice-settings-column">

                <!-- General Settings -->
                <div class="esfw-invoice-card">

                    <div class="esfw-invoice-card-header">
                        <div class="esfw-invoice-card-title">
                            <span class="dashicons dashicons-admin-generic"></span>
                            <span>
                                <?php esc_html_e('General Settings', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </div>
                    </div>

                    <div class="esfw-invoice-card-body">

                        <div class="esfw-invoice-field-row esfw-invoice-master-toggle">
                            <label>
                                <?php esc_html_e('Enable Invoice', 'elevatestore-for-woocommerce'); ?>
                            </label>

                            <label class="esfw-switch">
                                <input
                                    type="checkbox"
                                    name="esfw_invoice_generate"
                                    id="esfw_invoice_generate"
                                    value="yes"
                                    data-esfw-doc-toggle="invoice"
                                    <?php checked($esfw_invoice_generate, 'yes') ?>>
                                <span class="esfw-slider"></span>
                            </label>
                        </div>

                        <div class="esfw-invoice-field-row esfw_invoice_title">
                            <label for="esfw_invoice_title" class="esfw_invoice_title">
                                <?php esc_html_e('Invoice Title', 'elevatestore-for-woocommerce'); ?>
                            </label>

                            <input
                                type="text"
                                id="esfw_invoice_title"
                                name="esfw_invoice_title"
                                value="<?php echo esc_attr(
                                            $esfw_invoice_title
                                        ); ?>"
                                class="esfw-invoice-input">
                        </div>

                        <div class="esfw-invoice-field-row esfw-invoice-number-format">
                            <label for="esfw_invoice_number_format" class="esfw-invoice-number-format">
                                <?php esc_html_e('Invoice Number Format', 'elevatestore-for-woocommerce'); ?>
                            </label>

                            <input
                                type="text"
                                id="esfw_invoice_number_format"
                                name="esfw_invoice_number_format"
                                value="<?php echo esc_attr(
                                            $esfw_invoice_number_format
                                        ); ?> "
                                class="esfw-invoice-input">

                        </div>

                        <div class="esfw-invoice-field-row esfw_invoice_number">
                            <label for="esfw_invoice_next_number" class="esfw_invoice_number">
                                <?php esc_html_e(
                                    'Next Invoice Number',
                                    'elevatestore-for-woocommerce'
                                ); ?>
                            </label>

                            <input
                                type="number"
                                id="esfw_invoice_next_number"
                                name="esfw_invoice_next_number"
                                value="<?php echo esc_attr($esfw_invoice_next_number); ?>"
                                min="1"
                                class="esfw-invoice-input">
                        </div>

                    </div>

                </div>


                <!-- Invoice Information -->
                <div class="esfw-invoice-card">

                    <div class="esfw-invoice-card-header">
                        <div class="esfw-invoice-card-title">
                            <span class="dashicons dashicons-media-document"></span>
                            <span>
                                <?php esc_html_e('Invoice Detail', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </div>
                    </div>

                    <div class="esfw-invoice-card-body">

                        <label class="esfw-invoice-checkbox">
                            <input
                                type="checkbox"
                                name="esfw_invoice_show_number"
                                value="yes"
                                <?php checked($esfw_invoice_show_number, 'yes') ?>>
                            <span>
                                <?php esc_html_e('Show Invoice Number', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </label>

                        <label class="esfw-invoice-checkbox">
                            <input
                                type="checkbox"
                                name="esfw_invoice_show_date"
                                value="yes"
                                <?php checked($esfw_invoice_show_date, 'yes') ?>>
                            <span>
                                <?php esc_html_e('Show Invoice Date', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </label>

                        <label class="esfw-invoice-checkbox">
                            <input
                                type="checkbox"
                                name="esfw_invoice_show_order_number"
                                value="yes"
                                <?php checked($esfw_invoice_show_order_number, 'yes') ?>>
                            <span>
                                <?php esc_html_e('Show Order Number', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </label>

                        <label class="esfw-invoice-checkbox">
                            <input
                                type="checkbox"
                                name="esfw_invoice_show_order_date"
                                value="yes"
                                <?php checked($esfw_invoice_show_order_date, 'yes') ?>>
                            <span>
                                <?php esc_html_e('Show Order Date', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </label>

                    </div>

                </div>

                <!-- Store Information -->
                <div class="esfw-invoice-card">

                    <div class="esfw-invoice-card-header">
                        <div class="esfw-invoice-card-title">
                            <span class="dashicons dashicons-admin-users"></span>
                            <span>
                                <?php esc_html_e('store Details', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </div>
                    </div>

                    <div class="esfw-invoice-card-body">
                        <label class="esfw-invoice-checkbox">
                            <input
                                type="checkbox"
                                name="esfw_invoice_show_store_details"
                                value="yes"
                                <?php checked($esfw_invoice_show_store_details, 'yes'); ?>>
                            <span>
                                <?php esc_html_e(
                                    'Show Store Details ',
                                    'elevatestore-for-woocommerce'
                                ); ?>
                            </span>
                        </label>

                        <label class="esfw-invoice-checkbox">
                            <input
                                type="checkbox"
                                name="esfw_invoice_show_logo"
                                value="yes"
                                <?php checked($esfw_invoice_show_logo, 'yes'); ?>>
                            <span>
                                <?php esc_html_e('Show Store Logo', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </label>
                    </div>
                </div>

                <!-- Customer Information -->
                <div class="esfw-invoice-card">

                    <div class="esfw-invoice-card-header">
                        <div class="esfw-invoice-card-title">
                            <span class="dashicons dashicons-admin-users"></span>
                            <span>
                                <?php esc_html_e('Customer Details', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </div>
                    </div>

                    <div class="esfw-invoice-card-body">

                        <label class="esfw-invoice-checkbox">
                            <input
                                type="checkbox"
                                name="esfw_invoice_show_billing"
                                value="yes"
                                <?php checked($esfw_invoice_show_billing, 'yes') ?>>
                            <span>
                                <?php esc_html_e('Show Billing Address', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </label>

                        <label class="esfw-invoice-checkbox">
                            <input
                                type="checkbox"
                                name="esfw_invoice_show_shipping"
                                value="yes"
                                <?php checked($esfw_invoice_show_shipping, 'yes') ?>>
                            <span>
                                <?php esc_html_e('Show Shipping Address', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </label>

                        <label class="esfw-invoice-checkbox">
                            <input
                                type="checkbox"
                                name="esfw_invoice_show_phone"
                                value="yes"
                                <?php checked($esfw_invoice_show_phone, 'yes') ?>>
                            <span>
                                <?php esc_html_e('Show Customer Phone', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </label>

                        <label class="esfw-invoice-checkbox">
                            <input
                                type="checkbox"
                                name="esfw_invoice_show_email"
                                value="yes"
                                <?php checked($esfw_invoice_show_email, 'yes') ?>>
                            <span>
                                <?php esc_html_e('Show Customer Email', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </label>

                    </div>

                </div>
                <!-- Delivery Information -->
                <div class="esfw-invoice-card">
                    <div class="esfw-invoice-card-header">
                        <div class="esfw-invoice-card-title">
                            <span class="dashicons dashicons-calendar-alt"></span>
                            <span><?php esc_html_e('Delivery Details', 'elevatestore-for-woocommerce'); ?></span>
                        </div>
                    </div>

                    <div class="esfw-invoice-card-body">
                        <label class="esfw-invoice-checkbox">
                            <input
                                type="checkbox"
                                name="esfw_invoice_show_delivery_date"
                                value="yes"
                                <?php checked($esfw_invoice_show_delivery_date, 'yes') ?>>
                            <span>
                                <?php esc_html_e('Show Delivery Date', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </label>

                        <label class="esfw-invoice-checkbox">
                            <input
                                type="checkbox"
                                name="esfw_invoice_show_delivery_time"
                                value="yes"
                                <?php checked($esfw_invoice_show_delivery_time, 'yes'); ?>>
                            <span>
                                <?php esc_html_e(
                                    'Show Delivery Time',
                                    'elevatestore-for-woocommerce'
                                ); ?>
                            </span>
                        </label>

                    </div>
                </div>

            </div>

            <!-- RIGHT SETTINGS COLUMN -->
            <div class="esfw-invoice-settings-column">

                <!-- Order Information -->
                <div class="esfw-invoice-card">

                    <div class="esfw-invoice-card-header">
                        <div class="esfw-invoice-card-title">
                            <span class="dashicons dashicons-cart"></span>
                            <span>
                                <?php esc_html_e('Order Details', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </div>
                    </div>

                    <div class="esfw-invoice-card-body">

                        <label class="esfw-invoice-checkbox">
                            <input
                                type="checkbox"
                                name="esfw_invoice_show_payment_method"
                                value="yes"
                                <?php checked($esfw_invoice_show_payment_method, 'yes') ?>>
                            <span>
                                <?php esc_html_e('Show Payment Method', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </label>

                        <label class="esfw-invoice-checkbox">
                            <input
                                type="checkbox"
                                name="esfw_invoice_show_shipping_method"
                                value="yes"
                                <?php checked($esfw_invoice_show_shipping_method, 'yes') ?>>
                            <span>
                                <?php esc_html_e('Show Shipping Method', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </label>

                        <label class="esfw-invoice-checkbox">
                            <input
                                type="checkbox"
                                name="esfw_invoice_show_customer_note"
                                value="yes"
                                <?php checked($esfw_invoice_show_customer_note, 'yes') ?>>
                            <span>
                                <?php esc_html_e('Show Customer Note', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </label>

                    </div>

                </div>

                <!-- Product Table -->
                <div class="esfw-invoice-card">

                    <div class="esfw-invoice-card-header">
                        <div class="esfw-invoice-card-title">
                            <span class="dashicons dashicons-products"></span>
                            <span>
                                <?php esc_html_e('Product Table', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </div>
                    </div>

                    <div class="esfw-invoice-card-body">

                        <label class="esfw-invoice-checkbox">
                            <input
                                type="checkbox"
                                name="esfw_invoice_show_sku"
                                value="yes"
                                <?php checked($esfw_invoice_show_sku, 'yes') ?>>
                            <span>
                                <?php esc_html_e('Show SKU', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </label>

                        <label class="esfw-invoice-checkbox">
                            <input
                                type="checkbox"
                                name="esfw_invoice_show_product_code"
                                value="yes"
                                <?php checked($esfw_invoice_show_product_code, 'yes') ?>>
                            <span>
                                <?php esc_html_e('Show Product Code', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </label>

                        <label class="esfw-invoice-checkbox">
                            <input
                                type="checkbox"
                                name="esfw_invoice_show_barcode"
                                value="yes"
                                <?php checked($esfw_invoice_show_barcode, 'yes') ?>>
                            <span>
                                <?php esc_html_e('Show Barcode', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </label>

                        <label class="esfw-invoice-checkbox">
                            <input
                                type="checkbox"
                                name="esfw_invoice_show_quantity"
                                value="yes"
                                <?php checked($esfw_invoice_show_quantity, 'yes') ?>>
                            <span>
                                <?php esc_html_e('Show Quantity', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </label>

                        <label class="esfw-invoice-checkbox">
                            <input
                                type="checkbox"
                                name="esfw_invoice_show_price"
                                value="yes"
                                <?php checked($esfw_invoice_show_price, 'yes') ?>>
                            <span>
                                <?php esc_html_e('Show Product Price', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </label>

                        <label class="esfw-invoice-checkbox">
                            <input
                                type="checkbox"
                                name="esfw_invoice_show_discount"
                                value="yes"
                                <?php checked($esfw_invoice_show_discount, 'yes') ?>>
                            <span>
                                <?php esc_html_e('Show Discount', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </label>

                        <label class="esfw-invoice-checkbox">
                            <input
                                type="checkbox"
                                name="esfw_invoice_show_tax"
                                value="yes"
                                <?php checked($esfw_invoice_show_tax, 'yes') ?>>
                            <span>
                                <?php esc_html_e('Show Tax', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </label>

                    </div>

                </div>

                <!-- Tax / GST Settings -->
                <div class="esfw-invoice-card">

                    <div class="esfw-invoice-card-header">
                        <div class="esfw-invoice-card-title">
                            <span class="dashicons dashicons-percent"></span>
                            <span>
                                <?php esc_html_e('Tax / GST Details', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </div>
                    </div>

                    <div class="esfw-invoice-card-body">

                        <div class="esfw-invoice-field-row">
                            <label>
                                <?php esc_html_e('Show Tax', 'elevatestore-for-woocommerce'); ?>
                            </label>

                            <label class="esfw-switch">
                                <input
                                    type="checkbox"
                                    name="esfw_invoice_show_tax_total"
                                    value="yes"
                                    <?php checked($esfw_invoice_show_tax_total, 'yes') ?>>
                                <span class="esfw-slider"></span>
                            </label>
                        </div>

                        <div class="esfw-invoice-field-row">
                            <label>
                                <?php esc_html_e('Show Tax Rate', 'elevatestore-for-woocommerce'); ?>
                            </label>

                            <label class="esfw-switch">
                                <input
                                    type="checkbox"
                                    name="esfw_invoice_show_tax_rate"
                                    value="yes"
                                    <?php checked($esfw_invoice_show_tax_rate, 'yes') ?>>
                                <span class="esfw-slider"></span>
                            </label>
                        </div>

                    </div>

                </div>

                <!-- Invoice Footer & Terms Settings -->
                <div class="esfw-invoice-card">

                    <div class="esfw-invoice-card-header">
                        <div class="esfw-invoice-card-title">
                            <span class="dashicons dashicons-text-page"></span>
                            <span>
                                <?php esc_html_e('Footer & Terms Details', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </div>
                    </div>

                    <div class="esfw-invoice-card-body">

                        <label class="esfw-invoice-checkbox">
                            <input
                                type="checkbox"
                                name="esfw_invoice_show_footer"
                                value="yes"
                                <?php checked(
                                    get_option('esfw_invoice_show_footer', 'yes'),
                                    'yes'
                                ); ?>>
                            <span>
                                <?php esc_html_e('Show Footer', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </label>

                        <label class="esfw-invoice-checkbox">
                            <input
                                type="checkbox"
                                name="esfw_invoice_tab_show_terms"
                                value="yes"
                                <?php checked($esfw_invoice_tab_show_terms, 'yes'); ?>>
                            <span>
                                <?php esc_html_e(
                                    'Show Terms & Conditions',
                                    'elevatestore-for-woocommerce'
                                ); ?>
                            </span>
                        </label>

                        <label class="esfw-invoice-checkbox">
                            <input
                                type="checkbox"
                                name="esfw_invoice_show_return"
                                value="yes"
                                <?php checked(get_option('esfw_invoice_show_return', 'no'), 'yes'); ?>>
                            <span>
                                <?php esc_html_e('Show Return Policy', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </label>
                    </div>
                </div>

            </div>

        </div>

    </div>

    <!-- Delivery Note Settings Tab -->
    <div
        class="esfw-settings-box esfw-tab-content<?php echo isset($esfw_active_tab) && $esfw_active_tab === 'delivery_note' ? ' active' : ''; ?><?php echo 'yes' === $esfw_delivery_note_enabled ? '' : ' esfw-doc-locked'; ?>"
        data-esfw-doc="delivery_note"
        id="delivery_note">

        <div class="esfw-invoice-layout">

            <!-- LEFT COLUMN -->
            <div class="esfw-invoice-settings-column">

                <!-- Delivery Note Settings -->
                <div class="esfw-invoice-card">
                    <div class="esfw-invoice-card-header">
                        <div class="esfw-invoice-card-title">
                            <span class="dashicons dashicons-admin-generic"></span>
                            <span><?php esc_html_e('General Settings', 'elevatestore-for-woocommerce'); ?></span>
                        </div>
                    </div>

                    <div class="esfw-invoice-card-body">
                        <div class="esfw-invoice-field-row">
                            <label><?php esc_html_e('Enable Delivery Note', 'elevatestore-for-woocommerce'); ?></label>

                            <label class="esfw-switch">
                                <input
                                    type="checkbox"
                                    name="esfw_delivery_note_enabled"
                                    id="esfw_delivery_note_enabled"
                                    value="yes"
                                    data-esfw-doc-toggle="delivery_note"
                                    <?php checked($esfw_delivery_note_enabled, 'yes'); ?>>
                                <span class="esfw-slider"></span>
                            </label>
                        </div>


                        <div class="esfw-invoice-field-row esfw_delivery-note_title">
                            <label for="esfw_delivery_note_title" class="esfw_delivery-note_title">
                                <?php esc_html_e('Document Title', 'elevatestore-for-woocommerce'); ?>
                            </label>

                            <input
                                type="text"
                                id="esfw_delivery_note_title"
                                name="esfw_delivery_note_title"
                                value="<?php echo esc_attr($esfw_delivery_note_title); ?>"
                                class="esfw-invoice-input">
                        </div>
                        <div class="esfw-invoice-field-row esfw_delivery_note_date_formate">
                            <label for="esfw_delivery_note_number_format" class="esfw_delivery_note_date_formate">
                                Delivery Note Number Format </label>

                            <input type="text"
                                id="esfw_delivery_note_number_format"
                                name="esfw_delivery_note_number_format"
                                value="<?php echo esc_attr($esfw_delivery_note_number_format); ?>"
                                class="esfw-invoice-input">
                        </div>
                        <div class="esfw-invoice-field-row esfw_delivery_note_number">
                            <label for="esfw_delivery_note_number" class="esfw_delivery_note_number">
                                <?php esc_html_e(
                                    'Next Delivery Note Number',
                                    'elevatestore-for-woocommerce'
                                ); ?>
                            </label>

                            <input
                                type="number"
                                id="esfw_delivery_note_number"
                                name="esfw_delivery_note_next_number"
                                value="<?php echo esc_attr($esfw_delivery_note_number); ?>"
                                min="1"
                                class="esfw-invoice-input">
                        </div>

                    </div>
                </div>

                <!-- Order Information -->
                <div class="esfw-invoice-card">

                    <div class="esfw-invoice-card-header">
                        <div class="esfw-invoice-card-title">
                            <span class="dashicons dashicons-cart"></span>
                            <span><?php esc_html_e('Order Details', 'elevatestore-for-woocommerce'); ?></span>
                        </div>
                    </div>

                    <div class="esfw-invoice-card-body">

                        <label class="esfw-invoice-checkbox">
                            <input
                                type="checkbox"
                                name="esfw_delivery_note_show_number"
                                value="yes"
                                <?php checked($esfw_delivery_note_show_number, 'yes'); ?>>
                            <span>
                                <?php esc_html_e('Show Delivery Note Number', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </label>

                        <label class="esfw-invoice-checkbox">
                            <input type="checkbox" name="esfw_delivery_note_show_order_number" value="yes"
                                <?php checked($esfw_delivery_note_show_order_number, 'yes'); ?>>
                            <span><?php esc_html_e('Show Order Number', 'elevatestore-for-woocommerce'); ?></span>
                        </label>

                        <label class="esfw-invoice-checkbox">
                            <input type="checkbox" name="esfw_delivery_note_show_order_date" value="yes"
                                <?php checked($esfw_delivery_note_show_order_date, 'yes'); ?>>
                            <span><?php esc_html_e('Show Order Date', 'elevatestore-for-woocommerce'); ?></span>
                        </label>

                        <label class="esfw-invoice-checkbox">
                            <input type="checkbox" name="esfw_delivery_note_show_shipping_method" value="yes"
                                <?php checked($esfw_delivery_note_show_shipping_method, 'yes'); ?>>
                            <span><?php esc_html_e('Show Shipping Method', 'elevatestore-for-woocommerce'); ?></span>
                        </label>

                        <label class="esfw-invoice-checkbox">
                            <input type="checkbox" name="esfw_delivery_note_show_payment_method" value="yes"
                                <?php checked($esfw_delivery_note_show_payment_method, 'yes'); ?>>
                            <span><?php esc_html_e('Show Payment Method', 'elevatestore-for-woocommerce'); ?></span>
                        </label>
                    </div>
                </div>

                <!-- Customer Information -->
                <div class="esfw-invoice-card">
                    <div class="esfw-invoice-card-header">
                        <div class="esfw-invoice-card-title">
                            <span class="dashicons dashicons-admin-users"></span>
                            <span><?php esc_html_e('Customer Details', 'elevatestore-for-woocommerce'); ?></span>
                        </div>
                    </div>

                    <div class="esfw-invoice-card-body">

                        <label class="esfw-invoice-checkbox">
                            <input type="checkbox" name="esfw_delivery_note_show_billing_address" value="yes"
                                <?php checked($esfw_delivery_note_show_billing_address, 'yes'); ?>>
                            <span><?php esc_html_e('Show Billing Address', 'elevatestore-for-woocommerce'); ?></span>
                        </label>

                        <label class="esfw-invoice-checkbox">
                            <input type="checkbox" name="esfw_delivery_note_show_shipping_address" value="yes"
                                <?php checked($esfw_delivery_note_show_shipping_address, 'yes'); ?>>
                            <span><?php esc_html_e('Show Shipping Address', 'elevatestore-for-woocommerce'); ?></span>
                        </label>

                        <label class="esfw-invoice-checkbox">
                            <input type="checkbox" name="esfw_delivery_note_show_phone" value="yes"
                                <?php checked($esfw_delivery_note_show_phone, 'yes'); ?>>
                            <span><?php esc_html_e('Show Customer Phone', 'elevatestore-for-woocommerce'); ?></span>
                        </label>

                        <label class="esfw-invoice-checkbox">
                            <input type="checkbox" name="esfw_delivery_note_show_email" value="yes"
                                <?php checked($esfw_delivery_note_show_email, 'yes'); ?>>
                            <span><?php esc_html_e('Show Customer Email', 'elevatestore-for-woocommerce'); ?></span>
                        </label>

                        <label class="esfw-invoice-checkbox">
                            <input type="checkbox" name="esfw_delivery_note_show_customer_note" value="yes"
                                <?php checked($esfw_delivery_note_show_customer_note, 'yes'); ?>>
                            <span><?php esc_html_e('Show Customer Note', 'elevatestore-for-woocommerce'); ?></span>
                        </label>


                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN -->
            <div class="esfw-invoice-settings-column">
                <div class="esfw-invoice-card">
                    <div class="esfw-invoice-card-header">
                        <div class="esfw-invoice-card-title">
                            <span class="dashicons dashicons-admin-users"></span>
                            <span><?php esc_html_e('Store Details', 'elevatestore-for-woocommerce'); ?></span>
                        </div>
                    </div>
                    <div class="esfw-invoice-card-body">
                        <label class="esfw-invoice-checkbox">
                            <input
                                type="checkbox"
                                name="esfw_delivery_note_show_store_details"
                                value="yes"
                                <?php checked($esfw_delivery_note_show_store_details, 'yes'); ?>>
                            <span>
                                <?php esc_html_e(
                                    'Show Store Details',
                                    'elevatestore-for-woocommerce'
                                ); ?>
                            </span>
                        </label>

                        <label class="esfw-invoice-checkbox">
                            <input
                                type="checkbox"
                                name="esfw_delivery_note_show_logo"
                                value="yes"
                                <?php checked($esfw_delivery_note_show_logo, 'yes'); ?>>
                            <span>
                                <?php esc_html_e('Show Store Logo', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </label>
                    </div>

                </div>
                <!-- Product Details -->
                <div class="esfw-invoice-card">
                    <div class="esfw-invoice-card-header">
                        <div class="esfw-invoice-card-title">
                            <span class="dashicons dashicons-products"></span>
                            <span><?php esc_html_e('Product Details', 'elevatestore-for-woocommerce'); ?></span>
                        </div>
                    </div>

                    <div class="esfw-invoice-card-body">

                        <label class="esfw-invoice-checkbox">
                            <input type="checkbox" name="esfw_delivery_note_show_price" value="yes"
                                <?php checked($esfw_delivery_note_show_price, 'yes'); ?>>
                            <span><?php esc_html_e('Show Prices', 'elevatestore-for-woocommerce'); ?></span>
                        </label>

                        <label class="esfw-invoice-checkbox">
                            <input type="checkbox" name="esfw_delivery_note_show_discount" value="yes"
                                <?php checked($esfw_delivery_note_show_discount, 'yes'); ?>>
                            <span><?php esc_html_e('Show Discount', 'elevatestore-for-woocommerce'); ?></span>
                        </label>
                        <label class="esfw-invoice-checkbox">
                            <input type="checkbox" name="esfw_delivery_note_show_quantity" value="yes"
                                <?php checked($esfw_delivery_note_show_quantity, 'yes'); ?>>
                            <span><?php esc_html_e('Show Quantity', 'elevatestore-for-woocommerce'); ?></span>
                        </label>
                    </div>
                </div>

                <!-- Delivery Information -->
                <div class="esfw-invoice-card">
                    <div class="esfw-invoice-card-header">
                        <div class="esfw-invoice-card-title">
                            <span class="dashicons dashicons-calendar-alt"></span>
                            <span><?php esc_html_e('Delivery Details', 'elevatestore-for-woocommerce'); ?></span>
                        </div>
                    </div>

                    <div class="esfw-invoice-card-body">
                        <label class="esfw-invoice-checkbox">
                            <input type="checkbox" name="esfw_delivery_note_show_delivery_date" value="yes"
                                <?php checked($esfw_delivery_note_show_delivery_date, 'yes'); ?>>
                            <span><?php esc_html_e('Show Delivery Date', 'elevatestore-for-woocommerce'); ?></span>
                        </label>

                        <label class="esfw-invoice-checkbox">
                            <input type="checkbox" name="esfw_delivery_note_show_delivery_time" value="yes"
                                <?php checked($esfw_delivery_note_show_delivery_time, 'yes'); ?>>
                            <span><?php esc_html_e('Show Delivery Time', 'elevatestore-for-woocommerce'); ?></span>
                        </label>

                    </div>
                </div>

                <!-- Footer & Terms Settings -->
                <div class="esfw-invoice-card">

                    <div class="esfw-invoice-card-header">
                        <div class="esfw-invoice-card-title">
                            <span class="dashicons dashicons-text-page"></span>
                            <span>
                                <?php esc_html_e('Footer Details', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </div>
                    </div>

                    <div class="esfw-invoice-card-body">

                        <label class="esfw-invoice-checkbox">
                            <input
                                type="checkbox"
                                name="esfw_delivery_note_show_footer"
                                value="yes"
                                <?php checked($esfw_delivery_note_show_footer, 'yes'); ?>>
                            <span>
                                <?php esc_html_e('Show Footer', 'elevatestore-for-woocommerce'); ?>
                            </span>
                        </label>

                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- Display Settings Tab -->
    <div
        class="esfw-display-setting esfw-settings-box esfw-tab-content<?php echo isset($esfw_active_tab) && $esfw_active_tab === 'delivery-note-display-setting' ? ' active' : ''; ?>"
        id="delivery-note-display-setting">

        <div class="esfw-invoice-display-layout">

            <div class="esfw-invoice-display-main">

                <div class="esfw-display-grid esfw-display-grid-top">
                    <!-- Company / Store Information -->
                    <div class="esfw-design-card esfw-store-card">

                        <div class="esfw-design-card-head">
                            <span class="dashicons dashicons-store"></span>
                            <strong><?php esc_html_e('Company / Store Information', 'elevatestore-for-woocommerce'); ?></strong>
                        </div>

                        <div class="esfw-design-card-body">

                            <div class="esfw-store-layout">

                                <div class="esfw-logo-upload">

                                    <div class="esfw-logo-box">

                                        <?php if ($esfw_display_logo) : ?>

                                            <img
                                                src="<?php echo esc_url($esfw_display_logo); ?>"
                                                alt="">

                                        <?php else : ?>

                                            <span class="esfw-logo-placeholder">A</span>

                                        <?php endif; ?>

                                    </div>

                                    <strong><?php esc_html_e('Upload Logo', 'elevatestore-for-woocommerce'); ?></strong>
                                    <small>PNG, JPG, SVG</small>
                                    <em><?php esc_html_e('Recommended size: 200 x 80px', 'elevatestore-for-woocommerce'); ?></em>

                                    <input
                                        type="hidden"
                                        name="esfw_invoice_display_logo"
                                        value="<?php echo esc_attr($esfw_display_logo); ?>">

                                    <button
                                        type="button"
                                        class="button esfw-logo-upload-btn">
                                        <?php esc_html_e('Choose Logo', 'elevatestore-for-woocommerce'); ?>
                                    </button>

                                </div>

                                <div class="esfw-store-fields">

                                    <div class="esfw-design-field">

                                        <label><?php esc_html_e('Store Name', 'elevatestore-for-woocommerce'); ?></label>

                                        <input
                                            type="text"
                                            name="esfw_invoice_display_store_name"
                                            value="<?php echo esc_attr(
                                                        $esfw_display_store_name
                                                    ); ?>">

                                    </div>

                                    <div class="esfw-design-field">

                                        <label><?php esc_html_e('Address', 'elevatestore-for-woocommerce'); ?></label>

                                        <textarea
                                            name="esfw_invoice_display_address"
                                            rows="2"><?php echo esc_textarea(
                                                            $esfw_display_address
                                                        ); ?></textarea>

                                    </div>

                                    <div class="esfw-design-card-body" style="display: flex; justify-content:space-between;">

                                        <div class="esfw-color-field">
                                            <label><?php esc_html_e('Primary Color', 'elevatestore-for-woocommerce'); ?></label>

                                            <div>
                                                <input
                                                    type="color"
                                                    name="esfw_invoice_primary_color"
                                                    value="<?php echo esc_attr($esfw_primary_color); ?>">

                                                <input
                                                    type="text"
                                                    maxlength="7"
                                                    value="<?php echo esc_attr($esfw_primary_color); ?>">
                                            </div>
                                        </div>

                                        <div class="esfw-design-field">

                                            <label><?php esc_html_e('Paper Size', 'elevatestore-for-woocommerce'); ?></label>

                                            <div class="esfw-radio-options">

                                                <label>
                                                    <input
                                                        type="radio"
                                                        name="esfw_invoice_paper_size"
                                                        value="a4"
                                                        <?php checked($esfw_paper_size, 'a4'); ?>>
                                                    <?php esc_html_e('A4', 'elevatestore-for-woocommerce'); ?>
                                                </label>

                                                <label>
                                                    <input
                                                        type="radio"
                                                        name="esfw_invoice_paper_size"
                                                        value="a5"
                                                        <?php checked($esfw_paper_size, 'a5'); ?>>
                                                    <?php esc_html_e('A5', 'elevatestore-for-woocommerce'); ?>
                                                </label>

                                                <label>
                                                    <input
                                                        type="radio"
                                                        name="esfw_invoice_paper_size"
                                                        value="letter"
                                                        <?php checked($esfw_paper_size, 'letter'); ?>>
                                                    <?php esc_html_e('Letter', 'elevatestore-for-woocommerce'); ?>
                                                </label>

                                            </div>

                                        </div>
                                    </div>
                                    <div class="esfw-design-fields-4">

                                        <div class="esfw-design-field">
                                            <label><?php esc_html_e('Phone', 'elevatestore-for-woocommerce'); ?></label>
                                            <input
                                                type="text"
                                                name="esfw_invoice_display_phone"
                                                value="<?php echo esc_attr(
                                                            $esfw_display_phone
                                                        ); ?>">
                                        </div>

                                        <div class="esfw-design-field">
                                            <label><?php esc_html_e('Email', 'elevatestore-for-woocommerce'); ?></label>
                                            <input
                                                type="email"
                                                name="esfw_invoice_display_email"
                                                value="<?php echo esc_attr(
                                                            $esfw_display_email
                                                        ); ?>">
                                        </div>

                                        <div class="esfw-design-field">
                                            <label><?php esc_html_e('Website', 'elevatestore-for-woocommerce'); ?></label>
                                            <input
                                                type="text"
                                                name="esfw_invoice_display_website"
                                                value="<?php echo esc_attr(
                                                            $esfw_display_website
                                                        ); ?>">
                                        </div>

                                    </div>

                                </div>

                            </div>

                        </div>

                    </div>
                </div>

                <div class="esfw-email-footer-grid esfw-invoice-layout">

                    <!-- Footer Settings -->
                    <div class="esfw-design-card">

                        <div class="esfw-design-card-head">
                            <span class="dashicons dashicons-text-page"></span>
                            <strong><?php esc_html_e('Footer Settings', 'elevatestore-for-woocommerce'); ?></strong>
                        </div>

                        <div class="esfw-design-card-body">

                            <div class="esfw-design-field">
                                <label><?php esc_html_e('Footer Text', 'elevatestore-for-woocommerce'); ?></label>

                                <textarea
                                    name="esfw_invoice_footer_text"
                                    rows="2"><?php echo esc_textarea(
                                                    $esfw_footer_text
                                                ); ?></textarea>
                            </div>

                            <div class="esfw-design-field">
                                <label><?php esc_html_e('Terms & Conditions', 'elevatestore-for-woocommerce'); ?></label>

                                <textarea
                                    name="esfw_invoice_terms"
                                    rows="2"><?php echo esc_textarea(
                                                    $esfw_terms
                                                ); ?></textarea>
                            </div>


                            <div class="esfw-design-field">
                                <label><?php esc_html_e('Return Policy', 'elevatestore-for-woocommerce'); ?></label>

                                <textarea
                                    name="esfw_invoice_return_policy"
                                    rows="2"><?php echo esc_textarea(
                                                    $esfw_return_policy
                                                ); ?></textarea>
                            </div>

                        </div>

                    </div>

                    <?php
                    $esfw_email_status_options = array(
                        'pending'    => __('Pending payment', 'elevatestore-for-woocommerce'),
                        'processing' => __('Processing', 'elevatestore-for-woocommerce'),
                        'on-hold'    => __('On hold', 'elevatestore-for-woocommerce'),
                        'completed'  => __('Completed', 'elevatestore-for-woocommerce'),
                        'cancelled'  => __('Cancelled', 'elevatestore-for-woocommerce'),
                        'refunded'   => __('Refunded', 'elevatestore-for-woocommerce'),
                        'failed'     => __('Failed', 'elevatestore-for-woocommerce'),
                    );

                    $esfw_selected_statuses = get_option('esfw_email_attachment_statuses', array());
                    if (! is_array($esfw_selected_statuses)) {
                        $esfw_selected_statuses = array();
                    }

                    $esfw_any_doc_on = ('yes' === $esfw_invoice_email_attachment_enabled)
                        || ('yes' === $esfw_delivery_note_email_attachment_enabled);
                    ?>

                    <!-- Email Attachment Settings -->
                    <div class="esfw-design-card esfw-email-attachment-card" id="esfw-email-attachment-card">

                        <div class="esfw-design-card-head">
                            <span class="dashicons dashicons-email-alt"></span>
                            <strong><?php esc_html_e('Email Attachments', 'elevatestore-for-woocommerce'); ?></strong>
                        </div>

                        <div class="esfw-design-card-body">

                            <!-- What to attach -->
                            <div class="esfw-ea-group">

                                <div class="esfw-ea-row">
                                    <div class="esfw-ea-text">
                                        <span class="esfw-ea-label"><?php esc_html_e('Invoice PDF', 'elevatestore-for-woocommerce'); ?></span>
                                        <span class="esfw-ea-help"><?php esc_html_e('Adds the invoice as a PDF file.', 'elevatestore-for-woocommerce'); ?></span>
                                    </div>
                                    <label class="esfw-switch">
                                        <input
                                            type="checkbox"
                                            class="esfw-ea-doc-toggle"
                                            name="esfw_invoice_email_attachment_enabled"
                                            value="yes"
                                            <?php checked($esfw_invoice_email_attachment_enabled, 'yes'); ?>>
                                        <span class="esfw-slider"></span>
                                    </label>
                                </div>

                                <div class="esfw-ea-row">
                                    <div class="esfw-ea-text">
                                        <span class="esfw-ea-label"><?php esc_html_e('Delivery note PDF', 'elevatestore-for-woocommerce'); ?></span>
                                        <span class="esfw-ea-help"><?php esc_html_e('Adds the delivery note as a PDF file.', 'elevatestore-for-woocommerce'); ?></span>
                                    </div>
                                    <label class="esfw-switch">
                                        <input
                                            type="checkbox"
                                            class="esfw-ea-doc-toggle"
                                            name="esfw_delivery_note_email_attachment_enabled"
                                            value="yes"
                                            <?php checked($esfw_delivery_note_email_attachment_enabled, 'yes'); ?>>
                                        <span class="esfw-slider"></span>
                                    </label>
                                </div>

                                <div class="esfw-ea-row">
                                    <div class="esfw-ea-text">
                                        <span class="esfw-ea-label"><?php esc_html_e('Customer emails only', 'elevatestore-for-woocommerce'); ?></span>
                                        <span class="esfw-ea-help"><?php esc_html_e('Admin and other internal emails will not get the PDFs.', 'elevatestore-for-woocommerce'); ?></span>
                                    </div>
                                    <label class="esfw-switch">
                                        <input
                                            type="checkbox"
                                            name="esfw_email_customer_only"
                                            value="yes"
                                            <?php checked(get_option('esfw_email_customer_only', 'no'), 'yes'); ?>>
                                        <span class="esfw-slider"></span>
                                    </label>
                                </div>


                                <div class="esfw-ea-row">
                                    <div class="esfw-ea-text">
                                        <span class="esfw-ea-label"><?php esc_html_e('Show download links in email', 'elevatestore-for-woocommerce'); ?></span>
                                        <span class="esfw-ea-help"><?php esc_html_e('Adds invoice and delivery note links inside the email body.', 'elevatestore-for-woocommerce'); ?></span>
                                    </div>
                                    <label class="esfw-switch">
                                        <input
                                            type="checkbox"
                                            name="esfw_email_show_links"
                                            value="yes"
                                            <?php checked(get_option('esfw_email_show_links', 'yes'), 'yes'); ?>>
                                        <span class="esfw-slider"></span>
                                    </label>
                                </div>
                            </div>

                            <!-- Options (dimmed until a document is enabled) -->
                            <div class="esfw-ea-dependent<?php echo $esfw_any_doc_on ? '' : ' is-off'; ?>">

                                <div class="esfw-ea-group">
                                    <div class="esfw-ea-group-head">
                                        <div class="esfw-ea-group-title"><?php esc_html_e('Order statuses', 'elevatestore-for-woocommerce'); ?></div>
                                    </div>

                                    <div class="esfw-ea-chips" role="group" aria-label="<?php esc_attr_e('Order statuses', 'elevatestore-for-woocommerce'); ?>">
                                        <?php foreach ($esfw_email_status_options as $esfw_status => $esfw_status_label) : ?>
                                            <label class="esfw-ea-chip">
                                                <input
                                                    type="checkbox"
                                                    name="esfw_email_attachment_statuses[]"
                                                    value="<?php echo esc_attr($esfw_status); ?>"
                                                    <?php checked(in_array($esfw_status, $esfw_selected_statuses, true)); ?>>
                                                <span><?php echo esc_html($esfw_status_label); ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>

                                    <p class="esfw-ea-note" id="esfw-ea-status-note"></p>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Save Setting -->
    <div class="esfw-actions">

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