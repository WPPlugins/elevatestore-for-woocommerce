<?php

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Invoice & Delivery note 
 * Version: 1.0.6
 */
class ESFW_Invoice_Data
{
    /************************************
     * Invoice Setting
     ************************************/
    public static function get_invoice_data($specific_order = null)
    {

        if ($specific_order instanceof WC_Order) {
            /*
             * A real invoice: use the order that was passed in.
             */
            $order = $specific_order;
        } else {
            /*
             * Live preview: use the latest order.
             */
            $orders = wc_get_orders(
                array(
                    'limit'   => 1,
                    'orderby' => 'date',
                    'order'   => 'DESC',
                )
            );

            $order = ! empty($orders) ? $orders[0] : false;
        }

        /*
         * Default order values.
         */
        $customer_name          = '';
        $billing_address        = '';
        $shipping_address       = '';
        $customer_phone         = '';
        $customer_email         = '';
        $payment_method         = '';
        $shipping_method        = '';
        $customer_note          = '';
        $delivery_time          = '';

        $invoice_preview_date           = current_time('d/m/Y');
        $invoice_preview_order_number   = '';
        $invoice_preview_order_date     = '';
        $invoice_preview_delivery_date  = '';

        $invoice_products = array();

        $invoice_tax_breakdown = array();

        $invoice_subtotal = 0;
        $invoice_discount = 0;
        $invoice_shipping = 0;
        $invoice_tax      = 0;
        $invoice_total    = 0;

        /*
         * Get order data.
         */
        if ($order instanceof WC_Order) {

            $customer_name = $order->get_formatted_billing_full_name();

            if (empty($customer_name)) {
                $customer_name = trim(
                    $order->get_billing_first_name() . ' ' .
                        $order->get_billing_last_name()
                );
            }

            $billing_address = $order->get_formatted_billing_address();
            $shipping_address = $order->get_formatted_shipping_address();

            $customer_phone = $order->get_billing_phone();
            $customer_email = $order->get_billing_email();

            $payment_method = $order->get_payment_method_title();
            $shipping_method = $order->get_shipping_method();

            $customer_note = $order->get_customer_note();

            /*
             * Order number.
             */
            $invoice_preview_order_number = $order->get_order_number();

            /*
             * Order date.
             */
            $order_date = $order->get_date_created();

            if ($order_date) {
                $invoice_preview_order_date = wc_format_datetime(
                    $order_date,
                    get_option('date_format')
                );
            }

            /*
             * Delivery date.
             */

            $invoice_preview_delivery_date = $order
                ? $order->get_meta('_esfw_delivery_date')
                : '';

            /*
             * Delivery time.
             */

            $delivery_start_time = $order
                ? $order->get_meta('_esfw_delivery_start_time')
                : '';

            $delivery_end_time = $order
                ? $order->get_meta('_esfw_delivery_end_time')
                : '';

            $delivery_time = '';

            if ($delivery_start_time && $delivery_end_time) {
                $delivery_time = sprintf(
                    '%s - %s',
                    gmdate('g:i A', strtotime($delivery_start_time)),
                    gmdate('g:i A', strtotime($delivery_end_time))
                );
            }

            /*
             * Products.
             */
            foreach ($order->get_items() as $item_id => $item) {

                $product = $item->get_product();

                if (! $product) {
                    continue;
                }

                $quantity = $item->get_quantity();

                $line_subtotal = (float) $item->get_subtotal();

                $line_total = (float) $item->get_total();

                $line_tax = (float) $item->get_total_tax();

                $discount = $line_subtotal - $line_total;

                $invoice_products[] = array(
                    'name' => $item->get_name(),

                    'sku' => $product->get_sku(),

                    'product_code' => self::get_product_code(
                        $product->get_id(),
                        $product->is_type('variation')
                            ? $product->get_id()
                            : 0
                    ),

                    'barcode' => self::esfw_invoice_get_barcode(
                        $product->get_id(),
                        $product->is_type('variation')
                            ? $product->get_id()
                            : 0
                    ),

                    'quantity' => $quantity,

                    'price' => $quantity > 0
                        ? $line_subtotal / $quantity
                        : $line_subtotal,

                    'discount' => $discount,

                    'tax' => $line_tax,

                    'total' => $line_total,

                    'image' => $product->get_image_id(),
                );

                /*
                 * Tax breakdown.
                 */
                $item_taxes = $item->get_taxes();

                if (
                    ! empty($item_taxes) &&
                    isset($item_taxes['total']) &&
                    is_array($item_taxes['total'])
                ) {

                    foreach ($item_taxes['total'] as $tax_id => $tax_amount) {

                        $tax_amount = (float) $tax_amount;

                        if (! isset($invoice_tax_breakdown[$tax_id])) {
                            $invoice_tax_breakdown[$tax_id] = array(
                                'label'  => '',
                                'rate'   => '',
                                'amount' => 0,
                            );
                        }

                        $invoice_tax_breakdown[$tax_id]['amount'] += $tax_amount;

                        $tax = WC_Tax::_get_tax_rate($tax_id);

                        if (! empty($tax)) {

                            if (empty($invoice_tax_breakdown[$tax_id]['label'])) {
                                $invoice_tax_breakdown[$tax_id]['label'] =
                                    isset($tax['tax_rate_name'])
                                    ? $tax['tax_rate_name']
                                    : '';
                            }

                            if (empty($invoice_tax_breakdown[$tax_id]['rate'])) {
                                $invoice_tax_breakdown[$tax_id]['rate'] =
                                    isset($tax['tax_rate'])
                                    ? $tax['tax_rate']
                                    : '';
                            }
                        }
                    }
                }
            }

            /*
             * Order totals.
             */
            $invoice_subtotal = (float) $order->get_subtotal();

            $invoice_discount = (float) $order->get_discount_total();

            $invoice_shipping = (float) $order->get_shipping_total();

            $invoice_tax = (float) $order->get_total_tax();

            $invoice_total = (float) $order->get_total();
        }

        /*
         * Store information.
         */
        $store_name = get_bloginfo('name');

        $store_address = get_option('woocommerce_store_address', '');

        $store_address_2 = get_option('woocommerce_store_address_2', '');

        $store_city = get_option('woocommerce_store_city', '');

        $store_state = get_option('woocommerce_default_state', '');

        $store_postcode = get_option('woocommerce_store_postcode', '');

        $store_country = get_option('woocommerce_default_country', '');

        $store_phone = get_option('woocommerce_store_phone', '');

        $store_email = get_option('admin_email');


        /*
         * =========================================================
         * INVOICE SETTINGS
         * =========================================================
         * Keep all invoice display settings in one place.
        */

        $esfw_invoice_settings = array(

            /*
             * Basic invoice settings.
             */
            'title' => get_option(
                'esfw_invoice_title',
                'Tax Invoice'
            ),

            'number_format' => get_option(
                'esfw_invoice_number_format',
                'INV-{number}'
            ),

            'next_number' => get_option(
                'esfw_invoice_next_number',
                1
            ),

            /*
             * Header information.
             */
            'show_number' => get_option(
                'esfw_invoice_show_number',
                'yes'
            ),

            'show_date' => get_option(
                'esfw_invoice_show_date',
                'yes'
            ),

            'show_order_number' => get_option(
                'esfw_invoice_show_order_number',
                'yes'
            ),

            'show_order_date' => get_option(
                'esfw_invoice_show_order_date',
                'yes'
            ),

            'show_delivery_date' => (
                'yes' === get_option('esfw_delivery_pickup_scheduling', 'no')
                && 'yes' === get_option('esfw_delivery_date_enabled', 'yes')
                && 'yes' === get_option('esfw_invoice_enabled', 'yes')
                && 'yes' === get_option('esfw_invoice_show_delivery_date', 'yes')
            ) ? 'yes' : 'no',

            'show_delivery_time' => (
                'yes' === get_option('esfw_delivery_pickup_scheduling', 'no')
                && 'yes' === get_option('esfw_delivery_date_enabled', 'yes')
                && 'yes' === get_option('esfw_invoice_enabled', 'yes')
                && 'yes' === get_option('esfw_invoice_show_delivery_time', 'yes')
            ) ? 'yes' : 'no',

            /*
             * Customer information.
             */
            'show_billing' => get_option(
                'esfw_invoice_show_billing',
                'yes'
            ),

            'show_shipping' => get_option(
                'esfw_invoice_show_shipping',
                'yes'
            ),

            'show_phone' => get_option(
                'esfw_invoice_show_phone',
                'yes'
            ),

            'show_email' => get_option(
                'esfw_invoice_show_email',
                'yes'
            ),

            /*
             * Order information.
             */
            'show_payment_method' => get_option(
                'esfw_invoice_show_payment_method',
                'yes'
            ),

            'show_shipping_method' => get_option(
                'esfw_invoice_show_shipping_method',
                'yes'
            ),

            'show_customer_note' => get_option(
                'esfw_invoice_show_customer_note',
                'yes'
            ),

            /*
             * Product table.
             */
            'show_sku' => get_option(
                'esfw_invoice_show_sku',
                'yes'
            ),


            'show_product_code' => (
                'yes' === get_option('esfw_invoice_enabled', 'yes')
                && 'yes' === get_option('esfw_product_code', 'no')
                && 'yes' === get_option('esfw_show_product_code_invoice', 'no')
                && 'yes' === get_option('esfw_invoice_show_product_code', 'yes')
            ) ? 'yes' : 'no',


            'show_barcode' => (
                'yes' === get_option('esfw_invoice_enabled', 'yes')
                && 'yes' === get_option('esfw_product_barcode', 'no')
                && 'yes' === get_option('esfw_barcode_location_invoice', 'no')
                && 'yes' === get_option('esfw_invoice_show_barcode', 'no')
            ) ? 'yes' : 'no',

            'show_quantity' => get_option(
                'esfw_invoice_show_quantity',
                'yes'
            ),

            'show_price' => get_option(
                'esfw_invoice_show_price',
                'yes'
            ),

            'show_discount' => get_option(
                'esfw_invoice_show_discount',
                'yes'
            ),

            'show_tax' => get_option(
                'esfw_invoice_show_tax',
                'yes'
            ),

            /*
             * Tax information.
             */
            'show_tax_total' => get_option(
                'esfw_invoice_show_tax_total',
                'yes'
            ),

            'show_tax_rate' => get_option(
                'esfw_invoice_show_tax_rate',
                'yes'
            ),
        );


        /*
        * =========================================================
        * RETURN ALL INVOICE DATA
        * =========================================================
        */

        return array(

            /*
             * WooCommerce order.
             */
            'order' => $order,

            /*
             * Preview dates / order information.
             */
            'invoice_preview_date' => $invoice_preview_date,

            'invoice_preview_order_number' => $invoice_preview_order_number,

            'invoice_preview_order_date' => $invoice_preview_order_date,

            'invoice_preview_delivery_date' => $invoice_preview_delivery_date,

            'delivery_time' => $delivery_time,

            /*
             * Customer information.
             */
            'customer_name' => $customer_name,

            'billing_address' => $billing_address,

            'shipping_address' => $shipping_address,

            'customer_phone' => $customer_phone,

            'customer_email' => $customer_email,

            /*
             * Order information.
             */
            'payment_method' => $payment_method,

            'shipping_method' => $shipping_method,

            'customer_note' => $customer_note,

            /*
             * Store information.
             */
            'store_name' => $store_name,

            'store_address' => $store_address,

            'store_address_2' => $store_address_2,

            'store_city' => $store_city,

            'store_state' => $store_state,

            'store_postcode' => $store_postcode,

            'store_country' => $store_country,

            'store_phone' => $store_phone,

            'store_email' => $store_email,

            /*
             * Products.
             */
            'invoice_products' => $invoice_products,

            /*
             * Tax.
             */
            'invoice_tax_breakdown' => $invoice_tax_breakdown,

            /*
             * Totals.
             */
            'invoice_subtotal' => $invoice_subtotal,

            'invoice_discount' => $invoice_discount,

            'invoice_shipping' => $invoice_shipping,

            'invoice_tax' => $invoice_tax,

            'invoice_total' => $invoice_total,

            'esfw_invoice_settings' => $esfw_invoice_settings,
        );
    }

