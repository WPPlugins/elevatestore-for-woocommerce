<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Bulk Product Editor module.
 *
 * Step 1 (design): settings storage, master toggle and the field registry.
 * Later steps add the change recorder, the products table, bulk edit and
 * low stock alerts as separate classes in this same folder.
 *
 * @since 1.0.6
 */
class ESFW_Bulk_Product_Editor
{
    /*
     * Option names. The master toggle follows the plugin's yes/no pattern
     * (like esfw_order_duplicator); each Settings sub-tab is one array option.
     */
    const OPTION_ENABLED     = 'esfw_bulk_product_editor';
    const OPTION_GENERAL     = 'esfw_bpe_general';
    const OPTION_FIELDS      = 'esfw_bpe_fields';
    const OPTION_STOCK       = 'esfw_bpe_stock';
    const OPTION_PERMISSIONS = 'esfw_bpe_permissions';

    // Per-user column choice (user meta).
    const USER_META_COLUMNS = 'esfw_bpe_columns';

    /**
     * Settings sub-tab key => option name. Used by save and reset.
     */
    const SECTIONS = [
        'general'     => self::OPTION_GENERAL,
        'fields'      => self::OPTION_FIELDS,
        'stock'       => self::OPTION_STOCK,
        'permissions' => self::OPTION_PERMISSIONS,
    ];

    /**
     * Constructor to initialize hooks and actions.
     *
     * @since 1.0.6
     */
    public function __construct()
    {
        // Settings are saved from the shared ESFW settings page regardless of whether the module is currently enabled.
        add_action('admin_init', [$this, 'save_settings']);

        // Master toggle (saved at once, without pressing Save Changes).
        add_action('wp_ajax_esfw_update_bpe_status', [$this, 'ajax_update_status']);

        // Products table (read side). The AJAX handler checks the toggle itself,
        // so the list also works right after the module is switched on.
        require_once __DIR__ . '/class-bulk-product-editor-data.php';
        new ESFW_BPE_Products();

        // Saving edited rows. The AJAX handler checks the toggle and permissions itself.
        new ESFW_BPE_Saver();

        // History tab list (read only). The handler checks the toggle and permissions itself.
        add_action('wp_ajax_esfw_bpe_history_list', ['ESFW_BPE_History', 'ajax_list']);

        if (!self::is_enabled()) {
            return;
        }
        // Stock changes made by orders (placed, cancelled, refunded) are written to History.
        new ESFW_BPE_Order_Stock();

        // Bulk Edit (preview and apply).
        new ESFW_BPE_Bulk();


        // Per-user column choice (Columns popup).
        add_action('wp_ajax_esfw_bpe_save_columns', [$this, 'ajax_save_columns']);
        add_action('wp_ajax_esfw_bpe_reset_columns', [$this, 'ajax_reset_columns']);

        // Low stock alerts + dashboard widget.
        require_once __DIR__ . '/class-bulk-product-editor-alerts.php';
        new ESFW_BPE_Alerts();

        // Dashboard usage stats box.
        require_once __DIR__ . '/class-bulk-product-editor-usage.php';
        new ESFW_BPE_Usage();
    }

    /**
     * Whether the module master toggle is on.
     *
     * @since 1.0.6
     */
    public static function is_enabled()
    {
        return 'yes' === get_option(self::OPTION_ENABLED, 'no');
    }

