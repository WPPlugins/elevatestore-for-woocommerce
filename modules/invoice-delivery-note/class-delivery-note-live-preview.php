<?php

if (!defined('ABSPATH')) {

    exit;
}


$esfw_invoice_data = ESFW_Invoice_Data::get_invoice_data(
    isset($esfw_invoice_order) ? $esfw_invoice_order : null
);

// Delivery note number: saved number for a real document, next number for the preview.
$esfw_delivery_note_number = str_replace(
    '{number}',
    (string) max(1, absint(get_option('esfw_delivery_note_next_number', 1))),
    (string) get_option('esfw_delivery_note_number_format', 'DN-{number}')
);

if (isset($esfw_invoice_record) && is_object($esfw_invoice_record)) {
    $esfw_delivery_note_number = $esfw_invoice_record->document_number;
}
$esfw_display_settings = ESFW_Invoice_Data::get_display_settings();


$esfw_delivery_title = get_option('esfw_delivery_note_title', 'Delivery Note');

$esfw_delivery_note_show_number = get_option('esfw_delivery_note_show_number','yes' );
        
$esfw_show_order_number = get_option('esfw_delivery_note_show_order_number', 'yes');

$esfw_show_order_date = get_option('esfw_delivery_note_show_order_date', 'yes');


$esfw_show_delivery_date = get_option('esfw_delivery_note_show_delivery_date', 'yes');

$esfw_show_delivery_time = get_option('esfw_delivery_note_show_delivery_time', 'yes');

if (
    'yes' !== get_option('esfw_delivery_pickup_scheduling', 'no')
    || 'yes' !== get_option('esfw_delivery_date_enabled', 'yes')
    || 'yes' !== get_option('esfw_delivery_location_invoice', 'no')
) {
    $esfw_show_delivery_date = 'no';
    $esfw_show_delivery_time = 'no';
}


$esfw_show_payment_method = get_option('esfw_delivery_note_show_payment_method', 'yes');

$esfw_show_shipping_method = get_option('esfw_delivery_note_show_shipping_method', 'yes');

$esfw_show_billing = get_option('esfw_delivery_note_show_billing_address', 'yes');

$esfw_show_shipping = get_option('esfw_delivery_note_show_shipping_address', 'yes');

$esfw_show_phone = get_option('esfw_delivery_note_show_phone', 'yes');

$esfw_show_email = get_option('esfw_delivery_note_show_email', 'yes');

$esfw_show_sku = get_option('esfw_delivery_note_show_sku', 'yes');

$esfw_show_product_code = get_option('esfw_delivery_note_show_product_code', 'yes');

$esfw_show_quantity = get_option('esfw_delivery_note_show_quantity', 'yes');

$esfw_show_customer_note = get_option('esfw_delivery_note_show_customer_note', 'yes');

$esfw_show_footer = get_option('esfw_delivery_note_show_footer', 'yes');

$esfw_customer_note = $esfw_invoice_data['customer_note'] ?? '';

$esfw_customer_name = $esfw_invoice_data['customer_name'] ?? '';

$esfw_billing_address = $esfw_invoice_data['billing_address'] ?? '';

$esfw_shipping_address = $esfw_invoice_data['shipping_address'] ?? '';

$esfw_customer_phone = $esfw_invoice_data['customer_phone'] ?? '';

$esfw_customer_email = $esfw_invoice_data['customer_email'] ?? '';

$esfw_order_number = $esfw_invoice_data['invoice_preview_order_number'] ?? '';

$esfw_order_date = $esfw_invoice_data['invoice_preview_order_date'] ?? '';

$esfw_delivery_date = $esfw_invoice_data['invoice_preview_delivery_date'] ?? '';

$esfw_delivery_time = $esfw_invoice_data['delivery_time'] ?? '';

$esfw_store_name = $esfw_invoice_data['store_name'] ?? get_bloginfo('name');

$esfw_store_address = $esfw_invoice_data['store_address'] ?? '';

$esfw_store_address_2 = $esfw_invoice_data['store_address_2'] ?? '';

$esfw_store_city = $esfw_invoice_data['store_city'] ?? '';

$esfw_store_state = $esfw_invoice_data['store_state'] ?? '';

$esfw_store_postcode = $esfw_invoice_data['store_postcode'] ?? '';

