<?php

if (! defined('ABSPATH')) {
    exit;
}

if ('yes' !== get_option('esfw_invoice_enabled', 'yes')) {
    return;
}

$esfw_invoice_data = ESFW_Invoice_Data::get_invoice_data(
    isset($esfw_invoice_order) ? $esfw_invoice_order : null
);

$esfw_display_settings = ESFW_Invoice_Data::get_display_settings();

/******************************* 
 *  Invoice Settings
 *******************************/

$esfw_invoice_settings = $esfw_invoice_data['esfw_invoice_settings'];

$esfw_invoice_title = $esfw_invoice_settings['title'];

$esfw_invoice_number_format = $esfw_invoice_settings['number_format'];

$esfw_invoice_next_number = $esfw_invoice_settings['next_number'];

$esfw_invoice_show_number = $esfw_invoice_settings['show_number'];

$esfw_invoice_show_date = $esfw_invoice_settings['show_date'];

$esfw_invoice_show_order_number = $esfw_invoice_settings['show_order_number'];

$esfw_invoice_show_order_date = $esfw_invoice_settings['show_order_date'];

$esfw_invoice_show_delivery_date = $esfw_invoice_settings['show_delivery_date'];

$esfw_invoice_show_delivery_time = $esfw_invoice_settings['show_delivery_time'];

if (
    'yes' !== get_option('esfw_delivery_pickup_scheduling', 'no')
    || 'yes' !== get_option('esfw_delivery_date_enabled', 'yes')
    || 'yes' !== get_option('esfw_delivery_location_invoice', 'no')
) {
    $esfw_invoice_show_delivery_date = 'no';
    $esfw_invoice_show_delivery_time = 'no';
}

/* Customer Settings */

$esfw_invoice_show_billing = $esfw_invoice_settings['show_billing'];

$esfw_invoice_show_shipping = $esfw_invoice_settings['show_shipping'];


$esfw_invoice_show_phone = $esfw_invoice_settings['show_phone'];

$esfw_invoice_show_email = $esfw_invoice_settings['show_email'];

/* Order Settings */

$esfw_invoice_show_payment_method = $esfw_invoice_settings['show_payment_method'];

$esfw_invoice_show_shipping_method = $esfw_invoice_settings['show_shipping_method'];

$esfw_invoice_show_customer_note = $esfw_invoice_settings['show_customer_note'];

/* Product Settings */

$esfw_invoice_show_sku = $esfw_invoice_settings['show_sku'];

$esfw_invoice_show_product_code = $esfw_invoice_settings['show_product_code'];

$esfw_invoice_show_barcode = $esfw_invoice_settings['show_barcode'];

$esfw_invoice_show_quantity = $esfw_invoice_settings['show_quantity'];

$esfw_invoice_show_price = $esfw_invoice_settings['show_price'];

$esfw_invoice_show_discount =  $esfw_invoice_settings['show_discount'];

$esfw_invoice_show_tax = $esfw_invoice_settings['show_tax'];

/* Tax Settings */

$esfw_invoice_show_tax_total = $esfw_invoice_settings['show_tax_total'];

$esfw_invoice_show_tax_rate = $esfw_invoice_settings['show_tax_rate'];

/* Invoice Number */

$esfw_invoice_number_format = trim((string) $esfw_invoice_number_format);

if ('' === $esfw_invoice_number_format) {
    $esfw_invoice_number_format = 'INV-{number}';
}

if (false !== strpos($esfw_invoice_number_format, '{number}')) {
    $esfw_invoice_preview_number = str_replace(
        '{number}',
        (string) $esfw_invoice_next_number,
        $esfw_invoice_number_format
    );
} else {
    $esfw_invoice_preview_number = $esfw_invoice_number_format . $esfw_invoice_next_number;
}
/* Invoice Date */

$esfw_invoice_preview_date = $esfw_invoice_data['invoice_preview_date'];

/* Saved invoice record: use its stored number and date. */

if (isset($esfw_invoice_record) && is_object($esfw_invoice_record)) {
    $esfw_invoice_preview_number = $esfw_invoice_record->document_number;
    $esfw_invoice_preview_date   = mysql2date('d/m/Y', $esfw_invoice_record->created_at, false);
}


/* Order Details */

