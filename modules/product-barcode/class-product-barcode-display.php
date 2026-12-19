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
            $cache[$cache_key] = (string) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table, cached per request in a static variable.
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

        $cache[$cache_key] = (string) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table, cached per request in a static variable.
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

    /**
     * Resolve the frontend product URL used by Print and PDF Invoice QR codes.
     *
     * @param int $product_id_or_variation_id Product or variation ID.
     * @return string Validated product URL, or empty string.
     * @since 1.0.4
     */
    private function get_qr_payload_url($product_id_or_variation_id)
    {
        $product = wc_get_product(absint($product_id_or_variation_id));

        if (!$product) {
            return '';
        }

        if ($product->is_type('variation')) {
            $product = wc_get_product($product->get_parent_id());
        }

        if (!$product) {
            return '';
        }

        $url = (string) $product->get_permalink();

        return ($url !== '' && ESFW_QRCode_Generator::validate($url) === true)
            ? $url
            : '';
    }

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

        $barcode_type = ESFW_Barcode_Generator::get_current_type();
        $barcode_value = $code;

        // QR codes use the frontend product URL as their payload.
        if ($barcode_type === 'qrcode') {
            $qr_url = $this->get_qr_payload_url($variation_id ? $variation_id : $product_id);

            if ($qr_url === '') {
                return '';
            }

            // Pass the product URL directly to the QR encoder.
            $barcode_value = $qr_url;
        }

        $resolved = ESFW_Barcode_Generator::get_compatible_value(
            $barcode_value,
            $barcode_type,
            $variation_id ? $variation_id : $product_id
        );

        if ($resolved['value'] === '') {
            return '';
        }

        $render_args = $this->get_render_args();

        // Do not print the QR URL as human-readable text.
        if ($barcode_type === 'qrcode') {
            $render_args['show_text'] = false;
        }

        $svg = wp_kses(
            ESFW_Barcode_Generator::generate_svg(
                $resolved['value'],
                $render_args,
                ESFW_Barcode_Generator::get_current_type()
            ),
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
        // Allow Invoice Product Code to enable barcode output in PDF invoices.
        if (get_option('esfw_product_barcode') !== 'yes') {
            return;
        }

        if (
            get_option('esfw_barcode_location_invoice') === 'yes'

        ) {
            add_action('wpo_wcpdf_after_item_meta', [$this, 'show_invoice_barcode'], 10, 3);
        }



        if (get_option('esfw_barcode_location_product', 'yes') === 'yes') {
            add_action('woocommerce_single_product_summary', [$this, 'show_frontend_barcode'], 26);
            add_filter('woocommerce_available_variation', [$this, 'add_variation_barcode_data'], 10, 3);
        }

        if (get_option('esfw_barcode_location_admin_orders') === 'yes') {
            add_action('woocommerce_after_order_itemmeta', [$this, 'show_admin_order_barcode'], 10, 3);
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
                'key'   => get_option('esfw_barcode_label', 'Barcode'),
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
        if (!is_object($order) || !is_a($order, 'WC_Order')) {
            return;
        }

        // WPO's current Simple template supplies an associative item array
        // containing product/product_id/variation_id. Older versions and some
        // custom templates can pass a WooCommerce order-item object instead.
        // Resolve both forms so the invoice integration is not template-shape
        // dependent.
        $product = null;
        $product_id = 0;
        $variation_id = 0;

        if (is_array($item)) {
            if (isset($item['product']) && is_a($item['product'], 'WC_Product')) {
                $product = $item['product'];
            }

            $product_id = isset($item['product_id']) ? absint($item['product_id']) : 0;
            $variation_id = isset($item['variation_id']) ? absint($item['variation_id']) : 0;

            if (!$product && isset($item['item']) && is_a($item['item'], 'WC_Order_Item_Product')) {
                $product = $item['item']->get_product();
                $product_id = $item['item']->get_product_id();
                $variation_id = $item['item']->get_variation_id();
            }
        } elseif (is_a($item, 'WC_Order_Item_Product')) {
            $product = $item->get_product();
            $product_id = $item->get_product_id();
            $variation_id = $item->get_variation_id();
        }

        if (!$product && $variation_id) {
            $product = wc_get_product($variation_id);
        }

        if (!$product && $product_id) {
            $product = wc_get_product($product_id);
        }

        if (!$product) {
            return;
        }

        $product_id = $product->get_id();
        if ($product->is_type('variation')) {
            $variation_id = $product_id;
            $parent_id = $product->get_parent_id();
        } else {
            $parent_id = $product_id;
        }

        // The stored ESFW Product Code is the source value for linear barcode
        // types. A variation code takes precedence over its parent code.
        $code = $this->get_product_code($parent_id, $variation_id ?: null);
        if ($code === '') {
            $code = $this->get_product_code($parent_id);
        }

        // Keep the invoice useful when a product has no ESFW code but has a
        // WooCommerce SKU. This mirrors the existing invoice product-code
        // behavior without changing stored data.
        if ($code === '') {
            $code = (string) $product->get_sku();
        }

        if ($code === '') {
            return;
        }

        $barcode_type = ESFW_Barcode_Generator::get_current_type();
        $barcode_value = $code;

        if ($barcode_type === 'qrcode') {
            // Use the exact same payload resolver as Print QR. This keeps the
            // PDF and Print paths on one source of truth for product URL,
            // variation handling, validation and encoded data.
            $qr_url = $this->get_qr_payload_url($product->get_id());

            if ($qr_url === '') {
                return;
            }

            $barcode_value = $qr_url;
        }

        $resolved = ESFW_Barcode_Generator::get_compatible_value(
            $barcode_value,
            $barcode_type,
            $product_id
        );

        if ($resolved['value'] === '') {
            return;
        }

        $show_text = get_option('esfw_barcode_show_text', 'yes') === 'yes';

        // mPDF's HTML parser is more reliable with ordinary HTML boxes/tables
        // than inline SVG in a table cell. Render the exact same generated
        // barcode data as PDF-safe HTML instead of depending on the PDF
        // renderer's SVG support. The barcode generator remains the single
        // source of truth for the encoded value.
        $pdf_barcode = $this->render_pdf_barcode(
            $resolved['value'],
            $barcode_type,
            $show_text
        );

        if ($pdf_barcode === '') {
            return;
        }

        $alignment = get_option('esfw_barcode_alignment', 'center');
        $alignment = in_array($alignment, ['left', 'center', 'right'], true) ? $alignment : 'center';
        $margin = max(0, (int) get_option('esfw_barcode_margin', 10));
        $show_name = get_option('esfw_barcode_show_name', 'no') === 'yes';

        $invoice_html = '<div class="esfw-pdf-barcode esfw-barcode-align-' . esc_attr($alignment) . '" '
            . 'style="margin-top:3pt;margin-bottom:3pt;padding:' . esc_attr((string) $margin) . 'px;'
            . 'text-align:' . esc_attr($alignment) . ';line-height:1;page-break-inside:avoid;">'
            . $pdf_barcode;

        if ($show_name) {
            $invoice_html .= '<div style="font-size:8pt;line-height:1.1;margin-top:2pt;text-align:' . esc_attr($alignment) . ';">'
                . esc_html($product->get_name())
                . '</div>';
        }

        $invoice_html .= '</div>';

        echo $invoice_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- generated PDF-safe barcode HTML.
    }

    /**
     * Render a barcode as PDF-safe HTML.
     * Linear barcodes use a compact table; QR codes use the encoder matrix.
     *
     * @param string $value Barcode payload.
     * @param string $type Barcode type.
     * @param bool $show_text Whether the human-readable value should be shown.
     * @return string
     * @since 1.0.4
     */
    private function render_pdf_barcode($value, $type, $show_text)
    {
        if ($type === 'qrcode') {
            // Build the PDF QR from the same module matrix used by the QR encoder.
            // Keep a standard quiet zone and fixed square modules for reliable scanning.
            $modules = ESFW_QR_Encoder::get_modules((string) $value);

            if (!is_array($modules) || empty($modules)) {
                return '';
            }

            $module_count = count($modules);
            $quiet_zone = 4;
            $module_pt = 2.25;
            $grid_size = $module_count + ($quiet_zone * 2);
            $dimension_pt = $grid_size * $module_pt;

            $html = '<table cellpadding="0" cellspacing="0" border="0" '
                . 'style="border-collapse:collapse;border-spacing:0;table-layout:fixed;'
                . 'width:' . esc_attr((string) $dimension_pt) . 'pt;'
                . 'height:' . esc_attr((string) $dimension_pt) . 'pt;'
                . 'margin:0;padding:0;line-height:0;font-size:0;page-break-inside:avoid;">';

            for ($row_index = 0; $row_index < $grid_size; $row_index++) {
                $html .= '<tr style="height:' . esc_attr((string) $module_pt) . 'pt;">';

                for ($col_index = 0; $col_index < $grid_size; $col_index++) {
                    $module_row = $row_index - $quiet_zone;
                    $module_col = $col_index - $quiet_zone;

                    $dark = (
                        $module_row >= 0
                        && $module_row < $module_count
                        && $module_col >= 0
                        && $module_col < $module_count
                        && !empty($modules[$module_row][$module_col])
                    );

                    $background = $dark ? '#000000' : '#FFFFFF';

                    $html .= '<td style="width:' . esc_attr((string) $module_pt) . 'pt;'
                        . 'height:' . esc_attr((string) $module_pt) . 'pt;'
                        . 'min-width:' . esc_attr((string) $module_pt) . 'pt;'
                        . 'padding:0;margin:0;border:0;'
                        . 'background-color:' . $background . ';'
                        . 'font-size:0;line-height:0;">&#160;</td>';
                }

                $html .= '</tr>';
            }

            $html .= '</table>';

            return $html;
        }

        $svg = ESFW_Barcode_Generator::generate_svg(
            $value,
            [
                'show_text' => false,
            ],
            $type
        );

        if ($svg === '') {
            return '';
        }

        if (!preg_match('/<svg[^>]*viewBox=["\']0\s+0\s+(\d+)\s+(\d+)["\'][^>]*>/i', $svg, $viewbox)) {
            return '';
        }

        $barcode_width = max(1, (int) $viewbox[1]);
        $barcode_height = max(1, (int) $viewbox[2]);

        preg_match_all(
            '/<rect[^>]*x=["\']([0-9.]+)["\'][^>]*y=["\']([0-9.]+)["\'][^>]*width=["\']([0-9.]+)["\'][^>]*height=["\']([0-9.]+)["\'][^>]*fill=["\']([^"\']+)["\'][^>]*\/>/i',
            $svg,
            $matches,
            PREG_SET_ORDER
        );

        if (empty($matches)) {
            return '';
        }

        // The linear generators all produce vertical bars from y=0. Build a
        // one-row table using each bar's exact x/width, preserving quiet zones
        // and inter-bar spaces.
        $scale = 1;
        $html = '<table cellpadding="0" cellspacing="0" style="border-collapse:collapse;width:' . esc_attr((string) $barcode_width) . 'px;height:' . esc_attr((string) $barcode_height) . 'px;">';
        $html .= '<tr style="height:' . esc_attr((string) $barcode_height) . 'px;">';

        $cursor = 0;
        foreach ($matches as $match) {
            $x = max(0, (int) round((float) $match[1]));
            $width = max(1, (int) round((float) $match[3]));
            $gap = max(0, $x - $cursor);

            if ($gap > 0) {
                $html .= '<td style="width:' . esc_attr((string) ($gap * $scale)) . 'px;padding:0;font-size:0;line-height:0;background-color:#ffffff;">&nbsp;</td>';
            }

            $fill = sanitize_hex_color($match[5]);
            if (!$fill) {
                $fill = '#000000';
            }

            $html .= '<td style="width:' . esc_attr((string) ($width * $scale)) . 'px;height:' . esc_attr((string) $barcode_height) . 'px;padding:0;font-size:0;line-height:0;background-color:' . esc_attr($fill) . ';">&nbsp;</td>';
            $cursor = $x + $width;
        }

        if ($cursor < $barcode_width) {
            $html .= '<td style="width:' . esc_attr((string) ($barcode_width - $cursor)) . 'px;padding:0;font-size:0;line-height:0;background-color:#ffffff;">&nbsp;</td>';
        }

        $html .= '</tr></table>';

        if ($show_text) {
            $html .= '<div style="font-size:8pt;text-align:center;line-height:1.1;margin-top:1pt;">' . esc_html($value) . '</div>';
        }

        return $html;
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