$esfw_store_country = $esfw_invoice_data['store_country'] ?? '';

$esfw_store_phone = $esfw_invoice_data['store_phone'] ?? '';

$esfw_store_email = $esfw_invoice_data['store_email'] ?? '';

$esfw_payment_method = $esfw_invoice_data['payment_method'] ?? '';

$esfw_shipping_method = $esfw_invoice_data['shipping_method'] ?? '';

$esfw_products = $esfw_invoice_data['invoice_products'] ?? [];
$esfw_show_price = get_option('esfw_delivery_note_show_price', 'no');

$esfw_show_discount = get_option('esfw_delivery_note_show_discount', 'no');
$esfw_store_address_parts = array_filter([

    $esfw_store_address,

    $esfw_store_address_2,

    $esfw_store_city,

    $esfw_store_state,

    $esfw_store_postcode,

    $esfw_store_country,

]);

$esfw_store_full_address = implode(', ', $esfw_store_address_parts);

/****************************
 * Desplay Setting
 ****************************/
$esfw_display_logo     = $esfw_display_settings['logo'];
$esfw_display_store_name = $esfw_display_settings['store_name'];
$esfw_display_address  = $esfw_display_settings['address'];
$esfw_display_phone    = $esfw_display_settings['phone'];
$esfw_display_email    = $esfw_display_settings['email'];
$esfw_display_website  = $esfw_display_settings['website'];
$esfw_show_store_details = get_option('esfw_delivery_note_show_store_details', 'yes');
$esfw_show_logo = get_option('esfw_delivery_note_show_logo', 'yes');
$esfw_logo_position    = $esfw_display_settings['logo_position'];


$esfw_primary_color = sanitize_hex_color($esfw_display_settings['primary_color'] ?? '') ?: '#7C3AED';
$esfw_footer_text     = $esfw_display_settings['footer_text'];

?>