$esfw_invoice_preview_order_number = $esfw_invoice_data['invoice_preview_order_number'];

$esfw_invoice_preview_order_date =  $esfw_invoice_data['invoice_preview_order_date'] ?? '';

$esfw_invoice_preview_delivery_date = $esfw_invoice_data['invoice_preview_delivery_date'];

$esfw_delivery_time = $esfw_invoice_data['delivery_time'];

/* Customer Details */

$esfw_customer_name = $esfw_invoice_data['customer_name'];

$esfw_billing_address = $esfw_invoice_data['billing_address'];

$esfw_shipping_address =  $esfw_invoice_data['shipping_address'];

$esfw_customer_phone = $esfw_invoice_data['customer_phone'];

$esfw_customer_email = $esfw_invoice_data['customer_email'];

/* Order Information */

$esfw_payment_method = $esfw_invoice_data['payment_method'];

$esfw_shipping_method = $esfw_invoice_data['shipping_method'];

$esfw_customer_note = $esfw_invoice_data['customer_note'];

/* Store Details */

$esfw_store_name =  $esfw_invoice_data['store_name'];

$esfw_store_address = $esfw_invoice_data['store_address'];

$esfw_store_address_2 =  $esfw_invoice_data['store_address_2'];

$esfw_store_city =  $esfw_invoice_data['store_city'];

$esfw_store_state =  $esfw_invoice_data['store_state'];

$esfw_store_postcode = $esfw_invoice_data['store_postcode'];

$esfw_store_country =  $esfw_invoice_data['store_country'];

$esfw_store_phone =  $esfw_invoice_data['store_phone'];

$esfw_store_email =  $esfw_invoice_data['store_email'];

/* Product Data */

$esfw_invoice_products =  $esfw_invoice_data['invoice_products'];

/* Tax Breakdown */

$esfw_invoice_tax_breakdown = $esfw_invoice_data['invoice_tax_breakdown'];

/* Product Totals */

$esfw_invoice_subtotal =  $esfw_invoice_data['invoice_subtotal'];

$esfw_invoice_discount = $esfw_invoice_data['invoice_discount'];

$esfw_invoice_shipping =   $esfw_invoice_data['invoice_shipping'];

$esfw_invoice_tax =   $esfw_invoice_data['invoice_tax'];

$esfw_invoice_total =   $esfw_invoice_data['invoice_total'];

/****************************
 * Desplay Setting
 ****************************/
$esfw_display_logo     = $esfw_display_settings['logo'];
$esfw_display_store_name = $esfw_display_settings['store_name'];
$esfw_display_address  = $esfw_display_settings['address'];
$esfw_display_phone    = $esfw_display_settings['phone'];
$esfw_display_email    = $esfw_display_settings['email'];
$esfw_display_website  = $esfw_display_settings['website'];
$esfw_show_store_details = get_option('esfw_invoice_show_store_details', 'yes');
$esfw_show_logo = get_option('esfw_invoice_show_logo', 'yes');
$esfw_logo_position    = $esfw_display_settings['logo_position'];

$esfw_primary_color = sanitize_hex_color($esfw_display_settings['primary_color'] ?? '') ?: '#7C3AED';
$esfw_footer_text      = $esfw_display_settings['footer_text'];
$esfw_show_terms       = $esfw_display_settings['show_terms'];
$esfw_terms_text       = $esfw_display_settings['terms'];
$esfw_show_return      = $esfw_display_settings['show_return'];
$esfw_return_policy    = $esfw_display_settings['return_policy'];


?>

