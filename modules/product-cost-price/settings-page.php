<?php
if (!defined('ABSPATH')) {
    exit;
}

$esfw_cost_price_enabled = get_option(
    'esfw_enable_product_cost_price',
    'no'
);
$esfw_cost_general_visible = get_option(
    'esfw_cost_general_settings',
    'yes'
);
$esfw_order_details_section = get_option(
    'esfw_order_details_section',
    'yes'
);
$esfw_order_columns_section = get_option(
    'esfw_order_columns_section',
    'yes'
);
$esfw_analytics_reports_section   = get_option(
    'esfw_analytics_reports_section',
    'yes'
);
$esfw_analytics_dashboard_section = get_option(
    'esfw_analytics_dashboard_section',
    'yes'
);
?>
<form method="post">
    <!-- Header-->
    <div class="esfw-feature-header">

        <div class="esfw-feature-head">
            <div class="heading-two">
                <?php
                esc_html_e(
                    'Product Cost Price',
                    'elevatestore-for-woocommerce'
                );
                ?>
            </div>

            <p>
                <?php
                esc_html_e(
                    'Manage product costs, order costs and profit analytics.',
                    'elevatestore-for-woocommerce'
                );
                ?>
            </p>
        </div>


        <div class="esfw-feature-right-toggle">

            <label class="esfw-switch">

                <input
                    type="checkbox"
                    name="esfw_product_cost_price"
                    data-module="product_cost_price"
                    class="esfw-product-cost-price-toggle"
                    value="yes"
                    <?php checked($esfw_cost_price_enabled, 'yes'); ?>>

                <span class="esfw-slider"></span>

            </label>

        </div>

    </div>

    <div class="esfw-module-body">

        <!-- Tabs Navigation -->
        <div class="esfw-tabs">

            <button
                type="button"
                class="esfw-tab active"
                data-tab="cost-general-settings">
                <?php
                esc_html_e(
                    'General Settings',
                    'elevatestore-for-woocommerce'
                );
                ?>
            </button>

            <button
                type="button"
                class="esfw-tab"
                data-tab="cost-order-settings">
                <?php
                esc_html_e(
                    'Order Settings',
                    'elevatestore-for-woocommerce'
                );
                ?>
            </button>

            <button
                type="button"
                class="esfw-tab"
                data-tab="cost-analytics-settings">
                <?php
                esc_html_e(
                    'Analytics',
                    'elevatestore-for-woocommerce'
                );
                ?>
            </button>

        </div>
        <!-- General Settings Tab -->
        <div
            class="esfw-settings-box esfw-tab-content active"
            id="cost-general-settings">

            <div class="esfw-cost-general-head">
                <div>
                    <h3 class="heading-three">
                        <?php esc_html_e('General Settings', 'elevatestore-for-woocommerce'); ?>
                    </h3>

                    <p>
                        <?php esc_html_e('Manage cost prices associated with your products.', 'elevatestore-for-woocommerce'); ?>
                    </p>
                </div>

                <label class="esfw-switch">
                    <input
                        type="checkbox"
                        name="esfw_cost_general_settings"
                        id="esfw-cost-general-toggle"
                        value="yes"
                        <?php checked($esfw_cost_general_visible, 'yes'); ?>>
                    <span class="esfw-slider"></span>
                </label>
            </div>

            <div class="esfw-cost-section" id="esfw-cost-general-fields" <?php echo 'yes' === $esfw_cost_general_visible ? '' : ' style="display:none"'; ?>>

                <!-- Cost Field -->
                <div class="esfw-settings-box">

                    <h4 class="heading-three">
                        <?php esc_html_e('Cost Field', 'elevatestore-for-woocommerce'); ?>
                    </h4>

                    <div class="esfw-cost-setting-row">

                        <label for="esfw-cost-field-title">
                            <?php esc_html_e('Cost Field Title', 'elevatestore-for-woocommerce'); ?>
                        </label>

                        <input
                            type="text"
                            id="esfw-cost-field-title"
                            name="esfw_cost_field_title"
                            value="<?php echo esc_attr(get_option('esfw_cost_field_title', 'Cost Price')); ?>"
                            class="regular-text">

                    </div>

                </div>


                <!-- Profit Calculation Settings -->
                <div class="esfw-settings-box esfw-profit-calculation-settings">

                    <h4 class="heading-three">
                        <?php esc_html_e(
                            'Profit Calculation Settings',
                            'elevatestore-for-woocommerce'
                        ); ?>
                    </h4>

                    <!-- Profit HTML Template -->
                    <div class="esfw-cost-setting-row esfw-profit-template-row">

                        <label for="esfw-profit-html-template">
                            <?php esc_html_e(
                                'Profit HTML Template',
                                'elevatestore-for-woocommerce'
                            ); ?>

                            <span
                                class="tooltip"
                                data-tooltip="<?php echo esc_attr__(
                                                    'Customize how profit information is displayed. Click a placeholder to insert it.',
                                                    'elevatestore-for-woocommerce'
                                                ); ?>"
                                data-tooltip-pos="right"
                                data-tooltip-length="medium">
                                <span class="dashicons dashicons-editor-help help-icon"></span>
                            </span>
                        </label>

                        <div class="esfw-profit-template-fields">

                            <div class="esfw-profit-template-label">
                                <input
                                    type="text"
                                    id="esfw-profit-html-template"
                                    name="esfw_profit_html_template"
                                    value="<?php echo esc_attr(
                                                get_option(
                                                    'esfw_profit_html_template',
                                                    '%profit% (%markup%)'
                                                )
                                            ); ?>"
                                    class="regular-text">

                                <div class="esfw-profit-placeholder-area">

                                    <div class="esfw-profit-placeholder-heading">
                                        <?php esc_html_e(
                                            'Available placeholders',
                                            'elevatestore-for-woocommerce'
                                        ); ?>

                                        <span
                                            class="tooltip"
                                            data-tooltip="<?php echo esc_attr__(
                                                                'Click a placeholder to insert it at the cursor position.',
                                                                'elevatestore-for-woocommerce'
                                                            ); ?>"
                                            data-tooltip-pos="right"
                                            data-tooltip-length="medium">
                                            <span class="dashicons dashicons-editor-help help-icon"></span>
                                        </span>
                                    </div>

                                    <div class="esfw-profit-placeholder-list">
                                        <button
                                            type="button"
                                            class="esfw-profit-placeholder"
                                            data-parameter="%profit%">%profit%</button>

                                        <button
                                            type="button"
                                            class="esfw-profit-placeholder"
                                            data-parameter="%profit_margin%">%profit_margin%</button>

                                        <button
                                            type="button"
                                            class="esfw-profit-placeholder"
                                            data-parameter="%markup%">%markup%</button>


                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- Get Price Method -->
                    <div class="esfw-cost-setting-row">

                        <label for="esfw-get-price-method">
                            <?php esc_html_e(
                                'Get Price Method',
                                'elevatestore-for-woocommerce'
                            ); ?>
                        </label>

                        <select
                            id="esfw-get-price-method"
                            name="esfw_get_price_method">

                            <option
                                value="excluding_tax"
                                <?php selected(
                                    get_option('esfw_get_price_method', 'excluding_tax'),
                                    'excluding_tax'
                                ); ?>>
                                <?php esc_html_e(
                                    'Excluding tax',
                                    'elevatestore-for-woocommerce'
                                ); ?>
                            </option>

                            <option
                                value="including_tax"
                                <?php selected(
                                    get_option('esfw_get_price_method', 'excluding_tax'),
                                    'including_tax'
                                ); ?>>
                                <?php esc_html_e(
                                    'Including tax',
                                    'elevatestore-for-woocommerce'
                                ); ?>
                            </option>

                        </select>
                    </div>

                    <!-- Cost Decimals -->
                    <div class="esfw-cost-setting-row">

                        <label for="esfw-cost-decimals">
                            <?php esc_html_e(
                                'Cost Decimals',
                                'elevatestore-for-woocommerce'
                            ); ?>
                        </label>

                        <select
                            id="esfw-cost-decimals"
                            name="esfw_cost_decimals">

                            <?php
                            $esfw_cost_decimals = (int) get_option(
                                'esfw_cost_decimals',
                                2
                            );

                            for ($esfw_decimal = 0; $esfw_decimal <= 4; $esfw_decimal++) :
                            ?>
                                <option
                                    value="<?php echo esc_attr($esfw_decimal); ?>"
                                    <?php selected($esfw_cost_decimals, $esfw_decimal); ?>>
                                    <?php echo esc_html($esfw_decimal); ?>
                                </option>
                            <?php endfor; ?>

                        </select>
                    </div>

                </div>


                <!-- Product List Columns -->
                <div class="esfw-settings-box">

                    <h4 class="heading-three">
                        <?php esc_html_e('Product List Columns', 'elevatestore-for-woocommerce'); ?>
                    </h4>

                    <div class="esfw-cost-setting-row">
                        <label for="esfw-show-cost-column">
                            <?php esc_html_e('Show Cost', 'elevatestore-for-woocommerce'); ?>
                        </label>

                        <label class="esfw-switch">
                            <input
                                type="checkbox"
                                id="esfw-show-cost-column"
                                name="esfw_show_cost_column"
                                value="yes"
                                <?php checked(get_option('esfw_show_cost_column', 'no'), 'yes'); ?>>
                            <span class="esfw-slider"></span>
                        </label>
                    </div>

                    <div class="esfw-cost-setting-row">
                        <label for="esfw-show-gross-profit">
                            <?php esc_html_e('Show Gross Profit', 'elevatestore-for-woocommerce'); ?>
                        </label>

                        <label class="esfw-switch">
                            <input
                                type="checkbox"
                                id="esfw-show-gross-profit"
                                name="esfw_show_gross_profit"
                                value="yes"
                                <?php checked(get_option('esfw_show_gross_profit', 'no'), 'yes'); ?>>
                            <span class="esfw-slider"></span>
                        </label>
                    </div>

                    <div class="esfw-cost-setting-row">
                        <label for="esfw-show-profit-margin">
                            <?php esc_html_e('Show Profit Margin', 'elevatestore-for-woocommerce'); ?>
                        </label>

                        <label class="esfw-switch">
                            <input
                                type="checkbox"
                                id="esfw-show-profit-margin"
                                name="esfw_show_profit_margin"
                                value="yes"
                                <?php checked(get_option('esfw_show_profit_margin', 'no'), 'yes'); ?>>
                            <span class="esfw-slider"></span>
                        </label>
                    </div>

                </div>

                <!-- Variation Cost -->
                <div class="esfw-settings-box">

                    <h4 class="heading-three">
                        <?php esc_html_e('Variation Cost', 'elevatestore-for-woocommerce'); ?>
                    </h4>

                    <div class="esfw-cost-setting-row">

                        <label for="esfw-enable-variation-cost">
                            <?php esc_html_e('Enable Variation Cost', 'elevatestore-for-woocommerce'); ?>
                        </label>

                        <label class="esfw-switch">
                            <input
                                type="checkbox"
                                id="esfw-enable-variation-cost"
                                name="esfw_enable_variation_cost"
                                value="yes"
                                <?php checked(get_option('esfw_enable_variation_cost', 'no'), 'yes'); ?>>
                            <span class="esfw-slider"></span>
                        </label>

                    </div>

                </div>

                <!-- Quick & Bulk Edit -->
                <div class="esfw-settings-box">

                    <h4 class="heading-three">
                        <?php esc_html_e(
                            'Quick & Bulk Edit',
                            'elevatestore-for-woocommerce'
                        ); ?>

                        <span
                            class="tooltip"
                            data-tooltip="<?php echo esc_attr__(
                                                'Manage product cost prices directly from the WooCommerce product list.',
                                                'elevatestore-for-woocommerce'
                                            ); ?>"
                            data-tooltip-pos="right"
                            data-tooltip-length="medium">

                            <span class="dashicons dashicons-editor-help help-icon"></span>
                        </span>
                    </h4>



                    <!-- Quick Edit -->
                    <div class="esfw-cost-setting-row">

                        <label for="esfw-enable-cost-quick-edit">
                            <?php esc_html_e(
                                'Enable Cost Price in Quick Edit',
                                'elevatestore-for-woocommerce'
                            ); ?>
                        </label>

                        <label class="esfw-switch">
                            <input
                                type="checkbox"
                                id="esfw-enable-cost-quick-edit"
                                name="esfw_enable_cost_quick_edit"
                                value="yes"
                                <?php checked(
                                    get_option('esfw_enable_cost_quick_edit', 'yes'),
                                    'yes'
                                ); ?>>

                            <span class="esfw-slider"></span>
                        </label>

                    </div>

                    <!-- Bulk Edit -->
                    <div class="esfw-cost-setting-row">

                        <label for="esfw-enable-cost-bulk-edit">
                            <?php esc_html_e(
                                'Enable Cost Price in Bulk Edit',
                                'elevatestore-for-woocommerce'
                            ); ?>
                        </label>

                        <label class="esfw-switch">
                            <input
                                type="checkbox"
                                id="esfw-enable-cost-bulk-edit"
                                name="esfw_enable_cost_bulk_edit"
                                value="yes"
                                <?php checked(
                                    get_option('esfw_enable_cost_bulk_edit', 'yes'),
                                    'yes'
                                ); ?>>

                            <span class="esfw-slider"></span>
                        </label>

                    </div>

                    <!-- Replace Variation Costs -->
                    <div class="esfw-cost-setting-row">

                        <label for="esfw-replace-variation-cost">
                            <?php esc_html_e(
                                'Replace all variations from the main variable product',
                                'elevatestore-for-woocommerce'
                            ); ?>
                        </label>

                        <label class="esfw-switch">
                            <input
                                type="checkbox"
                                id="esfw-replace-variation-cost"
                                name="esfw_replace_variation_cost"
                                value="yes"
                                <?php checked(
                                    get_option('esfw_replace_variation_cost', 'no'),
                                    'yes'
                                ); ?>>

                            <span class="esfw-slider"></span>
                        </label>

                    </div>

                </div>


                <!-- Stock Management -->
                <?php
                $esfw_stock_enabled = get_option('esfw_enable_stock_management', 'no');
                ?>
                <div class="esfw-settings-box esfw-stock-settings">

                    <h4 class="heading-three">
                        <?php esc_html_e(
                            'Stock Management',
                            'elevatestore-for-woocommerce'
                        ); ?>
                    </h4>

                    <!-- Add Stock -->
                    <div class="esfw-cost-setting-row">

                        <label for="esfw-enable-stock-management">
                            <?php esc_html_e(
                                'Add Stock',
                                'elevatestore-for-woocommerce'
                            ); ?>
                            <span
                                class="tooltip"
                                data-tooltip="<?php echo esc_attr__(
                                                    'Enable stock addition functionality on the product edit page.',
                                                    'elevatestore-for-woocommerce'
                                                ); ?>"
                                data-tooltip-pos="right"
                                data-tooltip-length="medium">
                                <span class="dashicons dashicons-editor-help help-icon"></span>
                            </span>
                        </label>

                        <label class="esfw-switch">
                            <input
                                type="checkbox"
                                id="esfw-enable-stock-management"
                                name="esfw_enable_stock_management"
                                value="yes"
                                <?php checked($esfw_stock_enabled, 'yes'); ?>>
                            <span class="esfw-slider"></span>
                        </label>

                    </div>

                    <!-- The options below are hidden while Add Stock is off. -->
                    <div class="esfw-stock-options" <?php echo 'yes' === $esfw_stock_enabled ? '' : 'style="display:none;"'; ?>>

                        <!-- Format Decimals -->
                        <div class="esfw-cost-setting-row">

                            <label for="esfw-stock-format-decimals">
                                <?php esc_html_e(
                                    'Format Decimals',
                                    'elevatestore-for-woocommerce'
                                ); ?>
                                <span
                                    class="tooltip"
                                    data-tooltip="<?php echo esc_attr__(
                                                        'Calculate cost using the Cost Decimals option.',
                                                        'elevatestore-for-woocommerce'
                                                    ); ?>"
                                    data-tooltip-pos="right"
                                    data-tooltip-length="medium">
                                    <span class="dashicons dashicons-editor-help help-icon"></span>
                                </span>
                            </label>

                            <label class="esfw-switch">
                                <input
                                    type="checkbox"
                                    id="esfw-stock-format-decimals"
                                    name="esfw_stock_format_decimals"
                                    value="yes"
                                    <?php checked(
                                        get_option('esfw_stock_format_decimals', 'yes'),
                                        'yes'
                                    ); ?>>
                                <span class="esfw-slider"></span>
                            </label>

                        </div>

                        <!-- Cost Calculation Expression -->
                        <div class="esfw-cost-setting-row esfw-cost-setting-row--stack">

                            <label for="esfw-stock-cost-expression">
                                <?php esc_html_e(
                                    'Cost Calculation Expression',
                                    'elevatestore-for-woocommerce'
                                ); ?>
                                <span
                                    class="tooltip"
                                    data-tooltip="<?php echo esc_attr__(
                                                        'How the new cost is worked out when stock is added. Click a placeholder to insert it.',
                                                        'elevatestore-for-woocommerce'
                                                    ); ?>"
                                    data-tooltip-pos="right"
                                    data-tooltip-length="medium">
                                    <span class="dashicons dashicons-editor-help help-icon"></span>
                                </span>
                            </label>

                            <input
                                type="text"
                                id="esfw-stock-cost-expression"
                                name="esfw_stock_cost_expression"
                                value="<?php echo esc_attr(
                                            get_option(
                                                'esfw_stock_cost_expression',
                                                '(%stock_prev% * %cost_prev% + %stock% * %cost%) / %stock_new%'
                                            )
                                        ); ?>">

                            <div class="esfw-stock-placeholders" style="display:none;">
                                <span class="esfw-stock-placeholders-label">
                                    <?php esc_html_e(
                                        'Available placeholders:',
                                        'elevatestore-for-woocommerce'
                                    ); ?>
                                </span>
                                <button type="button" class="esfw-stock-placeholder" data-parameter="%stock_prev%">%stock_prev%</button>
                                <button type="button" class="esfw-stock-placeholder" data-parameter="%cost_prev%">%cost_prev%</button>
                                <button type="button" class="esfw-stock-placeholder" data-parameter="%stock%">%stock%</button>
                                <button type="button" class="esfw-stock-placeholder" data-parameter="%cost%">%cost%</button>
                                <button type="button" class="esfw-stock-placeholder" data-parameter="%stock_new%">%stock_new%</button>
                            </div>

                        </div>

                        <!-- Empty Cost Field -->
                        <div class="esfw-cost-setting-row">

                            <label for="esfw-stock-empty-cost">
                                <?php esc_html_e(
                                    'Empty Cost Field',
                                    'elevatestore-for-woocommerce'
                                ); ?>
                                <span
                                    class="tooltip"
                                    data-tooltip="<?php echo esc_attr__(
                                                        'Choose how an empty product cost is handled during calculation.',
                                                        'elevatestore-for-woocommerce'
                                                    ); ?>"
                                    data-tooltip-pos="right"
                                    data-tooltip-length="medium">
                                    <span class="dashicons dashicons-editor-help help-icon"></span>
                                </span>
                            </label>

                            <select
                                id="esfw-stock-empty-cost"
                                name="esfw_stock_empty_cost">

                                <option
                                    value="prevent"
                                    <?php selected(
                                        get_option('esfw_stock_empty_cost', 'prevent'),
                                        'prevent'
                                    ); ?>>
                                    <?php esc_html_e(
                                        'Prevent calculation',
                                        'elevatestore-for-woocommerce'
                                    ); ?>
                                </option>

                                <option
                                    value="zero"
                                    <?php selected(
                                        get_option('esfw_stock_empty_cost', 'prevent'),
                                        'zero'
                                    ); ?>>
                                    <?php esc_html_e(
                                        'Treat empty cost as zero',
                                        'elevatestore-for-woocommerce'
                                    ); ?>
                                </option>

                            </select>

                        </div>


                        <!-- History Date formate -->
                        <div class="esfw-cost-setting-row">

                            <label for="esfw-stock-history-date-format">
                                <?php esc_html_e(
                                    'History Date Format',
                                    'elevatestore-for-woocommerce'
                                ); ?>
                            </label>

                            <select
                                id="esfw-stock-history-date-format"
                                name="esfw_stock_history_date">

                                <option value="d-m-Y"
                                    <?php selected(
                                        get_option('esfw_stock_history_date', 'd-m-Y'),
                                        'd-m-Y'
                                    ); ?>>
                                    DD-MM-YYYY
                                </option>

                                <option value="m-d-Y"
                                    <?php selected(
                                        get_option('esfw_stock_history_date', 'd-m-Y'),
                                        'm-d-Y'
                                    ); ?>>
                                    MM-DD-YYYY
                                </option>

                                <option value="Y-m-d"
                                    <?php selected(
                                        get_option('esfw_stock_history_date', 'd-m-Y'),
                                        'Y-m-d'
                                    ); ?>>
                                    YYYY-MM-DD
                                </option>

                            </select>

                        </div>

                        <!-- History Date Order -->
                        <div class="esfw-cost-setting-row">

                            <label for="esfw-stock-history-order">
                                <?php esc_html_e(
                                    'History Date Order',
                                    'elevatestore-for-woocommerce'
                                ); ?>
                            </label>

                            <select
                                id="esfw-stock-history-order"
                                name="esfw_stock_history_order">

                                <option
                                    value="desc"
                                    <?php selected(
                                        get_option('esfw_stock_history_order', 'desc'),
                                        'desc'
                                    ); ?>>
                                    <?php esc_html_e(
                                        'Descending (Newest First)',
                                        'elevatestore-for-woocommerce'
                                    ); ?>
                                </option>

                                <option
                                    value="asc"
                                    <?php selected(
                                        get_option('esfw_stock_history_order', 'desc'),
                                        'asc'
                                    ); ?>>
                                    <?php esc_html_e(
                                        'Ascending (Oldest First)',
                                        'elevatestore-for-woocommerce'
                                    ); ?>
                                </option>

                            </select>

                        </div>


                    </div>

                </div>



            </div>

        </div>


        <!-- Order Settings Tab -->
        <div
            class="esfw-settings-box esfw-tab-content"
            id="cost-order-settings">

            <h3 class="heading-three">
                <?php
                esc_html_e(
                    'Order Settings',
                    'elevatestore-for-woocommerce'
                );
                ?>
            </h3>

            <p>
                <?php
                esc_html_e(
                    'Manage cost and profit information displayed in orders.',
                    'elevatestore-for-woocommerce'
                );
                ?>
            </p>

            <div class="esfw-cost-section">

                <!-- Order Details -->
                <div class="esfw-settings-box">
                    <div class="esfw-cost-card-head">
                        <h4 class="heading-three">
                            <?php esc_html_e('Order Details', 'elevatestore-for-woocommerce'); ?>
                        </h4>

                        <label class="esfw-switch">
                            <input
                                type="checkbox"
                                class="esfw-cost-group-toggle"
                                name="esfw_order_details_section"
                                value="yes"
                                <?php checked($esfw_order_details_section, 'yes'); ?>>
                            <span class="esfw-slider"></span>
                        </label>
                    </div>


                    <div class="esfw-cost-setting-row">
                        <label for="esfw-show-order-item-cost">
                            <?php esc_html_e('Show Cost per Order Item', 'elevatestore-for-woocommerce'); ?>
                        </label>

                        <label class="esfw-switch">
                            <input
                                type="checkbox"
                                id="esfw-show-order-item-cost"
                                name="esfw_show_order_item_cost"
                                value="yes"
                                <?php checked(get_option('esfw_show_order_item_cost', 'no'), 'yes'); ?>>
                            <span class="esfw-slider"></span>
                        </label>
                    </div>

                    <div class="esfw-cost-setting-row">
                        <label for="esfw-show-order-total-cost">
                            <?php esc_html_e('Show Total Cost of Goods', 'elevatestore-for-woocommerce'); ?>
                        </label>

                        <label class="esfw-switch">
                            <input
                                type="checkbox"
                                id="esfw-show-order-total-cost"
                                name="esfw_show_order_total_cost"
                                value="yes"
                                <?php checked(get_option('esfw_show_order_total_cost', 'no'), 'yes'); ?>>
                            <span class="esfw-slider"></span>
                        </label>
                    </div>

                    <div class="esfw-cost-setting-row">
                        <label for="esfw-show-order-gross-profit">
                            <?php esc_html_e('Show Gross Profit', 'elevatestore-for-woocommerce'); ?>
                        </label>

                        <label class="esfw-switch">
                            <input
                                type="checkbox"
                                id="esfw-show-order-gross-profit"
                                name="esfw_show_order_gross_profit"
                                value="yes"
                                <?php checked(get_option('esfw_show_order_gross_profit', 'no'), 'yes'); ?>>
                            <span class="esfw-slider"></span>
                        </label>
                    </div>

                </div>

                <!-- Order List Columns -->
                <div class="esfw-settings-box">
                    <div class="esfw-cost-card-head">
                        <h4 class="heading-three">
                            <?php esc_html_e('Order List Columns', 'elevatestore-for-woocommerce'); ?>
                        </h4>

                        <label class="esfw-switch">
                            <input
                                type="checkbox"
                                class="esfw-cost-group-toggle"
                                name="esfw_order_columns_section"
                                value="yes"
                                <?php checked($esfw_order_columns_section, 'yes'); ?>>
                            <span class="esfw-slider"></span>
                        </label>
                    </div>

                    <div class="esfw-cost-setting-row">
                        <label for="esfw-show-order-cost-column">
                            <?php esc_html_e('Show Cost Total', 'elevatestore-for-woocommerce'); ?>
                        </label>

                        <label class="esfw-switch">
                            <input
                                type="checkbox"
                                id="esfw-show-order-cost-column"
                                name="esfw_show_order_cost_column"
                                value="yes"
                                <?php checked(get_option('esfw_show_order_cost_column', 'no'), 'yes'); ?>>
                            <span class="esfw-slider"></span>
                        </label>
                    </div>

                    <div class="esfw-cost-setting-row">
                        <label for="esfw-show-order-profit-column">
                            <?php esc_html_e('Show Gross Profit', 'elevatestore-for-woocommerce'); ?>
                        </label>

                        <label class="esfw-switch">
                            <input
                                type="checkbox"
                                id="esfw-show-order-profit-column"
                                name="esfw_show_order_profit_column"
                                value="yes"
                                <?php checked(get_option('esfw_show_order_profit_column', 'no'), 'yes'); ?>>
                            <span class="esfw-slider"></span>
                        </label>
                    </div>

                </div>

            </div>

        </div>




        <!-- Analytics Settings Tab -->
        <div
            class="esfw-settings-box esfw-tab-content"
            id="cost-analytics-settings">

            <h3 class="heading-three">
                <?php
                esc_html_e(
                    'Analytics Settings',
                    'elevatestore-for-woocommerce'
                );
                ?>
            </h3>

            <p>
                <?php
                esc_html_e(
                    'Configure reports and profitability analytics for your store.',
                    'elevatestore-for-woocommerce'
                );
                ?>
            </p>

            <div class="esfw-cost-section">

                <!-- Profitability Reports -->
                <div class="esfw-settings-box">

                    <div class="esfw-cost-card-head">
                        <h4 class="heading-three">
                            <?php esc_html_e('Profitability Reports', 'elevatestore-for-woocommerce'); ?>
                        </h4>

                        <label class="esfw-switch">
                            <input
                                type="checkbox"
                                class="esfw-cost-group-toggle"
                                name="esfw_analytics_reports_section"
                                value="yes"
                                <?php checked($esfw_analytics_reports_section, 'yes'); ?>>
                            <span class="esfw-slider"></span>
                        </label>
                    </div>

                    <div class="esfw-cost-setting-row">
                        <label for="esfw-analytics-product-wise">
                            <?php esc_html_e('Product-wise Report', 'elevatestore-for-woocommerce'); ?>

                            <span
                                class="tooltip"
                                data-tooltip="<?php echo esc_attr__('Adds Cost, Profit and Margin columns to WooCommerce Analytics, Products.', 'elevatestore-for-woocommerce'); ?>"
                                data-tooltip-pos="right"
                                data-tooltip-length="medium">
                                <span class="dashicons dashicons-editor-help help-icon"></span>
                            </span>
                        </label>

                        <label class="esfw-switch">
                            <input
                                type="checkbox"
                                id="esfw-analytics-product-wise"
                                name="esfw_analytics_product_wise"
                                value="yes"
                                <?php checked(get_option('esfw_analytics_product_wise', 'no'), 'yes'); ?>>
                            <span class="esfw-slider"></span>
                        </label>
                    </div>

                    <div class="esfw-cost-setting-row">
                        <label for="esfw-analytics-category-wise">
                            <?php esc_html_e('Category-wise Report', 'elevatestore-for-woocommerce'); ?>

                            <span
                                class="tooltip"
                                data-tooltip="<?php echo esc_attr__('Adds Cost, Profit and Margin columns to WooCommerce Analytics, Categories.', 'elevatestore-for-woocommerce'); ?>"
                                data-tooltip-pos="right"
                                data-tooltip-length="medium">
                                <span class="dashicons dashicons-editor-help help-icon"></span>
                            </span>
                        </label>

                        <label class="esfw-switch">
                            <input
                                type="checkbox"
                                id="esfw-analytics-category-wise"
                                name="esfw_analytics_category_wise"
                                value="yes"
                                <?php checked(get_option('esfw_analytics_category_wise', 'no'), 'yes'); ?>>
                            <span class="esfw-slider"></span>
                        </label>
                    </div>

                    <div class="esfw-cost-setting-row">
                        <label for="esfw-analytics-date-wise">
                            <?php esc_html_e('Date-wise Report', 'elevatestore-for-woocommerce'); ?>

                            <span
                                class="tooltip"
                                data-tooltip="<?php echo esc_attr__('Adds Cost, Profit and Margin to each day, week or month row in WooCommerce Analytics, Revenue.', 'elevatestore-for-woocommerce'); ?>"
                                data-tooltip-pos="right"
                                data-tooltip-length="medium">
                                <span class="dashicons dashicons-editor-help help-icon"></span>
                            </span>
                        </label>

                        <label class="esfw-switch">
                            <input
                                type="checkbox"
                                id="esfw-analytics-date-wise"
                                name="esfw_analytics_date_wise"
                                value="yes"
                                <?php checked(get_option('esfw_analytics_date_wise', 'no'), 'yes'); ?>>
                            <span class="esfw-slider"></span>
                        </label>
                    </div>

                </div>

                <!-- Analytics Dashboard -->
                <div class="esfw-settings-box">
                    <div class="esfw-cost-card-head">
                        <h4 class="heading-three">
                            <?php esc_html_e('Analytics Dashboard', 'elevatestore-for-woocommerce'); ?>
                        </h4>

                        <label class="esfw-switch">
                            <input
                                type="checkbox"
                                class="esfw-cost-group-toggle"
                                name="esfw_analytics_dashboard_section"
                                value="yes"
                                <?php checked($esfw_analytics_dashboard_section, 'yes'); ?>>
                            <span class="esfw-slider"></span>
                        </label>
                    </div>

                    <div class="esfw-cost-setting-row">
                        <label for="esfw-analytics-summary-cards">
                            <?php esc_html_e('Show Cost & Profit Cards and Graph', 'elevatestore-for-woocommerce'); ?>

                            <span
                                class="tooltip"
                                data-tooltip="<?php echo esc_attr__('Shows Cost and Profit cards and their graph at the top of the Revenue, Orders, Products and Categories reports.', 'elevatestore-for-woocommerce'); ?>"
                                data-tooltip-pos="right"
                                data-tooltip-length="medium">
                                <span class="dashicons dashicons-editor-help help-icon"></span>
                            </span>
                        </label>
                        <label class="esfw-switch">
                            <input
                                type="checkbox"
                                id="esfw-analytics-summary-cards"
                                name="esfw_analytics_summary_cards"
                                value="yes"
                                <?php checked(get_option('esfw_analytics_summary_cards', 'no'), 'yes'); ?>>
                            <span class="esfw-slider"></span>
                        </label>
                    </div>

                    <div class="esfw-cost-setting-row">
                        <label for="esfw-analytics-profitability-table">
                            <?php esc_html_e('Show Profitability Table', 'elevatestore-for-woocommerce'); ?>

                            <span
                                class="tooltip"
                                data-tooltip="<?php echo esc_attr__('Adds Cost and Profit columns to the order list in WooCommerce Analytics, Orders.', 'elevatestore-for-woocommerce'); ?>"
                                data-tooltip-pos="right"
                                data-tooltip-length="medium">
                                <span class="dashicons dashicons-editor-help help-icon"></span>
                            </span>
                        </label>

                        <label class="esfw-switch">
                            <input
                                type="checkbox"
                                id="esfw-analytics-profitability-table"
                                name="esfw_analytics_profitability_table"
                                value="yes"
                                <?php checked(get_option('esfw_analytics_profitability_table', 'no'), 'yes'); ?>>
                            <span class="esfw-slider"></span>
                        </label>
                    </div>

                </div>

            </div>

        </div>



        <!-- Save settings. -->
        <div class="esfw-actions">

            <?php
            wp_nonce_field(
                'esfw_save_settings',
                'esfw_setting_nonce'
            );
            ?>

            <input
                type="submit"
                name="esfw_save"
                class="button button-primary"
                value="<?php echo esc_attr__(
                            'Save Changes',
                            'elevatestore-for-woocommerce'
                        ); ?>">

        </div>


    </div>
</form>