    /**
     * Field registry: the single list every part of the module reads
     * (table columns, bulk edit, History, Settings). Adding a field later
     * means adding one line here.
     *
     * type: text | select | price | number | checkbox | terms | dimensions | popup
     *
     * @since 1.0.6
     */
    public static function get_field_registry()
    {
        $fields = [
            // key             label                    group          type          show  editable
            'name'              => [__('Name', 'elevatestore-for-woocommerce'),              'basic',       'text',       true,  true],
            'image'             => [__('Image', 'elevatestore-for-woocommerce'),             'basic',       'image',      false, true],
            'status'            => [__('Status', 'elevatestore-for-woocommerce'),            'basic',       'select',     true,  true],
            'categories'        => [__('Categories', 'elevatestore-for-woocommerce'),        'basic',       'terms',      false, true],
            'tags'              => [__('Tags', 'elevatestore-for-woocommerce'),              'basic',       'tags',       false, true],
            'brand'             => [__('Brand', 'elevatestore-for-woocommerce'),             'basic',       'select',     false, true],
            'sku'               => [__('SKU', 'elevatestore-for-woocommerce'),               'identifiers', 'text',       true,  true],
            'product_code'      => [__('Product Code', 'elevatestore-for-woocommerce'),      'identifiers', 'text',       true,  true],
            'regular_price'     => [__('Regular price', 'elevatestore-for-woocommerce'),     'pricing',     'price',      true,  true],
            'sale_price'        => [__('Sale price', 'elevatestore-for-woocommerce'),        'pricing',     'price',      true,  true],
            'cost_price'        => [__('Cost price', 'elevatestore-for-woocommerce'),        'pricing',     'price',      true,  true],
            'tax_class'         => [__('Tax class', 'elevatestore-for-woocommerce'),         'pricing',     'select',     false, true],
            'manage_stock'      => [__('Manage stock', 'elevatestore-for-woocommerce'),      'stock',       'checkbox',   true,  true],
            'stock_quantity'    => [__('Stock quantity', 'elevatestore-for-woocommerce'),    'stock',       'number',     true,  true],
            'stock_status'      => [__('Stock status', 'elevatestore-for-woocommerce'),      'stock',       'select',     true,  true],
            'backorders'        => [__('Backorders', 'elevatestore-for-woocommerce'),        'stock',       'select',     false, true],
            'low_stock_amount'  => [__('Low stock threshold', 'elevatestore-for-woocommerce'), 'stock',     'number',     false, true],
            'weight'            => [__('Weight', 'elevatestore-for-woocommerce'),            'shipping',    'number',     false, true],
            'dimensions'        => [__('Dimensions (L×W×H)', 'elevatestore-for-woocommerce'), 'shipping',   'dimensions', false, true],
            'shipping_class'    => [__('Shipping class', 'elevatestore-for-woocommerce'),    'shipping',    'select',     false, true],
            'description'       => [__('Description', 'elevatestore-for-woocommerce'),       'content',     'popup',      false, true],
            'short_description' => [__('Short description', 'elevatestore-for-woocommerce'), 'content',     'popup',      false, true],
        ];

        // Brand column sirf tab, jab WooCommerce Brands maujood hon.
        if (!taxonomy_exists('product_brand')) {
            unset($fields['brand']);
        }

        $registry = [];

        foreach ($fields as $key => $row) {
            $registry[$key] = [
                'key'          => $key,
                'label'        => $row[0],
                'group'        => $row[1],
                'type'         => $row[2],
                'show'         => $row[3],
                'editable'     => $row[4],
                'v1'           => true,
                // Cost price only exists while the Product Cost Price module is on.
                'requires_cost_module' => 'cost_price' === $key,
            ];
        }

        return $registry;
    }

    /**
     * Group labels, in display order.
     *
     * @since 1.0.6
     */
    public static function get_field_groups()
    {
        return [
            'basic'       => __('Basic', 'elevatestore-for-woocommerce'),
            'identifiers' => __('Identifiers', 'elevatestore-for-woocommerce'),
            'pricing'     => __('Pricing', 'elevatestore-for-woocommerce'),
            'stock'       => __('Stock', 'elevatestore-for-woocommerce'),
            'shipping'    => __('Shipping', 'elevatestore-for-woocommerce'),
            'content'     => __('Content', 'elevatestore-for-woocommerce'),
        ];
    }

    /**
     * Whether the Product Cost Price module is on.
     *
     * @since 1.0.6
     */
    public static function is_cost_module_enabled()
    {
        return 'yes' === get_option('esfw_enable_product_cost_price', 'no');
    }

