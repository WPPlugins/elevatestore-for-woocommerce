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
        add_action('admin_notices', [$this, 'admin_bulk_error_notice']);

        // The live preview needs to work while configuring the module, even if the master toggle is currently off.
        add_action('wp_ajax_esfw_barcode_preview', [$this, 'ajax_preview']);

        if (get_option('esfw_product_barcode') !== 'yes') {
            return;
        }

        // Barcode preview on the product and variation edit pages.
        add_action('woocommerce_product_options_inventory_product_data', [$this, 'show_barcode_preview'], 15);

        // Variation barcode preview is added to the pricing section (after the price and sale price fields).
        add_action('woocommerce_variation_options_pricing', [$this, 'show_variation_barcode_preview'], 15, 3);

        if (get_option('esfw_barcode_location_labels', 'yes') === 'yes') {

            // Bulk action to print barcode labels for selected products.
            add_filter('bulk_actions-edit-product', [$this, 'add_bulk_action']);

            // Handle the bulk action before WordPress renders edit.php.
            // This keeps the complete selected-product list intact and uses
            // WordPress's native bulk-post nonce for the original request.
            add_action('load-edit.php', [$this, 'handle_admin_bulk_print_request'], 1);

            // Keep the standard WordPress bulk-action filter as a compatibility
            // path for list-table implementations that dispatch through it.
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

        $barcode_label = isset($_POST['esfw_barcode_label'])
            ? sanitize_text_field(wp_unslash($_POST['esfw_barcode_label']))
            : 'Barcode';
        update_option('esfw_barcode_label', $barcode_label !== '' ? $barcode_label : 'Barcode');

        foreach (self::TOGGLE_FIELDS as $field) {
            update_option($field, isset($_POST[$field]) ? 'yes' : 'no');
        }

        $alignment = isset($_POST['esfw_barcode_alignment']) ? sanitize_key(wp_unslash($_POST['esfw_barcode_alignment'])) : 'center';
        update_option('esfw_barcode_alignment', in_array($alignment, self::ALIGNMENTS, true) ? $alignment : 'center');
    }

    /**
     * AJAX handler for the Advanced Settings live preview.
     * Uses the same generators as the final barcode output.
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
        $args = [
            'foreground' => '#000000',
            'background' => '',
        ];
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
     * Build a nonce-protected URL to the printable labels page for the given product IDs.
     *
     * Product IDs are passed through the URL because the WordPress bulk-action handler
     * already authenticates the original bulk request. The print page performs its own
     * capability, nonce, post-type, product, and per-product permission validation.
     *
     * @param array $product_ids
     * @return string
     * @since 1.0.1
     */

    private function get_print_url($product_ids)
    {
        $product_ids = array_values(
            array_unique(
                array_filter(
                    array_map('absint', (array) $product_ids)
                )
            )
        );

        return add_query_arg(
            [
                'action'   => 'esfw_print_barcode_labels',
                'products' => implode(',', $product_ids),
                '_wpnonce' => wp_create_nonce('esfw_print_barcode_labels'),
            ],
            admin_url('admin.php')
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

    private function render_admin_preview($code, $product_id = 0)
    {
        $resolved = ESFW_Barcode_Generator::get_compatible_value(
            $code,
            ESFW_Barcode_Generator::get_current_type(),
            $product_id
        );

        if ($resolved['value'] === '') {
            return '<p class="esfw-barcode-error">' . esc_html($resolved['message']) . '</p>';
        }

        $margin = max(0, (int) get_option('esfw_barcode_margin', 10));
        $html = '<span class="esfw-barcode-preview-image" style="' . esc_attr('padding:' . $margin . 'px;') . '">' .
            wp_kses(
                ESFW_Barcode_Generator::generate_svg($resolved['value'], [], ESFW_Barcode_Generator::get_current_type()),
                ESFW_Barcode_Generator::get_allowed_svg_tags()
            ) .
            '</span>';

        if ($resolved['automatic']) {
            $html .= '<p class="esfw-barcode-warning">' . esc_html($resolved['message']) . '</p>';
        }

        return $html;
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
        echo '<label class="esfw-barcode-preview-label">' . esc_html(get_option('esfw_barcode_label', 'Barcode')) . '</label>';
        echo '<span class="esfw-barcode-preview-body">';
        echo '<span class="esshow_barcode_previewfw-barcode-preview-image-wrap">';
        echo $this->render_admin_preview($code, $post->ID); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- already escaped/wp_kses()'d in render_admin_preview().
        echo '</span>';

        if (get_option('esfw_barcode_location_labels', 'yes') === 'yes') {
            echo '<a href="' . esc_url($this->get_print_url([$post->ID])) . '" class="button esfw-barcode-print-link" target="_blank">' .
                esc_html__('Print Label', 'elevatestore-for-woocommerce') . '</a>';
        }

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
        echo '<label class="esfw-barcode-preview-label">' . esc_html(get_option('esfw_barcode_label', 'Barcode')) . '</label>';
        echo '<span class="esfw-barcode-preview-body">';
        echo '<span class="esfw-barcode-preview-image-wrap">';
        echo $this->render_admin_preview($code, $variation_id); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- already escaped/wp_kses()'d in render_admin_preview().
        echo '</span>';
        echo '</span>';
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
     * Handle the Products list bulk action at the edit.php entry point.
     *
     * WordPress uses the `bulk-posts` nonce for the native Products list bulk
     * form. Handling the request here avoids losing the selected IDs before the
     * normal list-table redirect is built, while preserving WordPress nonce and
     * capability validation.
     *
     * @since 1.0.4
     */
    public function handle_admin_bulk_print_request()
    {
        if (!is_admin()) {
            return;
        }

        $post_type = isset($_REQUEST['post_type'])
            ? sanitize_key(wp_unslash($_REQUEST['post_type']))
            : '';

        if ('product' !== $post_type) {
            return;
        }

        $action = isset($_REQUEST['action'])
            ? sanitize_key(wp_unslash($_REQUEST['action']))
            : '';

        if ('esfw_print_barcode_labels' !== $action) {
            $action = isset($_REQUEST['action2'])
                ? sanitize_key(wp_unslash($_REQUEST['action2']))
                : '';
        }

        if ('esfw_print_barcode_labels' !== $action) {
            return;
        }

        // Authenticate the original WordPress Products bulk-action request.
        check_admin_referer('bulk-posts');

        if (!current_user_can('edit_products')) {
            wp_die(
                esc_html__('You are not allowed to print barcode labels.', 'elevatestore-for-woocommerce'),
                esc_html__('Barcode Labels', 'elevatestore-for-woocommerce'),
                ['response' => 403]
            );
        }

        $raw_ids = isset($_REQUEST['post'])
            ? array_map('absint', (array) wp_unslash($_REQUEST['post']))
            : [];
        $product_ids = array_values(array_unique(array_filter(array_map('absint', $raw_ids))));

        if (empty($product_ids)) {
            wp_safe_redirect(add_query_arg(
                'esfw_barcode_error',
                'no_products',
                admin_url('edit.php?post_type=product')
            ));
            exit;
        }

        foreach ($product_ids as $product_id) {
            if (
                'product' !== get_post_type($product_id)
                || !wc_get_product($product_id)
                || !current_user_can('edit_post', $product_id)
            ) {
                wp_die(
                    esc_html__('One or more selected products are invalid or you do not have permission to access them.', 'elevatestore-for-woocommerce'),
                    esc_html__('Barcode Labels', 'elevatestore-for-woocommerce'),
                    ['response' => 403]
                );
            }
        }

        wp_safe_redirect($this->get_print_url($product_ids));
        exit;
    }

    /**
     * Handle the "Print Barcode Labels" bulk action by redirecting to the printable labels page.
     *
     * WordPress has already verified the Products list bulk-action nonce before this
     * filter runs. We create a separate nonce for the standalone print request so the
     * redirect has its own, exact-purpose security token.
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

        if (!current_user_can('manage_woocommerce')) {
            return add_query_arg('esfw_barcode_error', 'permission', $redirect_to);
        }

        $product_ids = array_values(
            array_unique(
                array_filter(
                    array_map('absint', (array) $post_ids)
                )
            )
        );

        if (empty($product_ids)) {
            return add_query_arg('esfw_barcode_error', 'no_products', $redirect_to);
        }

        // Validate every ID before putting it into the print URL. Never trust the
        // product IDs received from the request or a modified browser URL.
        foreach ($product_ids as $product_id) {
            if (get_post_type($product_id) !== 'product' || !wc_get_product($product_id)) {
                return add_query_arg('esfw_barcode_error', 'invalid_product', $redirect_to);
            }

            if (!current_user_can('edit_post', $product_id)) {
                return add_query_arg('esfw_barcode_error', 'permission', $redirect_to);
            }
        }

        return $this->get_print_url($product_ids);
    }

    /**
     * Show a safe validation message when a bulk barcode request could not be created.
     * @since 1.0.4
     */
    public function admin_bulk_error_notice()
    {
        if (!is_admin() || !isset($_GET['esfw_barcode_error'])) {
            return;
        }

        $notice_nonce = isset($_GET['esfw_barcode_notice_nonce'])
            ? sanitize_text_field(wp_unslash($_GET['esfw_barcode_notice_nonce']))
            : '';

        if (
            $notice_nonce === ''
            || !wp_verify_nonce($notice_nonce, 'esfw_barcode_error_notice')
        ) {
            return;
        }

        $screen = get_current_screen();

        if (!$screen || $screen->id !== 'edit-product') {
            return;
        }

        $error = sanitize_key(wp_unslash($_GET['esfw_barcode_error']));

        $messages = [
            'no_products'     => __('Please select at least one product to print barcode labels.', 'elevatestore-for-woocommerce'),
            'invalid_product' => __('One or more selected products are invalid. Please select the products again and try printing the barcode labels.', 'elevatestore-for-woocommerce'),
            'permission'      => __('You are not allowed to print barcode labels for one or more selected products.', 'elevatestore-for-woocommerce'),
        ];

        if (!isset($messages[$error])) {
            return;
        }

        echo '<div class="notice notice-error is-dismissible"><p>' .
            esc_html($messages[$error]) .
            '</p></div>';
    }

    /**
     * Render the standalone printable barcode labels page.
     * @since 1.0.1
     */

    public function render_print_labels_page()
    {
        if (!current_user_can('manage_woocommerce')) {
            wp_die(
                esc_html__('You are not allowed to do this.', 'elevatestore-for-woocommerce'),
                esc_html__('Barcode Labels', 'elevatestore-for-woocommerce'),
                ['response' => 403]
            );
        }

        // The print page is a separate admin request. Verify the exact-purpose
        // WordPress nonce generated by get_print_url(). Do not use an AJAX nonce.
        if (
            !isset($_GET['_wpnonce']) ||
            !check_admin_referer('esfw_print_barcode_labels', '_wpnonce')
        ) {
            wp_die(
                esc_html__('Security check failed. Please return to the Products page and try printing the barcode labels again.', 'elevatestore-for-woocommerce'),
                esc_html__('Barcode Labels', 'elevatestore-for-woocommerce'),
                ['response' => 403]
            );
        }

        $raw_product_ids = isset($_GET['products'])
            ? sanitize_text_field(wp_unslash($_GET['products']))
            : '';

        $product_ids = $raw_product_ids !== ''
            ? array_values(
                array_unique(
                    array_filter(
                        array_map('absint', explode(',', $raw_product_ids))
                    )
                )
            )
            : [];

        if (empty($product_ids)) {
            wp_die(
                esc_html__('No products were selected for barcode printing. Please return to the Products page and select at least one product.', 'elevatestore-for-woocommerce'),
                esc_html__('Barcode Labels', 'elevatestore-for-woocommerce'),
                ['response' => 400]
            );
        }

        // Validate every received product ID and its access rights before any
        // product data is rendered. A tampered URL cannot print another user's products.
        foreach ($product_ids as $product_id) {
            if (
                get_post_type($product_id) !== 'product'
                || !wc_get_product($product_id)
                || !current_user_can('edit_post', $product_id)
            ) {
                wp_die(
                    esc_html__('One or more selected products are invalid or you do not have permission to access them.', 'elevatestore-for-woocommerce'),
                    esc_html__('Barcode Labels', 'elevatestore-for-woocommerce'),
                    ['response' => 403]
                );
            }
        }

        require ESFW_PATH . 'modules/product-barcode/print-labels-page.php';

        exit;
    }
}