<div class="esfw-delivery-note-document" style="--esfw-primary-color: <?php echo esc_attr($esfw_primary_color); ?>;">

    <header class="esfw-delivery-note-header" style="background: #FFFFFF; color: #111827;">

        <div class="esfw-delivery-note-brand">

            <?php if ($esfw_show_logo === 'yes') : ?>
                <div class="esfw-delivery-note-brand-mark">

                    <?php if (!empty($esfw_display_logo)) : ?>

                        <img
                            src="<?php echo esc_url($esfw_display_logo); ?>"
                            alt="<?php echo esc_attr($esfw_display_store_name); ?>"
                            style="max-width:120px; height:auto;">

                    <?php else : ?>

                        <?php
                        $esfw_store_initial = strtoupper(
                            substr(trim($esfw_display_store_name ?: get_bloginfo('name')), 0, 1)
                        );
                        ?>

                        <span>
                            <?php echo esc_html($esfw_store_initial ?: 'E'); ?>
                        </span>

                    <?php endif; ?>

                </div>
            <?php endif; ?>

            <div>

                <?php if ($esfw_display_store_name) : ?>
                    <div class="heading-two">
                        <?php echo esc_html($esfw_display_store_name); ?>
                    </div>
                <?php endif; ?>

            </div>

        </div>


        <div class="esfw-delivery-note-heading">

            <span class="esfw-delivery-note-head">ORDER DOCUMENT</span>

            <div class="heading-two"><?php echo esc_html($esfw_delivery_title); ?></div>

            <?php if ('yes' === $esfw_delivery_note_show_number && $esfw_delivery_note_number !== '') : ?>
                <p>
                    Delivery Note No.
                    <strong><?php echo esc_html($esfw_delivery_note_number); ?></strong>
                </p>
            <?php endif; ?>


            <?php if ($esfw_show_order_number === 'yes' && $esfw_order_number !== '') : ?>

                <p>
                    Order No.
                    <strong><?php echo esc_html($esfw_order_number); ?></strong>

                </p>

            <?php endif; ?>
            <?php if ($esfw_show_order_date === 'yes' && $esfw_order_date) : ?>

                <p>
                    ORDER DATE
                    <strong><?php echo esc_html($esfw_order_date); ?></strong>
                </p>

            <?php endif; ?>

        </div>

    </header>

    <div class="esfw-delivery-note-divider"></div>

    <section class="esfw-delivery-note-addresses">

        <div class="esfw-delivery-note-address">

            <span class="esfw-delivery-note-label">BILL TO</span>

            <span><?php echo esc_html($esfw_customer_name ?: 'Customer'); ?></span>

            <?php if ($esfw_show_billing === "yes" && $esfw_billing_address) : ?>
                <p><?php echo wp_kses_post($esfw_billing_address); ?></p>
            <?php endif; ?>

            <?php if ($esfw_show_phone === 'yes' && $esfw_customer_phone) : ?>
                <p><?php echo esc_html($esfw_customer_phone); ?></p>
            <?php endif; ?>

            <?php if ($esfw_show_email === 'yes' && $esfw_customer_email) : ?>
                <p><?php echo esc_html($esfw_customer_email); ?></p>
            <?php endif; ?>

            <?php if (
                get_option('esfw_delivery_note_show_shipping_address', 'yes') === 'yes'
                && !empty($esfw_shipping_address)
            ) : ?>
                <span class="esfw-delivery-note-label">Shipping Address :</span>
                <p><?php echo wp_kses_post($esfw_shipping_address); ?></p>
            <?php endif; ?>
        </div>

        <!-- Shop Details: independent of customer shipping toggle -->
        <div class="esfw-delivery-note-address esfw-delivery-note-shop-details">

            <span class="esfw-delivery-note-label">SHOP DETAILS</span>

            <?php if ($esfw_display_store_name) : ?>
                <strong><?php echo esc_html($esfw_display_store_name); ?></strong>
            <?php endif; ?>

            <?php if ($esfw_show_store_details === 'yes') : ?>

                <?php if ($esfw_display_address) : ?>
                    <p><?php echo esc_html($esfw_display_address); ?></p>
                <?php endif; ?>

                <?php if ($esfw_display_phone) : ?>
                    <p><?php echo esc_html($esfw_display_phone); ?></p>
                <?php endif; ?>

                <?php if ($esfw_display_email) : ?>
                    <p><?php echo esc_html($esfw_display_email); ?></p>
                <?php endif; ?>

                <?php if ($esfw_display_website) : ?>
                    <p><?php echo esc_html($esfw_display_website); ?></p>
                <?php endif; ?>

            <?php endif; ?>

        </div>

    </section>


    <?php
    $esfw_has_delivery_meta =
        ($esfw_show_delivery_date === 'yes' && !empty($esfw_delivery_date)) ||
        ($esfw_show_delivery_time === 'yes' && !empty($esfw_delivery_time)) ||
        ($esfw_show_shipping_method === 'yes' && !empty($esfw_shipping_method)) ||
        ($esfw_show_payment_method === 'yes' && !empty($esfw_payment_method));
    ?>

    <?php if ($esfw_has_delivery_meta) : ?>
        <section class="esfw-delivery-note-meta">

            <?php if ($esfw_show_delivery_date === 'yes' && !empty($esfw_delivery_date)) : ?>
                <div>
                    <span>DELIVERY DATE</span>
                    <strong><?php echo esc_html($esfw_delivery_date); ?></strong>
                </div>
            <?php endif; ?>

            <?php if ($esfw_show_delivery_time === 'yes' && !empty($esfw_delivery_time)) : ?>
                <div>
                    <span>DELIVERY TIME</span>
                    <strong><?php echo esc_html($esfw_delivery_time); ?></strong>
                </div>
            <?php endif; ?>

            <?php if ($esfw_show_shipping_method === 'yes' && !empty($esfw_shipping_method)) : ?>
                <div>
                    <span>SHIPPING METHOD</span>
                    <strong><?php echo esc_html($esfw_shipping_method); ?></strong>
                </div>
            <?php endif; ?>

            <?php if ($esfw_show_payment_method === 'yes' && !empty($esfw_payment_method)) : ?>
                <div>
                    <span>PAYMENT METHOD</span>
                    <strong><?php echo esc_html($esfw_payment_method); ?></strong>
                </div>
            <?php endif; ?>

        </section>
    <?php endif; ?>


    <section class="esfw-delivery-note-items">

        <div class="esfw-delivery-note-items-heading">

            <div>
                <span class="esfw-delivery-note-label">YOUR PACKAGE</span>
                <span>Items in your shipment</span>
            </div>

            <span class="esfw-delivery-note-items-count">

                <?php echo esc_html(count($esfw_products)); ?>

                <?php echo count($esfw_products) === 1 ? 'ITEM' : 'ITEMS'; ?>

            </span>

        </div>

        <table class="esfw-delivery-note-table">

            <thead>

                <tr>

                    <th>PRODUCT</th>

                    <?php if ($esfw_show_sku === 'yes') : ?>

                        <th>SKU</th>

                    <?php endif; ?>

                    <?php if ($esfw_show_product_code === 'yes') : ?>

                        <th>PRODUCT CODE</th>

                    <?php endif; ?>

                    <?php if ($esfw_show_quantity === 'yes') : ?>

                        <th class="esfw-delivery-note-qty">QTY</th>

                    <?php endif; ?>
                    <?php if ($esfw_show_discount === 'yes') : ?>
                        <th>Discount</th>
                    <?php endif; ?>

                    <?php if ($esfw_show_price === 'yes') : ?>
                        <th>Price</th>
                    <?php endif; ?>

                </tr>

            </thead>

            <tbody>

                <?php if (!empty($esfw_products)) : ?>

                    <?php foreach ($esfw_products as $esfw_product) : ?>

                        <?php

                        $esfw_product_name = $esfw_product['name'] ?? $esfw_product['product_name'] ?? 'Product';

                        $esfw_product_sku = $esfw_product['sku'] ?? '';

                        $esfw_product_code = $esfw_product['product_code'] ?? '';

                        $esfw_product_quantity = $esfw_product['quantity'] ?? 1;

                        $esfw_product_price = $esfw_product['price'] ?? '';

                        $esfw_product_discount = $esfw_product['discount'] ??  '';

                        ?>

                        <tr>

                            <td>

                                <strong class="esfw-delivery-note-product-name">

                                    <?php echo esc_html($esfw_product_name); ?>

                                </strong>

                            </td>

                            <?php if ($esfw_show_sku === 'yes') : ?>

                                <td><?php echo esc_html($esfw_product_sku ?: '—'); ?></td>


                            <?php endif; ?>

                            <?php if ($esfw_show_product_code === 'yes') : ?>
                                <td><?php echo esc_html($esfw_product_code ?: '—'); ?></td>

                            <?php endif; ?>

                            <?php if ($esfw_show_quantity === 'yes') : ?>

                                <td class="esfw-delivery-note-qty">

                                    <span><?php echo '&times; ' . esc_html($esfw_product_quantity); ?></span>

                                </td>

                            <?php endif; ?>


                            <?php if ($esfw_show_discount === 'yes') : ?>
                                <td>
                                    <?php
                                    $esfw_discount = (float) ($esfw_product['discount'] ?? 0);

                                    echo $esfw_discount > 0
                                        ? wp_kses_post(wc_price($esfw_discount))
                                        : '—';
                                    ?>
                                </td>
                            <?php endif; ?>

                            <?php if ($esfw_show_price === 'yes') : ?>
                                <td>
                                    <?php
                                    echo isset($esfw_product['price'])
                                        ? wp_kses_post(wc_price((float) $esfw_product['price']))
                                        : '—';
                                    ?>
                                </td>
                            <?php endif; ?>

                        </tr>

                    <?php endforeach; ?>

                <?php else : ?>

                    <tr>

                        <td colspan="4">Product details will appear here.</td>

                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </section>

    <?php if ($esfw_show_customer_note === 'yes' && trim($esfw_customer_note) !== '') : ?>

        <section class="esfw-delivery-note-customer-note">

            <span>Customer Note</span>

            <p><?php echo nl2br(esc_html($esfw_customer_note)); ?></p>

        </section>

    <?php endif; ?>

    <?php if ($esfw_show_footer === 'yes') : ?>
        <footer class="esfw-delivery-note-footer">

            <span class="esfw-delivery-note-footer-mark">✦</span>


            <span class="esfw-delivery-note-footer-store esfw-footer-message">

                <span><?php echo esc_html($esfw_footer_text); ?></span>
            </span>

            <span class="esfw-delivery-note-footer-store esfw-footer-name">

                <?php echo esc_html($esfw_display_store_name); ?>
            </span>

        </footer>

    <?php endif; ?>



</div>