    /*************************************
     * Delivery Note Setting
     *************************************/
    public static function get_delivery_note_settings()
    {
        $delivery_note_settings = array(

            'enabled' => get_option(
                'esfw_delivery_note_enabled',
                'yes'
            ),

            'title' => get_option(
                'esfw_delivery_note_title',
                'Delivery Note'
            ),

            'show_order_number' => get_option(
                'esfw_delivery_note_show_order_number',
                'yes'
            ),

            'show_order_date' => get_option(
                'esfw_delivery_note_show_order_date',
                'yes'
            ),

            'show_payment_method' => get_option(
                'esfw_delivery_note_show_payment_method',
                'yes'
            ),

            'show_shipping_address' => get_option(
                'esfw_delivery_note_show_shipping_address',
                'yes'
            ),

            'show_phone' => get_option(
                'esfw_delivery_note_show_phone',
                'yes'
            ),

            'show_email' => get_option(
                'esfw_delivery_note_show_email',
                'yes'
            ),

            'show_customer_note' => get_option(
                'esfw_delivery_note_show_customer_note',
                'yes'
            ),


            'show_product_code' => (
                'yes' === get_option('esfw_invoice_enabled', 'yes')
                && 'yes' === get_option('esfw_product_code', 'no')
                && 'yes' === get_option('esfw_show_product_code_invoice', 'no')
                && 'yes' === get_option('esfw_invoice_show_product_code', 'yes')
            ) ? 'yes' : 'no',

            'show_sku' => get_option(
                'esfw_delivery_note_show_sku',
                'yes'
            ),

            'show_barcode' => (
                'yes' === get_option('esfw_invoice_enabled', 'yes')
                && 'yes' === get_option('esfw_product_barcode', 'no')
                && 'yes' === get_option('esfw_barcode_location_invoice', 'no')
                && 'yes' === get_option('esfw_invoice_show_barcode', 'no')
            ) ? 'yes' : 'no',

            'show_quantity' => get_option(
                'esfw_delivery_note_show_quantity',
                'yes'
            ),


            'show_delivery_date' => (
                'yes' === get_option('esfw_delivery_note_enabled', 'yes')
                && 'yes' === get_option('esfw_delivery_pickup_scheduling', 'no')
                && 'yes' === get_option('esfw_delivery_date_enabled', 'yes')
                && 'yes' === get_option('esfw_delivery_location_invoice', 'no')
                && 'yes' === get_option('esfw_delivery_note_show_delivery_date', 'yes')
            ) ? 'yes' : 'no',

            'show_delivery_time' => (
                'yes' === get_option('esfw_delivery_note_enabled', 'yes')
                && 'yes' === get_option('esfw_delivery_pickup_scheduling', 'no')
                && 'yes' === get_option('esfw_delivery_date_enabled', 'yes')
                && 'yes' === get_option('esfw_delivery_location_invoice', 'no')
                && 'yes' === get_option('esfw_delivery_note_show_delivery_time', 'yes')
            ) ? 'yes' : 'no',



            'show_price' => get_option(
                'esfw_delivery_note_show_price',
                'no'
            ),

            'show_discount' => get_option(
                'esfw_delivery_note_show_discount',
                'no'
            ),

            'show_tax' => get_option(
                'esfw_delivery_note_show_tax',
                'no'
            ),

            'show_total' => get_option(
                'esfw_delivery_note_show_total',
                'no'
            ),


        );
        return $delivery_note_settings;
    }

