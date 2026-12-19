<?php

if (!defined('ABSPATH')) {
    exit;
}


class ESFW_Product_Cost_Price
{
    public function __construct()
    {
        add_action('admin_init', array($this, 'save_settings'));
        add_action('admin_notices', array($this, 'profit_template_notice'));
        add_action('wp_ajax_esfw_update_cost_status', array($this, 'ajax_update_cost_status'));
        // Add Cost Price field to the WooCommerce product editor.
        add_action('woocommerce_product_options_pricing', array($this, 'add_cost_price_field'));
        // Save the Cost Price field.
        add_action('woocommerce_admin_process_product_object', array($this, 'save_product_cost_price'));
        // Variation Cost.
        add_action('woocommerce_variation_options_pricing', array($this, 'add_variation_cost_field'), 10, 3);
        add_action('woocommerce_save_product_variation', array($this, 'save_variation_cost_price'), 10, 2);
        // Save the cost on every new order item (checkout, admin, REST).
        add_action('woocommerce_new_order_item', array($this, 'save_order_item_cost'), 10, 3);

        // Quick Edit / Bulk Edit Cost Price (Products list).
        add_action('admin_enqueue_scripts', array($this, 'enqueue_inline_edit_assets'));
        add_action('manage_product_posts_custom_column', array($this, 'render_inline_cost_data'), 20, 2);
        add_action('woocommerce_product_quick_edit_end', array($this, 'render_quick_edit_field'));
        add_action('woocommerce_product_quick_edit_save', array($this, 'save_quick_edit_cost'));
        add_action('woocommerce_product_bulk_edit_end', array($this, 'render_bulk_edit_field'));
        add_action('woocommerce_product_bulk_edit_save', array($this, 'save_bulk_edit_cost'));
        add_action('admin_notices', array($this, 'bulk_edit_skipped_notice'));
        // Stock Management: Add Stock (simple product and variation).
        add_action('add_meta_boxes', array($this, 'stock_register_metabox'));
        add_action('wp_ajax_esfw_stock_delete_history', array($this, 'stock_ajax_delete_history'));
        add_action('admin_post_esfw_stock_history_csv', array($this, 'stock_download_history'));
        add_action('woocommerce_admin_process_product_object', array($this, 'stock_save_simple'), 30);
        add_action('woocommerce_variation_options_inventory', array($this, 'stock_render_variation_fields'), 10, 3);
        add_action('woocommerce_save_product_variation', array($this, 'stock_save_variation'), 20, 2);
        // Variable product: one cost copied to all variations (setting: replace variation cost).
        add_action('woocommerce_product_options_general_product_data', array($this, 'render_variable_cost_field'));
        add_action('woocommerce_admin_process_product_object', array($this, 'save_variable_parent_cost'), 20);
    }


    public function add_cost_price_field()
    {
        // Check whether our module is enabled.
        if (
            'yes' !== get_option(
                'esfw_enable_product_cost_price',
                'no'
            )
        ) {
            return;
        }

        // Get the WooCommerce currency symbol.
        $esfw_currency_symbol = get_woocommerce_currency_symbol();

        // Get the configured field label.
        $esfw_cost_field_title = get_option(
            'esfw_cost_field_title',
            'Cost Price'
        );


        // Remove the placeholder if it exists in the saved label.
        $esfw_cost_field_title = str_replace(
            '%currency_symbol%',
            '',
            $esfw_cost_field_title
        );

        // Add the currency symbol automatically to the label.
        $esfw_cost_field_title = trim(
            $esfw_cost_field_title
        ) . ' (' . $esfw_currency_symbol . ')';


        // Display the Cost Price field using WooCommerce's helper.
        woocommerce_wp_text_input(
            array(
                'id'          => '_esfw_cost_price',
                'class'       => 'short wc_input_price',
                'label'       => esc_html(
                    $esfw_cost_field_title . ' (excl. tax)'
                ),
                'data_type'   => 'price',
                'desc_tip'    => true,
                'description' => __(
                    'Enter the cost price of this product, excluding tax.',
                    'elevatestore-for-woocommerce'
                ),
                'type'        => 'text',
                'custom_attributes' => array(
                    'step' => '0.01',
                    'min'  => '0',
                ),
                'wrapper_class' => 'form-field esfw-cost-price-field',
            )
        );




        // Display the live profit preview.
        $profit_template = (string) get_option(
            'esfw_profit_html_template',
            '%profit% (%markup%)'
        );

        $get_price_method = get_option(
            'esfw_get_price_method',
            'excluding_tax'
        );

        // Tax rate for every tax class, so JavaScript can calculate instantly (no AJAX).
        $esfw_tax_rates = array();

        if (function_exists('wc_tax_enabled') && wc_tax_enabled()) {
            $esfw_tax_classes = array_merge(array(''), WC_Tax::get_tax_class_slugs());

            foreach ($esfw_tax_classes as $esfw_tax_class) {
                $esfw_rates = WC_Tax::get_rates($esfw_tax_class);
                $esfw_taxes = WC_Tax::calc_tax(1000000, $esfw_rates, false);

                $esfw_tax_rates[$esfw_tax_class] = array_sum($esfw_taxes) / 1000000;
            }
        }

        echo '<div
            id="esfw-profit-live-preview"
            class="esfw-profit-preview"
            data-price-method="' . esc_attr($get_price_method) . '"
            data-decimals="' . esc_attr((int) get_option('esfw_cost_decimals', 2)) . '"
            data-prices-include-tax="' . (wc_prices_include_tax() ? 'yes' : 'no') . '"
            data-tax-rates="' . esc_attr(wp_json_encode((object) $esfw_tax_rates)) . '"
            data-currency="' . esc_attr(get_woocommerce_currency_symbol()) . '">';

        echo '<div class="esfw-profit-preview-heading">';
        echo '<span class="dashicons dashicons-chart-bar"></span>';
        echo '<strong>';
        esc_html_e('Profitability Overview', 'elevatestore-for-woocommerce');
        echo '</strong>';
        echo '<span class="esfw-profit-preview-live">';
        esc_html_e('Live', 'elevatestore-for-woocommerce');
        echo '</span>';
        echo '</div>';

        // Show Profit only if %profit% is in the saved template.
        if (strpos($profit_template, '%profit%') !== false) {
            echo '<div class="esfw-profit-preview-row esfw-profit-preview-profit">';
            echo '<span class="esfw-profit-preview-label">';
            esc_html_e('Profit', 'elevatestore-for-woocommerce');
            echo '</span>';
            echo '<strong id="esfw-profit-live-value" class="esfw-profit-preview-value">';
            echo esc_html(get_woocommerce_currency_symbol() . '0.00');
            echo '</strong>';
            echo '</div>';
        }

        // Show Profit Margin only if %profit_margin% is in the saved template.
        if (strpos($profit_template, '%profit_margin%') !== false) {
            echo '<div class="esfw-profit-preview-row esfw-profit-preview-margin">';
            echo '<span class="esfw-profit-preview-label">';
            esc_html_e('Profit Margin', 'elevatestore-for-woocommerce');
            echo '</span>';
            echo '<strong id="esfw-profit-margin-value" class="esfw-profit-preview-value">';
            echo '0.00%';
            echo '</strong>';
            echo '</div>';
        }

        // Show Markup only if %markup% is in the saved template.
        if (strpos($profit_template, '%markup%') !== false) {
            echo '<div class="esfw-profit-preview-row esfw-profit-preview-markup">';
            echo '<span class="esfw-profit-preview-label">';
            esc_html_e('Markup', 'elevatestore-for-woocommerce');
            echo '</span>';
            echo '<strong id="esfw-profit-markup-value" class="esfw-profit-preview-value">';
            echo '0.00%';
            echo '</strong>';
            echo '</div>';
        }

        echo '</div>';
    }
    /**
     * Cost Price field inside each variation (Variation Cost feature).
     */
    public function add_variation_cost_field($loop, $variation_data, $variation)
    {
        if (
            'yes' !== get_option('esfw_enable_product_cost_price', 'no') ||
            'yes' !== get_option('esfw_enable_variation_cost', 'no')
        ) {
            return;
        }

        $title = str_replace(
            '%currency_symbol%',
            '',
            get_option('esfw_cost_field_title', 'Cost Price')
        );

        $label = trim($title) . ' (' . get_woocommerce_currency_symbol() . ') (excl. tax)';

        woocommerce_wp_text_input(
            array(
                'id'            => 'esfw_variation_cost_price_' . $loop,
                'name'          => 'esfw_variation_cost_price[' . $loop . ']',
                'value'         => get_post_meta($variation->ID, '_esfw_cost_price', true),
                'label'         => esc_html($label),
                'class'         => 'short wc_input_price',
                'data_type'     => 'price',
                'wrapper_class' => 'form-row form-row-first',
            )
        );
        // Live profit box under the cost field.
        $this->render_variation_profit_box();
    }