    /**
     * Can the current user EDIT products here? (Settings > Editing & Permissions)
     * Every AJAX that changes data must check this.
     *
     * @since 1.0.6
     */
    public static function can_edit()
    {
        $settings = self::get_settings('permissions');
        $cap      = 'admin' === $settings['roles'] ? 'manage_options' : 'manage_woocommerce';

        return current_user_can($cap);
    }

    /**
     * Visible columns of one user: the admin default (Settings > Fields & Columns > Show)
     * with the user's own choice on top. Returns key => 'yes'|'no'.
     *
     * @since 1.0.6
     */
    public static function get_user_columns($user_id = 0)
    {
        $user_id = $user_id ? absint($user_id) : get_current_user_id();
        $columns = self::get_settings('fields')['show'];
        $saved   = get_user_meta($user_id, self::USER_META_COLUMNS, true);

        if (is_array($saved)) {
            foreach ($columns as $key => $value) {
                if (isset($saved[$key])) {
                    $columns[$key] = 'yes' === $saved[$key] ? 'yes' : 'no';
                }
            }
        }

        return $columns;
    }

    /**
     * Save the current user's column choice (AJAX).
     *
     * @since 1.0.6
     */
    public function ajax_save_columns()
    {
        check_ajax_referer('esfw_bpe_ajax', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(null, 403);
        }

        $posted  = (isset($_POST['columns']) && is_array($_POST['columns']))
            ? array_map('sanitize_text_field', wp_unslash($_POST['columns']))
            : [];
        $columns = self::get_user_columns();

        // Only keys that exist in the registry are accepted.
        foreach (array_keys(self::get_field_registry()) as $key) {
            if (isset($posted[$key])) {
                $columns[$key] = 'yes' === $posted[$key] ? 'yes' : 'no';
            }
        }

        update_user_meta(get_current_user_id(), self::USER_META_COLUMNS, $columns);

        wp_send_json_success();
    }

    /**
     * Forget the current user's column choice, back to the admin default (AJAX).
     *
     * @since 1.0.6
     */
    public function ajax_reset_columns()
    {
        check_ajax_referer('esfw_bpe_ajax', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(null, 403);
        }

        delete_user_meta(get_current_user_id(), self::USER_META_COLUMNS);

        wp_send_json_success(['columns' => self::get_settings('fields')['show']]);
    }

    /**
     * Default values for one Settings sub-tab.
     *
     * @since 1.0.6
     */
    public static function get_defaults($section)
    {
        switch ($section) {

            case 'general':
                return [
                    'per_page'        => 20,
                    'orderby'         => 'name',
                    'order'           => 'asc',
                    'bulk_editing'    => 'yes',
                    'confirm_bulk'    => 'yes',
                    'warn_unsaved'    => 'yes',
                    'date_format'     => 'default',
                ];

            case 'fields':
                $defaults = ['show' => [], 'editable' => []];

                foreach (self::get_field_registry() as $key => $field) {
                    $defaults['show'][$key]     = $field['show'] ? 'yes' : 'no';
                    $defaults['editable'][$key] = $field['editable'] ? 'yes' : 'no';
                }

                return $defaults;

            case 'stock':
                return [
                    'alerts_enabled'   => 'yes',
                    'oos_alert'        => 'yes',
                    'recipients'       => [(string) get_option('admin_email')],
                    'dashboard_widget' => 'yes',
                    'usage_widget'     => 'yes',
                    'color_instock'    => '#15803d',
                    'color_low'        => '#d97706',
                    'color_out'        => '#dc2626',
                ];

            case 'permissions':
                return [
                    'roles'      => 'admin',
                    'batch_size' => 20,
                ];
        }

        return [];
    }

