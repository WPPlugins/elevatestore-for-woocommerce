<?php

if (!defined('ABSPATH')) {
    exit;
}

class ESFW_Product_Code
{

    /**
     * Constructor to initialize hooks and actions.
     */

    public function __construct()
    {
        //Add fields to toggle and update satus and save db
        add_action('admin_init', [$this, 'save_settings']);
        add_action('wp_ajax_esfw_update_module_status', [$this, 'ajax_update_status']);
        if (get_option('esfw_product_code') !== 'yes') {
            return;
        }

        // Add fields to product and variation edit pages
        add_action('woocommerce_product_options_inventory_product_data', [$this, 'add_field']);

        // Add fields to variation edit pages
        add_action('woocommerce_variation_options_pricing', [$this, 'add_variation_field'], 10, 3);

        // Save product and variation fields
        add_action('woocommerce_save_product_variation', [$this, 'save_variation_field'], 10, 2);

        // Add product code data to variation data for frontend display
        add_filter('woocommerce_available_variation', [$this, 'add_variation_product_code_data'], 10, 3);

        // Add search functionality for product codes in the admin product list
        add_action('pre_get_posts', [$this, 'search_by_product_code']);

        // Add bulk actions for generating and deleting product codes
        add_action('woocommerce_process_product_meta', [$this, 'save_field']);

        // Add bulk actions for generating and deleting product codes
        add_filter('bulk_actions-edit-product', [$this, 'add_bulk_action']);

        // Handle bulk actions for generating and deleting product codes
        add_filter('handle_bulk_actions-edit-product', [$this, 'handle_bulk_action'], 10, 3);

        // Product Code fields inside the WooCommerce Bulk Edit panel.
        add_action('woocommerce_product_bulk_edit_end', [$this, 'bulk_edit_render_fields'], 99);

        // Save the Product Code fields of the Bulk Edit panel and show the result.
        add_action('woocommerce_product_bulk_edit_save', [$this, 'bulk_edit_save_code'], 20);
        add_action('admin_notices', [$this, 'bulk_edit_notice']);
        // Load the variations of the selected variable products into the Bulk Edit panel.
        add_action('wp_ajax_esfw_bulk_get_variations', [$this, 'ajax_bulk_get_variations']);

        // Add product code column to the admin product list if enabled in settings
        if (get_option('esfw_show_product_code_admin_column') === 'yes') {

            // Add product code column to the admin product list
            add_filter('manage_edit-product_columns', [$this, 'add_column']);

            // Display product code in the custom column for each product in the admin product list
            add_action('manage_product_posts_custom_column', [$this, 'show_column'], 10, 2);
        }

        // Add product code to the frontend product page if enabled in settings
        if (get_option('esfw_show_product_code_product_page') === 'yes') {

            // Add product code to the frontend product page
            add_action('woocommerce_single_product_summary', [$this, 'show_frontend'], 25);
        }

        // Add action to generate product code for duplicated products
        add_action('woocommerce_product_duplicate', [$this, 'generate_duplicate_product_code'], 10, 2);

        // Add admin notices for bulk actions
        add_action('admin_notices', [$this, 'bulk_notice']);

        // Add filter to restrict products by product code in the admin product list
        add_action('restrict_manage_posts', [$this, 'add_product_code_filter']);

        // Add action to filter products by product code in the admin product list
        add_action('pre_get_posts', [$this, 'filter_products_by_code']);
    }