    /************************************
     * Desplay Setting
     ************************************/
    public static function get_display_settings()
    {
        return array(
            'logo' => get_option('esfw_invoice_display_logo', ''),
            'store_name' => get_option('esfw_invoice_display_store_name', get_bloginfo('name')),
            'address' => get_option('esfw_invoice_display_address', get_option('woocommerce_store_address', '')),
            'phone' => get_option('esfw_invoice_display_phone', get_option('woocommerce_store_phone', '')),
            'email' => get_option('esfw_invoice_display_email', get_option('admin_email', '')),
            'website' => get_option('esfw_invoice_display_website', home_url()),
            'logo_position' => get_option('esfw_invoice_logo_position', 'left'),



            'footer_text' => get_option('esfw_invoice_footer_text', 'Thank you for shopping with ElevateStore!'),
            'show_terms' => get_option('esfw_invoice_tab_show_terms', 'yes'),
            'terms' => get_option('esfw_invoice_terms', ''),
            'show_return' => get_option('esfw_invoice_show_return', 'no'),
            'return_policy' => get_option('esfw_invoice_return_policy', ''),

            'primary_color' => get_option('esfw_invoice_primary_color',  '#7C3AED'),
            'paper_size' => get_option('esfw_invoice_paper_size', 'a4'),

        );
    }

