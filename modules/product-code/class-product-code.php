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

        $exists = $wpdb->get_var(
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
            $wpdb->update(
                $wpdb->prefix . 'esfw_product_codes',
                $data,
                [
                    'product_id'   => $product_id,
                    'variation_id' => null
                ]
            );
        } else {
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

        $existing_id = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT id
        FROM {$wpdb->prefix}esfw_product_codes
        WHERE variation_id = %d",
                $variation_id
            )
        );

        if ($existing_id) {
            $wpdb->update(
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
            $wpdb->insert(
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
        $duplicate = $wpdb->get_var(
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
                $wpdb->update(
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
        $existing_products = $wpdb->get_var(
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
                $wpdb->update(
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
            echo esc_html(
                $this->get_product_code($post_id)
            );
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
            <opti on value="has_code" <?php selected($selected, 'has_code'); ?>>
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
            $product_ids = $wpdb->get_col(
                "SELECT product_id
            FROM {$wpdb->prefix}esfw_product_codes
            WHERE status != 'deleted'
            AND variation_id IS NULL"
            );

            $query->set('post__in', !empty($product_ids) ? $product_ids : [0]);
        }

        if ($filter === 'no_code') {
            $product_ids = $wpdb->get_col(
                "SELECT product_id
            FROM {$wpdb->prefix}esfw_product_codes
            WHERE status != 'deleted'
            AND variation_id IS NULL"
            );

            $query->set('post__not_in', $product_ids);
        }
    }
}
