<?php

if (!defined('ABSPATH')) {
    exit;
}

class ESFW_Product_Code_Display
{

    /**
     * Get the product code for a given product ID.
     *
     * @param int $product_id The product ID.
     * @return string The product code.
     * @since 1.0.0
     */

    private function get_product_code($product_id)
    {
        static $cache = [];

        if (array_key_exists($product_id, $cache)) {
            return $cache[$product_id];
        }

        global $wpdb;

        $cache[$product_id] = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table, cached per request in a static variable.
            $wpdb->prepare(
                "SELECT product_code
            FROM {$wpdb->prefix}esfw_product_codes
            WHERE product_id = %d
            AND status != %s",
                $product_id,
                'deleted'
            )
        );

        return $cache[$product_id];
    }

    /**
     * Constructor for the ESFW_Product_Code_Display class.
     *
     * Initializes the class and sets up the necessary hooks for displaying product codes in various locations.
     * @since 1.0.0
     */

    public function __construct()
    {
        if (get_option('esfw_product_code') !== 'yes') {
            return;
        }

        // This filter is used to display the product code in the cart item data.
        if (get_option('esfw_show_product_code_cart') === 'yes') {
            add_filter(
                'woocommerce_get_item_data',
                [$this, 'show_cart_product_code'],
                10,
                2
            );
        }

        // This filter is used to display the product code in the checkout page.
        if (get_option('esfw_show_product_code_checkout') === 'yes') {
            add_filter(
                'woocommerce_checkout_cart_item_quantity',
                [$this, 'show_checkout_product_code'],
                10,
                3
            );
        }

        // This action is used to display the product code in the admin order details.
        add_action(
            'woocommerce_after_order_itemmeta',
            [$this, 'show_admin_order_product_code'],
            10,
            3
        );

        // This action is used to display the product code in the order details and emails.
        if (
            get_option('esfw_show_product_code_order_details') === 'yes' ||
            get_option('esfw_show_product_code_order_emails') === 'yes'
        ) {
            add_action(
                'woocommerce_order_item_meta_end',
                [$this, 'handle_order_and_email_product_code'],
                10,
                4
            );
        }

        // This action is used to display the product code in the invoice.
        if (get_option('esfw_show_product_code_invoice') === 'yes') {
            add_action(
                'wpo_wcpdf_after_item_meta',
                [$this, 'show_invoice_product_code'],
                10,
                3
            );
        }
    }

    /**
     * Handle the display of product codes in order details and emails.
     *
     * @param int $item_id The order item ID.
     * @param WC_Order_Item_Product $item The order item object.
     * @param WC_Order $order The order object.
     * @param bool $plain_text Whether the email is in plain text format.
     * @return void
     * @since 1.0.0
     */

    public function handle_order_and_email_product_code($item_id, $item, $order, $plain_text)
    {
        if (is_admin()) {
            return;
        }

        $field_title = get_option('esfw_field_title', 'Product Code');
        $product_id = $item->get_product_id();

        if (!$product_id) {
            return;
        }

        $product_code = $this->get_product_code($product_id);

        if (empty($product_code)) {
            return;
        }

        // Email output
        if (did_action('woocommerce_email_header')) {
            if (get_option('esfw_show_product_code_order_emails') === 'yes') {
                echo '<p><strong>' .
                    esc_html($field_title) .
                    ':</strong> ' .
                    esc_html($product_code) .
                    '</p>';
            }
        } else {
            // Frontend order details
            if (get_option('esfw_show_product_code_order_details') === 'yes') {
                echo '<p><strong>' .
                    esc_html($field_title) .
                    ':</strong> ' .
                    esc_html($product_code) .
                    '</p>';
            }
        }
    }

    /**
     * Show the product code in the checkout page.
     *
     * @param string $quantity_html The quantity HTML.
     * @param array $cart_item The cart item data.
     * @param string $cart_item_key The cart item key.
     * @return string The modified quantity HTML with the product code.
     * @since 1.0.0
     */

    public function show_checkout_product_code($quantity_html, $cart_item, $cart_item_key)
    {
        $field_title = get_option('esfw_field_title', 'Product Code');
        $product_id = $cart_item['product_id'];
        $product_code = $this->get_product_code($product_id);

        if (!empty($product_code)) {
            $quantity_html .= '<br><small><strong>' .
                esc_html($field_title) .
                ':</strong> '
                . esc_html($product_code) .
                '</small>';
        }

        return $quantity_html;
    }

    /**
     * Show the product code in the cart page.
     *
     * @param array $item_data The item data.
     * @param array $cart_item The cart item data.
     * @return array The modified item data with the product code.
     * @since 1.0.0
     */

    public function show_cart_product_code($item_data, $cart_item)
    {
        $field_title = get_option('esfw_field_title', 'Product Code');
        $product_id = $cart_item['product_id'];
        $product_code = $this->get_product_code(
            $product_id
        );

        if (!empty($product_code)) {
            $item_data[] = [
                'key' => $field_title,
                'value' => $product_code,
            ];
        }

        return $item_data;
    }

    /**
     * Show the product code in the invoice.
     *
     * @param string $template_type The template type.
     * @param array $item The order item data.
     * @param WC_Order $order The order object.
     * @return void
     * @since 1.0.0
     */

    public function show_invoice_product_code($template_type, $item, $order)
    {
        if (!is_object($order) || !is_array($item)) {
            return;
        }

        $product_id = isset($item['product_id']) ? absint($item['product_id']) : 0;
        $variation_id = isset($item['variation_id']) ? absint($item['variation_id']) : 0;

        // Variation-specific Product Codes must win over the parent product code.
        $product_code = $variation_id
            ? $this->get_product_code($variation_id)
            : '';

        if ($product_code === '' && $product_id) {
            $product_code = $this->get_product_code($product_id);
        }

        // Keep invoices useful for products that do not have an ESFW Product
        // Code, while never overriding an existing ESFW Product Code.
        if ($product_code === '') {
            $product = $variation_id ? wc_get_product($variation_id) : wc_get_product($product_id);

            if ($product) {
                $product_code = (string) $product->get_sku();
            }
        }

        if ($product_code === '') {
            return;
        }

        $field_title = get_option('esfw_field_title', 'Product Code');

        echo '<div><strong>' .
            esc_html($field_title) .
            ':</strong> ' .
            esc_html($product_code) .
            '</div>';
    }

    /**
     * Show the product code in the admin order details.
     *
     * @param int $item_id The order item ID.
     * @param WC_Order_Item_Product $item The order item object.
     * @param WC_Product $product The product object.
     * @return void
     * @since 1.0.0
     */

    public function show_admin_order_product_code($item_id, $item, $product)
    {
        /*
     * Order Details toggle OFF = absolutely no Product Code
     * in WooCommerce Admin Order Details.
     */
        if (get_option('esfw_show_product_code_order_details') !== 'yes') {
            return;
        }

        if (!is_a($item, 'WC_Order_Item_Product')) {
            return;
        }

        $field_title = get_option('esfw_field_title', 'Product Code');
        $product_id  = $item->get_product_id();

        if (!$product_id) {
            return;
        }

        $product_code = $this->get_product_code($product_id);

        if (empty($product_code)) {
            return;
        }

        echo '<p class="esfw-admin-order-product-code">';
        echo '<strong>' .
            esc_html($field_title) .
            ':</strong> ' .
            esc_html($product_code);
        echo '</p>';
    }
}