    /**
     * Saved settings of one sub-tab, merged over its defaults.
     *
     * @since 1.0.6
     */
    public static function get_settings($section)
    {
        if (!isset(self::SECTIONS[$section])) {
            return [];
        }

        $defaults = self::get_defaults($section);
        $saved    = get_option(self::SECTIONS[$section], []);

        if (!is_array($saved)) {
            $saved = [];
        }

        if ('fields' === $section) {
            foreach (['show', 'editable'] as $part) {
                $saved[$part] = isset($saved[$part]) && is_array($saved[$part])
                    ? array_merge($defaults[$part], $saved[$part])
                    : $defaults[$part];
            }

            return $saved;
        }

        return array_merge($defaults, $saved);
    }

    /**
     * Save the master toggle (AJAX).
     *
     * @since 1.0.6
     */
    public function ajax_update_status()
    {
        check_ajax_referer('esfw_bpe_toggle', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error();
        }

        $status = (
            isset($_POST['status']) &&
            'yes' === sanitize_text_field(wp_unslash($_POST['status']))
        ) ? 'yes' : 'no';

        update_option(self::OPTION_ENABLED, $status);

        wp_send_json_success(['status' => $status]);
    }

    /**
     * Save or reset Bulk Product Editor settings.
     *
     * @since 1.0.6
     */
    public function save_settings()
    {
        $is_save  = isset($_POST['esfw_save']);
        $is_reset = isset($_POST['esfw_bpe_reset']);

        if (!$is_save && !$is_reset) {
            return;
        }

        check_admin_referer('esfw_settings');

        if (!current_user_can('manage_options')) {
            return;
        }

        if ($is_reset) {
            $section = sanitize_key(wp_unslash($_POST['esfw_bpe_reset']));

            if (isset(self::SECTIONS[$section])) {
                delete_option(self::SECTIONS[$section]);

                // Fields & Columns reset: user column choices go back to the default too.
                if ('fields' === $section) {
                    delete_metadata('user', 0, self::USER_META_COLUMNS, '', true);
                }

                add_settings_error(
                    'esfw_messages',
                    'esfw_bpe_reset',
                    __('Bulk Product Editor settings were reset to default.', 'elevatestore-for-woocommerce'),
                    'updated'
                );
            }

            return;
        }

        update_option(
            self::OPTION_ENABLED,
            isset($_POST['esfw_bulk_product_editor']) ? 'yes' : 'no'
        );

        update_option(self::OPTION_GENERAL, $this->sanitize_general());
        // Admin changed which columns are shown: forget every user's own choice,
        // so the new default really applies to everyone.
        $fields_before = self::get_settings('fields');
        $fields_after  = $this->sanitize_fields();

        update_option(self::OPTION_FIELDS, $fields_after);

        if ($fields_before['show'] != $fields_after['show']) {
            delete_metadata('user', 0, self::USER_META_COLUMNS, '', true);
        }
        update_option(self::OPTION_STOCK, $this->sanitize_stock());
        update_option(self::OPTION_PERMISSIONS, $this->sanitize_permissions());
    }

    /**
     * yes/no value of a checkbox field.
     */
    private function checkbox($name)
    {
        check_admin_referer('esfw_settings');
        return isset($_POST[$name]) ? 'yes' : 'no';
    }

