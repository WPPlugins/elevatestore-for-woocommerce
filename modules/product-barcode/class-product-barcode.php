<?php

if (!defined('ABSPATH')) {
    exit;
}

class ESFW_Product_Barcode
{

    /**
     * Toggle option fields saved as a plain 'yes'/'no' checkbox.
     * @since 1.0.1
     */

    const TOGGLE_FIELDS = [
        'esfw_barcode_show_text',
        'esfw_barcode_show_name',
        'esfw_barcode_location_product',
        'esfw_barcode_location_my_account_orders',
        'esfw_barcode_location_admin_orders',
        'esfw_barcode_location_invoice',
        'esfw_barcode_location_labels',
    ];

    const ALIGNMENTS = ['left', 'center', 'right'];

    /**
     * Constructor to initialize hooks and actions.
     * @since 1.0.1
     */

    public function __construct()
    {
        // Settings are saved from the shared ESFW settings page regardless of whether the module is currently enabled.
        add_action('admin_init', [$this, 'save_settings']);

        // The live preview needs to work while configuring the module, even if the master toggle is currently off.
        add_action('wp_ajax_esfw_barcode_preview', [$this, 'ajax_preview']);

        if (get_option('esfw_product_barcode') !== 'yes') {
            return;
        }

        // Barcode preview on the product and variation edit pages.
        add_action('woocommerce_product_options_inventory_product_data', [$this, 'show_barcode_preview'], 20);

        // Variation barcode preview is added to the pricing section (after the price and sale price fields).
        add_action('woocommerce_variation_options_pricing', [$this, 'show_variation_barcode_preview'], 20, 3);

        if (get_option('esfw_barcode_location_labels', 'yes') === 'yes') {

            // Bulk action to print barcode labels for selected products.
            add_filter('bulk_actions-edit-product', [$this, 'add_bulk_action']);

            // Handle the bulk action by redirecting to the printable labels page.
            add_filter('handle_bulk_actions-edit-product', [$this, 'handle_bulk_action'], 10, 3);

            // Standalone printable labels page.
            add_action('admin_action_esfw_print_barcode_labels', [$this, 'render_print_labels_page']);
        }
    }

    /**
     * Save Product Barcode settings posted from the shared ESFW settings page.
     * @since 1.0.1
     */

    public function save_settings()
    {
        if (!isset($_POST['esfw_save'])) {
            return;
        }

        check_admin_referer('esfw_settings');

        if (!current_user_can('manage_woocommerce')) {
            return;
        }

        update_option('esfw_product_barcode', isset($_POST['product_barcode']) ? 'yes' : 'no');

        $type = isset($_POST['esfw_barcode_type']) ? sanitize_key(wp_unslash($_POST['esfw_barcode_type'])) : 'code128';
        update_option('esfw_barcode_type', array_key_exists($type, ESFW_Barcode_Generator::get_types()) ? $type : 'code128');

        foreach (self::TOGGLE_FIELDS as $field) {
            update_option($field, isset($_POST[$field]) ? 'yes' : 'no');
        }

        $alignment = isset($_POST['esfw_barcode_alignment']) ? sanitize_key(wp_unslash($_POST['esfw_barcode_alignment'])) : 'center';
        update_option('esfw_barcode_alignment', in_array($alignment, self::ALIGNMENTS, true) ? $alignment : 'center');
    }

    /**
     * AJAX handler for the Advanced Settings live preview. Reuses the exact
     * same dispatcher/generators used for real barcode output, so the
     * preview never drifts from what actually renders on the site.
     * @since 1.0.1
     */

    public function ajax_preview()
    {
        check_ajax_referer('esfw_barcode_preview', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error();
        }

        $type = isset($_POST['type']) ? sanitize_key(wp_unslash($_POST['type'])) : 'code128';

        if (!array_key_exists($type, ESFW_Barcode_Generator::get_types())) {
            $type = 'code128';
        }
        $sample = ESFW_Barcode_Generator::get_types()[$type]['sample'];
        $svg = ESFW_Barcode_Generator::generate_svg($sample, $args, $type);

        wp_send_json_success([
            'svg'    => wp_kses($svg, ESFW_Barcode_Generator::get_allowed_svg_tags()),
            'sample' => $sample,
        ]);
    }

    /**
     * Get the stored product code for a given product ID and optional variation ID.
     * Reads the same table Module 1 (Advanced Product Code) writes to.
     *
     * @param int $product_id
     * @param int|null $variation_id
     * @return string
     * @since 1.0.1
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
     * Build a nonce-protected URL to the printable labels page for the given product IDs.
     *
     * @param array $product_ids
     * @return string
     * @since 1.0.1
     */

