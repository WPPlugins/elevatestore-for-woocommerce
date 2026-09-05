<?php

if (!defined('ABSPATH')) {
    exit;
}

if (isset($_POST['esfw_save'])) {

    check_admin_referer('esfw_settings');

    if (!current_user_can('manage_woocommerce')) {
        wp_die(esc_html__('You are not allowed to do this.', 'elevatestore-for-woocommerce'));
    }

    update_option('esfw_product_code', isset($_POST['product_code']) ? 'yes' : 'no');
    update_option('esfw_enable_auto_product_code', isset($_POST['esfw_enable_auto_product_code']) ? 'yes' : 'no');
    update_option('esfw_auto_product_code', isset($_POST['esfw_auto_product_code']) ? 'yes' : 'no');
    update_option('esfw_auto_variation_product_code', isset($_POST['esfw_auto_variation_product_code']) ? 'yes' : 'no');
    update_option('esfw_auto_grouped_product_code', isset($_POST['esfw_auto_grouped_product_code']) ? 'yes' : 'no');
    update_option('esfw_auto_external_product_code', isset($_POST['esfw_auto_external_product_code']) ? 'yes' : 'no');

    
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
                    /* translators: %s: option name. */
                    __('Invalid prefix for %s. Only letters, numbers and hyphens are allowed.', 'elevatestore-for-woocommerce'),
                    $esfw_option_name
                ),
                'error'
            );
        } else {
            update_option(
                $esfw_option_name,
                $esfw_value
            );
        }
    }

    update_option('esfw_show_product_code_product_page', isset($_POST['show_product_code_product_page']) ? 'yes' : 'no');
    update_option('esfw_show_product_code_admin_column', isset($_POST['show_product_code_admin_column']) ? 'yes' : 'no');
    update_option('esfw_hide_empty_product_code',isset($_POST['esfw_hide_empty_product_code']) ? 'yes' : 'no');
    update_option('esfw_show_product_code_checkout', isset($_POST['show_product_code_checkout']) ? 'yes' : 'no');
    update_option('esfw_show_product_code_order_details', isset($_POST['show_product_code_order_details']) ? 'yes' : 'no');
    update_option('esfw_show_product_code_order_emails', isset($_POST['show_product_code_order_emails']) ? 'yes' : 'no');
    update_option('esfw_show_product_code_invoice', isset($_POST['show_product_code_invoice']) ? 'yes' : 'no');
    update_option('esfw_show_product_code_cart', isset($_POST['show_product_code_cart']) ? 'yes' : 'no');
    update_option('esfw_show_bulk_code_actions', isset($_POST['esfw_show_bulk_code_actions']) ? 'yes' : 'no');
}

$esfw_card_tabs = [
    'product-code-card' => ['code-labels', 'general-settings', 'display-settings'],
    'order-duplicator-card' => [''],
    'product-barcode-card' => ['barcode-general-settings', 'barcode-display-settings', 'barcode-advanced-settings'],
    'product-badge-card' => ['badge-general-settings', 'badge-appearance', 'badge-display-locations', 'badge-scheduling'],
];
$esfw_valid_cards = array_keys($esfw_card_tabs);

$esfw_active_card = isset($_POST['esfw_active_card'])
    ? sanitize_key(wp_unslash($_POST['esfw_active_card']))
    : (isset($_GET['esfw_card']) ? sanitize_key(wp_unslash($_GET['esfw_card'])) : 'product-code-card');

if (!isset($esfw_card_tabs[$esfw_active_card])) {
    $esfw_active_card = 'product-code-card';
}

$esfw_requested_tab = isset($_POST['esfw_active_tab'])
    ? sanitize_key(wp_unslash($_POST['esfw_active_tab']))
    : (isset($_GET['esfw_tab']) ? sanitize_key(wp_unslash($_GET['esfw_tab'])) : '');

// A tab belongs to exactly one feature card. Never allow a Badge tab to be
// restored inside Barcode (or vice versa). This prevents the exact UI mix-up
// where the URL says product-barcode-card while Badge Appearance is visible.
$esfw_active_tab = in_array($esfw_requested_tab, $esfw_card_tabs[$esfw_active_card], true)
    ? $esfw_requested_tab
    : ($esfw_card_tabs[$esfw_active_card][0] ?? '');