    /**
     * General sub-tab.
     */
    private function sanitize_general()
    {
        check_admin_referer('esfw_settings');

        $orderby = isset($_POST['esfw_bpe_orderby'])
            ? sanitize_key(wp_unslash($_POST['esfw_bpe_orderby']))
            : 'name';

        if (!in_array($orderby, ['name', 'date', 'price', 'sku', 'stock_quantity'], true)) {
            $orderby = 'name';
        }

        $order = isset($_POST['esfw_bpe_order'])
            ? sanitize_key(wp_unslash($_POST['esfw_bpe_order']))
            : 'asc';

        if (!in_array($order, ['asc', 'desc'], true)) {
            $order = 'asc';
        }

        $per_page = isset($_POST['esfw_bpe_per_page']) ? absint(wp_unslash($_POST['esfw_bpe_per_page'])) : 20;
        $per_page = min(200, max(10, $per_page));

        $date_format = isset($_POST['esfw_bpe_date_format'])
            ? sanitize_key(wp_unslash($_POST['esfw_bpe_date_format']))
            : 'default';

        if (!in_array($date_format, ['default', 'dmy', 'mdy', 'ymd', 'long'], true)) {
            $date_format = 'default';
        }

        return [
            'per_page'       => $per_page,
            'orderby'        => $orderby,
            'order'          => $order,
            'date_format'    => $date_format,
            'bulk_editing'   => $this->checkbox('esfw_bpe_bulk_editing'),
            'confirm_bulk'   => $this->checkbox('esfw_bpe_confirm_bulk'),
            'warn_unsaved'   => $this->checkbox('esfw_bpe_warn_unsaved'),
        ];
    }

    /**
     * Fields & Columns sub-tab.
     */
    private function sanitize_fields()
    {
        check_admin_referer('esfw_settings');
        $posted = [];

        foreach (['show', 'editable'] as $part) {
            $posted[$part] = (
                isset($_POST['esfw_bpe_fields'][$part]) &&
                is_array($_POST['esfw_bpe_fields'][$part])
            ) ? array_map('sanitize_text_field', wp_unslash($_POST['esfw_bpe_fields'][$part])) : [];
        }

        $clean = ['show' => [], 'editable' => []];

        foreach (array_keys(self::get_field_registry()) as $key) {
            $clean['show'][$key]     = isset($posted['show'][$key]) ? 'yes' : 'no';
            $clean['editable'][$key] = isset($posted['editable'][$key]) ? 'yes' : 'no';
        }

        return $clean;
    }

    /**
     * Stock & Alerts sub-tab.
     */
    private function sanitize_stock()
    {
        check_admin_referer('esfw_settings');
        $defaults = self::get_defaults('stock');

        $raw        = isset($_POST['esfw_bpe_recipients']) ? sanitize_textarea_field(wp_unslash($_POST['esfw_bpe_recipients'])) : '';
        $recipients = [];

        foreach (preg_split('/[\s,;]+/', $raw) as $email) {
            $email = sanitize_email($email);

            if ($email && is_email($email)) {
                $recipients[] = $email;
            }
        }

        $recipients = array_values(array_unique($recipients));

        if (empty($recipients)) {
            $recipients = $defaults['recipients'];
        }

        $colors = [];

        foreach (['instock', 'low', 'out'] as $status) {
            $name  = 'esfw_bpe_color_' . $status;
            $color = isset($_POST[$name]) ? sanitize_hex_color(wp_unslash($_POST[$name])) : '';

            $colors['color_' . $status] = $color ? $color : $defaults['color_' . $status];
        }

        return array_merge(
            [
                'alerts_enabled'   => $this->checkbox('esfw_bpe_alerts_enabled'),
                'oos_alert'        => $this->checkbox('esfw_bpe_oos_alert'),
                'recipients'       => $recipients,
                'dashboard_widget' => $this->checkbox('esfw_bpe_dashboard_widget'),
                'usage_widget'     => $this->checkbox('esfw_bpe_usage_widget'),
            ],
            $colors
        );
    }

    /**
     * Editing & Permissions sub-tab.
     */
    private function sanitize_permissions()
    {
        check_admin_referer('esfw_settings');
        $roles = isset($_POST['esfw_bpe_roles'])
            ? sanitize_key(wp_unslash($_POST['esfw_bpe_roles']))
            : 'admin';

        if (!in_array($roles, ['admin', 'admin_shop'], true)) {
            $roles = 'admin';
        }

        $batch = isset($_POST['esfw_bpe_batch_size']) ? absint(wp_unslash($_POST['esfw_bpe_batch_size'])) : 20;

        return [
            'roles'      => $roles,
            'batch_size' => min(100, max(5, $batch)),
        ];
    }
}