    /**
     * AJAX handler: toggle the "Advanced Product Code" module on/off and
     * persist it immediately, without requiring the full settings form save.
 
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

        update_option(
            'esfw_product_code',
            isset($_POST['product_code']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_auto_generate_new_product_code',
            isset($_POST['esfw_auto_generate_new_product_code']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_enable_auto_product_code',
            isset($_POST['esfw_enable_auto_product_code']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_auto_product_code',
            isset($_POST['esfw_auto_product_code']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_auto_variation_product_code',
            isset($_POST['esfw_auto_variation_product_code']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_auto_grouped_product_code',
            isset($_POST['esfw_auto_grouped_product_code']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_auto_external_product_code',
            isset($_POST['esfw_auto_external_product_code']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_field_title',
            isset($_POST['esfw_field_title'])
                ? sanitize_text_field(wp_unslash($_POST['esfw_field_title']))
                : 'Product Code'
        );

        update_option(
            'esfw_column_title',
            isset($_POST['esfw_column_title'])
                ? sanitize_text_field(wp_unslash($_POST['esfw_column_title']))
                : 'Product Code'
        );

        $esfw_prefix_fields = [
            'esfw_prefix_simple'   => 'SIM-',
            'esfw_prefix_variable' => 'VAR-',
            'esfw_prefix_grouped'  => 'GRP-',
            'esfw_prefix_external' => 'EXT-',
        ];

        foreach ($esfw_prefix_fields as $esfw_option_name => $esfw_default_value) {
            $esfw_value = isset($_POST[$esfw_option_name])
                ? sanitize_text_field(wp_unslash($_POST[$esfw_option_name]))
                : $esfw_default_value;

            if (empty($esfw_value)) {
                $esfw_value = $esfw_default_value;
            }

            if (!preg_match('/^[A-Za-z0-9\-]+$/', $esfw_value)) {
                add_settings_error(
                    'esfw_messages',
                    'invalid_' . $esfw_option_name,
                    sprintf(
                        /* translators: %s: The option name whose prefix is invalid. */
                        __(
                            'Invalid prefix for %s. Only letters, numbers and hyphens are allowed.',
                            'elevatestore-for-woocommerce'
                        ),
                        $esfw_option_name
                    ),
                    'error'
                );
            } else {
                update_option($esfw_option_name, $esfw_value);
            }
        }

        update_option(
            'esfw_show_product_code_product_page',
            isset($_POST['show_product_code_product_page']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_show_product_code_admin_column',
            isset($_POST['show_product_code_admin_column']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_hide_empty_product_code',
            isset($_POST['esfw_hide_empty_product_code']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_show_product_code_checkout',
            isset($_POST['show_product_code_checkout']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_show_product_code_order_details',
            isset($_POST['show_product_code_order_details']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_show_product_code_order_emails',
            isset($_POST['show_product_code_order_emails']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_show_product_code_invoice',
            isset($_POST['show_product_code_invoice']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_show_product_code_cart',
            isset($_POST['show_product_code_cart']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_show_bulk_code_actions',
            isset($_POST['esfw_show_bulk_code_actions']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_bulk_edit_product_code',
            isset($_POST['esfw_bulk_edit_product_code']) ? 'yes' : 'no'
        );

        $esfw_bulk_code_case = isset($_POST['esfw_bulk_code_case'])
            ? sanitize_key(wp_unslash($_POST['esfw_bulk_code_case']))
            : 'keep';

        if (!in_array($esfw_bulk_code_case, array('keep', 'upper', 'lower'), true)) {
            $esfw_bulk_code_case = 'keep';
        }

        update_option('esfw_bulk_code_case', $esfw_bulk_code_case);
    }

    public function ajax_update_status()
    {
        check_ajax_referer('esfw_module_toggle', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error();
        }

        $module = isset($_POST['module'])
            ? sanitize_text_field(wp_unslash($_POST['module']))
            : '';

        $status = (isset($_POST['status']) && $_POST['status'] === 'yes')
            ? 'yes'
            : 'no';

        switch ($module) {

            case 'product_code':
                update_option('esfw_product_code', $status);
                break;

            case 'product_badge':
                update_option('esfw_product_badge', $status);
                break;

            case 'product_barcode':
                update_option('esfw_product_barcode', $status);
                break;

            case 'order_duplicator':
                update_option('esfw_order_duplicator', $status);
                break;

            case 'delivery_pickup_scheduling':
                update_option('esfw_delivery_pickup_scheduling', $status);
                break;

            case 'whatsapp':
                update_option('esfw_whatsapp', $status);
                break;

            case 'invoice_delivery_note':
                update_option('esfw_invoice_enabled', $status);
                break;


            default:
                wp_send_json_error([
                    'message' => 'Invalid module'
                ]);
        }

        wp_send_json_success([
            'status' => $status,
            'module' => $module,
        ]);
    }

    /**
     * Get the product code for a given product ID and optional variation ID.
     * @param int $product_id The ID of the product.
     * @param int|null $variation_id The ID of the variation, if applicable.
     * @return string The product code.
     * @since 1.0.0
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
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads or updates the plugin's own Product Code table; no WordPress API exists for it.
            $cache[$cache_key] = $wpdb->get_var(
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
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads the plugin's own Product Code table; the result is cached in a static array.
        $cache[$cache_key] = $wpdb->get_var(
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
     * Save the product code for a given product ID.
     *
     * @param int $product_id The ID of the product.
     * @param string $product_code The product code to save.
     * @param string $product_type The type of the product (simple, variable, etc.).
     * @param string $source The source of the product code (manual, auto, bulk, duplicate).
     * @since 1.0.0
     */

    private function save_product_code($product_id, $product_code, $product_type, $source = 'manual')
    {
        global $wpdb;

        $product = wc_get_product($product_id);
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads or updates the plugin's own Product Code table; no WordPress API exists for it.
        $exists = $wpdb->get_var(
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads or updates the plugin's own Product Code table; no WordPress API exists for it.
            $wpdb->prepare(
                "SELECT id
        FROM {$wpdb->prefix}esfw_product_codes
        WHERE product_id = %d
        AND variation_id IS NULL",
                $product_id
            )
        );
        $data = [
            'product_code' => $product_code,
            'product_type' => $product_type,
            'sku'          => $product ? $product->get_sku() : '',
            'source'       => $source,
            'status'       => 'active',
        ];

        if ($exists) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads or updates the plugin's own Product Code table; no WordPress API exists for it.
            $wpdb->update(
                $wpdb->prefix . 'esfw_product_codes',
                $data,
                [
                    'product_id'   => $product_id,
                    'variation_id' => null
                ]
            );
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Writes to the plugin's own Product Code table.
            $wpdb->insert(
                $wpdb->prefix . 'esfw_product_codes',
                array_merge(
                    ['product_id' => $product_id],
                    $data,
                    ['created_by' => get_current_user_id()]
                )
            );
        }
    }

    /**
     * Check if a product has variation codes.
     * @param int $product_id The ID of the product.
     * @return bool True if the product has variation codes, false otherwise.
     * @since 1.0.0
     */

    private function has_variation_codes($product_id)
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads or updates the plugin's own Product Code table; no WordPress API exists for it.
        $count = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(id)
        FROM {$wpdb->prefix}esfw_product_codes
        WHERE product_id = %d
        AND variation_id IS NOT NULL
        AND status != %s",
                $product_id,
                'deleted'
            )
        );

        return $count > 0;
    }

    /**
     * Get the current product type from the submitted value or product object.
     *
     * @param WC_Product|false $product Product object, if available.
     * @return string Product type.
     * @since 1.0.5
     */

    private function get_current_product_type($product)
    {
        if (
            isset($_POST['product-type'], $_POST['_wpnonce']) &&
            wp_verify_nonce(
                sanitize_text_field(wp_unslash($_POST['_wpnonce'])),
                'update-post_' . absint($_POST['post_ID'] ?? 0)
            )
        ) {
            $submitted_type = sanitize_text_field(wp_unslash($_POST['product-type']));

            if ($submitted_type !== '') {
                return $submitted_type;
            }
        }

        return $product ? $product->get_type() : 'simple';
    }

    /**
     * Add a custom field for the product code in the WooCommerce product edit page.
     *
     * @since 1.0.0
     */

    public function add_field()
    {
        global $post;

        $product_code = isset($post->ID) ? $this->get_product_code($post->ID) : '';
        $field_title = get_option('esfw_field_title', 'Product Code');
        $has_variation_codes = isset($post->ID) ? $this->has_variation_codes($post->ID) : false;

        woocommerce_wp_text_input([
            'id' => '_esfw_product_code',
            'value' => $product_code,
            'label' => $field_title,
            'wrapper_class' => 'show_if_simple show_if_variable show_if_external show_if_grouped',
            'desc_tip' => true,
            'description' => __('Enter unique product code.', 'elevatestore-for-woocommerce'),
        ]);

        echo '<input 
    type="hidden" 
    name="esfw_delete_variations" 
    id="esfw_delete_variations" 
    value="no">';

        echo '<input 
    type="hidden" 
    id="esfw_has_variation_codes" 
    value="' . esc_attr($has_variation_codes ? 'yes' : 'no') . '">';
    }

    /**
     * Add a custom field for the product code in the WooCommerce variation edit page.
     *
     * @param int $loop The loop index for the variation.
     * @param array $variation_data The variation data.
     * @param object $variation The variation object.
     * @since 1.0.0
     */

    public function add_variation_field($loop, $variation_data, $variation)
    {
        $variation_id = $variation->ID;
        $parent_id = $variation->post_parent;
        $variation_code = $this->get_product_code($parent_id, $variation_id);

        woocommerce_wp_text_input([
            'id'            => '_esfw_variation_product_code[' . $variation_id . ']',
            'label' => get_option(
                'esfw_field_title',
                'Product Code'
            ),
            'value'         => $variation_code,
            'wrapper_class' => 'form-row form-row-full',
        ]);
    }

    /**
     * Save the product code for a variation when the variation is saved.
     *
     * @param int $variation_id The ID of the variation.
     * @param int $i The loop index for the variation.
     * @since 1.0.0
     */

    public function save_variation_field($variation_id, $i)
    {
        if (
            !isset($_POST['security']) ||
            !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['security'])), 'save-variations')
        ) {
            return;
        }

        if (!current_user_can('edit_products')) {
            return;
        }

        global $wpdb;
        $table = $wpdb->prefix . 'esfw_product_codes';
        $product = wc_get_product($variation_id);

        if (!$product) {
            return;
        }

        $parent_id = $product->get_parent_id();

        $product_code = isset($_POST['_esfw_variation_product_code'][$variation_id])
            ? sanitize_text_field(
                wp_unslash($_POST['_esfw_variation_product_code'][$variation_id])
            )
            : '';

        if (empty($product_code)) {

            // manually deleted variation code
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads or updates the plugin's own Product Code table; no WordPress API exists for it.
            $wpdb->update(
                $table,
                [
                    'status' => 'deleted'
                ],
                [
                    'variation_id' => $variation_id
                ]
            );

            // if auto generate ON, regenerate it
            if (get_option('esfw_auto_variation_product_code') === 'yes') {
                $product_code =
                    get_option('esfw_prefix_variable', 'VAR-') .
                    $parent_id .
                    '-' .
                    $variation_id;
            } else {
                return;
            }
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads or updates the plugin's own Product Code table; no WordPress API exists for it.
        $duplicate_code = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT id
        FROM {$wpdb->prefix}esfw_product_codes
        WHERE product_code = %s
        AND id NOT IN (
            SELECT id FROM {$wpdb->prefix}esfw_product_codes
            WHERE variation_id = %d
        )
        AND status != %s",
                $product_code,
                $variation_id,
                'deleted'
            )
        );

        if ($duplicate_code) {
            $product_code = 'VAR-' . $parent_id . '-' . $variation_id . '-' . wp_rand(10, 99);
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads or updates the plugin's own Product Code table; no WordPress API exists for it.
        $existing_id = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT id
        FROM {$wpdb->prefix}esfw_product_codes
        WHERE variation_id = %d",
                $variation_id
            )
        );

        if ($existing_id) {
            $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin's own table.
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads or updates the plugin's own Product Code table; no WordPress API exists for it.
                $table,
                [
                    'product_code' => $product_code,
                    'product_type' => 'variation',
                    'status'       => 'active',
                    'source'       => 'manual',
                ],
                [
                    'variation_id' => $variation_id
                ]
            );
        } else {
            $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Plugin's own table.
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Writes to the plugin's own Product Code table.
                $table,
                [
                    'product_id'   => $parent_id,
                    'variation_id' => $variation_id,
                    'product_code' => $product_code,
                    'product_type' => 'variation',
                    'status'       => 'active',
                    'source'       => 'manual',
                    'created_by'   => get_current_user_id(),
                ]
            );
        }
    }

    /**
     * Display admin notices for bulk actions.
     *
     * @since 1.0.0
     */

    public function bulk_notice()
    {
        $generated_key = 'esfw_bulk_generated_' . get_current_user_id();
        $generated_count = get_transient($generated_key);

        if (false !== $generated_count) {
            delete_transient($generated_key);
            $count = absint($generated_count);

            printf(
                '<div class="notice notice-success is-dismissible"><p>%s</p></div>',
                esc_html(
                    sprintf(
                        /* translators: %d: number of product codes generated. */
                        _n('%d product code generated successfully.', '%d product codes generated successfully.', $count, 'elevatestore-for-woocommerce'),
                        $count
                    )
                )
            );
        }

        $deleted_key = 'esfw_bulk_deleted_' . get_current_user_id();
        $deleted_count = get_transient($deleted_key);

        if (false !== $deleted_count) {
            delete_transient($deleted_key);
            $count = absint($deleted_count);

            printf(
                '<div class="notice notice-success is-dismissible"><p>%s</p></div>',
                esc_html(
                    sprintf(
                        /* translators: %d: number of product codes deleted. */
                        _n('%d product code deleted successfully.', '%d product codes deleted successfully.', $count, 'elevatestore-for-woocommerce'),
                        $count
                    )
                )
            );
        }
    }

    /**
     * Auto-generate a Product Code for a newly created product using the
     * existing Prefix configuration, when:
     *  - "Automatic Product Code Generation" (esfw_auto_generate_new_product_code) is ON
     *  - the product does not already have a Product Code
     *
     * This is a dedicated toggle for new-product creation, separate from
     * "Enable Automatic Product Codes" (esfw_enable_auto_product_code), which
     * continues to control ONLY the "Generate Product Codes" bulk action on
     * the Products list, exactly as before.
     *
     * For the code's prefix:
     *  - The Prefix configured for the product's own type is always used
     *    (esfw_prefix_simple / esfw_prefix_variable / esfw_prefix_grouped /
     *    esfw_prefix_external), based on the product type selected when
     *    creating the product (simple, variable, grouped, external).
     *  - The per-type "Enable Auto Generate ... Product Code" toggles
     *    (esfw_auto_product_code / esfw_auto_variation_product_code /
     *    esfw_auto_grouped_product_code / esfw_auto_external_product_code) do
     *    NOT affect this; they only control the "Generate Product Codes"
     *    bulk action on the Products list, exactly as before.
     *  - Only if the product's type has no configured prefix (e.g. a custom
     *    product type) does it fall back to the generic default "PRD-"
     *    prefix, so a code is still generated.
     *
     * @param int $product_id The ID of the product being saved.
     * @return bool True if a code was generated and saved, false otherwise.
     * @since 1.0.0
     */

    private function maybe_auto_generate_code($product_id)
    {

        if (get_option('esfw_auto_generate_new_product_code', 'no') !== 'yes') {
            return false;
        }

        $product = wc_get_product($product_id);

        if (!$product) {
            return false;
        }

        /**
         * Get the selected product type when creating a new product.
         *
         * @since 1.0.5
         */
        $product_type = $this->get_current_product_type($product);

        // Manual code always wins; only assign when no code exists yet.
        $existing_code = $this->get_product_code($product_id);

        if (!empty($existing_code)) {
            return false;
        }

        // Prefix configuration, keyed by product type, same map/defaults as
        // the bulk action. Whatever prefix is configured for the product's
        // own type is what gets used - there is no separate "use configured
        // prefix" gate for this. The per-type "Enable Auto Generate ...
        // Product Code" toggles only control the "Generate Product Codes"
        // bulk action on the Products list, not new-product creation.
        $prefixes = [
            'simple'   => get_option('esfw_prefix_simple', 'SIM-'),
            'variable' => get_option('esfw_prefix_variable', 'VAR-'),
            'grouped'  => get_option('esfw_prefix_grouped', 'GRP-'),
            'external' => get_option('esfw_prefix_external', 'EXT-'),
        ];

        $prefix = (isset($prefixes[$product_type]) && $prefixes[$product_type] !== '')
            ? $prefixes[$product_type]
            // Unknown/custom product type with no configured prefix -> fall
            // back to a generic default so a code is still generated.
            : 'PRD-';

        $generated_code = $prefix . $product_id;

        // Uniqueness safeguard, mirrors the check used for manual entries.
        global $wpdb;
        $duplicate = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin's own table.
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads or updates the plugin's own Product Code table; no WordPress API exists for it.
            $wpdb->prepare(
                "SELECT id
            FROM {$wpdb->prefix}esfw_product_codes
            WHERE product_code = %s
            AND product_id != %d
            AND variation_id IS NULL
            AND status != %s",
                $generated_code,
                $product_id,
                'deleted'
            )
        );

        if ($duplicate) {
            $generated_code = $prefix . $product_id . '-' . wp_rand(10, 99);
        }

        $this->save_product_code(
            $product_id,
            $generated_code,
            $product_type,
            'auto'
        );

        return true;
    }

    /**
     * Save the product code for a product when the product is saved.
     *
     * @param int $product_id The ID of the product.
     * @since 1.0.0
     */

    public function save_field($product_id)
    {
        if (
            !isset($_POST['woocommerce_meta_nonce']) ||
            !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['woocommerce_meta_nonce'])), 'woocommerce_save_data')
        ) {
            return;
        }

        if (!current_user_can('edit_post', $product_id)) {
            return;
        }

        global $wpdb;
        $product_code = isset($_POST['_esfw_product_code'])
            ? sanitize_text_field(
                wp_unslash($_POST['_esfw_product_code'])
            )
            : '';

        // FIRST handle empty
        if ($product_code === '') {

            // Try automatic generation first. If a code is actually generated,
            // this is a brand-new product with no prior code, so we must NOT
            // fall through to the "field cleared -> delete existing code"
            // logic below, or the code we just inserted would immediately be
            // marked deleted.
            if ($this->maybe_auto_generate_code($product_id)) {
                return;
            }

            $delete_variations = isset($_POST['esfw_delete_variations'])
                ? sanitize_text_field(
                    wp_unslash($_POST['esfw_delete_variations'])
                )
                : 'no';

            // Delete parent only
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads or updates the plugin's own Product Code table; no WordPress API exists for it.
            $wpdb->update(
                $wpdb->prefix . 'esfw_product_codes',
                [
                    'status' => 'deleted'
                ],
                [
                    'product_id'   => $product_id,
                    'variation_id' => null
                ]
            );

            // Delete all variations if confirmed
            if ($delete_variations === 'yes') {
                $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin's own table.
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads or updates the plugin's own Product Code table; no WordPress API exists for it.
                    $wpdb->prefix . 'esfw_product_codes',
                    [
                        'status' => 'deleted'
                    ],
                    [
                        'product_id' => $product_id
                    ],
                    [
                        '%s'
                    ],
                    [
                        '%d'
                    ]
                );
            }

            return;
        }

        // Rule 1: only letters, numbers, hyphen
        if (!preg_match('/^[A-Za-z0-9\-]+$/', $product_code)) {
            WC_Admin_Meta_Boxes::add_error(
                __('Product Code can only contain letters, numbers and hyphens.', 'elevatestore-for-woocommerce')
            );
            return;
        }

        // Rule 2: minimum length
        if (strlen($product_code) < 4) {
            WC_Admin_Meta_Boxes::add_error(
                __('Product Code must be at least 4 characters long.', 'elevatestore-for-woocommerce')
            );
            return;
        }

        // Rule 3: maximum length
        if (strlen($product_code) > 20) {
            WC_Admin_Meta_Boxes::add_error(
                __('Product Code cannot exceed 20 characters.', 'elevatestore-for-woocommerce')
            );
            return;
        }

        // Rule 4: validate prefix by product type
        $product = wc_get_product($product_id);
        /**
         * Get the selected product type when creating a new product.
         *
         * @since 1.0.5
         */
        $product_type = $this->get_current_product_type($product);

        global $wpdb;
        $existing_products = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin's own table.
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads or updates the plugin's own Product Code table; no WordPress API exists for it.
            $wpdb->prepare(
                "SELECT id
        FROM {$wpdb->prefix}esfw_product_codes
        WHERE product_code = %s
        AND product_id != %d
        AND variation_id IS NULL
        AND status != %s",
                $product_code,
                $product_id,
                'deleted'
            )
        );

        if (!empty($existing_products)) {
            WC_Admin_Meta_Boxes::add_error(
                __('Duplicate Product Code found. Please use a unique code.', 'elevatestore-for-woocommerce')
            );
            return;
        }

        $this->save_product_code(
            $product_id,
            $product_code,
            $product_type,
            'manual'
        );
    }
    /**
     * Render the Product Code table in the WooCommerce Bulk Edit panel.
     *
     * One row is built (by admin.js) for every selected product:
     * Product + current code | New Prefix | New Code Number | Preview.
     *
     * @since 1.0.6
     */
    public function bulk_edit_render_fields()
    {
        if ('yes' !== get_option('esfw_bulk_edit_product_code', 'yes')) {
            return;
        }
?>

        <div
            class="esfw-bulk-code"
            data-case="<?php echo esc_attr(get_option('esfw_bulk_code_case', 'keep')); ?>"
            data-prefix-simple="<?php echo esc_attr(get_option('esfw_prefix_simple', 'SIM-')); ?>"
            data-prefix-grouped="<?php echo esc_attr(get_option('esfw_prefix_grouped', 'GRP-')); ?>"
            data-prefix-external="<?php echo esc_attr(get_option('esfw_prefix_external', 'EXT-')); ?>"
            data-prefix-variable="<?php echo esc_attr(get_option('esfw_prefix_variable', 'VAR-')); ?>"
            data-ajax-url="<?php echo esc_url(admin_url('admin-ajax.php')); ?>"
            data-text-nocode="<?php echo esc_attr__('No code', 'elevatestore-for-woocommerce'); ?>"
            data-text-nochange="<?php echo esc_attr__('No change', 'elevatestore-for-woocommerce'); ?>"
            data-text-variable="<?php echo esc_attr__('Set the first number to fill all variations', 'elevatestore-for-woocommerce'); ?>"
            data-text-loading="<?php echo esc_attr__('Loading variations…', 'elevatestore-for-woocommerce'); ?>"
            data-text-load-failed="<?php echo esc_attr__('Could not load variations', 'elevatestore-for-woocommerce'); ?>"
            data-text-no-variations="<?php echo esc_attr__('No variations', 'elevatestore-for-woocommerce'); ?>"
            data-text-variations="<?php /* translators: %d: Number of variations of the variable product. */ echo esc_attr__('%d variations', 'elevatestore-for-woocommerce'); ?>"
            data-text-will-change="<?php /* translators: %d: Number of variations whose code will change. */ echo esc_attr__('%d will change', 'elevatestore-for-woocommerce'); ?>"
            data-text-fill-label="<?php echo esc_attr__('Fill all variations from:', 'elevatestore-for-woocommerce'); ?>"
            data-text-show="<?php echo esc_attr__('Show', 'elevatestore-for-woocommerce'); ?>"
            data-text-hide="<?php echo esc_attr__('Hide', 'elevatestore-for-woocommerce'); ?>"
            data-text-invalid="<?php echo esc_attr__('Invalid prefix (letters, numbers and hyphens only)', 'elevatestore-for-woocommerce'); ?>"
            data-text-needs-number="<?php echo esc_attr__('Enter a number', 'elevatestore-for-woocommerce'); ?>"
            data-text-duplicate="<?php echo esc_attr__('Same code used twice in this list', 'elevatestore-for-woocommerce'); ?>"
            data-text-empty="<?php echo esc_attr__('Select products to edit their codes.', 'elevatestore-for-woocommerce'); ?>">

            <h4 class="esfw-bulk-code-title"><?php echo esc_html__('Product Code – Bulk Edit', 'elevatestore-for-woocommerce'); ?></h4>
            <div class="esfw-bulk-code-scroll">
                <table class="esfw-bulk-code-table">
                    <thead>
                        <tr>
                            <th style="width:34%"><?php echo esc_html__('Product (current code)', 'elevatestore-for-woocommerce'); ?></th>
                            <th style="width:22%"><?php echo esc_html__('New Prefix', 'elevatestore-for-woocommerce'); ?></th>
                            <th style="width:22%"><?php echo esc_html__('New Code Number', 'elevatestore-for-woocommerce'); ?></th>
                            <th style="width:22%"><?php echo esc_html__('Preview', 'elevatestore-for-woocommerce'); ?></th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            <p class="esfw-bulk-code-note">
                <?php echo esc_html__('Leave a row unchanged if you do not want to modify that product\'s code.', 'elevatestore-for-woocommerce'); ?>
            </p>

            <?php wp_nonce_field('esfw_bulk_code', 'esfw_bulk_code_nonce', false); ?>
        </div>
    <?php
    }
    /**
     * Save the Product Code table of the WooCommerce Bulk Edit panel.
     *
     * Runs once for every selected product and only reads that product's row.
     *
     * @param WC_Product $product The product being bulk edited.
     * @since 1.0.6
     */
    public function bulk_edit_save_code($product)
    {
        if ('yes' !== get_option('esfw_bulk_edit_product_code', 'yes')) {
            return;
        }

        $nonce = isset($_REQUEST['esfw_bulk_code_nonce'])
            ? sanitize_text_field(wp_unslash($_REQUEST['esfw_bulk_code_nonce']))
            : '';

        if (!wp_verify_nonce($nonce, 'esfw_bulk_code')) {
            return;
        }

        $product_id = $product->get_id();

        if (!current_user_can('edit_post', $product_id)) {
            return;
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every value is sanitized below.
        $rows = isset($_REQUEST['esfw_bulk_code']) && is_array($_REQUEST['esfw_bulk_code']) ? wp_unslash($_REQUEST['esfw_bulk_code']) : array();

        if (!isset($rows[$product_id]) || !is_array($rows[$product_id])) {
            return;
        }

        $row = $rows[$product_id];

        // Variable product: its codes live on the variations, so save those rows.
        if ('variable' === $product->get_type()) {
            $this->bulk_edit_save_variations($product, $row);
        }
        $prefix = isset($row['prefix']) ? trim(sanitize_text_field($row['prefix'])) : '';
        $number = isset($row['number']) ? preg_replace('/\D/', '', sanitize_text_field($row['number'])) : '';

        // Nothing typed for this product: leave its code alone.
        if ('' === $prefix && '' === $number) {
            return;
        }

        $result_key = 'esfw_bulk_edit_result_' . get_current_user_id();
        static $started = false;

        if (!$started) {
            delete_transient($result_key);
            $started = true;
        }

        $result = get_transient($result_key);

        if (!is_array($result)) {
            $result = array(
                'updated'    => 0,
                'variable'   => 0,
                'duplicates' => array(),
                'errors'     => array(),
            );
        }

        $product_type = $product->get_type();

        $result_key = 'esfw_bulk_edit_result_' . get_current_user_id();
        $result     = $this->bulk_edit_get_result($result_key);

        $product_type = $product->get_type();

        // Custom numbers only: every changed row needs a number.
        if ('' === $number) {
            $result['errors']['number_empty'] = __('Please enter a code number for every product you change. Those products were skipped.', 'elevatestore-for-woocommerce');
            set_transient($result_key, $result, MINUTE_IN_SECONDS);
            return;
        }

        // Number without a prefix: use the prefix saved in the settings for this product type.
        if ('' === $prefix) {
            $default_prefixes = array(
                'simple'   => get_option('esfw_prefix_simple', 'SIM-'),
                'grouped'  => get_option('esfw_prefix_grouped', 'GRP-'),
                'external' => get_option('esfw_prefix_external', 'EXT-'),
                'variable' => get_option('esfw_prefix_variable', 'VAR-'),
            );
            $prefix = isset($default_prefixes[$product_type]) ? $default_prefixes[$product_type] : 'PRD-';
        }

        if (!preg_match('/^[A-Za-z0-9\-]+$/', $prefix)) {
            $result['errors']['prefix'] = __('Invalid prefix. Only letters, numbers and hyphens are allowed.', 'elevatestore-for-woocommerce');
            set_transient($result_key, $result, MINUTE_IN_SECONDS);
            return;
        }

        $new_code = $prefix . $number;

        $case = get_option('esfw_bulk_code_case', 'keep');

        if ('upper' === $case) {
            $new_code = strtoupper($new_code);
        } elseif ('lower' === $case) {
            $new_code = strtolower($new_code);
        }

        // Same code already saved for this product: nothing to change.
        if (0 === strcasecmp($new_code, (string) $this->get_product_code($product_id))) {
            return;
        }

        global $wpdb;

        $codes_table = $wpdb->prefix . 'esfw_product_codes';

        // Same code on another product (any status): the code column is UNIQUE.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads or updates the plugin's own Product Code table; no WordPress API exists for it.
        $existing = $wpdb->get_row(
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads or updates the plugin's own Product Code table; no WordPress API exists for it.
            $wpdb->prepare(
                "SELECT id, status
                FROM {$wpdb->prefix}esfw_product_codes
                WHERE product_code = %s
                AND NOT (product_id = %d AND (variation_id IS NULL OR variation_id = 0))",
                $new_code,
                $product_id
            )
        );

        if ($existing && 'deleted' !== $existing->status) {
            if (count($result['duplicates']) < 10) {
                $result['duplicates'][] = $new_code;
            }

            set_transient($result_key, $result, MINUTE_IN_SECONDS);
            return;
        }

        // A deleted code of another product still blocks the UNIQUE key, so remove that old row.
        if ($existing) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads or updates the plugin's own Product Code table; no WordPress API exists for it.
            $wpdb->delete($codes_table, array('id' => (int) $existing->id), array('%d'));
        }

        // All code rows of this product itself (old data can have more than one, or variation_id = 0).
        $own_ids = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin's own table.
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads or updates the plugin's own Product Code table; no WordPress API exists for it.
            $wpdb->prepare(
                "SELECT id
                FROM {$wpdb->prefix}esfw_product_codes
                WHERE product_id = %d
                AND (variation_id IS NULL OR variation_id = 0)
                ORDER BY id DESC",
                $product_id
            )
        );

        $data = array(
            'product_code' => $new_code,
            'product_type' => $product_type,
            'sku'          => $product->get_sku(),
            'source'       => 'bulk',
            'status'       => 'active',
            'variation_id' => null,
        );

        if (!empty($own_ids)) {
            // Keep the newest row, remove the older duplicates, then update the one row.
            $keep_id = (int) array_shift($own_ids);

            foreach ($own_ids as $old_id) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads or updates the plugin's own Product Code table; no WordPress API exists for it.
                $wpdb->delete($codes_table, array('id' => (int) $old_id), array('%d'));
            }
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads or updates the plugin's own Product Code table; no WordPress API exists for it.
            $wpdb->update($codes_table, $data, array('id' => $keep_id));
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Writes to the plugin's own Product Code table.
            $wpdb->insert(
                $codes_table,
                array_merge(
                    array('product_id' => $product_id),
                    $data,
                    array('created_by' => get_current_user_id())
                )
            );
        }

        $db_error = $wpdb->last_error;

        // Count it as updated only when the code is really saved.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads the plugin's own Product Code table to confirm the save.
        $saved = $wpdb->get_var(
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

        if (0 !== strcasecmp((string) $saved, $new_code)) {
            $message = __('Some product codes could not be saved.', 'elevatestore-for-woocommerce');

            if ('' !== $db_error) {
                $message .= ' ' . $db_error;
            }

            $result['errors']['save_failed'] = $message;
            set_transient($result_key, $result, MINUTE_IN_SECONDS);
            return;
        }

        $result['updated']++;

        set_transient($result_key, $result, MINUTE_IN_SECONDS);
    }
    /**
     * Load (and, on the first call of a request, reset) the Bulk Edit result.
     */
    private function bulk_edit_get_result($result_key)
    {
        static $started = false;

        if (!$started) {
            delete_transient($result_key);
            $started = true;
        }

        $result = get_transient($result_key);

        if (!is_array($result)) {
            $result = array(
                'updated'    => 0,
                'variations' => 0,
                'variable'   => 0,
                'duplicates' => array(),
                'errors'     => array(),
            );
        }

        return $result;
    }

    /**
     * Save the variation rows of one variable product from the Bulk Edit panel.
     */
    private function bulk_edit_save_variations($product, $row)
    {
        $variation_rows = isset($row['variations']) && is_array($row['variations']) ? $row['variations'] : array();

        if (empty($variation_rows)) {
            return;
        }

        global $wpdb;

        $codes_table = $wpdb->prefix . 'esfw_product_codes';
        $product_id  = $product->get_id();
        $result_key  = 'esfw_bulk_edit_result_' . get_current_user_id();
        $result      = $this->bulk_edit_get_result($result_key);
        $case        = get_option('esfw_bulk_code_case', 'keep');
        $touched     = false;

        foreach ($variation_rows as $variation_id => $variation_row) {
            $variation_id = absint($variation_id);

            if (!$variation_id || !is_array($variation_row)) {
                continue;
            }

            $prefix = isset($variation_row['prefix']) ? trim(sanitize_text_field($variation_row['prefix'])) : '';
            $number = isset($variation_row['number']) ? preg_replace('/\D/', '', sanitize_text_field($variation_row['number'])) : '';

            // Nothing typed for this variation: leave its code alone.
            if ('' === $prefix && '' === $number) {
                continue;
            }

            // The variation must really belong to this product.
            $variation = wc_get_product($variation_id);

            if (!$variation || !$variation->is_type('variation') || (int) $variation->get_parent_id() !== $product_id) {
                continue;
            }

            $touched = true;

            if ('' === $number) {
                $result['errors']['number_empty'] = __('Please enter a code number for every product you change. Those products were skipped.', 'elevatestore-for-woocommerce');
                continue;
            }

            if ('' === $prefix) {
                $prefix = get_option('esfw_prefix_variable', 'VAR-');
            }

            if (!preg_match('/^[A-Za-z0-9\-]+$/', $prefix)) {
                $result['errors']['prefix'] = __('Invalid prefix. Only letters, numbers and hyphens are allowed.', 'elevatestore-for-woocommerce');
                continue;
            }

            $new_code = $prefix . $number;

            if ('upper' === $case) {
                $new_code = strtoupper($new_code);
            } elseif ('lower' === $case) {
                $new_code = strtolower($new_code);
            }

            // Same code already saved for this variation: nothing to change.
            if (0 === strcasecmp($new_code, (string) $this->get_product_code($product_id, $variation_id))) {
                continue;
            }

            // Same code on any other product or variation: the code column is UNIQUE.
            $existing = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin's own table.
                $wpdb->prepare(
                    "SELECT id, status
                    FROM {$wpdb->prefix}esfw_product_codes
                    WHERE product_code = %s
                    AND (variation_id IS NULL OR variation_id != %d)",
                    $new_code,
                    $variation_id
                )
            );

            if ($existing && 'deleted' !== $existing->status) {
                if (count($result['duplicates']) < 10) {
                    $result['duplicates'][] = $new_code;
                }

                continue;
            }

            // A deleted code of another product still blocks the UNIQUE key, so remove that old row.
            if ($existing) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads or updates the plugin's own Product Code table; no WordPress API exists for it.
                $wpdb->delete($codes_table, array('id' => (int) $existing->id), array('%d'));
            }
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads or updates the plugin's own Product Code table; no WordPress API exists for it.
            $own_ids = $wpdb->get_col(
                $wpdb->prepare(
                    "SELECT id
                    FROM {$wpdb->prefix}esfw_product_codes
                    WHERE variation_id = %d
                    ORDER BY id DESC",
                    $variation_id
                )
            );

            $data = array(
                'product_id'   => $product_id,
                'variation_id' => $variation_id,
                'product_code' => $new_code,
                'product_type' => 'variation',
                'sku'          => $variation->get_sku(),
                'source'       => 'bulk',
                'status'       => 'active',
            );

            if (!empty($own_ids)) {
                // Keep the newest row, remove older duplicates, then update the one row.
                $keep_id = (int) array_shift($own_ids);

                foreach ($own_ids as $old_id) {
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads or updates the plugin's own Product Code table; no WordPress API exists for it.
                    $wpdb->delete($codes_table, array('id' => (int) $old_id), array('%d'));
                }
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads or updates the plugin's own Product Code table; no WordPress API exists for it.
                $wpdb->update($codes_table, $data, array('id' => $keep_id));
            } else {
                $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Plugin's own table.
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Writes to the plugin's own Product Code table.
                    $codes_table,
                    array_merge($data, array('created_by' => get_current_user_id()))
                );
            }

            $db_error = $wpdb->last_error;

            // Count it as updated only when the code is really saved.
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads or updates the plugin's own Product Code table; no WordPress API exists for it.
            $saved = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT product_code
                    FROM {$wpdb->prefix}esfw_product_codes
                    WHERE variation_id = %d
                    AND status != %s",
                    $variation_id,
                    'deleted'
                )
            );

            if (0 !== strcasecmp((string) $saved, $new_code)) {
                $message = __('Some product codes could not be saved.', 'elevatestore-for-woocommerce');

                if ('' !== $db_error) {
                    $message .= ' ' . $db_error;
                }

                $result['errors']['save_failed'] = $message;
                continue;
            }

            $result['variations']++;
        }

        if ($touched) {
            set_transient($result_key, $result, MINUTE_IN_SECONDS);
        }
    }

    /**
     * AJAX: list the variations (id, label, current code) of the selected variable products.
     */
    public function ajax_bulk_get_variations()
    {
        $nonce = isset($_POST['esfw_bulk_code_nonce'])
            ? sanitize_text_field(wp_unslash($_POST['esfw_bulk_code_nonce']))
            : '';

        if (!wp_verify_nonce($nonce, 'esfw_bulk_code') || !current_user_can('edit_products')) {
            wp_send_json_error(null, 403);
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every value is cast with absint().
        $raw_ids = isset($_POST['product_ids']) && is_array($_POST['product_ids']) ? wp_unslash($_POST['product_ids']) : array();
        $ids     = array_slice(array_filter(array_map('absint', $raw_ids)), 0, 100);
        $out     = array();

        foreach ($ids as $product_id) {
            if (!current_user_can('edit_post', $product_id)) {
                continue;
            }

            $product = wc_get_product($product_id);

            if (!$product || !$product->is_type('variable')) {
                continue;
            }

            $list = array();

            foreach ($product->get_children() as $variation_id) {
                $variation = wc_get_product($variation_id);

                if (!$variation) {
                    continue;
                }

                $label = trim($variation->get_attribute_summary());

                $list[] = array(
                    'id'    => (int) $variation_id,
                    'label' => '' !== $label ? $label : '#' . $variation_id,
                    'code'  => (string) $this->get_product_code($product_id, $variation_id),
                );
            }

            $out[$product_id] = $list;
        }

        wp_send_json_success((object) $out);
    }
    /**
     * Show the result of a Product Code bulk edit.
     *
     * @since 1.0.6
     */
    public function bulk_edit_notice()
    {
        $result_key = 'esfw_bulk_edit_result_' . get_current_user_id();
        $result     = get_transient($result_key);

        if (!is_array($result)) {
            return;
        }

        delete_transient($result_key);

        if (!empty($result['updated'])) {
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html(
                sprintf(
                    /* translators: %d: Number of products whose Product Code was updated. */
                    _n('Product Code updated for %d product.', 'Product Code updated for %d products.', (int) $result['updated'], 'elevatestore-for-woocommerce'),
                    (int) $result['updated']
                )
            ) . '</p></div>';
        }
        if (!empty($result['variations'])) {
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html(
                sprintf(
                    /* translators: %d: Number of variations whose Product Code was updated. */
                    _n('Product Code updated for %d variation.', 'Product Code updated for %d variations.', (int) $result['variations'], 'elevatestore-for-woocommerce'),
                    (int) $result['variations']
                )
            ) . '</p></div>';
        }

        if (!empty($result['duplicates'])) {
            echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html(
                sprintf(
                    /* translators: %s: Comma separated list of codes that already exist. */
                    __('Skipped because the code already exists: %s', 'elevatestore-for-woocommerce'),
                    implode(', ', $result['duplicates'])
                )
            ) . '</p></div>';
        }

        if (!empty($result['variable'])) {
            echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html(
                sprintf(
                    /* translators: %d: Number of variable products that were skipped. */
                    _n('%d variable product was skipped.', '%d variable products were skipped.', (int) $result['variable'], 'elevatestore-for-woocommerce'),
                    (int) $result['variable']
                )
            ) . '</p></div>';
        }

        if (!empty($result['errors'])) {
            foreach ($result['errors'] as $error) {
                echo '<div class="notice notice-error is-dismissible"><p>' . esc_html($error) . '</p></div>';
            }
        }
    }
    /**
     * Add custom bulk actions for generating and deleting product codes.
     *
     * @param array $bulk_actions The existing bulk actions.
     * @return array The modified bulk actions with custom actions added.
     * @since 1.0.0
     */

    public function add_bulk_action($bulk_actions)
    {
        if (get_option('esfw_show_bulk_code_actions', 'yes') !== 'yes') {
            return $bulk_actions;
        }

        $bulk_actions['esfw_generate_product_code'] =
            __('Generate Product Codes', 'elevatestore-for-woocommerce');

        $bulk_actions['esfw_delete_product_code'] =
            __('Delete Product Codes', 'elevatestore-for-woocommerce');

        return $bulk_actions;
    }

    /**
     * Handle custom bulk actions for generating and deleting product codes.
     * 
     * @param string $redirect_to The URL to redirect to after handling the bulk action.
     * @param string $action The action being performed.
     * @param array $post_ids The IDs of the selected posts.
     * @return string The URL to redirect to after handling the bulk action.
     * @since 1.0.0
     */

    public function handle_bulk_action($redirect_to, $action, $post_ids)
    {
        if (
            $action !== 'esfw_generate_product_code' &&
            $action !== 'esfw_delete_product_code'
        ) {
            return $redirect_to;
        }
        if ($action === 'esfw_delete_product_code') {
            global $wpdb;

            foreach ($post_ids as $post_id) {
                $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin's own table.
                    $wpdb->prefix . 'esfw_product_codes',
                    [
                        'status' => 'deleted'
                    ],
                    [
                        'product_id' => $post_id
                    ]
                );
            }


            set_transient('esfw_bulk_deleted_' . get_current_user_id(), count($post_ids), MINUTE_IN_SECONDS);

            return $redirect_to;
        }

        if (get_option('esfw_enable_auto_product_code', 'no') !== 'yes') {
            return $redirect_to;
        }

        $generated_count = 0;

        $enabled_types = [
            'simple'   => get_option('esfw_auto_product_code', 'no'),
            'variable' => get_option('esfw_auto_variation_product_code', 'no'),
            'grouped'  => get_option('esfw_auto_grouped_product_code', 'no'),
            'external' => get_option('esfw_auto_external_product_code', 'no'),
        ];

        foreach ($post_ids as $post_id) {

            $product = wc_get_product($post_id);

            if (!$product) {
                continue;
            }


            $product_type = $product->get_type();

            if (
                !isset($enabled_types[$product_type]) ||
                $enabled_types[$product_type] !== 'yes'
            ) {
                continue;
            }

            $prefixes = [
                'simple'   => get_option('esfw_prefix_simple', 'SIM-'),
                'variable' => get_option('esfw_prefix_variable', 'VAR-'),
                'grouped'  => get_option('esfw_prefix_grouped', 'GRP-'),
                'external' => get_option('esfw_prefix_external', 'EXT-'),
            ];

            $prefix = isset($prefixes[$product_type])
                ? $prefixes[$product_type]
                : get_option('esfw_prefix_simple', 'SIM-');

            $existing_code = $this->get_product_code($post_id);

            if (!empty($existing_code)) {
                continue;
            }

            $product_code = $prefix . $post_id;
            $this->save_product_code(
                $post_id,
                $product_code,
                $product_type,
                'bulk'
            );

            $generated_count++;
        }


        set_transient('esfw_bulk_generated_' . get_current_user_id(), $generated_count, MINUTE_IN_SECONDS);

        return $redirect_to;
    }

    /**
     * Add a custom column for the product code in the WooCommerce admin product list.
     *
     * @param array $columns The existing columns in the product list.
     * @return array The modified columns with the product code column added.
     * @since 1.0.0
     */

    public function add_column($columns)
    {
        $new_columns = [];

        foreach ($columns as $key => $label) {
            $new_columns[$key] = $label;
        }

        $new_columns['product_code'] =
            get_option('esfw_column_title', 'Product Code');

        return $new_columns;
    }
    /**
     * Read a single value from the product list's search/filter GET request,
     * only after verifying the nonce that add_product_code_filter() renders
     * inside that same #posts-filter form.
     *
     * @param string $key GET parameter name to read.
     * @return string Sanitized value, or '' if unset/unverified.
     * @since 1.0.0
     */

    private static function get_verified_get_value($key)
    {
        if (!isset($_GET[$key])) {
            return '';
        }

        if (
            !isset($_GET['esfw_filter_nonce']) ||
            !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['esfw_filter_nonce'])), 'esfw_product_list_filter')
        ) {
            return '';
        }

        return sanitize_text_field(wp_unslash($_GET[$key]));
    }
    /**
     * Search for products by product code in the WooCommerce admin product list.
     *
     * @param WP_Query $query The current query object.
     * @since 1.0.0
     */

    public function search_by_product_code($query)
    {
        global $pagenow, $wpdb;

        if (
            !is_admin() ||
            $pagenow !== 'edit.php'
        ) {
            return;
        }



        if (self::get_verified_get_value('post_type') !== 'product') {
            return;
        }

        $search_term = self::get_verified_get_value('s');

        if (empty($search_term)) {
            return;
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads or updates the plugin's own Product Code table; no WordPress API exists for it.
        $product_ids = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT product_id
            FROM {$wpdb->prefix}esfw_product_codes
            WHERE product_code LIKE %s
            AND status != %s",
                '%' . $wpdb->esc_like($search_term) . '%',
                'deleted'
            )
        );

        if (!empty($product_ids)) {
            $query->set('post_type', 'product');
            $query->set('post__in', $product_ids);
            $query->set('orderby', 'post__in');
        }
    }

    /**
     * Display the product code in the custom column for each product in the WooCommerce admin product list.
     *
     * @param string $column The name of the column being displayed.
     * @param int $post_id The ID of the current post (product).
     * @since 1.0.0
     */

    public function show_column($column, $post_id)
    {
        if ($column === 'product_code') {
            echo '<span class="esfw-parent-code">' . esc_html(
                $this->get_product_code($post_id)
            ) . '</span>';
        }
    }

    /**
     * Display the product code on the frontend product page.
     *
     * @since 1.0.0
     */

    public function show_frontend()
    {
        global $product;

        $hide_empty_product_code = get_option(
            'esfw_hide_empty_product_code',
            'yes'
        );
        $show_product_page = get_option(
            'esfw_show_product_code_product_page',
            'yes'
        );

        if ('yes' !== $show_product_page) {
            return;
        }

        $field_title = get_option(
            'esfw_field_title',
            'Product Code'
        );

        if ($product->is_type('variable')) {

            $parent_code = $this->get_product_code(
                $product->get_id()
            );

            if (
                !empty($parent_code) ||
                'no' === $hide_empty_product_code
            ) {
                echo '<p id="esfw-variation-product-code" data-label="' .
                    esc_attr($field_title) .
                    '">
                <strong>' . esc_html($field_title) . ':</strong> ' .
                    esc_html($parent_code) .
                    '</p>';
            }
        } else {

            $code = $this->get_product_code(
                $product->get_id()
            );

            if (
                !empty($code) ||
                'no' === $hide_empty_product_code
            ) {
                echo '<p>
                <strong>' . esc_html($field_title) . ':</strong> ' .
                    esc_html($code) .
                    '</p>';
            }
        }
    }

    /**
     * Add product code data to variation data for frontend display.
     *
     * @param array $data The variation data.
     * @param WC_Product $product The parent product object.
     * @param WC_Product_Variation $variation The variation product object.
     * @return array The modified variation data with product code added.
     * @since 1.0.0
     */

    public function add_variation_product_code_data($data, $product, $variation)
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads or updates the plugin's own Product Code table; no WordPress API exists for it.
        $variation_code = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT product_code
            FROM {$wpdb->prefix}esfw_product_codes
            WHERE variation_id = %d
            AND status != %s",
                $variation->get_id(),
                'deleted'
            )
        );

        $data['esfw_product_code'] = $variation_code;

        return $data;
    }

    /**
     * Generate a product code for a duplicate product.
     *
     * @param WC_Product $duplicate The duplicate product object.
     * @param WC_Product $product The original product object.
     * @since 1.0.0
     */

    public function generate_duplicate_product_code($duplicate, $product)
    {
        if (!$duplicate || !$product) {
            return;
        }

        $duplicate_id = $duplicate->get_id();
        $product_type = $duplicate->get_type();
        $prefixes = [
            'simple'   => get_option('esfw_prefix_simple', 'SIM-'),
            'variable' => get_option('esfw_prefix_variable', 'VAR-'),
            'grouped'  => get_option('esfw_prefix_grouped', 'GRP-'),
            'external' => get_option('esfw_prefix_external', 'EXT-'),
        ];

        $prefix = isset($prefixes[$product_type])
            ? $prefixes[$product_type]
            : get_option('esfw_prefix_simple', 'SIM-');

        $this->save_product_code(
            $duplicate_id,
            $prefix . $duplicate_id,
            $product_type,
            'duplicate'
        );
    }

    /**
     * Add a filter dropdown for product codes in the WooCommerce admin product list.
     *
     * @since 1.0.0
     */

    public function add_product_code_filter()
    {
        global $typenow;

        if ($typenow !== 'product') {
            return;
        }

        $selected = self::get_verified_get_value('esfw_product_code_filter');

    ?>
        <?php wp_nonce_field('esfw_product_list_filter', 'esfw_filter_nonce', false); ?>
        <select name="esfw_product_code_filter">
            <option value=""><?php esc_html_e('All Product Codes', 'elevatestore-for-woocommerce'); ?></option>
            <option value="has_code" <?php selected($selected, 'has_code'); ?>>
                <?php esc_html_e('Has Product Code', 'elevatestore-for-woocommerce'); ?>
            </option>
            <option value="no_code" <?php selected($selected, 'no_code'); ?>>
                <?php esc_html_e('No Product Code', 'elevatestore-for-woocommerce'); ?>
            </option>
        </select>
<?php
    }

    /**
     * Filter products by product code in the WooCommerce admin product list.
     *
     * @param WP_Query $query The current query object.
     * @since 1.0.0
     */

    public function filter_products_by_code($query)
    {
        global $pagenow, $wpdb;

        if (
            !is_admin() ||
            $pagenow !== 'edit.php' ||
            !$query->is_main_query()
        ) {
            return;
        }

        if (self::get_verified_get_value('post_type') !== 'product') {
            return;
        }

        $filter = self::get_verified_get_value('esfw_product_code_filter');

        if (empty($filter)) {
            return;
        }

        if ($filter === 'has_code') {
            $product_ids = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin's own table.
                "SELECT product_id
            FROM {$wpdb->prefix}esfw_product_codes
            WHERE status != 'deleted'
            AND variation_id IS NULL"
            );

            $query->set('post__in', !empty($product_ids) ? $product_ids : [0]);
        }

        if ($filter === 'no_code') {
            $product_ids = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin's own table.
                "SELECT product_id
            FROM {$wpdb->prefix}esfw_product_codes
            WHERE status != 'deleted'
            AND variation_id IS NULL"
            );

            $query->set('post__not_in', $product_ids);
        }
    }
}