    /**
     * Save the variation Cost Price. An empty field removes the cost.
     */
    public function save_variation_cost_price($variation_id, $loop)
    {
        if (
            'yes' !== get_option('esfw_enable_product_cost_price', 'no') ||
            'yes' !== get_option('esfw_enable_variation_cost', 'no')
        ) {
            return;
        }

        // WooCommerce sends one of these nonces when variations are saved.
        $nonce_ok = false;

        if (isset($_POST['security'])) {
            $nonce_ok = (bool) wp_verify_nonce(
                sanitize_text_field(wp_unslash($_POST['security'])),
                'save-variations'
            );
        }

        if (!$nonce_ok && isset($_POST['woocommerce_meta_nonce'])) {
            $nonce_ok = (bool) wp_verify_nonce(
                sanitize_text_field(wp_unslash($_POST['woocommerce_meta_nonce'])),
                'woocommerce_save_data'
            );
        }

        if (!$nonce_ok || !isset($_POST['esfw_variation_cost_price'][$loop])) {
            return;
        }

        if (!current_user_can('edit_post', $variation_id)) {
            return;
        }

        $variation = wc_get_product($variation_id);

        if (!$variation) {
            return;
        }

        $raw = trim(sanitize_text_field(wp_unslash($_POST['esfw_variation_cost_price'][$loop])));

        // Empty field = no cost for this variation.
        if ('' === $raw) {
            $variation->delete_meta_data('_esfw_cost_price');
            $variation->save_meta_data();
            return;
        }

        $cost = wc_format_decimal(
            $raw,
            (int) get_option('esfw_cost_decimals', 2)
        );

        if (!is_numeric($cost) || (float) $cost < 0) {
            return;
        }

        $variation->update_meta_data('_esfw_cost_price', $cost);
        $variation->save_meta_data();
    }
    /**
     * Tax rate (as a multiplier) for every tax class, e.g. array('' => 0.1).
     */
    private function get_tax_rates_map()
    {
        $map = array();

        if (function_exists('wc_tax_enabled') && wc_tax_enabled()) {
            $classes = array_merge(array(''), WC_Tax::get_tax_class_slugs());

            foreach ($classes as $class) {
                $rates = WC_Tax::get_rates($class);
                $taxes = WC_Tax::calc_tax(1000000, $rates, false);

                $map[$class] = array_sum($taxes) / 1000000;
            }
        }

        return $map;
    }

