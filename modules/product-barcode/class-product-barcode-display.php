<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Frontend/order/email/invoice barcode display, gated per-location by the
 * esfw_barcode_location_* options. Mirrors the Product Code / Product Badge
 * Display class split: every "where does a barcode show" decision lives here,
 * separate from the settings/admin-preview logic in ESFW_Product_Barcode.
 */

class ESFW_Product_Barcode_Display
{

    /**
     * @param int $product_id
     * @param int|null $variation_id
     * @return string
     * @since 1.0.3
     */

    private function get_product_code($product_id, $variation_id = null)
    {
        static $cache = [];

        $cache_key = $variation_id ? 'v' . $variation_id : 'p' . $product_id;

        if (array_key_exists($cache_key, $cache)) {
            return $cache[$cache_key];
        }

        global $wpdb;

        if ($variation_id) {
            $cache[$cache_key] = (string) $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT product_code
                    FROM {$wpdb->prefix}esfw_product_codes
                    WHERE variation_id = %d
                    AND status != %s",
                    $variation_id,
                    'deleted'
                )
            );

            return $cache[$cache_key];
        }

        $cache[$cache_key] = (string) $wpdb->get_var(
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

        return $cache[$cache_key];
    }

    /**
     * Build barcode render args from the Advanced Settings options.
     * @return array
     * @since 1.0.3
     */

    private function get_render_args()
    {
        return [
            'show_text'  => get_option('esfw_barcode_show_text', 'yes') === 'yes',
        ];
    }

    /**
     * Render the barcode (plus optional Product Code / Product Name
     * captions) for a product, or '' if there's no valid code to render.
     *
     * @param int $product_id
     * @param int|null $variation_id
     * @return string
     * @since 1.0.3
     */

    private function render_barcode($product_id, $variation_id = null)
    {
        $code = $this->get_product_code($product_id, $variation_id);

        if (empty($code)) {
            return '';
        }

        if (ESFW_Barcode_Generator::validate($code) !== true) {
            return '';
        }

        $svg = wp_kses(
            ESFW_Barcode_Generator::generate_svg($code, $this->get_render_args()),
            ESFW_Barcode_Generator::get_allowed_svg_tags()
        );

        if (empty($svg)) {
            return '';
        }

        $captions = '';


        if (get_option('esfw_barcode_show_name') === 'yes') {
            $product = wc_get_product($variation_id ? $variation_id : $product_id);

            if ($product) {
                $captions .= '<span class="esfw-barcode-caption esfw-barcode-caption-name">' . esc_html($product->get_name()) . '</span>';
            }
        }

        $alignment = get_option('esfw_barcode_alignment', 'center');
        $alignment = in_array($alignment, ['left', 'center', 'right'], true) ? $alignment : 'center';
        $margin = max(0, (int) get_option('esfw_barcode_margin', 10));

        return ' <span class="esfw-barcode-preview-image esfw-barcode-align-' . esc_attr($alignment) . '" style="' . esc_attr('padding:' . $margin . 'px;') . '">' . $svg . $captions . '</span>';
    }

    /**
     * @since 1.0.3
     */

    public function __construct()
    {
        if (get_option('esfw_product_barcode') !== 'yes') {
            return;
        }

        if (get_option('esfw_barcode_location_product', 'yes') === 'yes') {
            add_action('woocommerce_single_product_summary', [$this, 'show_frontend_barcode'], 26);
            add_filter('woocommerce_available_variation', [$this, 'add_variation_barcode_data'], 10, 3);
        }

        if (get_option('esfw_barcode_location_admin_orders') === 'yes') {
            add_action('woocommerce_after_order_itemmeta', [$this, 'show_admin_order_barcode'], 10, 3);
        }

        if (get_option('esfw_barcode_location_invoice') === 'yes') {
            add_action('wpo_wcpdf_after_item_meta', [$this, 'show_invoice_barcode'], 10, 3);
        }

        if (get_option('esfw_barcode_location_my_account_orders') === 'yes') {
            add_action('woocommerce_my_account_my_orders_column_order-number', [$this, 'show_my_account_orders_barcode'], 10, 1);
        }

        add_action('wp_enqueue_scripts', [$this, 'enqueue_frontend_assets']);
    }

    /**
     * Self-enqueue frontend assets on pages where a barcode might actually
     * render, mirroring ESFW_Product_Badge::enqueue_styles()'s precedent.
     * Includes the shared script (not just the stylesheet) since the
     * found_variation/reset_data variation-swap handler it contains is
     * needed for variable-product barcodes on the single product page.
     * @since 1.0.3
     */

    public function enqueue_frontend_assets()
    {
        if (!is_shop() && !is_product_category() && !is_product_tag() && !is_product() && !is_cart() && !is_checkout() && !is_account_page()) {
            return;
        }

        wp_enqueue_style('esfw-admin-style', ESFW_URL . 'assets/css/admin.css', ['dashicons'], ESFW_VERSION);

        wp_enqueue_script(
            'esfw-frontend-script',
            ESFW_URL . 'assets/js/admin.js',
            ['jquery'],
            ESFW_VERSION,
            true
        );
    }

    /**
     * Display the barcode on the frontend product page for simple and
     * variable products. For variable products the wrapper always renders
     * (populated with the parent-level code's barcode, if any, otherwise
     * hidden) so the found_variation JS handler in admin.js has an element
     * to swap the barcode into when a variation is selected.
     * @since 1.0.3
     */

    public function show_frontend_barcode()
    {
        global $product;

        if (!$product) {
            return;
        }

        if ($product->is_type('variable')) {
            $parent_html = $this->render_barcode($product->get_id());

            echo '<div id="esfw-variation-barcode" class="esfw-barcode-preview-field"' . (empty($parent_html) ? ' style="display:none;"' : '') . '>';
            echo $parent_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- already wp_kses()'d in render_barcode().
            echo '</div>';

            return;
        }

        $html = $this->render_barcode($product->get_id());

        if (empty($html)) {
            return;
        }

        echo '<p class="esfw-barcode-preview-field">';
        echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- already wp_kses()'d in render_barcode().
        echo '</p>';
    }

    /**
     * Add the variation's barcode SVG to the variation data used on the
     * frontend, so JS can swap it in when a variation is selected.
     *
     * @param array $data
     * @param WC_Product $product
     * @param WC_Product_Variation $variation
     * @return array
     * @since 1.0.3
     */

    public function add_variation_barcode_data($data, $product, $variation)
    {
        $data['esfw_barcode_svg'] = $this->render_barcode($product->get_id(), $variation->get_id());

        return $data;
    }

    /**
     * Shop / category / tag archive loop.
     * @since 1.0.3
     */

    public function show_loop_barcode()
    {
        if (!is_shop() && !is_product_category() && !is_product_tag()) {
            return;
        }

        global $product;

        if (!$product) {
            return;
        }

        $html = $this->render_barcode($product->get_id());

        if (!empty($html)) {
            echo '<span class="esfw-barcode-preview-field esfw-barcode-loop">' . $html . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
    }

    /**
     * @param array $item_data
     * @param array $cart_item
     * @return array
     * @since 1.0.3
     */

    public function show_cart_barcode($item_data, $cart_item)
    {
        $html = $this->render_barcode($cart_item['product_id']);

        if (!empty($html)) {
            $item_data[] = [
                'key'   => __('Barcode', 'elevatestore-for-woocommerce'),
                'value' => $html,
            ];
        }

        return $item_data;
    }

    /**
     * @param string $quantity_html
     * @param array $cart_item
     * @param string $cart_item_key
     * @return string
     * @since 1.0.3
     */

    public function show_checkout_barcode($quantity_html, $cart_item, $cart_item_key)
    {
        $html = $this->render_barcode($cart_item['product_id']);

        if (!empty($html)) {
            $quantity_html .= '<br>' . $html;
        }

        return $quantity_html;
    }

    /**
     * @param int $item_id
     * @param WC_Order_Item_Product $item
     * @param WC_Product $product
     * @since 1.0.3
     */

    public function show_admin_order_barcode($item_id, $item, $product)
    {
        if (!is_a($item, 'WC_Order_Item_Product')) {
            return;
        }

        $product_id = $item->get_product_id();

        if (!$product_id) {
            return;
        }

        $html = $this->render_barcode($product_id, $item->get_variation_id());

        if (!empty($html)) {
            echo '<p>' . $html . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
    }

    /**
     * @param int $item_id
     * @param WC_Order_Item_Product $item
     * @param WC_Order $order
     * @param bool $plain_text
     * @since 1.0.3
     */

    public function handle_order_and_email_barcode($item_id, $item, $order, $plain_text)
    {
        if (is_admin()) {
            return;
        }

        $product_id = $item->get_product_id();

        if (!$product_id) {
            return;
        }

        $html = $this->render_barcode($product_id, $item->get_variation_id());

        if (empty($html)) {
            return;
        }
    }

    /**
     * @param string $template_type
     * @param array $item
     * @param WC_Order $order
     * @since 1.0.3
     */

    public function show_invoice_barcode($template_type, $item, $order)
    {
        if (!isset($item['product_id'])) {
            return;
        }

        $variation_id = isset($item['variation_id']) ? $item['variation_id'] : null;
        $html = $this->render_barcode($item['product_id'], $variation_id);

        if (!empty($html)) {
            echo '<div>' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
    }

    /**
     * My Account -> Orders list. One barcode per line item on that order.
     * @param WC_Order $order
     * @since 1.0.3
     */

    public function show_my_account_orders_barcode($order)
    {
        if (!is_a($order, 'WC_Order')) {
            return;
        }

        foreach ($order->get_items() as $item) {
            if (!is_a($item, 'WC_Order_Item_Product')) {
                continue;
            }

            $product_id = $item->get_product_id();

            if (!$product_id) {
                continue;
            }

            $html = $this->render_barcode($product_id, $item->get_variation_id());

            if (!empty($html)) {
                echo '<div class="esfw-barcode-preview-field">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            }
        }
    }
}