$esfw_product_code = get_option('esfw_product_code','no');

$esfw_enable_auto_product_code = get_option('esfw_enable_auto_product_code', 'no');
$esfw_auto_product_code = get_option('esfw_auto_product_code','no');
$esfw_auto_variation_product_code = get_option('esfw_auto_variation_product_code','no');
$esfw_auto_grouped_product_code = get_option('esfw_auto_grouped_product_code','no');
$esfw_auto_external_product_code = get_option('esfw_auto_external_product_code','no');

$esfw_show_product_code_cart = get_option('esfw_show_product_code_cart', 'no');
$esfw_show_product_code_product_page = get_option('esfw_show_product_code_product_page', 'yes');
$esfw_hide_empty_product_code = get_option('esfw_hide_empty_product_code','yes');
$esfw_show_product_code_admin_column = get_option('esfw_show_product_code_admin_column', 'yes');
$esfw_show_product_code_checkout = get_option('esfw_show_product_code_checkout', 'no');
$esfw_show_product_code_order_details = get_option('esfw_show_product_code_order_details', 'no');
$esfw_show_product_code_order_emails = get_option('esfw_show_product_code_order_emails', 'no');
$esfw_show_product_code_invoice = get_option('esfw_show_product_code_invoice', 'no');
$esfw_field_title  = get_option('esfw_field_title', 'Product Code');
$esfw_column_title = get_option('esfw_column_title', 'Product Code');
$esfw_show_bulk_code_actions = get_option('esfw_show_bulk_code_actions', 'yes');

?>