<div class="esfw-invoice-live-preview esfw-delivery-note-document" style="--esfw-primary-color: <?php echo esc_attr($esfw_primary_color); ?>;">

    <!-- Header -->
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
                        <span><?php echo esc_html($esfw_store_initial ?: 'E'); ?></span>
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

            <div class="heading-two">
                <?php echo esc_html($esfw_invoice_title); ?>
            </div>

            <?php if ('yes' === $esfw_invoice_show_number) : ?>
                <p>
                    Invoice No. 
                    <strong><?php echo esc_html($esfw_invoice_preview_number); ?></strong>
                </p>
            <?php endif; ?>

            <?php if ('yes' === $esfw_invoice_show_date) : ?>
                <p>
                    Date 
                    <strong><?php echo esc_html($esfw_invoice_preview_date); ?></strong>
                </p>
            <?php endif; ?>

        </div>

    </header>

    <div class="esfw-delivery-note-divider"></div>
    <!-- Company / Customer -->

    <section class="esfw-delivery-note-addresses">

        <!-- Customer Address -->
        <div class="esfw-delivery-note-address">

            <span class="esfw-delivery-note-label">BILL TO</span>

            <?php if ($esfw_customer_name) : ?>
                <strong><?php echo esc_html($esfw_customer_name); ?></strong>
            <?php endif; ?>

            <?php if (
                'yes' === $esfw_invoice_show_billing
                && $esfw_billing_address
            ) : ?>
                <p><?php echo wp_kses_post($esfw_billing_address); ?></p>
            <?php endif; ?>

            <?php if (
                'yes' === $esfw_invoice_show_phone
                && $esfw_customer_phone
            ) : ?>
                <p><?php echo esc_html($esfw_customer_phone); ?></p>
            <?php endif; ?>

            <?php if (
                'yes' === $esfw_invoice_show_email
                && $esfw_customer_email
            ) : ?>
                <p><?php echo esc_html($esfw_customer_email); ?></p>
            <?php endif; ?>

            <?php if (
                'yes' === $esfw_invoice_show_shipping
                && $esfw_shipping_address
            ) : ?>
                <span class="esfw-delivery-note-label">Shipping Address :</span>
                <p><?php echo wp_kses_post($esfw_shipping_address); ?></p>
            <?php endif; ?>
        </div>

        <!-- Shop details: independent of Shipping toggle -->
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

    <!-- Order Information -->

    <?php
    $esfw_show_order_information =
        ('yes' === $esfw_invoice_show_order_number && !empty($esfw_invoice_preview_order_number))
        || ('yes' === $esfw_invoice_show_order_date && !empty($esfw_invoice_preview_order_date))
        || ('yes' === $esfw_invoice_show_delivery_date && !empty($esfw_invoice_preview_delivery_date))
        || ('yes' === $esfw_invoice_show_delivery_time && !empty($esfw_delivery_time));
    ?>

    <?php if ($esfw_show_order_information) : ?>

        <section class="esfw-delivery-note-meta">

            <?php if ('yes' === $esfw_invoice_show_order_number && !empty($esfw_invoice_preview_order_number)) : ?>
                <div>
                    <span>ORDER NUMBER</span>
                    <strong><?php echo '#' . esc_html(
                                $esfw_invoice_preview_order_number
                            ); ?></strong>
                </div>
            <?php endif; ?>

            <?php if ('yes' === $esfw_invoice_show_order_date && !empty($esfw_invoice_preview_order_date)) : ?>
                <div>
                    <span>ORDER DATE</span>
                    <strong><?php echo esc_html($esfw_invoice_preview_order_date); ?></strong>
                </div>
            <?php endif; ?>

            <?php if ('yes' === $esfw_invoice_show_delivery_date && !empty($esfw_invoice_preview_delivery_date)) : ?>
                <div>
                    <span>DELIVERY DATE</span>
                    <strong><?php echo esc_html($esfw_invoice_preview_delivery_date); ?></strong>
                </div>
            <?php endif; ?>

            <?php if ('yes' === $esfw_invoice_show_delivery_time && !empty($esfw_delivery_time)) : ?>
                <div>
                    <span>DELIVERY TIME</span>
                    <strong><?php echo esc_html($esfw_delivery_time); ?></strong>
                </div>
            <?php endif; ?>

        </section>

    <?php endif; ?>


    <!-- Products -->

    <?php

    $esfw_invoice_product_columns = 2;

    if ('yes' === $esfw_invoice_show_sku) {
        $esfw_invoice_product_columns++;
    }

    if ('yes' === $esfw_invoice_show_product_code) {
        $esfw_invoice_product_columns++;
    }

    if ('yes' === $esfw_invoice_show_barcode) {
        $esfw_invoice_product_columns++;
    }

    if ('yes' === $esfw_invoice_show_quantity) {
        $esfw_invoice_product_columns++;
    }

    if ('yes' === $esfw_invoice_show_price) {
        $esfw_invoice_product_columns++;
    }

    if ('yes' === $esfw_invoice_show_tax) {
        $esfw_invoice_product_columns++;
    }
    if ('yes' === $esfw_invoice_show_discount) {
        $esfw_invoice_product_columns++;
    }

    ?>

    <div class="esfw-invoice-products">

        <table class="esfw-invoice-products-table">

            <thead>

                <tr>

                    <th class="esfw-invoice-product-column">
                        <?php esc_html_e(
                            'Product',
                            'elevatestore-for-woocommerce'
                        ); ?>
                    </th>


                    <?php if ('yes' === $esfw_invoice_show_sku) : ?>

                        <th class="esfw-invoice-sku-column">

                            <?php esc_html_e(
                                'SKU',
                                'elevatestore-for-woocommerce'
                            ); ?>

                        </th>

                    <?php endif; ?>


                    <?php if (
                        'yes' === $esfw_invoice_show_product_code
                    ) : ?>

                        <th class="esfw-invoice-product-code-column">

                            <?php esc_html_e(
                                'Product Code',
                                'elevatestore-for-woocommerce'
                            ); ?>

                        </th>

                    <?php endif; ?>


                    <?php if (
                        'yes' === $esfw_invoice_show_barcode
                    ) : ?>

                        <th class="esfw-invoice-barcode-column">

                            <?php esc_html_e(
                                'Barcode',
                                'elevatestore-for-woocommerce'
                            ); ?>

                        </th>

                    <?php endif; ?>


                    <?php if (
                        'yes' === $esfw_invoice_show_quantity
                    ) : ?>

                        <th class="esfw-invoice-qty-column">

                            <?php esc_html_e(
                                'Qty',
                                'elevatestore-for-woocommerce'
                            ); ?>

                        </th>

                    <?php endif; ?>


                    <?php if (
                        'yes' === $esfw_invoice_show_price
                    ) : ?>

                        <th class="esfw-invoice-price-column">

                            <?php esc_html_e(
                                'Price',
                                'elevatestore-for-woocommerce'
                            ); ?>

                        </th>

                    <?php endif; ?>


                    <?php if (
                        'yes' === $esfw_invoice_show_tax
                    ) : ?>

                        <th class="esfw-invoice-tax-column">

                            <?php esc_html_e(
                                'Tax',
                                'elevatestore-for-woocommerce'
                            ); ?>

                        </th>

                    <?php endif; ?>

                    <?php if (
                        'yes' === $esfw_invoice_show_discount
                    ) : ?>

                        <th class="esfw-invoice-discount-column">

                            <?php esc_html_e(
                                'Discount',
                                'elevatestore-for-woocommerce'
                            ); ?>

                        </th>

                    <?php endif; ?>

                    <th class="esfw-invoice-total-column">

                        <?php esc_html_e(
                            'Total',
                            'elevatestore-for-woocommerce'
                        ); ?>

                    </th>

                </tr>

            </thead>


            <tbody>

                <?php if (! empty($esfw_invoice_products)) : ?>

                    <?php foreach (
                        $esfw_invoice_products as $esfw_product
                    ) : ?>

                        <tr>

                            <td class="esfw-invoice-product-column">

                                <div class="esfw-invoice-product-info">

                                    <div class="esfw-invoice-product-image-wrap">

                                        <?php if (
                                            ! empty($esfw_product['image'])
                                        ) : ?>

                                            <?php

                                            echo wp_get_attachment_image(
                                                $esfw_product['image'],
                                                'thumbnail',
                                                false,
                                                array(
                                                    'class' =>
                                                    'esfw-invoice-product-image',
                                                )
                                            );

                                            ?>

                                        <?php else : ?>

                                            <div class="esfw-invoice-product-image-placeholder">
                                                —
                                            </div>

                                        <?php endif; ?>

                                    </div>


                                    <div class="esfw-invoice-product-details">

                                        <strong>
                                            <?php echo esc_html(
                                                $esfw_product['name']
                                            ); ?>
                                        </strong>

                                    </div>

                                </div>

                            </td>


                            <?php if (
                                'yes' === $esfw_invoice_show_sku
                            ) : ?>

                                <td class="esfw-invoice-sku-column">

                                    <?php echo esc_html(
                                        $esfw_product['sku']
                                            ?: '—'
                                    ); ?>

                                </td>

                            <?php endif; ?>

                            <?php if (
                                'yes' === $esfw_invoice_show_product_code
                            ) : ?>

                                <td class="esfw-invoice-product-code-column">

                                    <?php echo esc_html(
                                        $esfw_product['product_code']
                                            ?: '—'
                                    ); ?>

                                </td>

                            <?php endif; ?>

                            <?php if ('yes' === $esfw_invoice_show_barcode) : ?>

                                <td class="esfw-invoice-barcode-cell esfw-invoice-barcode-column">

                                    <?php if (! empty($esfw_product['barcode'])) : ?>

                                        <?php
                                        echo wp_kses(
                                            $esfw_product['barcode'],
                                            array(
                                                'svg'  => array(
                                                    'xmlns'               => true,
                                                    'viewbox'             => true,
                                                    'width'               => true,
                                                    'height'              => true,
                                                    'class'               => true,
                                                    'role'                => true,
                                                    'aria-label'          => true,
                                                    'preserveaspectratio' => true,
                                                ),
                                                'g'    => array(
                                                    'fill'      => true,
                                                    'transform' => true,
                                                ),
                                                'rect' => array(
                                                    'x'      => true,
                                                    'y'      => true,
                                                    'width'  => true,
                                                    'height' => true,
                                                    'fill'   => true,
                                                    'class'  => true,
                                                ),
                                                'path' => array(
                                                    'd'    => true,
                                                    'fill' => true,
                                                ),
                                            )
                                        );
                                        ?>

                                    <?php else : ?>

                                        &mdash;

                                    <?php endif; ?>

                                </td>

                            <?php endif; ?>

                            <?php if (
                                'yes' === $esfw_invoice_show_quantity
                            ) : ?>

                                <td class="esfw-invoice-qty-column">

                                    <?php echo esc_html(
                                        $esfw_product['quantity']
                                    ); ?>

                                </td>

                            <?php endif; ?>


                            <?php if (
                                'yes' === $esfw_invoice_show_price
                            ) : ?>

                                <td>

                                    <?php echo wp_kses_post(
                                        wc_price($esfw_product['price'])
                                    ); ?>

                                </td>

                            <?php endif; ?>


                            <?php if (
                                'yes' === $esfw_invoice_show_tax
                            ) : ?>

                                <td>

                                    <?php echo wp_kses_post(
                                        wc_price($esfw_product['tax'])
                                    ); ?>

                                </td>

                            <?php endif; ?>

                            <?php if (
                                'yes' === $esfw_invoice_show_discount
                            ) : ?>

                                <td class="esfw-invoice-discount-column">

                                    <?php echo wp_kses_post(
                                        wc_price($esfw_product['discount'])
                                    ); ?>

                                </td>

                            <?php endif; ?>

                            <td class="esfw-invoice-product-total">

                                <?php echo wp_kses_post(
                                    wc_price($esfw_product['total'])
                                ); ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else : ?>

                    <tr>

                        <td
                            colspan="<?php echo esc_attr(
                                            $esfw_invoice_product_columns
                                        ); ?>"
                            class="esfw-invoice-no-products">

                            <?php esc_html_e(
                                'No order products available.',
                                'elevatestore-for-woocommerce'
                            ); ?>

                        </td>

                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>


    <!-- Bottom Section -->


    <div class="esfw-invoice-bottom-grid">

        <?php
        $esfw_show_payment_information =
            ('yes' === $esfw_invoice_show_payment_method && !empty($esfw_payment_method))
            || ('yes' === $esfw_invoice_show_shipping_method && !empty($esfw_shipping_method))
            || ('yes' === $esfw_invoice_show_customer_note && !empty($esfw_customer_note));
        ?>

        <?php if ($esfw_show_payment_information): ?>

            <div class="esfw-invoice-payment-box">

                <div class="esfw-invoice-section-title">
                    Payment Information
                </div>


                <?php if (
                    'yes' === $esfw_invoice_show_payment_method
                    && $esfw_payment_method
                ) : ?>

                    <p>

                        <strong>
                            Payment Method:
                        </strong>

                        <?php echo esc_html($esfw_payment_method); ?>

                    </p>

                <?php endif; ?>


                <?php if (
                    'yes' === $esfw_invoice_show_shipping_method
                    && $esfw_shipping_method
                ) : ?>

                    <p>

                        <strong>
                            Shipping Method:
                        </strong>

                        <?php echo esc_html($esfw_shipping_method); ?>

                    </p>

                <?php endif; ?>


                <?php if (
                    'yes' === $esfw_invoice_show_customer_note
                    && $esfw_customer_note
                ) : ?>

                    <p>

                        <strong>
                            Customer Note:
                        </strong>

                        <?php echo esc_html($esfw_customer_note); ?>

                    </p>

                <?php endif; ?>

            </div>

        <?php endif; ?>

        <div class="esfw-invoice-totals">


            <div>

                <span>
                    Subtotal
                </span>

                <strong>

                    <?php

                    echo wp_kses_post(
                        wc_price($esfw_invoice_subtotal)
                    );

                    ?>

                </strong>

            </div>


            <?php if (
                'yes' === $esfw_invoice_show_discount
                && $esfw_invoice_discount > 0
            ) : ?>

                <div>

                    <span>
                        Discount
                    </span>

                    <strong>

                        -<?php

                            echo wp_kses_post(
                                wc_price($esfw_invoice_discount)
                            );

                            ?>

                    </strong>

                </div>

            <?php endif; ?>


            <?php if ($esfw_invoice_shipping > 0) : ?>

                <div>

                    <span>
                        Shipping
                    </span>

                    <strong>

                        <?php

                        echo wp_kses_post(
                            wc_price($esfw_invoice_shipping)
                        );

                        ?>

                    </strong>

                </div>

            <?php endif; ?>


            <?php if (
                'yes' === $esfw_invoice_show_tax_total
                && $esfw_invoice_tax > 0
            ) : ?>

                <?php foreach (
                    $esfw_invoice_tax_breakdown as $esfw_tax_data
                ) : ?>

                    <div>

                        <span>

                            <?php echo esc_html(
                                $esfw_tax_data['label']
                            ); ?>


                            <?php if (
                                'yes' === $esfw_invoice_show_tax_rate
                                && $esfw_tax_data['rate'] > 0
                            ) : ?>

                                (<?php echo esc_html($esfw_tax_data['rate']); ?>%)

                            <?php endif; ?>

                        </span>


                        <strong>

                            <?php

                            echo wp_kses_post(
                                wc_price($esfw_tax_data['amount'])
                            );

                            ?>

                        </strong>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>


            <div class="esfw-invoice-grand-total">

                <span>
                    Total
                </span>

                <strong>

                    <?php

                    echo wp_kses_post(
                        wc_price($esfw_invoice_total)
                    );

                    ?>

                </strong>

            </div>

        </div>

    </div>

    <?php
    $esfw_has_terms_box  = ('yes' === $esfw_show_terms && '' !== trim((string) $esfw_terms_text));
    $esfw_has_return_box = ('yes' === $esfw_show_return && '' !== trim((string) $esfw_return_policy));
    ?>

    <?php if ($esfw_has_terms_box || $esfw_has_return_box) : ?>
        <div class="esfw-invoice-terms-row<?php echo ($esfw_has_terms_box && $esfw_has_return_box) ? ' esfw-terms-two' : ''; ?>">

            <!-- Terms -->

            <?php if ($esfw_has_terms_box) : ?>

                <div class="esfw-invoice-terms-box">
                    <div class="esfw-invoice-section-title">
                        Terms &amp; Conditions
                    </div>

                    <ul>
                        <li><?php echo nl2br(esc_html($esfw_terms_text)); ?></li>
                    </ul>
                </div>

            <?php endif; ?>

            <?php if ($esfw_has_return_box) : ?>
                <div class="esfw-invoice-terms-box">
                    <div class="esfw-invoice-section-title">
                        Return Policy
                    </div>
                    <ul>
                        <li>
                            <?php echo nl2br(esc_html($esfw_return_policy)); ?>
                        </li>
                    </ul>
                </div>
            <?php endif; ?>

        </div>
    <?php endif; ?>


    <!-- Footer -->

    <?php if (get_option('esfw_invoice_show_footer', 'yes') === 'yes') : ?>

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