    /**
     * Live Profitability box shown under the cost field of each variation.
     * JavaScript (cost-price.js) fills in the numbers.
     */
    /**
     * Slim one-line Profitability strip shown under the cost field of each variation.
     * JavaScript (cost-price.js) fills in the numbers.
     */
    private function render_variation_profit_box()
    {
        $template = (string) get_option('esfw_profit_html_template', '%profit% (%markup%)');

        echo '<div class="form-row form-row-full esfw-variation-profit-preview"
            style="display:none"
            data-price-method="' . esc_attr(get_option('esfw_get_price_method', 'excluding_tax')) . '"
            data-decimals="' . esc_attr((int) get_option('esfw_cost_decimals', 2)) . '"
            data-prices-include-tax="' . (wc_prices_include_tax() ? 'yes' : 'no') . '"
            data-tax-rates="' . esc_attr(wp_json_encode((object) $this->get_tax_rates_map())) . '"
            data-currency="' . esc_attr(get_woocommerce_currency_symbol()) . '">';

        echo '<span class="esfw-profit-preview-heading">';
        echo '<span class="dashicons dashicons-chart-bar"></span>';
        echo '<strong>' . esc_html__('Profitability Overview', 'elevatestore-for-woocommerce') . '</strong>';
        echo '</span>';

        if (strpos($template, '%profit%') !== false) {
            echo '<span class="esfw-vs-item esfw-profit-preview-profit">';
            echo '<span class="esfw-profit-preview-label">' . esc_html__('Profit', 'elevatestore-for-woocommerce') . '</span>';
            echo '<b class="esfw-v-profit">0.00</b>';
            echo '</span>';
        }

        if (strpos($template, '%profit_margin%') !== false) {
            echo '<span class="esfw-vs-item esfw-profit-preview-margin">';
            echo '<span class="esfw-profit-preview-label">' . esc_html__('Profit Margin', 'elevatestore-for-woocommerce') . '</span>';
            echo '<b class="esfw-v-margin">0.00%</b>';
            echo '</span>';
        }

        if (strpos($template, '%markup%') !== false) {
            echo '<span class="esfw-vs-item esfw-profit-preview-markup">';
            echo '<span class="esfw-profit-preview-label">' . esc_html__('Markup', 'elevatestore-for-woocommerce') . '</span>';
            echo '<b class="esfw-v-markup">0.00%</b>';
            echo '</span>';
        }

        echo '<span class="esfw-vs-live">' . esc_html__('Live', 'elevatestore-for-woocommerce') . '</span>';

        echo '</div>';
    }
    /**
     * Save the product's cost on a new order item.
     *
     * The cost of ONE unit is stored on the item, so changing the product
     * cost later does not change the profit of old orders.
     */
    public function save_order_item_cost($item_id, $item, $order_id)
    {
        if ('yes' !== get_option('esfw_enable_product_cost_price', 'no')) {
            return;
        }

        if (!($item instanceof WC_Order_Item_Product)) {
            return;
        }

        // Never overwrite a cost that is already saved.
        if ('' !== wc_get_order_item_meta($item_id, '_esfw_cost_price', true)) {
            return;
        }

        $product = $item->get_product();

        if (!$product) {
            return;
        }

        $cost = $product->get_meta('_esfw_cost_price', true);

        if ('' === $cost || !is_numeric($cost)) {
            return;
        }

        wc_update_order_item_meta($item_id, '_esfw_cost_price', wc_format_decimal($cost, ''));
    }
    public function ajax_update_cost_status()
    {
        check_ajax_referer('esfw_module_toggle', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error();
        }

        $status = (
            isset($_POST['status']) &&
            'yes' === sanitize_text_field(wp_unslash($_POST['status']))
        ) ? 'yes' : 'no';

        update_option('esfw_enable_product_cost_price', $status);

        wp_send_json_success(array('status' => $status));
    }
    public function save_settings()
    {
        if (!isset($_POST['esfw_save'])) {
            return;
        }

        if (
            !isset($_POST['esfw_setting_nonce'])
            || !wp_verify_nonce(
                sanitize_text_field(
                    wp_unslash($_POST['esfw_setting_nonce'])
                ),
                'esfw_save_settings'
            )
        ) {
            return;
        }

        if (!current_user_can('manage_woocommerce')) {
            return;
        }

        // General Settings.
        update_option(
            'esfw_enable_product_cost_price',
            isset($_POST['esfw_product_cost_price']) ? 'yes' : 'no'
        );
        update_option(
            'esfw_cost_general_settings',
            isset($_POST['esfw_cost_general_settings']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_cost_field_title',
            isset($_POST['esfw_cost_field_title'])
                ? sanitize_text_field(wp_unslash($_POST['esfw_cost_field_title']))
                : 'Cost Price'
        );

        $profit_template = isset($_POST['esfw_profit_html_template'])
            ? wp_kses(
                wp_unslash($_POST['esfw_profit_html_template']),
                array(
                    'br'     => array(),
                    'strong' => array(),
                    'b'      => array(),
                    'em'     => array(),
                    'small'  => array(),
                )
            )
            : '';

        // The template must contain at least one placeholder.
        $has_placeholder = false;

        foreach (array('%profit%', '%profit_margin%', '%markup%') as $placeholder) {
            if (false !== strpos($profit_template, $placeholder)) {
                $has_placeholder = true;
                break;
            }
        }

        if ($has_placeholder) {
            update_option('esfw_profit_html_template', $profit_template);
        } else {
            // Keep the old template and tell the user.
            set_transient('esfw_cost_template_error_' . get_current_user_id(), 1, 60);
        }
        update_option(
            'esfw_get_price_method',
            isset($_POST['esfw_get_price_method'])
                ? sanitize_text_field(wp_unslash($_POST['esfw_get_price_method']))
                : 'excluding_tax'
        );

        update_option(
            'esfw_cost_decimals',
            isset($_POST['esfw_cost_decimals'])
                ? absint($_POST['esfw_cost_decimals'])
                : 2
        );

        update_option(
            'esfw_show_cost_column',
            isset($_POST['esfw_show_cost_column']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_show_gross_profit',
            isset($_POST['esfw_show_gross_profit']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_show_profit_margin',
            isset($_POST['esfw_show_profit_margin']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_enable_variation_cost',
            isset($_POST['esfw_enable_variation_cost']) ? 'yes' : 'no'
        );
        // Quick & Bulk Edit Settings.
        update_option(
            'esfw_enable_cost_quick_edit',
            isset($_POST['esfw_enable_cost_quick_edit']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_enable_cost_bulk_edit',
            isset($_POST['esfw_enable_cost_bulk_edit']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_replace_variation_cost',
            isset($_POST['esfw_replace_variation_cost']) ? 'yes' : 'no'
        );

        // Order Settings.
        update_option(
            'esfw_show_order_item_cost',
            isset($_POST['esfw_show_order_item_cost']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_show_order_total_cost',
            isset($_POST['esfw_show_order_total_cost']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_show_order_gross_profit',
            isset($_POST['esfw_show_order_gross_profit']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_show_order_cost_column',
            isset($_POST['esfw_show_order_cost_column']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_show_order_profit_column',
            isset($_POST['esfw_show_order_profit_column']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_order_details_section',
            isset($_POST['esfw_order_details_section']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_order_columns_section',
            isset($_POST['esfw_order_columns_section']) ? 'yes' : 'no'
        );
        // Analytics Settings.
        update_option(
            'esfw_analytics_product_wise',
            isset($_POST['esfw_analytics_product_wise']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_analytics_category_wise',
            isset($_POST['esfw_analytics_category_wise']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_analytics_date_wise',
            isset($_POST['esfw_analytics_date_wise']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_analytics_summary_cards',
            isset($_POST['esfw_analytics_summary_cards']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_analytics_profitability_table',
            isset($_POST['esfw_analytics_profitability_table']) ? 'yes' : 'no'
        );
        update_option(
            'esfw_analytics_reports_section',
            isset($_POST['esfw_analytics_reports_section']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_analytics_dashboard_section',
            isset($_POST['esfw_analytics_dashboard_section']) ? 'yes' : 'no'
        );

        // Stock Management.
        update_option(
            'esfw_enable_stock_management',
            isset($_POST['esfw_enable_stock_management']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_stock_format_decimals',
            isset($_POST['esfw_stock_format_decimals']) ? 'yes' : 'no'
        );

        // Only placeholders, numbers, + - * / and brackets are kept.
        $esfw_stock_expression = isset($_POST['esfw_stock_cost_expression'])
            ? trim(
                preg_replace(
                    '/[^0-9a-z_%+\-*\/().\s]/i',
                    '',
                    sanitize_text_field(wp_unslash($_POST['esfw_stock_cost_expression']))
                )
            )
            : '';

        update_option(
            'esfw_stock_cost_expression',
            '' !== $esfw_stock_expression
                ? $esfw_stock_expression
                : '(%stock_prev% * %cost_prev% + %stock% * %cost%) / %stock_new%'
        );

        $esfw_stock_empty_cost = isset($_POST['esfw_stock_empty_cost'])
            ? sanitize_key(wp_unslash($_POST['esfw_stock_empty_cost']))
            : 'prevent';

        update_option(
            'esfw_stock_empty_cost',
            in_array($esfw_stock_empty_cost, array('prevent', 'zero'), true) ? $esfw_stock_empty_cost : 'prevent'
        );
        $esfw_stock_history_date = isset($_POST['esfw_stock_history_date'])
            ? sanitize_text_field(wp_unslash($_POST['esfw_stock_history_date']))
            : 'd-m-Y';

        $allowed_date_formats = array(
            'd-m-Y',
            'm-d-Y',
            'Y-m-d'
        );

        update_option(
            'esfw_stock_history_date',
            in_array($esfw_stock_history_date, $allowed_date_formats, true)
                ? $esfw_stock_history_date
                : 'd-m-Y'
        );

        $esfw_stock_history_order = isset($_POST['esfw_stock_history_order'])
            ? sanitize_key(wp_unslash($_POST['esfw_stock_history_order']))
            : 'desc';

        update_option(
            'esfw_stock_history_order',
            in_array($esfw_stock_history_order, array('asc', 'desc'), true) ? $esfw_stock_history_order : 'desc'
        );
    }

    /**
     * Save the Cost Price field.
     *
     * @param WC_Product $product WooCommerce product object.
     */
    public function save_product_cost_price($product)
    {
        // WooCommerce product form nonce.
        if (
            !isset($_POST['woocommerce_meta_nonce'], $_POST['_esfw_cost_price']) ||
            !wp_verify_nonce(
                sanitize_text_field(wp_unslash($_POST['woocommerce_meta_nonce'])),
                'woocommerce_save_data'
            )
        ) {
            return;
        }

        if (!current_user_can('edit_post', $product->get_id())) {
            return;
        }

        $esfw_cost_decimals = (int) get_option('esfw_cost_decimals', 2);
        $esfw_cost_raw = trim(sanitize_text_field(wp_unslash($_POST['_esfw_cost_price'])));

        // Empty field = the admin wants no cost for this product.
        if ('' === $esfw_cost_raw) {
            $product->delete_meta_data('_esfw_cost_price');
            return;
        }

        $esfw_cost_price = wc_format_decimal($esfw_cost_raw, $esfw_cost_decimals);

        if (!is_numeric($esfw_cost_price) || (float) $esfw_cost_price < 0) {
            return;
        }
        $product->update_meta_data(
            '_esfw_cost_price',
            $esfw_cost_price
        );
    }
    /* ------------------------------------------------------------------
     * Quick Edit / Bulk Edit Cost Price (Products > All Products).
     * ----------------------------------------------------------------*/

    /**
     * Is "replace all variations" usable? (setting on + variation cost on)
     */
    private function replace_variations_enabled()
    {
        return 'yes' === get_option('esfw_replace_variation_cost', 'no')
            && 'yes' === get_option('esfw_enable_variation_cost', 'no');
    }

    /**
     * Label for the cost field, e.g. "Cost Price (₹)".
     */
    private function get_cost_label()
    {
        $title = str_replace(
            '%currency_symbol%',
            '',
            get_option('esfw_cost_field_title', 'Cost Price')
        );

        return trim($title) . ' (' . get_woocommerce_currency_symbol() . ')';
    }

    /**
     * Save a cost on a product. A variable product with the "replace" setting ON
     * also copies the NEW cost to all its variations, but only when the value
     * really changed (so saving again never wipes individual variation costs).
     *
     * @param WC_Product $product Product object.
     * @param string     $cost    Cost, already formatted.
     */
    private function apply_cost($product, $cost)
    {
        $old = $product->get_meta('_esfw_cost_price', true);

        $product->update_meta_data('_esfw_cost_price', $cost);

        if (
            !$product->is_type('variable') ||
            !$this->replace_variations_enabled() ||
            ('' !== $old && (float) $old === (float) $cost)
        ) {
            return;
        }

        foreach ($product->get_children() as $variation_id) {
            $variation = wc_get_product($variation_id);

            if ($variation) {
                $variation->update_meta_data('_esfw_cost_price', $cost);
                $variation->save_meta_data();
            }
        }
    }

    /**
     * Load the Quick/Bulk Edit script on the Products list only.
     *
     * @param string $hook Current admin page.
     */
    public function enqueue_inline_edit_assets($hook)
    {
        if ('edit.php' !== $hook || 'yes' !== get_option('esfw_enable_product_cost_price', 'no')) {
            return;
        }

        if (
            'yes' !== get_option('esfw_enable_cost_quick_edit', 'yes') &&
            'yes' !== get_option('esfw_enable_cost_bulk_edit', 'yes')
        ) {
            return;
        }

        $screen = function_exists('get_current_screen') ? get_current_screen() : null;

        if (!$screen || 'product' !== $screen->post_type) {
            return;
        }

        wp_enqueue_script(
            'esfw-product-cost-price',
            ESFW_URL . 'assets/js/cost-price.js',
            array('jquery', 'inline-edit-post'),
            ESFW_VERSION . '-' . filemtime(ESFW_PATH . 'assets/js/cost-price.js'),
            true
        );
    }

    /**
     * Hidden data for each product row: the Quick Edit script reads the saved
     * cost from here. It sits in WooCommerce's existing Name cell (no new column).
     *
     * @param string $column  Column key.
     * @param int    $post_id Product ID.
     */
    public function render_inline_cost_data($column, $post_id)
    {
        if (
            'name' !== $column ||
            'yes' !== get_option('esfw_enable_product_cost_price', 'no') ||
            'yes' !== get_option('esfw_enable_cost_quick_edit', 'yes')
        ) {
            return;
        }

        $product = wc_get_product($post_id);

        if (!$product) {
            return;
        }

        printf(
            '<div class="hidden" id="esfw_inline_%1$d" data-cost="%2$s" data-type="%3$s" data-replace="%4$s"></div>',
            absint($post_id),
            esc_attr($product->get_meta('_esfw_cost_price', true)),
            esc_attr($product->get_type()),
            esc_attr($this->replace_variations_enabled() ? 'yes' : 'no')
        );
    }

    /**
     * Cost Price field inside WooCommerce's Quick Edit panel.
     */
    public function render_quick_edit_field()
    {
        if (
            'yes' !== get_option('esfw_enable_product_cost_price', 'no') ||
            'yes' !== get_option('esfw_enable_cost_quick_edit', 'yes')
        ) {
            return;
        }
?>
        <br class="clear" />
        <label class="alignleft esfw-quick-cost">
            <span class="title"><?php echo esc_html($this->get_cost_label()); ?></span>
            <span class="input-text-wrap">
                <input type="text" name="esfw_quick_cost_price" class="text wc_input_price" value="" />
            </span>
        </label>
        <br class="clear" />
    <?php
    }

    /**
     * Save the Quick Edit cost. WooCommerce saves the product right after this hook.
     *
     * @param WC_Product $product Product object.
     */
    public function save_quick_edit_cost($product)
    {
        if (
            'yes' !== get_option('esfw_enable_product_cost_price', 'no') ||
            'yes' !== get_option('esfw_enable_cost_quick_edit', 'yes')
        ) {
            return;
        }

        // Quick Edit nonce (WordPress or WooCommerce one).
        $nonce_ok = false;

        if (isset($_REQUEST['_inline_edit'])) {
            $nonce_ok = (bool) wp_verify_nonce(
                sanitize_text_field(wp_unslash($_REQUEST['_inline_edit'])),
                'inlineeditnonce'
            );
        }

        if (!$nonce_ok && isset($_REQUEST['woocommerce_quick_edit_nonce'])) {
            $nonce_ok = (bool) wp_verify_nonce(
                sanitize_text_field(wp_unslash($_REQUEST['woocommerce_quick_edit_nonce'])),
                'woocommerce_quick_edit_nonce'
            );
        }

        // The field is missing when it was disabled in the form: leave the cost alone.
        if (!$nonce_ok || !isset($_REQUEST['esfw_quick_cost_price'])) {
            return;
        }

        if (!current_user_can('edit_post', $product->get_id())) {
            return;
        }

        // Variable products keep their own variation costs unless "replace" is ON.
        if ($product->is_type('variable') && !$this->replace_variations_enabled()) {
            return;
        }

        $raw = trim(sanitize_text_field(wp_unslash($_REQUEST['esfw_quick_cost_price'])));

        // Empty field = remove the cost (same as the variation field).
        if ('' === $raw) {
            $product->delete_meta_data('_esfw_cost_price');
            $product->save_meta_data();
            return;
        }

        $cost = wc_format_decimal($raw, (int) get_option('esfw_cost_decimals', 2));

        if (!is_numeric($cost) || (float) $cost < 0) {
            return;
        }

        $this->apply_cost($product, $cost);
        $product->save_meta_data();
    }

    /**
     * Cost Price controls inside WooCommerce's Bulk Edit panel.
     */
    public function render_bulk_edit_field()
    {
        if (
            'yes' !== get_option('esfw_enable_product_cost_price', 'no') ||
            'yes' !== get_option('esfw_enable_cost_bulk_edit', 'yes')
        ) {
            return;
        }
    ?>
        <div class="inline-edit-group esfw-bulk-cost">
            <label class="alignleft">
                <span class="title"><?php echo esc_html($this->get_cost_label()); ?></span>
                <span class="input-text-wrap">
                    <select class="esfw-bulk-cost-op" name="esfw_bulk_cost_op">
                        <option value=""><?php esc_html_e('— No change —', 'elevatestore-for-woocommerce'); ?></option>
                        <option value="change"><?php esc_html_e('Change to:', 'elevatestore-for-woocommerce'); ?></option>
                        <option value="inc_fixed"><?php esc_html_e('Increase by (fixed amount):', 'elevatestore-for-woocommerce'); ?></option>
                        <option value="inc_percent"><?php esc_html_e('Increase by (%):', 'elevatestore-for-woocommerce'); ?></option>
                        <option value="dec_fixed"><?php esc_html_e('Decrease by (fixed amount):', 'elevatestore-for-woocommerce'); ?></option>
                        <option value="dec_percent"><?php esc_html_e('Decrease by (%):', 'elevatestore-for-woocommerce'); ?></option>
                    </select>
                </span>
            </label>
            <label class="alignleft esfw-bulk-cost-value" style="display:none;">
                <span class="input-text-wrap">
                    <input type="text" name="esfw_bulk_cost_value" class="text wc_input_price" value="" placeholder="<?php esc_attr_e('Enter value', 'elevatestore-for-woocommerce'); ?>" />
                </span>
            </label>
        </div>
    <?php
    }

    /**
     * New cost for ONE product in a bulk edit. Null = leave the cost as it is.
     *
     * @param string $old   Current cost ('' when none).
     * @param string $op    change | inc_fixed | inc_percent | dec_fixed | dec_percent.
     * @param float  $value Amount typed by the user (0 or more).
     * @return string|null
     */
    private function calculate_bulk_cost($old, $op, $value)
    {
        if ('change' === $op) {
            $new = $value;
        } else {
            // Nothing to increase/decrease when the product has no cost yet.
            if ('' === $old || !is_numeric($old)) {
                return null;
            }

            $old = (float) $old;

            switch ($op) {
                case 'inc_fixed':
                    $new = $old + $value;
                    break;
                case 'inc_percent':
                    $new = $old + ($old * $value / 100);
                    break;
                case 'dec_fixed':
                    $new = $old - $value;
                    break;
                case 'dec_percent':
                    $new = $old - ($old * $value / 100);
                    break;
                default:
                    return null;
            }
        }

        // A cost can never be negative: leave this product's cost as it is.
        if ($new < 0) {
            return null;
        }

        return wc_format_decimal($new, (int) get_option('esfw_cost_decimals', 2));
    }

    /**
     * Save the Bulk Edit cost. Runs once for every selected product.
     *
     * @param WC_Product $product Product object.
     */
    public function save_bulk_edit_cost($product)
    {
        if (
            'yes' !== get_option('esfw_enable_product_cost_price', 'no') ||
            'yes' !== get_option('esfw_enable_cost_bulk_edit', 'yes')
        ) {
            return;
        }

        // Bulk Edit nonce (WordPress or WooCommerce one).
        $nonce_ok = false;

        if (isset($_REQUEST['_wpnonce'])) {
            $nonce_ok = (bool) wp_verify_nonce(
                sanitize_text_field(wp_unslash($_REQUEST['_wpnonce'])),
                'bulk-posts'
            );
        }

        if (!$nonce_ok && isset($_REQUEST['woocommerce_bulk_edit_nonce'])) {
            $nonce_ok = (bool) wp_verify_nonce(
                sanitize_text_field(wp_unslash($_REQUEST['woocommerce_bulk_edit_nonce'])),
                'woocommerce_bulk_edit_nonce'
            );
        }

        // "No change" (empty) or a missing field: do nothing at all.
        if (!$nonce_ok || empty($_REQUEST['esfw_bulk_cost_op'])) {
            return;
        }

        $op = sanitize_key(wp_unslash($_REQUEST['esfw_bulk_cost_op']));

        if (!in_array($op, array('change', 'inc_fixed', 'inc_percent', 'dec_fixed', 'dec_percent'), true)) {
            return;
        }

        $raw = isset($_REQUEST['esfw_bulk_cost_value'])
            ? trim(sanitize_text_field(wp_unslash($_REQUEST['esfw_bulk_cost_value'])))
            : '';

        $value = '' === $raw ? '' : wc_format_decimal($raw);

        // A value is required, and it can not be negative.
        if ('' === $value || !is_numeric($value) || (float) $value < 0) {
            return;
        }

        $value = (float) $value;

        if (!current_user_can('edit_post', $product->get_id())) {
            return;
        }

        if ($product->is_type('variable')) {
            // Individual variation costs are kept unless "replace" is ON.
            if (!$this->replace_variations_enabled()) {
                // Remember that a variable product was skipped, so a notice can explain why.
                set_transient('esfw_bulk_cost_skipped_' . get_current_user_id(), 1, MINUTE_IN_SECONDS);
                return;
            }

            // Each variation gets the operation on its OWN cost.
            foreach ($product->get_children() as $variation_id) {
                $variation = wc_get_product($variation_id);

                if (!$variation) {
                    continue;
                }

                $new = $this->calculate_bulk_cost($variation->get_meta('_esfw_cost_price', true), $op, $value);

                if (null !== $new) {
                    $variation->update_meta_data('_esfw_cost_price', $new);
                    $variation->save_meta_data();
                }
            }

            return;
        }

        $new = $this->calculate_bulk_cost($product->get_meta('_esfw_cost_price', true), $op, $value);

        if (null !== $new) {
            $product->update_meta_data('_esfw_cost_price', $new);
            $product->save_meta_data();
        }
    }
    public function profit_template_notice()
    {
        $key = 'esfw_cost_template_error_' . get_current_user_id();

        if (!get_transient($key)) {
            return;
        }

        delete_transient($key);

        echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__(
            'Profit HTML Template was not saved. Use at least 1 placeholder: %profit%, %profit_margin% or %markup%.',
            'elevatestore-for-woocommerce'
        ) . '</p></div>';
    }
    /**
     * Warn after a Bulk Edit that skipped variable products.
     */
    public function bulk_edit_skipped_notice()
    {
        $key = 'esfw_bulk_cost_skipped_' . get_current_user_id();

        if (!get_transient($key)) {
            return;
        }

        delete_transient($key);

        echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html__(
            'Cost Price was not changed for variable products. To change it in Bulk Edit, turn on both "Variation Cost" and "Replace Variation Cost" in the ElevateStore Product Cost Price settings.',
            'elevatestore-for-woocommerce'
        ) . '</p></div>';
    }
    /**
     * Variable product page: one cost field that is copied to all variations.
     * Shown only when "Replace all variations" is ON.
     */
    public function render_variable_cost_field()
    {
        global $post;

        if ('yes' !== get_option('esfw_enable_product_cost_price', 'no') || !$this->replace_variations_enabled()) {
            return;
        }

        echo '<div class="options_group show_if_variable">';

        woocommerce_wp_text_input(
            array(
                'id'          => '_esfw_variable_cost_price',
                'class'       => 'short wc_input_price',
                'label'       => esc_html($this->get_cost_label() . ' ' . __('(all variations)', 'elevatestore-for-woocommerce')),
                'data_type'   => 'price',
                'desc_tip'    => true,
                'description' => esc_html__('Changing this value and saving replaces the cost of ALL variations. Leave it as it is to keep each variation cost.', 'elevatestore-for-woocommerce'),
                'value'       => $post ? get_post_meta($post->ID, '_esfw_cost_price', true) : '',
            )
        );

        echo '</div>';
    }

    /**
     * Save the variable product cost and copy it to all variations (only when changed).
     *
     * @param WC_Product $product Product object.
     */
    public function save_variable_parent_cost($product)
    {
        if (
            'yes' !== get_option('esfw_enable_product_cost_price', 'no') ||
            !$this->replace_variations_enabled() ||
            !$product->is_type('variable')
        ) {
            return;
        }

        if (
            !isset($_POST['woocommerce_meta_nonce'], $_POST['_esfw_variable_cost_price']) ||
            !wp_verify_nonce(
                sanitize_text_field(wp_unslash($_POST['woocommerce_meta_nonce'])),
                'woocommerce_save_data'
            )
        ) {
            return;
        }

        if (!current_user_can('edit_post', $product->get_id())) {
            return;
        }

        $raw = trim(sanitize_text_field(wp_unslash($_POST['_esfw_variable_cost_price'])));

        // Empty = do not touch anything.
        if ('' === $raw) {
            return;
        }

        $cost = wc_format_decimal($raw, (int) get_option('esfw_cost_decimals', 2));

        if (!is_numeric($cost) || (float) $cost < 0) {
            return;
        }

        $this->apply_cost($product, $cost);
    }
    /* ------------------------------------------------------------------
     * Stock Management: Add Stock, cost recalculation and restock history.
     * Settings: ElevateStore > Product Cost Price > General > Stock Management.
     * ----------------------------------------------------------------*/

    // Product meta that keeps the restock history.
    const STOCK_HISTORY_META = '_esfw_stock_history';

    // Newest history lines that are kept for one product.
    const STOCK_HISTORY_LIMIT = 100;

    // Used by the little expression reader.
    private $stock_expr = '';
    private $stock_pos = 0;

    /**
     * Is the Add Stock feature switched on?
     */
    private function stock_is_active()
    {
        return 'yes' === get_option('esfw_enable_product_cost_price', 'no')
            && 'yes' === get_option('esfw_enable_stock_management', 'no');
    }

    /**
     * Show a message after the product is saved (simple products).
     */
    private function stock_notice($message)
    {
        if (class_exists('WC_Admin_Meta_Boxes')) {
            WC_Admin_Meta_Boxes::add_error($message);
        }
    }

    /* ------------------------------------------------------------------
     * 1. Calculation (no WordPress needed here, easy to test).
     * ----------------------------------------------------------------*/

    /**
     * Work out the new cost of a product after stock is added.
     *
     * @param float  $prev_stock    Stock before adding.
     * @param mixed  $prev_cost     Cost of the product now ('' when it has none).
     * @param float  $qty           Units added (more than 0).
     * @param mixed  $purchase_cost Cost of ONE added unit ('' when not entered).
     * @return array { cost: string|null (null = leave the cost as it is), message: string }
     */
    public function stock_calculate_cost($prev_stock, $prev_cost, $qty, $purchase_cost)
    {
        // No cost entered for the new units: only the stock changes.
        if ('' === $purchase_cost || null === $purchase_cost || !is_numeric($purchase_cost) || (float) $purchase_cost < 0) {
            return array(
                'cost'    => null,
                'message' => __('Stock added. The cost was not changed because no cost was entered for the new units.', 'elevatestore-for-woocommerce'),
            );
        }

        $purchase_cost = (float) $purchase_cost;
        $prev_stock    = max(0.0, (float) $prev_stock);

        // Nothing in stock before: the new cost is simply the cost of the new units.
        if ($prev_stock <= 0) {
            return array('cost' => $this->stock_format_cost($purchase_cost), 'message' => '');
        }

        // The product has stock but no cost yet.
        $has_prev_cost = '' !== $prev_cost && null !== $prev_cost && is_numeric($prev_cost);

        if (!$has_prev_cost) {
            if ('zero' !== get_option('esfw_stock_empty_cost', 'prevent')) {
                return array(
                    'cost'    => null,
                    'message' => __('Stock added. The cost was not recalculated because this product has no cost yet.', 'elevatestore-for-woocommerce'),
                );
            }

            $prev_cost = 0.0;
        }

        $values = array(
            '%stock_prev%' => $prev_stock,
            '%cost_prev%'  => (float) $prev_cost,
            '%stock%'      => (float) $qty,
            '%cost%'       => $purchase_cost,
            '%stock_new%'  => $prev_stock + (float) $qty,
        );

        $expression = get_option(
            'esfw_stock_cost_expression',
            '(%stock_prev% * %cost_prev% + %stock% * %cost%) / %stock_new%'
        );

        $result = $this->stock_evaluate($expression, $values);

        if (null === $result || $result < 0) {
            return array(
                'cost'    => null,
                'message' => __('Stock added. The cost was not recalculated because the Cost Calculation Expression in the settings is not valid.', 'elevatestore-for-woocommerce'),
            );
        }

        return array('cost' => $this->stock_format_cost($result), 'message' => '');
    }

    /**
     * Round the cost: with the Cost Decimals option, or 6 decimals.
     */
    private function stock_format_cost($cost)
    {
        $decimals = 'yes' === get_option('esfw_stock_format_decimals', 'yes')
            ? (int) get_option('esfw_cost_decimals', 2)
            : 6;

        return wc_format_decimal($cost, $decimals);
    }

    /**
     * Put the numbers into the expression and calculate it.
     * The expression is read by the small reader below. Nothing is executed,
     * so a wrong expression can not run any code.
     *
     * @param string $expression Text like (%stock_prev% * %cost_prev% + ...) / %stock_new%.
     * @param array  $values     Placeholder => number.
     * @return float|null Null when the expression can not be calculated.
     */
    public function stock_evaluate($expression, $values)
    {
        $numbers = array();

        foreach ($values as $placeholder => $number) {
            $numbers[$placeholder] = '(' . sprintf('%.8F', $number) . ')';
        }

        $text = preg_replace('/\s+/', '', strtr((string) $expression, $numbers));

        // Only numbers, + - * / and brackets are allowed (a left over %name% fails here).
        if ('' === $text || !preg_match('/^[0-9.+\-*\/()]+$/', $text)) {
            return null;
        }

        $this->stock_expr = $text;
        $this->stock_pos  = 0;

        $result = $this->stock_read_sum();

        if (null === $result || $this->stock_pos !== strlen($this->stock_expr) || !is_finite($result)) {
            return null;
        }

        return $result;
    }

    // sum = product (( + | - ) product)*
    private function stock_read_sum()
    {
        $left = $this->stock_read_product();

        while (null !== $left && $this->stock_pos < strlen($this->stock_expr)) {
            $sign = $this->stock_expr[$this->stock_pos];

            if ('+' !== $sign && '-' !== $sign) {
                break;
            }

            $this->stock_pos++;
            $right = $this->stock_read_product();

            if (null === $right) {
                return null;
            }

            $left = '+' === $sign ? $left + $right : $left - $right;
        }

        return $left;
    }

    // product = factor (( * | / ) factor)*
    private function stock_read_product()
    {
        $left = $this->stock_read_factor();

        while (null !== $left && $this->stock_pos < strlen($this->stock_expr)) {
            $sign = $this->stock_expr[$this->stock_pos];

            if ('*' !== $sign && '/' !== $sign) {
                break;
            }

            $this->stock_pos++;
            $right = $this->stock_read_factor();

            if (null === $right) {
                return null;
            }

            if ('/' === $sign) {
                if (0.0 === (float) $right) {
                    return null;
                }

                $left = $left / $right;
            } else {
                $left = $left * $right;
            }
        }

        return $left;
    }

    // factor = number | ( sum ) | - factor | + factor
    private function stock_read_factor()
    {
        if ($this->stock_pos >= strlen($this->stock_expr)) {
            return null;
        }

        $char = $this->stock_expr[$this->stock_pos];

        if ('-' === $char || '+' === $char) {
            $this->stock_pos++;
            $value = $this->stock_read_factor();

            if (null === $value) {
                return null;
            }

            return '-' === $char ? -$value : $value;
        }

        if ('(' === $char) {
            $this->stock_pos++;
            $value = $this->stock_read_sum();

            if (null === $value || $this->stock_pos >= strlen($this->stock_expr) || ')' !== $this->stock_expr[$this->stock_pos]) {
                return null;
            }

            $this->stock_pos++;

            return $value;
        }

        if (preg_match('/\G(\d+(?:\.\d+)?|\.\d+)/', $this->stock_expr, $match, 0, $this->stock_pos)) {
            $this->stock_pos += strlen($match[1]);

            return (float) $match[1];
        }

        return null;
    }

    /* ------------------------------------------------------------------
     * 2. Add the stock to a product and write the history line.
     * ----------------------------------------------------------------*/

    /**
     * Add stock to a product object.
     *
     * @param WC_Product $product       Product (stock must be managed).
     * @param float      $qty           Units added.
     * @param mixed      $purchase_cost Cost of one added unit ('' when not entered).
     * @return string Message for the admin ('' when all went fine).
     */
    private function stock_add_to_product($product, $qty, $purchase_cost)
    {
        $prev_stock = (float) $product->get_stock_quantity();
        $prev_cost  = get_post_meta($product->get_id(), '_esfw_cost_price', true);

        $result    = $this->stock_calculate_cost($prev_stock, $prev_cost, $qty, $purchase_cost);
        $new_stock = $prev_stock + $qty;

        $product->set_stock_quantity(wc_stock_amount($new_stock));

        if (null !== $result['cost']) {
            $product->update_meta_data('_esfw_cost_price', $result['cost']);
        }

        $history = $product->get_meta(self::STOCK_HISTORY_META, true);
        $history = is_array($history) ? $history : array();

        $history[] = array(
            'time'          => time(),
            'user'          => get_current_user_id(),
            'qty'           => $qty,
            'purchase_cost' => is_numeric($purchase_cost) ? (string) $purchase_cost : '',
            'stock_before'  => $prev_stock,
            'stock_after'   => $new_stock,
            'cost_before'   => is_numeric($prev_cost) ? (string) $prev_cost : '',
            'cost_after'    => null !== $result['cost'] ? $result['cost'] : (is_numeric($prev_cost) ? (string) $prev_cost : ''),
        );

        // Keep only the newest lines.
        $history = array_slice($history, -self::STOCK_HISTORY_LIMIT);

        $product->update_meta_data(self::STOCK_HISTORY_META, $history);

        return $result['message'];
    }

    /**
     * Clean the two typed values. Returns array(qty, cost) or null when there is nothing to add.
     */
    private function stock_read_input($qty_raw, $cost_raw)
    {
        $qty_raw = trim($qty_raw);

        if ('' === $qty_raw) {
            return null;
        }

        $qty = (float) wc_format_decimal($qty_raw);

        if ($qty <= 0) {
            return array('error' => __('Add Stock: the quantity must be more than 0.', 'elevatestore-for-woocommerce'));
        }

        $cost_raw = trim($cost_raw);
        $cost     = '' === $cost_raw ? '' : wc_format_decimal($cost_raw);

        if ('' !== $cost && (!is_numeric($cost) || (float) $cost < 0)) {
            return array('error' => __('Add Stock: the cost can not be negative.', 'elevatestore-for-woocommerce'));
        }

        return array('qty' => $qty, 'cost' => $cost);
    }

    /* ------------------------------------------------------------------
     * 3. Simple product.
     * ----------------------------------------------------------------*/

    /**
     * Fields in the Inventory tab, under the stock quantity.
     */
    public function stock_render_simple_fields()
    {
        global $post;

        if (!$this->stock_is_active() || !$post) {
            return;
        }

        $product = wc_get_product($post->ID);

        echo '<div class="esfw-stock-add-box">';

        woocommerce_wp_text_input(
            array(
                'id'                => '_esfw_add_stock_qty',
                'label'             => esc_html__('Add stock', 'elevatestore-for-woocommerce'),
                'type'              => 'number',
                'value'             => '',
                'desc_tip'          => true,
                'description'       => esc_html__('Units received. The stock goes up by this number when you update the product.', 'elevatestore-for-woocommerce'),
                'custom_attributes' => array('step' => 'any', 'min' => '0'),
            )
        );

        woocommerce_wp_text_input(
            array(
                'id'          => '_esfw_add_stock_cost',
                'class'       => 'short wc_input_price',
                'label'       => esc_html__('Cost of added stock', 'elevatestore-for-woocommerce') . ' (' . esc_html(get_woocommerce_currency_symbol()) . ')',
                'data_type'   => 'price',
                'value'       => '',
                'desc_tip'    => true,
                'description' => esc_html__('Cost of ONE new unit (excluding tax). The product cost is recalculated with the formula from the settings.', 'elevatestore-for-woocommerce'),
            )
        );

        if ($product) {
            $this->stock_render_history($product, 0);
        }

        echo '</div>';
    }

    /**
     * Add the stock when the product is saved.
     *
     * @param WC_Product $product Product object (saved by WooCommerce after this).
     */
    public function stock_save_simple($product)
    {
        if (!$this->stock_is_active() || !$product->is_type('simple')) {
            return;
        }

        if (
            !isset($_POST['woocommerce_meta_nonce'], $_POST['_esfw_add_stock_qty']) ||
            !wp_verify_nonce(
                sanitize_text_field(wp_unslash($_POST['woocommerce_meta_nonce'])),
                'woocommerce_save_data'
            )
        ) {
            return;
        }

        if (!current_user_can('edit_post', $product->get_id())) {
            return;
        }

        $input = $this->stock_read_input(
            sanitize_text_field(wp_unslash($_POST['_esfw_add_stock_qty'])),
            isset($_POST['_esfw_add_stock_cost']) ? sanitize_text_field(wp_unslash($_POST['_esfw_add_stock_cost'])) : ''
        );

        // Empty quantity = the admin did not use Add Stock.
        if (null === $input) {
            return;
        }

        if (isset($input['error'])) {
            $this->stock_notice($input['error']);
            return;
        }

        if (!$product->managing_stock()) {
            $this->stock_notice(__('Add Stock: turn on "Manage stock?" for this product first.', 'elevatestore-for-woocommerce'));
            return;
        }

        $message = $this->stock_add_to_product($product, $input['qty'], $input['cost']);

        if ('' !== $message) {
            $this->stock_notice($message);
        }
    }
    /* ------------------------------------------------------------------
     * Simple product: separate "Add stock" box in the sidebar.
     * ----------------------------------------------------------------*/

    public function stock_register_metabox()
    {
        if (!$this->stock_is_active()) {
            return;
        }

        add_meta_box(
            'esfw-add-stock',
            esc_html__('Add stock', 'elevatestore-for-woocommerce'),
            array($this, 'stock_render_metabox'),
            'product',
            'side',
            'default'
        );
    }

    public function stock_render_metabox($post)
    {
        $product = wc_get_product($post->ID);
        $esfw_decimals = 'yes' === get_option('esfw_stock_format_decimals', 'yes')
            ? (int) get_option('esfw_cost_decimals', 2)
            : 6;

        $esfw_expression = (string) get_option('esfw_stock_cost_expression', '(%stock_prev% * %cost_prev% + %stock% * %cost%) / %stock_new%');

        echo '<div class="esfw-as-config" hidden'
            . ' data-expression="' . esc_attr($esfw_expression) . '"'
            . ' data-label="' . esc_attr($this->stock_formula_label($esfw_expression)) . '"'
            . ' data-tip="' . esc_attr__('Enter the cost price of this product, excluding tax.', 'elevatestore-for-woocommerce') . '"'
            . ' data-decimals="' . esc_attr($esfw_decimals) . '"'
            . ' data-empty="' . esc_attr(get_option('esfw_stock_empty_cost', 'prevent')) . '"></div>';

    ?>

<?php
        echo '<p class="esfw-add-stock-hint" style="display:none;">'
            . esc_html__('Turn on "Manage stock?" in the Inventory tab to use Add stock.', 'elevatestore-for-woocommerce')
            . '</p>';

        echo '<table class="esfw-as-table"><tbody>';

        echo '<tr><td><label for="_esfw_add_stock_qty">' . esc_html__('Stock', 'elevatestore-for-woocommerce') . '</label></td>';
        echo '<td><input type="number" step="any" min="0" id="_esfw_add_stock_qty" name="_esfw_add_stock_qty" value="" title="' . esc_attr__('Units received. The stock goes up by this number when you update the product.', 'elevatestore-for-woocommerce') . '" /></td></tr>';

        echo '<tr><td><label for="_esfw_add_stock_cost">' . esc_html__('Cost', 'elevatestore-for-woocommerce') . '</label></td>';
        echo '<td><input type="number" step="any" min="0" id="_esfw_add_stock_cost" name="_esfw_add_stock_cost" value="" title="' . esc_attr__('Cost of ONE new unit (excluding tax). The product cost is recalculated with the formula from the settings.', 'elevatestore-for-woocommerce') . '" /></td></tr>';

        echo '</tbody></table>';

        if ($product) {
            $this->stock_render_history_compact($product, 0);
        }
    }

    private function stock_formula_label($expression)
    {
        $known = array(
            '(%stock_prev%*%cost_prev%+%stock%*%cost%)/%stock_new%' => __('Weighted average', 'elevatestore-for-woocommerce'),
            '%cost%'                                                => __('Latest cost', 'elevatestore-for-woocommerce'),
            '(%cost_prev%+%cost%)/2'                                => __('Simple average', 'elevatestore-for-woocommerce'),
            '%cost_prev%'                                           => __('Keep current cost', 'elevatestore-for-woocommerce'),
        );

        $key = preg_replace('/\s+/', '', (string) $expression);

        return isset($known[$key]) ? $known[$key] : __('Custom formula', 'elevatestore-for-woocommerce');
    }

    private function stock_render_formula_note()
    {
        $expression = (string) get_option('esfw_stock_cost_expression', '(%stock_prev% * %cost_prev% + %stock% * %cost%) / %stock_new%');

        $tip = __('Formula:', 'elevatestore-for-woocommerce') . ' ' . $expression . "\n\n"
            . '%stock_prev% = ' . __('stock before adding', 'elevatestore-for-woocommerce') . "\n"
            . '%cost_prev% = ' . __('current Cost Price', 'elevatestore-for-woocommerce') . "\n"
            . '%stock% = ' . __('stock you add', 'elevatestore-for-woocommerce') . "\n"
            . '%cost% = ' . __('cost of one new unit', 'elevatestore-for-woocommerce') . "\n"
            . '%stock_new% = ' . __('total stock after adding', 'elevatestore-for-woocommerce');

        echo '<p class="esfw-as-formula">' . esc_html__('Cost method:', 'elevatestore-for-woocommerce')
            . ' <strong>' . esc_html($this->stock_formula_label($expression)) . '</strong>'
            . ' <span class="dashicons dashicons-editor-help" title="' . esc_attr($tip) . '"></span></p>';
    }


    private function stock_csv_text($value)
    {
        $value = (string) $value;

        // A cell that starts with = + - @ could run as a formula in Excel.
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }

    public function stock_download_history()
    {
        $post_id = isset($_GET['post_id']) ? absint($_GET['post_id']) : 0;

        if (
            !$post_id
            || !isset($_GET['_wpnonce'])
            || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'esfw_stock_history_csv_' . $post_id)
        ) {
            wp_die(esc_html__('This link has expired. Please reload the product page and try again.', 'elevatestore-for-woocommerce'), '', array('response' => 403));
        }

        if (!current_user_can('edit_post', $post_id)) {
            wp_die(esc_html__('You are not allowed to download this history.', 'elevatestore-for-woocommerce'), '', array('response' => 403));
        }

        $product = wc_get_product($post_id);

        if (!$product) {
            wp_die(esc_html__('Product not found.', 'elevatestore-for-woocommerce'), '', array('response' => 404));
        }

        $history = $product->get_meta(self::STOCK_HISTORY_META, true);
        $history = is_array($history) ? $history : array();
        $order   = 'asc' === get_option('esfw_stock_history_order', 'desc') ? 'asc' : 'desc';

        usort(
            $history,
            function ($a, $b) use ($order) {
                $left  = isset($a['time']) ? (int) $a['time'] : 0;
                $right = isset($b['time']) ? (int) $b['time'] : 0;

                return 'asc' === $order ? $left - $right : $right - $left;
            }
        );

        $date_format = get_option('esfw_stock_history_date', 'Y-m-d');
        $date_format = '' === trim((string) $date_format) ? 'Y-m-d' : $date_format;

        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . sanitize_file_name('stock-history-' . $post_id . '-' . gmdate('Y-m-d') . '.csv') . '"');

        // BOM: Excel then reads the file as UTF-8.
        echo "\xEF\xBB\xBF";

        $out = fopen('php://output', 'w');

        fputcsv(
            $out,
            array(
                __('Date', 'elevatestore-for-woocommerce'),
                __('Product', 'elevatestore-for-woocommerce'),
                __('Stock added', 'elevatestore-for-woocommerce'),
                __('Cost of added stock', 'elevatestore-for-woocommerce'),
                __('Stock before', 'elevatestore-for-woocommerce'),
                __('Stock after', 'elevatestore-for-woocommerce'),
                __('Cost price before', 'elevatestore-for-woocommerce'),
                __('Cost price after', 'elevatestore-for-woocommerce'),
                __('Added by', 'elevatestore-for-woocommerce'),
            )
        );

        foreach ($history as $line) {
            $user = !empty($line['user']) ? get_userdata((int) $line['user']) : false;

            fputcsv(
                $out,
                array(
                    wp_date($date_format . ' H:i', isset($line['time']) ? (int) $line['time'] : 0),
                    $this->stock_csv_text($product->get_name()),
                    isset($line['qty']) ? $line['qty'] : '',
                    isset($line['purchase_cost']) ? $line['purchase_cost'] : '',
                    isset($line['stock_before']) ? $line['stock_before'] : '',
                    isset($line['stock_after']) ? $line['stock_after'] : '',
                    isset($line['cost_before']) ? $line['cost_before'] : '',
                    isset($line['cost_after']) ? $line['cost_after'] : '',
                    $user ? $this->stock_csv_text($user->display_name) : '',
                )
            );
        }

        exit;
    }

    private function stock_render_history_compact($product, $limit)
    {
        $history = $product->get_meta(self::STOCK_HISTORY_META, true);

        if (!is_array($history) || empty($history)) {
            return;
        }

        $order = 'asc' === get_option('esfw_stock_history_order', 'desc') ? 'asc' : 'desc';

        // uasort keeps the saved position (key) of every line, needed for delete.
        uasort(
            $history,
            function ($a, $b) use ($order) {
                $left  = isset($a['time']) ? (int) $a['time'] : 0;
                $right = isset($b['time']) ? (int) $b['time'] : 0;

                return 'asc' === $order ? $left - $right : $right - $left;
            }
        );

        if ($limit > 0) {
            $history = array_slice($history, 0, $limit, true);
        }

        $date_format = get_option('esfw_stock_history_date', 'Y-m-d');
        $date_format = '' === trim((string) $date_format) ? 'Y-m-d' : $date_format;
        $decimals    = (int) get_option('esfw_cost_decimals', 2);

        echo '<details class="esfw-as-history" data-post="' . esc_attr($product->get_id()) . '" data-nonce="' . esc_attr(wp_create_nonce('esfw_stock_history')) . '">';

        $download_url = wp_nonce_url(
            add_query_arg(
                array(
                    'action'  => 'esfw_stock_history_csv',
                    'post_id' => $product->get_id(),
                ),
                admin_url('admin-post.php')
            ),
            'esfw_stock_history_csv_' . $product->get_id()
        );

        echo '<summary>' . esc_html__('History', 'elevatestore-for-woocommerce')
            . '<a class="esfw-as-download" href="' . esc_url($download_url) . '" title="' . esc_attr__('Download history (CSV)', 'elevatestore-for-woocommerce') . '">'
            . '<svg width="15" height="18" viewBox="-0.4 6.72 15.12 18.56" fill="currentColor" aria-hidden="true" focusable="false"><path d="M13.48 17.6c-0.48 0-0.84 0.36-0.84 0.84v3.92c0 0.48-0.36 0.84-0.84 0.84h-9.28c-0.48 0-0.84-0.36-0.84-0.84v-3.92c0-0.44-0.36-0.84-0.84-0.84s-0.84 0.4-0.84 0.84v3.92c0 1.4 1.12 2.52 2.52 2.52h9.28c1.4 0 2.52-1.12 2.52-2.52v-3.92c0-0.44-0.36-0.84-0.84-0.84zM6.56 18.48c0.040 0.040 0.2 0.28 0.6 0.28s0.56-0.24 0.6-0.28l3.52-3.52c0.32-0.32 0.32-0.84 0-1.2-0.32-0.32-0.84-0.32-1.2 0l-2.080 2.12v-7.92c0-0.48-0.36-0.84-0.84-0.84s-0.84 0.36-0.84 0.84v7.92l-2.080-2.080c-0.32-0.32-0.84-0.32-1.2 0-0.32 0.32-0.32 0.84 0 1.2l3.52 3.48z"/></svg>'
            . '</a></summary>';
        echo '<div class="esfw-as-scroll"><table><thead><tr>';
        echo '<th>' . esc_html__('Date', 'elevatestore-for-woocommerce') . '</th>';
        echo '<th>' . esc_html__('Stock', 'elevatestore-for-woocommerce') . '</th>';
        echo '<th>' . esc_html__('Cost', 'elevatestore-for-woocommerce') . '</th>';
        echo '<th></th>';
        echo '</tr></thead><tbody>';

        foreach ($history as $key => $line) {
            $time      = isset($line['time']) ? (int) $line['time'] : 0;
            $unit_cost = isset($line['purchase_cost']) && is_numeric($line['purchase_cost'])
                ? wc_price((float) $line['purchase_cost'], array('decimals' => $decimals))
                : '&ndash;';

            echo '<tr>';
            echo '<td>' . esc_html(wp_date($date_format, $time)) . '</td>';
            echo '<td>' . esc_html(wc_format_localized_decimal(isset($line['qty']) ? $line['qty'] : 0)) . '</td>';
            echo '<td>' . wp_kses_post($unit_cost) . '</td>';
            echo '<td><button type="button" class="esfw-as-delete" data-key="' . esc_attr($key) . '" data-time="' . esc_attr($time) . '" title="' . esc_attr__('Delete this history line', 'elevatestore-for-woocommerce') . '"><span class="dashicons dashicons-trash"></span></button></td>';
            echo '</tr>';
        }

        echo '</tbody></table></div></details>';
    }

    public function stock_ajax_delete_history()
    {
        check_ajax_referer('esfw_stock_history', 'nonce');

        $post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;

        if (!$post_id || !current_user_can('edit_post', $post_id)) {
            wp_send_json_error();
        }

        $product = wc_get_product($post_id);

        if (!$product) {
            wp_send_json_error();
        }

        $history = $product->get_meta(self::STOCK_HISTORY_META, true);
        $key     = isset($_POST['key']) ? absint($_POST['key']) : -1;
        $time    = isset($_POST['time']) ? absint($_POST['time']) : 0;

        // The line must still be the same one the admin clicked.
        if (!is_array($history) || !isset($history[$key]) || (int) $history[$key]['time'] !== $time) {
            wp_send_json_error();
        }

        // Only the history line is removed. Stock and cost stay as they are.
        unset($history[$key]);

        $product->update_meta_data(self::STOCK_HISTORY_META, $history);
        $product->save_meta_data();

        wp_send_json_success();
    }

    /* ------------------------------------------------------------------
     * 4. Variation.
     * ----------------------------------------------------------------*/

    /**
     * Fields in the Inventory part of one variation.
     *
     * @param int     $loop           Position of the variation in the list.
     * @param array   $variation_data Variation data.
     * @param WP_Post $variation      Variation post.
     */
    public function stock_render_variation_fields($loop, $variation_data, $variation)
    {
        if (!$this->stock_is_active()) {
            return;
        }

        woocommerce_wp_text_input(
            array(
                'id'                => 'esfw_add_stock_qty_' . $loop,
                'name'              => 'esfw_add_stock_qty[' . $loop . ']',
                'label'             => esc_html__('Add stock', 'elevatestore-for-woocommerce'),
                'type'              => 'number',
                'value'             => '',
                'wrapper_class'     => 'form-row form-row-first',
                'custom_attributes' => array('step' => 'any', 'min' => '0'),
            )
        );

        woocommerce_wp_text_input(
            array(
                'id'            => 'esfw_add_stock_cost_' . $loop,
                'name'          => 'esfw_add_stock_cost[' . $loop . ']',
                'class'         => 'wc_input_price',
                'label'         => esc_html__('Cost of added stock', 'elevatestore-for-woocommerce') . ' (' . esc_html(get_woocommerce_currency_symbol()) . ')',
                'data_type'     => 'price',
                'value'         => '',
                'wrapper_class' => 'form-row form-row-last',
            )
        );

        $product = wc_get_product($variation->ID);

        if ($product) {
            echo '<div class="form-row form-row-full">';
            $this->stock_render_history($product, 5);
            echo '</div>';
        }
    }

    /**
     * Add the stock to a variation after WooCommerce saved it.
     *
     * @param int $variation_id Variation ID.
     * @param int $loop         Position of the variation in the list.
     */
    public function stock_save_variation($variation_id, $loop)
    {
        if (!$this->stock_is_active()) {
            return;
        }

        // WooCommerce sends one of these nonces when variations are saved.
        $nonce_ok = false;

        if (isset($_POST['security'])) {
            $nonce_ok = (bool) wp_verify_nonce(
                sanitize_text_field(wp_unslash($_POST['security'])),
                'save-variations'
            );
        }

        if (!$nonce_ok && isset($_POST['woocommerce_meta_nonce'])) {
            $nonce_ok = (bool) wp_verify_nonce(
                sanitize_text_field(wp_unslash($_POST['woocommerce_meta_nonce'])),
                'woocommerce_save_data'
            );
        }

        if (!$nonce_ok || !isset($_POST['esfw_add_stock_qty'][$loop])) {
            return;
        }

        if (!current_user_can('edit_post', $variation_id)) {
            return;
        }

        $input = $this->stock_read_input(
            sanitize_text_field(wp_unslash($_POST['esfw_add_stock_qty'][$loop])),
            isset($_POST['esfw_add_stock_cost'][$loop]) ? sanitize_text_field(wp_unslash($_POST['esfw_add_stock_cost'][$loop])) : ''
        );

        if (null === $input || isset($input['error'])) {
            return;
        }

        // Read the variation again, WooCommerce has just saved it.
        $variation = wc_get_product($variation_id);

        // The variation must have its own stock (not "Same as parent").
        if (!$variation || !$variation->managing_stock() || 'parent' === $variation->get_manage_stock()) {
            return;
        }

        $this->stock_add_to_product($variation, $input['qty'], $input['cost']);
        $variation->save();
    }

    /* ------------------------------------------------------------------
     * 5. Restock history.
     * ----------------------------------------------------------------*/

    /**
     * Print the restock history of a product as a small table.
     *
     * @param WC_Product $product Product or variation.
     * @param int        $limit   Newest lines to show (0 = all).
     */
    private function stock_render_history($product, $limit)
    {
        $history = $product->get_meta(self::STOCK_HISTORY_META, true);

        if (!is_array($history) || empty($history)) {
            return;
        }

        $order = 'asc' === get_option('esfw_stock_history_order', 'desc') ? 'asc' : 'desc';

        usort(
            $history,
            function ($a, $b) use ($order) {
                $left  = isset($a['time']) ? (int) $a['time'] : 0;
                $right = isset($b['time']) ? (int) $b['time'] : 0;

                return 'asc' === $order ? $left - $right : $right - $left;
            }
        );

        if ($limit > 0) {
            $history = array_slice($history, 0, $limit);
        }

        $date_format = get_option('esfw_stock_history_date', 'Y-m-d');
        $date_format = '' === trim((string) $date_format) ? 'Y-m-d' : $date_format;
        $decimals    = (int) get_option('esfw_cost_decimals', 2);

        echo '<p class="esfw-stock-history-title"><strong>' . esc_html__('Restock history', 'elevatestore-for-woocommerce') . '</strong></p>';
        echo '<table class="widefat striped esfw-stock-history"><thead><tr>';
        echo '<th>' . esc_html__('Date', 'elevatestore-for-woocommerce') . '</th>';
        echo '<th>' . esc_html__('Added', 'elevatestore-for-woocommerce') . '</th>';
        echo '<th>' . esc_html__('Unit cost', 'elevatestore-for-woocommerce') . '</th>';
        echo '<th>' . esc_html__('Stock', 'elevatestore-for-woocommerce') . '</th>';
        echo '<th>' . esc_html__('Cost price', 'elevatestore-for-woocommerce') . '</th>';
        echo '</tr></thead><tbody>';

        foreach ($history as $line) {
            $unit_cost   = isset($line['purchase_cost']) && is_numeric($line['purchase_cost'])
                ? number_format((float) $line['purchase_cost'], $decimals, '.', '')
                : '&ndash;';
            $cost_before = isset($line['cost_before']) && is_numeric($line['cost_before'])
                ? number_format((float) $line['cost_before'], $decimals, '.', '')
                : '&ndash;';
            $cost_after  = isset($line['cost_after']) && is_numeric($line['cost_after'])
                ? number_format((float) $line['cost_after'], $decimals, '.', '')
                : '&ndash;';

            echo '<tr>';
            echo '<td>' . esc_html(wp_date($date_format, isset($line['time']) ? (int) $line['time'] : 0)) . '</td>';
            echo '<td>+' . esc_html(wc_format_localized_decimal(isset($line['qty']) ? $line['qty'] : 0)) . '</td>';
            echo '<td>' . wp_kses_post($unit_cost) . '</td>';
            echo '<td>' . esc_html(wc_format_localized_decimal(isset($line['stock_before']) ? $line['stock_before'] : 0)) . ' &rarr; ' . esc_html(wc_format_localized_decimal(isset($line['stock_after']) ? $line['stock_after'] : 0)) . '</td>';
            echo '<td>' . wp_kses_post($cost_before) . ' &rarr; ' . wp_kses_post($cost_after) . '</td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
    }
}