<div class="wrap esfw-admin-wrap">
    <div class="esfw-header">
        <div class="esfw-header-left">
            <div class="esfw-logo">⚙</div>
            <div>
                <div class="heading-one">
                    <?php esc_html_e('ElevateStore for WooCommerce', 'elevatestore-for-woocommerce'); ?>
                    
                </div>
                <p>
                    <?php esc_html_e('Powerful enhancements for your store and admin productivity.', 'elevatestore-for-woocommerce'); ?>
                </p>
                <span class="esfw-version">
                        <?php echo esc_html('Version : ' . ESFW_VERSION); ?>
                 </span>
            </div>
        </div>
    </div>
    <?php settings_errors('esfw_messages'); ?>
    <form method="post">
        <?php wp_nonce_field('esfw_settings'); ?>
        <input type="hidden" name="esfw_active_card" id="esfw_active_card" value="<?php echo esc_attr($esfw_active_card); ?>">
        <input type="hidden" name="esfw_active_tab" id="esfw_active_tab" value="<?php echo esc_attr($esfw_active_tab); ?>">
        <div class="esfw-layout">
            <!-- Left Sidebar -->
            <div class="esfw-sidebar">
                <div class="esfw-sidebar-menu">
                    <div class="esfw-submenu<?php echo $esfw_active_card === 'product-code-card' ? ' active' : ''; ?>" data-target="product-code-card">
                        <?php esc_html_e('Advanced Product Code', 'elevatestore-for-woocommerce'); ?>
                    </div>
                    <div class="esfw-menu-item<?php echo $esfw_active_card === 'order-duplicator-card' ? ' active' : ''; ?>" data-target="order-duplicator-card">
                        <?php esc_html_e('Order Duplicator', 'elevatestore-for-woocommerce'); ?>
                    </div>
                    <div class="esfw-menu-item<?php echo $esfw_active_card === 'product-barcode-card' ? ' active' : ''; ?>" data-target="product-barcode-card">
                        <?php esc_html_e('Product Barcode Generator', 'elevatestore-for-woocommerce'); ?>
                    </div>
                    <div class="esfw-menu-item<?php echo $esfw_active_card === 'product-badge-card' ? ' active' : ''; ?>" data-target="product-badge-card">
                        <?php esc_html_e('Product Badge', 'elevatestore-for-woocommerce'); ?>
                    </div>
                </div>
            </div>


            <!-- Main Content -->
            <div class="esfw-main-content">
                <div class="esfw-feature-card<?php echo $esfw_active_card === 'product-code-card' ? ' active' : ''; ?>" id="product-code-card">
                    <!-- Feature Header -->
                    <div class="esfw-feature-header">
                        <div class="esfw-feature-head">
                            <div class="heading-two">
                                <?php esc_html_e('Advanced Product Code', 'elevatestore-for-woocommerce'); ?>
                            </div>
                            <p>
                                <?php esc_html_e('Add and manage product codes with auto generation support.', 'elevatestore-for-woocommerce'); ?>
                            </p>
                        </div>
                        <div class="esfw-feature-right-toggle">
                            <label class="esfw-switch">
                                <input
                                    type="checkbox"
                                    name="product_code"
                                    class="esfw-product-code-toggle"
                                    data-module="product_code" 
                                    <?php checked($esfw_product_code, 'yes'); ?>>
                                <span class="esfw-slider"></span>
                            </label>
                        </div>

                    </div>

                    <!-- Tabs -->
                    <div class="esfw-tabs">

                        <button
                            type="button"
                            class="esfw-tab<?php echo $esfw_active_tab === 'code-labels' ? ' active' : ''; ?>"
                            data-tab="code-labels">
                            <?php esc_html_e('Code Labels', 'elevatestore-for-woocommerce'); ?>
                        </button>
                        <button
                            type="button"
                            class="esfw-tab<?php echo $esfw_active_tab === 'general-settings' ? ' active' : ''; ?>"
                            data-tab="general-settings">
                            <?php esc_html_e('General Settings', 'elevatestore-for-woocommerce'); ?>
                        </button>

                        <button
                            type="button"
                            class="esfw-tab<?php echo $esfw_active_tab === 'display-settings' ? ' active' : ''; ?>"
                            data-tab="display-settings">
                            <?php esc_html_e('Display Settings', 'elevatestore-for-woocommerce'); ?>
                        </button>

                    </div>

                    <!-- Code Labels -->
                    <div
                        class="esfw-settings-box esfw-tab-content<?php echo $esfw_active_tab === 'code-labels' ? ' active' : ''; ?>"
                        id="code-labels">
                        <div class="esfw-setting-row">
                            <div class="esfw-setting-row">
                                <label>
                                    <?php esc_html_e('Field Title', 'elevatestore-for-woocommerce'); ?>
                                    <span
                                        class="tooltip"
                                        data-tooltip="<?php echo esc_attr__('Displayed as the Product Code label on the product edit page.', 'elevatestore-for-woocommerce'); ?>"
                                        data-tooltip-pos="right"
                                        data-tooltip-length="medium">
                                        <span class="dashicons dashicons-editor-help help-icon"></span>
                                    </span>
                                </label>
                                <input
                                    type="text"
                                    name="esfw_field_title"
                                    value="<?php echo esc_attr($esfw_field_title); ?>"
                                    class="regular-text">

                            </div>

                            <div class="esfw-setting-row">
                                <label>
                                    <?php esc_html_e('Products Column Title', 'elevatestore-for-woocommerce'); ?>
                                    <span
                                        class="tooltip"
                                        data-tooltip="<?php echo esc_attr__('Displayed as the Product Code column heading in the WooCommerce Products list.', 'elevatestore-for-woocommerce'); ?>"
                                        data-tooltip-pos="right"
                                        data-tooltip-length="medium">
                                        <span class="dashicons dashicons-editor-help help-icon"></span>
                                    </span>
                                </label>
                                <input
                                    type="text"
                                    name="esfw_column_title"
                                    value="<?php echo esc_attr($esfw_column_title); ?>"
                                    class="regular-text">
                            </div>
                        </div>
                    </div>

                    
                    <!-- General Settings -->
                    <div class="esfw-settings-box esfw-tab-content<?php echo $esfw_active_tab === 'general-settings' ? ' active' : ''; ?>" id="general-settings">
                        <!--  Master Auto Toggle -->
                        <div class="esfw-setting-row esfw-master-toggle">
                            <div class="esfw-setting-toggle">
                                <label>
                                    <?php esc_html_e('Enable Automatic Product Codes', 'elevatestore-for-woocommerce'); ?>
                                    <span
                                        class="tooltip"
                                        data-tooltip="<?php echo esc_attr__('Automatic product codes are generated using the "Generate Product Codes" bulk action on the Products page.', 'elevatestore-for-woocommerce'); ?>"
                                        data-tooltip-pos="right"
                                        data-tooltip-length="medium">
                                        <span class="dashicons dashicons-editor-help help-icon"></span>
                                    </span>
                                </label>

                                <label class="esfw-switch">
                                    <input
                                        type="checkbox"
                                        name="esfw_enable_auto_product_code"
                                        <?php checked($esfw_enable_auto_product_code, 'yes'); ?>>
                                    <span class="esfw-slider"></span>
                                </label>
                            </div>
                        </div>

                <div id="esfw-auto-settings">
                        <!-- 1. Enable Auto Generate Product Code -->
                        <div class="esfw-setting-row"  id="simple-prefix-field">
                            
                            <div class="esfw-setting-toggle">
                                <label>
                                    <?php esc_html_e('Enable Auto Generate Simple Product Code', 'elevatestore-for-woocommerce'); ?>
                                </label>

                                <label class="esfw-switch">
                                    <input
                                        type="checkbox"
                                        name="esfw_auto_product_code"
                                        <?php checked($esfw_auto_product_code, 'yes'); ?>>
                                    <span class="esfw-slider"></span>
                                </label>
                            </div>
                        </div>
                        <div class="esfw-setting-row"id="esfw-simple-prefix">
                                <label>
                                    <?php echo esc_html__('Simple Product Code Prefix', 'elevatestore-for-woocommerce'); ?>
                                    <span
                                        class="tooltip"
                                        data-tooltip="<?php echo esc_attr__('Used only for auto-generated product codes. Example: SIM- → generates codes like SIM-{Product ID}.', 'elevatestore-for-woocommerce'); ?>"
                                        data-tooltip-pos="right"
                                        data-tooltip-length="medium">
                                        <span class="dashicons dashicons-editor-help help-icon"></span>
                                    </span>
                                </label>
                                <input
                                    type="text"
                                    name="esfw_prefix_simple"
                                    value="<?php echo esc_attr(get_option('esfw_prefix_simple', 'SIM-')); ?>"
                                    class="regular-text">
                        </div>
                        
                        <!-- 2. Enable Auto Generate Variation Product Code -->
                        <div class="esfw-setting-row" >
                            <div class="esfw-setting-toggle">
                                <label>
                                    <?php esc_html_e('Enable Auto Generate Variation Product Code', 'elevatestore-for-woocommerce'); ?>
                                </label>

                                <label class="esfw-switch">
                                    <input
                                        type="checkbox"
                                        name="esfw_auto_variation_product_code"
                                        <?php checked($esfw_auto_variation_product_code, 'yes'); ?>>
                                    <span class="esfw-slider"></span>
                                </label>
                            </div>

                        </div>
                        <div class="esfw-setting-row"id="variable-prefix-field">
                                <label>
                                    <?php echo esc_html__('Variable Product Code Prefix', 'elevatestore-for-woocommerce'); ?>
                                    <span
                                        class="tooltip"
                                        data-tooltip="<?php echo esc_attr__('Used only for auto-generated product codes. Example: VAR- → generates codes like VAR-{Product ID}.', 'elevatestore-for-woocommerce'); ?>"
                                        data-tooltip-pos="right"
                                        data-tooltip-length="medium">
                                        <span class="dashicons dashicons-editor-help help-icon"></span>
                                    </span>
                                </label>
                                <input
                                    type="text"
                                    name="esfw_prefix_variable"
                                    value="<?php echo esc_attr(get_option('esfw_prefix_variable', 'VAR-')); ?>"
                                    class="regular-text">
                         </div>
                         <!-- 3. Enable Auto Generate Grouped Product Code -->
                        <div class="esfw-setting-row">
                            <div class="esfw-setting-toggle">
                                <label>
                                    <?php esc_html_e('Enable Auto Generate Grouped Product Code', 'elevatestore-for-woocommerce'); ?>
                                </label>

                                <label class="esfw-switch">
                                    <input
                                        type="checkbox"
                                        name="esfw_auto_grouped_product_code"
                                        <?php checked($esfw_auto_grouped_product_code, 'yes'); ?>>
                                    <span class="esfw-slider"></span>
                                </label>
                            </div>
                        </div>
                        <div class="esfw-setting-row"id="grouped-prefix-field">
                                <label>
                                    <?php echo esc_html__('Grouped Product Code Prefix', 'elevatestore-for-woocommerce'); ?>
                                    <span
                                        class="tooltip"
                                        data-tooltip="<?php echo esc_attr__('Used only for auto-generated product codes. Example: GRP- → generates codes like GRP-{Product ID}.', 'elevatestore-for-woocommerce'); ?>"
                                        data-tooltip-pos="right"
                                        data-tooltip-length="medium">
                                        <span class="dashicons dashicons-editor-help help-icon"></span>
                                    </span>
                                </label>
                                <input
                                    type="text"
                                    name="esfw_prefix_grouped"
                                    value="<?php echo esc_attr(get_option('esfw_prefix_grouped', 'GRP-')); ?>"
                                    class="regular-text">
                        </div>
                        <!-- 4. Enable Auto Generate External Product Code -->
                         <div class="esfw-setting-row">
                            <div class="esfw-setting-toggle">
                            <label>
                                <?php esc_html_e('Enable Auto Generate External Product Code', 'elevatestore-for-woocommerce'); ?>
                            </label>

                            <label class="esfw-switch">
                                <input
                                    type="checkbox"
                                    name="esfw_auto_external_product_code"
                                    <?php checked($esfw_auto_external_product_code, 'yes'); ?>>
                                <span class="esfw-slider"></span>
                            </label>
                        </div>
                        </div>
                     <div class="esfw-setting-row" id="external-prefix-field">
                                <label>
                                    <?php echo esc_html__('External Product Code Prefix', 'elevatestore-for-woocommerce'); ?>
                                    <span
                                        class="tooltip"
                                        data-tooltip="<?php echo esc_attr__('Used only for auto-generated product codes. Example: EXT- → generates codes like EXT-{Product ID}.', 'elevatestore-for-woocommerce'); ?>"
                                        data-tooltip-pos="right"
                                        data-tooltip-length="medium">
                                        <span class="dashicons dashicons-editor-help help-icon"></span>
                                    </span>
                                </label>
                                <input
                                    type="text"
                                    name="esfw_prefix_external"
                                    value="<?php echo esc_attr(get_option('esfw_prefix_external', 'EXT-')); ?>"
                                    class="regular-text">
                        </div>
                </div>
            
                    </div>

                    <!-- Display Settings -->
                    <div
                        class="esfw-settings-box esfw-tab-content<?php echo $esfw_active_tab === 'display-settings' ? ' active' : ''; ?>"
                        id="display-settings">
                      
                        <div class="esfw-display-card">
                            <div class="heading-three">
                                <?php esc_html_e('Where to Show Product Codes', 'elevatestore-for-woocommerce'); ?>
                            </div>
                            <p>
                                <?php esc_html_e('Choose where you want to display product codes.', 'elevatestore-for-woocommerce'); ?>
                            </p>

                            <div class="esfw-display-list">
                                <div class="esfw-display-item">
                                    <label>
                                        <?php esc_html_e('Show Bulk Code Actions', 'elevatestore-for-woocommerce'); ?>
                                        <span class="tooltip"
                                            data-tooltip="<?php echo esc_attr__('Show or hide the Generate a Code and Delete Code bulk actions.', 'elevatestore-for-woocommerce'); ?>"
                                            data-tooltip-pos="right" data-tooltip-length="medium">
                                            <span class="dashicons dashicons-editor-help help-icon"></span>
                                        </span>
                                    </label>
                                    <label class="esfw-switch">
                                        <input type="checkbox" name="esfw_show_bulk_code_actions"
                                            <?php checked($esfw_show_bulk_code_actions, 'yes'); ?>>
                                        <span class="esfw-slider"></span>
                                    </label>
                                </div>
                                <div class="esfw-display-item">
                                    <label>
                                        <?php esc_html_e('Product Page', 'elevatestore-for-woocommerce'); ?>
                                    </label>
                                    <label class="esfw-switch">
                                        <input
                                            type="checkbox"
                                            name="show_product_code_product_page"
                                            <?php checked($esfw_show_product_code_product_page, 'yes'); ?>>
                                        <span class="esfw-slider"></span>
                                    </label>
                                </div>
                                <div class="esfw-display-item">
                                    <label>
                                        <?php esc_html_e('Hide Product Code When Empty', 'elevatestore-for-woocommerce'); ?>
                                    </label>

                                    <label class="esfw-switch">
                                        <input
                                            type="checkbox"
                                            name="esfw_hide_empty_product_code"
                                            <?php checked($esfw_hide_empty_product_code, 'yes'); ?>>
                                        <span class="esfw-slider"></span>
                                    </label>
                                </div>

                                <div class="esfw-display-item">
                                    <label>
                                        <?php esc_html_e('Product Admin Column', 'elevatestore-for-woocommerce'); ?>
                                    </label>
                                    <label class="esfw-switch">
                                        <input
                                            type="checkbox"
                                            name="show_product_code_admin_column"
                                            <?php checked($esfw_show_product_code_admin_column, 'yes'); ?>>
                                        <span class="esfw-slider"></span>
                                    </label>
                                </div>

                                <div class="esfw-display-item">
                                    <label>
                                        <?php esc_html_e('Cart Page', 'elevatestore-for-woocommerce'); ?>
                                    </label>
                                    <label class="esfw-switch">
                                        <input
                                            type="checkbox"
                                            name="show_product_code_cart"
                                            <?php checked($esfw_show_product_code_cart, 'yes'); ?>>
                                        <span class="esfw-slider"></span>
                                    </label>
                                </div>

                                <div class="esfw-display-item">
                                    <label>
                                        <?php esc_html_e('Checkout Page', 'elevatestore-for-woocommerce'); ?>
                                    </label>
                                    <label class="esfw-switch">
                                        <input
                                            type="checkbox"
                                            name="show_product_code_checkout"
                                            <?php checked($esfw_show_product_code_checkout, 'yes'); ?>>
                                        <span class="esfw-slider"></span>
                                    </label>
                                </div>

                                <div class="esfw-display-item">
                                    <label>
                                        <?php esc_html_e('Order Details', 'elevatestore-for-woocommerce'); ?>
                                    </label>
                                    <label class="esfw-switch">
                                        <input
                                            type="checkbox"
                                            name="show_product_code_order_details"
                                            <?php checked($esfw_show_product_code_order_details, 'yes'); ?>>
                                        <span class="esfw-slider"></span>
                                    </label>
                                </div>

                                <div class="esfw-display-item">
                                    <label>
                                        <?php esc_html_e('Order Emails', 'elevatestore-for-woocommerce'); ?>
                                    </label>
                                    <label class="esfw-switch">
                                        <input
                                            type="checkbox"
                                            name="show_product_code_order_emails"
                                            <?php checked($esfw_show_product_code_order_emails, 'yes'); ?>>
                                        <span class="esfw-slider"></span>
                                    </label>
                                </div>

                                <div class="esfw-display-item">
                                    <label>
                                        <?php esc_html_e('Invoice / Packing Slip', 'elevatestore-for-woocommerce'); ?>
                                    </label>
                                    <label class="esfw-switch">
                                        <input
                                            type="checkbox"
                                            name="show_product_code_invoice"
                                            <?php checked($esfw_show_product_code_invoice, 'yes'); ?>>
                                        <span class="esfw-slider"></span>
                                    </label>
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- Save Button (shared across all module cards) -->
                    <div class="esfw-actions esfw-save-wrap<?php echo $esfw_product_code === 'yes' ? ' active' : ''; ?>">
                        <input
                            type="submit"
                            name="esfw_save"
                            class="button button-primary"
                            value="<?php echo esc_attr__('Save Changes', 'elevatestore-for-woocommerce'); ?>">
                    </div>

                </div>

                <div class="esfw-feature-card<?php echo $esfw_active_card === 'order-duplicator-card' ? ' active' : ''; ?>" id="order-duplicator-card">
                    <?php require ESFW_PATH . 'modules/order-duplicator/settings-page.php'; ?>
                </div>

                <div class="esfw-feature-card<?php echo $esfw_active_card === 'product-barcode-card' ? ' active' : ''; ?>" id="product-barcode-card">
                    <?php require ESFW_PATH . 'modules/product-barcode/settings-page.php'; ?>
                </div>

                <div class="esfw-feature-card<?php echo $esfw_active_card === 'product-badge-card' ? ' active' : ''; ?>" id="product-badge-card">
                    <?php require ESFW_PATH . 'modules/product-badge/settings-page.php'; ?>
                </div>

            </div>

            <!-- Right Sidebar -->
            <div class="esfw-right-sidebar">

                <div class="esfw-side-card">
                    <div class="heading-three">
                        <?php esc_html_e('Status', 'elevatestore-for-woocommerce'); ?>
                    </div>
                    <?php
                    $esfw_status_map = [
                        'product-code-card'      => $esfw_product_code,
                        'order-duplicator-card'  => get_option('esfw_order_duplicator', 'no'),
                        'product-barcode-card'   => get_option('esfw_product_barcode', 'no'),
                        'product-badge-card'     => get_option('esfw_product_badge', 'no'),
                    ];

                    $esfw_current_status =  isset($esfw_status_map[$esfw_active_card]) ? $esfw_status_map[$esfw_active_card] : "no";
                    ?>

                    <span class="esfw-status <?php echo esc_attr($esfw_current_status === 'yes' ? 'enabled' : 'disabled'); ?>">
                        <?php echo $esfw_current_status === 'yes' ? esc_html__('Enabled', 'elevatestore-for-woocommerce') : esc_html__('Disabled', 'elevatestore-for-woocommerce'); ?>
                    </span>
                </div>
                <!--------------- Live Preview Bages --------------------->
                <div class="esfw-display-card esfw-badge-preview-card esfw-badge-preview-sidebar " style="<?php echo $esfw_active_card === 'product-badge-card' ? '' : 'display:none;'; ?>">
                    <div class="heading-three"><?php esc_html_e('Live Preview', 'elevatestore-for-woocommerce'); ?></div>
                    <p><?php esc_html_e('Updates instantly as you change any setting below — no need to save first.', 'elevatestore-for-woocommerce'); ?></p>
                    <div class="esfw-badge-preview-stage">

                        <div id="esfw-badge-preview-wrap"
                            class="esfw-badge-position-wrap esfw-badge-pos-top-left">

                            <span
                                id="esfw-badge-preview-badge"
                                  class="esfw-product-badge esfw-badge-design-<?php echo esc_attr($esfw_badge_style); ?>">
                            <?php echo esc_html($esfw_badge_text ? $esfw_badge_text : 'Sale'); ?>
                            </span>

                        </div>

                    </div>
                </div>

                <!--------------- Live Preview Barcod --------------------->
                <div class="esfw-display-card esfw-barcode-preview-card" style="<?php echo $esfw_active_card === 'product-barcode-card' ? '' : 'display:none;'; ?>">
                    <div>
                        <div class="heading-three"><?php esc_html_e('Live Preview', 'elevatestore-for-woocommerce'); ?></div>
                        <p><?php esc_html_e('Updates instantly as you change any setting below - no need to save first.', 'elevatestore-for-woocommerce'); ?></p>
                        <div class="esfw-barcode-preview-stage">
                            <div id="esfw-barcode-preview-wrap">
                                <span id="esfw-barcode-preview-image" class="esfw-barcode-preview-image">
                                    <?php
                                    echo wp_kses(
                                        ESFW_Barcode_Generator::generate_svg(
                                            ESFW_Barcode_Generator::get_types()[$esfw_barcode_type]['sample'],
                                            $esfw_barcode_type
                                        ),
                                        ESFW_Barcode_Generator::get_allowed_svg_tags()
                                    );
                                    ?>
                                </span>

                            </div>

                        </div>
                        <p id="esfw-barcode-preview-desc" class="esfw-barcode-preview-desc">
                            <?php echo esc_html(ESFW_Barcode_Generator::get_types()[$esfw_barcode_type]['description-in-details']); ?>
                        </p>
                    </div>

                </div>

                <div class="esfw-side-card">
                    <div class="heading-three">
                        <?php esc_html_e('Need Help?', 'elevatestore-for-woocommerce'); ?>
                    </div>
                    <p>
                        <?php esc_html_e('Documentation coming soon.', 'elevatestore-for-woocommerce'); ?>
                    </p>
                </div>

            </div>

        </div>

    </form>

</div>