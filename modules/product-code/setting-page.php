<?php

if (! defined('ABSPATH')) {
    exit;
}

$esfw_product_code = get_option('esfw_product_code', 'no');

$esfw_auto_generate_new_product_code = get_option('esfw_auto_generate_new_product_code', 'no');
$esfw_enable_auto_product_code = get_option('esfw_enable_auto_product_code', 'no');
$esfw_auto_product_code = get_option('esfw_auto_product_code', 'no');
$esfw_auto_variation_product_code = get_option('esfw_auto_variation_product_code', 'no');
$esfw_auto_grouped_product_code = get_option('esfw_auto_grouped_product_code', 'no');
$esfw_auto_external_product_code = get_option('esfw_auto_external_product_code', 'no');

$esfw_show_product_code_cart = get_option('esfw_show_product_code_cart', 'no');
$esfw_show_product_code_product_page = get_option('esfw_show_product_code_product_page', 'yes');
$esfw_hide_empty_product_code = get_option('esfw_hide_empty_product_code', 'yes');
$esfw_show_product_code_admin_column = get_option('esfw_show_product_code_admin_column', 'yes');
$esfw_show_product_code_checkout = get_option('esfw_show_product_code_checkout', 'no');
$esfw_show_product_code_order_details = get_option('esfw_show_product_code_order_details', 'no');
$esfw_show_product_code_order_emails = get_option('esfw_show_product_code_order_emails', 'no');
$esfw_show_product_code_invoice = get_option('esfw_show_product_code_invoice', 'no');
$esfw_field_title  = get_option('esfw_field_title', 'Product Code');
$esfw_column_title = get_option('esfw_column_title', 'Product Code');
$esfw_show_bulk_code_actions = get_option('esfw_show_bulk_code_actions', 'yes');
$esfw_bulk_edit_product_code = get_option('esfw_bulk_edit_product_code', 'yes');
$esfw_bulk_code_case = get_option('esfw_bulk_code_case', 'keep');

?>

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
        <!-- Automatic Product Code Generation (on new product creation) -->
        <div class="esfw-setting-row esfw-master-toggle">
            <div class="esfw-setting-toggle">
                <label>
                    <?php esc_html_e('Auto-Generate Product Code for New Products', 'elevatestore-for-woocommerce'); ?>
                    <span
                        class="tooltip"
                        data-tooltip="<?php echo esc_attr__('Automatically generates a unique Product Code when a new product is created without a manually entered Product Code. The configured Prefix is used when available.', 'elevatestore-for-woocommerce'); ?>"
                        data-tooltip-pos="right"
                        data-tooltip-length="medium">
                        <span class="dashicons dashicons-editor-help help-icon"></span>
                    </span>
                </label>

                <label class="esfw-switch">
                    <input
                        type="checkbox"
                        name="esfw_auto_generate_new_product_code"
                        <?php checked($esfw_auto_generate_new_product_code, 'yes'); ?>>
                    <span class="esfw-slider"></span>
                </label>
            </div>
        </div>

        <!--  Master Auto Toggle (bulk action) -->
        <div class="esfw-setting-row esfw-master-toggle">
            <div class="esfw-setting-toggle">
                <label>
                    <?php esc_html_e('Auto-Generate Product Codes in Bulk', 'elevatestore-for-woocommerce'); ?>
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
            <div class="esfw-setting-row" id="simple-prefix-field">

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
            <div class="esfw-setting-row" id="esfw-simple-prefix">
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
            <div class="esfw-setting-row">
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
            <div class="esfw-setting-row" id="variable-prefix-field">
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
            <div class="esfw-setting-row" id="grouped-prefix-field">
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

        <!-- Bulk Edit Product Code -->
        <div class="esfw-setting-row esfw-master-toggle">
            <div class="esfw-setting-toggle">
                <label>
                    <?php esc_html_e('Enable Bulk Edit for Product Code', 'elevatestore-for-woocommerce'); ?>
                    <span
                        class="tooltip"
                        data-tooltip="<?php echo esc_attr__('Adds a Product Code section to the WooCommerce Bulk Edit panel on the Products page, so you can change the prefix or number of the selected products.', 'elevatestore-for-woocommerce'); ?>"
                        data-tooltip-pos="right"
                        data-tooltip-length="medium">
                        <span class="dashicons dashicons-editor-help help-icon"></span>
                    </span>
                </label>

                <label class="esfw-switch">
                    <input
                        type="checkbox"
                        name="esfw_bulk_edit_product_code"
                        <?php checked($esfw_bulk_edit_product_code, 'yes'); ?>>
                    <span class="esfw-slider"></span>
                </label>
            </div>
        </div>

        <div class="esfw-setting-row" id="esfw-bulk-code-case-field">
            <label>
                <?php esc_html_e('Bulk Edit Code Letter Case', 'elevatestore-for-woocommerce'); ?>
                <span
                    class="tooltip"
                    data-tooltip="<?php echo esc_attr__('Controls the letters of codes saved from Bulk Edit. Example: Uppercase turns item-243 into ITEM-243.', 'elevatestore-for-woocommerce'); ?>"
                    data-tooltip-pos="right"
                    data-tooltip-length="medium">
                    <span class="dashicons dashicons-editor-help help-icon"></span>
                </span>
            </label>
            <select name="esfw_bulk_code_case" class="regular-text">
                <option value="keep" <?php selected($esfw_bulk_code_case, 'keep'); ?>>
                    <?php esc_html_e('Keep as typed', 'elevatestore-for-woocommerce'); ?>
                </option>
                <option value="upper" <?php selected($esfw_bulk_code_case, 'upper'); ?>>
                    <?php esc_html_e('UPPERCASE', 'elevatestore-for-woocommerce'); ?>
                </option>
                <option value="lower" <?php selected($esfw_bulk_code_case, 'lower'); ?>>
                    <?php esc_html_e('lowercase', 'elevatestore-for-woocommerce'); ?>
                </option>
            </select>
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