    /*************************************
     * Product Code Fetched
     *************************************/
    private static function get_product_code(
        $product_id,
        $variation_id = 0
    ) {

        global $wpdb;

        if ($variation_id) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads the plugin's own Product Code table for the invoice.
            $product_code = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT product_code
                FROM {$wpdb->prefix}esfw_product_codes
                WHERE variation_id = %d
                AND status != %s",
                    $variation_id,
                    'deleted'
                )
            );

            if (! empty($product_code)) {
                return (string) $product_code;
            }
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads the plugin's own Product Code table for the invoice.
        $product_code = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT product_code
            FROM {$wpdb->prefix}esfw_product_codes
            WHERE product_id = %d
            AND variation_id IS NULL
            AND status != %s",
                $product_id,
                'deleted'
            )
        );

        if (! empty($product_code)) {
            return (string) $product_code;
        }

        return '';
    }

    /*************************************
     * Barco Fetched
     *************************************/
    private static function esfw_invoice_get_barcode(
        $product_id,
        $variation_id = 0
    ) {

        $product_id = absint($product_id);
        $variation_id = absint($variation_id);

        if (! $product_id) {
            return '';
        }

        $barcode_product_id = $variation_id
            ? $variation_id
            : $product_id;

        $product = wc_get_product($barcode_product_id);

        if (! $product) {
            return '';
        }

        if ($product->is_type('variation')) {

            $variation_id = $product->get_id();
            $parent_id = $product->get_parent_id();
        } else {

            $parent_id = $product->get_id();
        }

        global $wpdb;

        $code = '';

        if ($variation_id) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads the plugin's own Product Code table for the barcode.
            $code = (string) $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT product_code
                FROM {$wpdb->prefix}esfw_product_codes
                WHERE variation_id = %d
                AND status != %s",
                    $variation_id,
                    'deleted'
                )
            );
        }

        if ($code === '') {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads the plugin's own Product Code table for the barcode.
            $code = (string) $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT product_code
                FROM {$wpdb->prefix}esfw_product_codes
                WHERE product_id = %d
                AND variation_id IS NULL
                AND status != %s",
                    $parent_id,
                    'deleted'
                )
            );
        }

        if ($code === '') {
            $code = (string) $product->get_sku();
        }

        if ($code === '') {
            return '';
        }

        if (! class_exists('ESFW_Barcode_Generator')) {
            return '';
        }

        $barcode_type = ESFW_Barcode_Generator::get_current_type();

        $barcode_value = $code;

        if ($barcode_type === 'qrcode') {

            $qr_product = $product;

            if ($qr_product->is_type('variation')) {
                $qr_product = wc_get_product(
                    $qr_product->get_parent_id()
                );
            }

            if (! $qr_product) {
                return '';
            }

            $barcode_value = (string) $qr_product->get_permalink();

            if (
                $barcode_value === ''
                || ! class_exists('ESFW_QRCode_Generator')
            ) {
                return '';
            }
        }

        $resolved = ESFW_Barcode_Generator::get_compatible_value(
            $barcode_value,
            $barcode_type,
            $barcode_product_id
        );

        if (empty($resolved['value'])) {
            return '';
        }

        $show_text = get_option(
            'esfw_barcode_show_text',
            'yes'
        ) === 'yes';

        if ($barcode_type === 'qrcode') {
            $show_text = false;
        }

        $svg = ESFW_Barcode_Generator::generate_svg(
            $resolved['value'],
            array(
                'show_text' => $show_text,
            ),
            $barcode_type
        );

        if (empty($svg)) {
            return '';
        }

        // QR is square, normal barcodes are wide: each gets its own size class.
        $svg = preg_replace(
            '/class="esfw-barcode"/',
            'qrcode' === $barcode_type
                ? 'class="esfw-barcode esfw-barcode-qr"'
                : 'class="esfw-barcode esfw-barcode-linear"',
            $svg,
            1
        );

        return wp_kses(
            $svg,
            ESFW_Barcode_Generator::get_allowed_svg_tags()
        );
    }
}