    private function get_print_url($product_ids)
    {
        
        return wp_nonce_url(
            add_query_arg(
                [
                    'action'   => 'esfw_print_barcode_labels',
                    'products' => implode(',', array_map('absint', $product_ids)),
                ],
                admin_url('admin.php')
            ),
            'esfw_print_barcode_labels'
        );
    }

    /**
     * Render either the barcode SVG or an inline admin-facing warning
     * explaining why the current code can't be encoded with the selected
     * barcode type.
     *
     * @param string $code
     * @return string
     * @since 1.0.1
     */

    private function render_admin_preview($code)
    {
        $validation = ESFW_Barcode_Generator::validate($code);

        if ($validation !== true) {
            return '<p class="esfw-barcode-error">' . esc_html($validation) . '</p>';
        }

        $margin = max(0, (int) get_option('esfw_barcode_margin', 10));

        return '<span class="esfw-barcode-preview-image" style="' . esc_attr('padding:' . $margin . 'px;') . '">' .
            wp_kses(ESFW_Barcode_Generator::generate_svg($code), ESFW_Barcode_Generator::get_allowed_svg_tags()) .
            '</span>';
    }

    /**
     * Display a barcode preview on the product edit page.
     * @since 1.0.1
     */

    public function show_barcode_preview()
    {
        global $post;

        if (!isset($post->ID)) {
            return;
        }

        $code = $this->get_product_code($post->ID);

        if (empty($code)) {
            return;
        }

        echo '<p class="form-field esfw-barcode-preview-field">';
        echo '<label>' . esc_html__('Barcode', 'elevatestore-for-woocommerce') . '</label>';
        echo '<span class="esfw-barcode-preview-body">';
        echo $this->render_admin_preview($code); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- already escaped/wp_kses()'d in render_admin_preview().
        echo '<br>';
        echo '<a href="' . esc_url($this->get_print_url([$post->ID])) . '" class="button esfw-barcode-print-link" target="_blank">' .
            esc_html__('Print Label', 'elevatestore-for-woocommerce') . '</a>';
        echo '</span>';
        echo '</p>';
    }

    /**
     * Display a barcode preview on the variation edit page.
     *
     * @param int $loop
     * @param array $variation_data
     * @param WP_Post $variation
     * @since 1.0.1
     */

    public function show_variation_barcode_preview($loop, $variation_data, $variation)
    {
        $variation_id = $variation->ID;
        $parent_id = $variation->post_parent;
        $code = $this->get_product_code($parent_id, $variation_id);

        if (empty($code)) {
            return;
        }

        echo '<div class="form-row form-row-full esfw-barcode-preview-field">';
        echo '<label>' . esc_html__('Barcode', 'elevatestore-for-woocommerce') . '</label>';
        echo $this->render_admin_preview($code); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- already escaped/wp_kses()'d in render_admin_preview().
        echo '</div>';
    }

    /**
     * Register the "Print Barcode Labels" bulk action on the products list.
     *
     * @param array $bulk_actions
     * @return array
     * @since 1.0.1
     */

    public function add_bulk_action($bulk_actions)
    {
        $bulk_actions['esfw_print_barcode_labels'] = __('Print Barcode Labels', 'elevatestore-for-woocommerce');

        return $bulk_actions;
    }

    /**
     * Handle the "Print Barcode Labels" bulk action by redirecting to the printable labels page.
     *
     * @param string $redirect_to
     * @param string $action
     * @param array $post_ids
     * @return string
     * @since 1.0.1
     */

    public function handle_bulk_action($redirect_to, $action, $post_ids)
    {
        if ($action !== 'esfw_print_barcode_labels') {
            return $redirect_to;
        }

        return $this->get_print_url($post_ids);
    }

    /**
     * Render the standalone printable barcode labels page.
     * @since 1.0.1
     */

    public function render_print_labels_page()
    {
        if (!current_user_can('manage_woocommerce')) {
            wp_die(esc_html__('You are not allowed to do this.', 'elevatestore-for-woocommerce'));
        }

        check_admin_referer('esfw_print_barcode_labels');

        $product_ids = isset($_GET['products'])
            ? array_filter(array_map('absint', explode(',', sanitize_text_field(wp_unslash($_GET['products'])))))
            : [];

        require ESFW_PATH . 'modules/product-barcode/print-labels-page.php';

        exit;
    }
}
