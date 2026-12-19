<?php

if (!defined('ABSPATH')) {
    exit;
}

/*
 * Bulk Product Editor card (design step).
 *
 * Tabs: Manage Products, History, Settings (4 sub-tabs).
 * The Manage Products table and History list show SAMPLE DATA so the layout
 * can be reviewed. Step 4 replaces the sample rows with live AJAX data.
 */

/**
 * Small "?" icon with a hover tip. Uses the plugin's existing tooltip style (admin.css).
 */
if (!function_exists('esfw_bpe_tip')) {
    function esfw_bpe_tip($text)
    {
        echo '<span class="tooltip" data-tooltip="', esc_attr($text), '" data-tooltip-pos="right" data-tooltip-length="medium">';
        echo '<span class="dashicons dashicons-editor-help help-icon"></span>';
        echo '</span>';
    }
}

$esfw_bpe_enabled     = get_option(ESFW_Bulk_Product_Editor::OPTION_ENABLED, 'no');
$esfw_bpe_general     = ESFW_Bulk_Product_Editor::get_settings('general');
$esfw_bpe_fields      = ESFW_Bulk_Product_Editor::get_settings('fields');
$esfw_bpe_user_cols   = ESFW_Bulk_Product_Editor::get_user_columns();
$esfw_bpe_stock       = ESFW_Bulk_Product_Editor::get_settings('stock');
$esfw_bpe_permissions = ESFW_Bulk_Product_Editor::get_settings('permissions');
$esfw_bpe_registry    = ESFW_Bulk_Product_Editor::get_field_registry();
$esfw_bpe_groups      = ESFW_Bulk_Product_Editor::get_field_groups();
$esfw_bpe_cost_on     = ESFW_Bulk_Product_Editor::is_cost_module_enabled();

/*
 * Columns shown in the table: registry order, minus cost price when the
 * Product Cost Price module is off.
 */
$esfw_bpe_columns = [];

foreach ($esfw_bpe_registry as $esfw_bpe_key => $esfw_bpe_field) {
    if ($esfw_bpe_field['requires_cost_module'] && !$esfw_bpe_cost_on) {
        continue;
    }

    $esfw_bpe_columns[$esfw_bpe_key] = $esfw_bpe_field;
}

/*
 * Option lists used by the select cells.
 */
$esfw_bpe_options = ESFW_BPE_Products::get_select_options();

/*
 * Store-wide counts for the summary cards and the stock chips.
 * The table itself is loaded by AJAX (class-bulk-product-editor-products.php).
 */
$esfw_bpe_counts = ['all' => 0, 'instock' => 0, 'low' => 0, 'out' => 0];

if ('yes' === $esfw_bpe_enabled) {
    $esfw_bpe_counts = ESFW_BPE_Products::get_counts();
}

$esfw_bpe_visible_count  = count($esfw_bpe_columns);
$esfw_bpe_colspan        = $esfw_bpe_visible_count + 2; // check box + stock badge

// Columns the table can be sorted by: column key => sort name used by the server.
$esfw_bpe_sortable = [
    'name'           => 'name',
    'sku'            => 'sku',
    'regular_price'  => 'price',
    'stock_quantity' => 'stock_quantity',
];
$esfw_bpe_inventory_url  = admin_url('admin.php?page=wc-settings&tab=products&section=inventory');
$esfw_bpe_wc_threshold   = (int) get_option('woocommerce_notify_low_stock_amount', 2);

/*
 * History sample (design only).
 */
$esfw_bpe_history = [
    ['Smart Watch – Black', '8901234500011', __('Stock quantity', 'elevatestore-for-woocommerce'), '68', '78', __('Bulk edit', 'elevatestore-for-woocommerce'), 'Aamena', '24 Nov 2026, 10:30 AM', 'BATCH-0012'],
    ['Wireless Earbuds', '8901234500200', __('Regular price', 'elevatestore-for-woocommerce'), '49.00', '54.00', __('Bulk edit', 'elevatestore-for-woocommerce'), 'Aamena', '24 Nov 2026, 10:30 AM', 'BATCH-0012'],
    ['Cotton T-Shirt', '8901234500310', __('Stock quantity', 'elevatestore-for-woocommerce'), '7', '6', __('Order placed', 'elevatestore-for-woocommerce'), __('System', 'elevatestore-for-woocommerce'), '24 Nov 2026, 09:12 AM', ''],
    ['Yoga Mat', '—', __('Stock quantity', 'elevatestore-for-woocommerce'), '1', '0', __('Order placed', 'elevatestore-for-woocommerce'), __('System', 'elevatestore-for-woocommerce'), '23 Nov 2026, 06:48 PM', ''],
    ['Leather Wallet', '—', __('SKU', 'elevatestore-for-woocommerce'), 'LW-300', 'WE-200', __('Manual edit', 'elevatestore-for-woocommerce'), 'Aamena', '23 Nov 2026, 04:05 PM', ''],
    ['Smart Watch – Silver', '8901234500012', __('Stock quantity', 'elevatestore-for-woocommerce'), '3', '4', __('Order cancelled', 'elevatestore-for-woocommerce'), __('System', 'elevatestore-for-woocommerce'), '22 Nov 2026, 11:20 AM', ''],
    ['Steel Water Bottle', '—', __('Stock quantity', 'elevatestore-for-woocommerce'), '12', '10', __('Other', 'elevatestore-for-woocommerce'), __('System', 'elevatestore-for-woocommerce'), '21 Nov 2026, 02:41 PM', ''],
];
?>

<!-- Feature Header -->
<div class="esfw-feature-header">
    <div class="esfw-feature-head">
        <div class="heading-two">
            <?php esc_html_e('Bulk Product Editor', 'elevatestore-for-woocommerce'); ?>
        </div>
        <p>
            <?php esc_html_e('Edit products, prices and stock in one table.', 'elevatestore-for-woocommerce'); ?>
        </p>
    </div>
    <div class="esfw-feature-right-toggle">
        <span class="esfw-bpe-state <?php echo ESFW_Bulk_Product_Editor::is_enabled() ? 'is-on' : 'is-off'; ?>" id="esfw-bpe-state">
            <?php echo ESFW_Bulk_Product_Editor::is_enabled() ? esc_html__('Enabled', 'elevatestore-for-woocommerce') : esc_html__('Disabled', 'elevatestore-for-woocommerce'); ?>
        </span>
        <label class="esfw-switch">
            <input
                type="checkbox"
                name="esfw_bulk_product_editor"
                class="esfw-bpe-toggle"
                data-module="bulk_product_editor"
                value="yes"
                <?php checked($esfw_bpe_enabled, 'yes'); ?>>
            <span class="esfw-slider"></span>
        </label>
    </div>
</div>

<div class="esfw-module-body esfw-bpe"
    style="--esfw-bpe-instock:<?php echo esc_attr($esfw_bpe_stock['color_instock']); ?>;--esfw-bpe-low:<?php echo esc_attr($esfw_bpe_stock['color_low']); ?>;--esfw-bpe-out:<?php echo esc_attr($esfw_bpe_stock['color_out']); ?>;"
    data-warn-unsaved="<?php echo esc_attr($esfw_bpe_general['warn_unsaved']); ?>"
    data-confirm-bulk="<?php echo esc_attr($esfw_bpe_general['confirm_bulk']); ?>"
    data-batch-size="<?php echo esc_attr($esfw_bpe_permissions['batch_size']); ?>">

    <!-- Tabs Navigation -->
    <div class="esfw-tabs">
        <button type="button" class="esfw-tab active" data-tab="bpe-manage">
            <?php esc_html_e('Manage Products', 'elevatestore-for-woocommerce'); ?>
        </button>
        <button type="button" class="esfw-tab" data-tab="bpe-history">
            <?php esc_html_e('History', 'elevatestore-for-woocommerce'); ?>
        </button>
        <button type="button" class="esfw-tab" data-tab="bpe-settings">
            <?php esc_html_e('Settings', 'elevatestore-for-woocommerce'); ?>
        </button>
    </div>

    <!-- ===================== Tab 1: Manage Products ===================== -->
    <div class="esfw-tab-content active" id="bpe-manage">
        <div class="esfw-bpe-pane">

            <!-- Summary cards -->
            <div class="esfw-bpe-summary">
                <div class="esfw-bpe-stat">
                    <span class="esfw-bpe-stat-label"><?php esc_html_e('Total products', 'elevatestore-for-woocommerce'); ?></span>
                    <strong class="esfw-bpe-stat-value" data-count="all"><?php echo esc_html($esfw_bpe_counts['all']); ?></strong>
                </div>
                <div class="esfw-bpe-stat is-low">
                    <span class="esfw-bpe-stat-label"><?php esc_html_e('Low stock', 'elevatestore-for-woocommerce'); ?></span>
                    <strong class="esfw-bpe-stat-value" data-count="low"><?php echo esc_html($esfw_bpe_counts['low']); ?></strong>
                </div>
                <div class="esfw-bpe-stat is-out">
                    <span class="esfw-bpe-stat-label"><?php esc_html_e('Out of stock', 'elevatestore-for-woocommerce'); ?></span>
                    <strong class="esfw-bpe-stat-value" data-count="out"><?php echo esc_html($esfw_bpe_counts['out']); ?></strong>
                </div>
            </div>

            <!-- Toolbar -->
            <div class="esfw-bpe-toolbar">
                <input type="search" class="esfw-bpe-search" id="esfw-bpe-search"
                    placeholder="<?php echo esc_attr__('Search name, SKU or Product Code', 'elevatestore-for-woocommerce'); ?>">

                <select class="esfw-bpe-filter" data-filter="category" aria-label="<?php esc_attr_e('Category', 'elevatestore-for-woocommerce'); ?>">
                    <option value=""><?php esc_html_e('All categories', 'elevatestore-for-woocommerce'); ?></option>
                    <?php
                    $esfw_bpe_terms = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false, 'number' => 50]);
                    if (!is_wp_error($esfw_bpe_terms)) {
                        foreach ($esfw_bpe_terms as $esfw_bpe_term) {
                            echo '<option value="' . esc_attr($esfw_bpe_term->term_id) . '">' . esc_html($esfw_bpe_term->name) . '</option>';
                        }
                    }
                    ?>
                </select>

                <select class="esfw-bpe-filter" data-filter="type" aria-label="<?php esc_attr_e('Product type', 'elevatestore-for-woocommerce'); ?>">
                    <option value=""><?php esc_html_e('All types', 'elevatestore-for-woocommerce'); ?></option>
                    <option value="simple"><?php esc_html_e('Simple', 'elevatestore-for-woocommerce'); ?></option>
                    <option value="variable"><?php esc_html_e('Variable', 'elevatestore-for-woocommerce'); ?></option>
                </select>

                <select class="esfw-bpe-filter" data-filter="status" aria-label="<?php esc_attr_e('Product status', 'elevatestore-for-woocommerce'); ?>">
                    <option value=""><?php esc_html_e('All statuses', 'elevatestore-for-woocommerce'); ?></option>
                    <?php foreach ($esfw_bpe_options['status'] as $esfw_bpe_value => $esfw_bpe_label) : ?>
                        <option value="<?php echo esc_attr($esfw_bpe_value); ?>"><?php echo esc_html($esfw_bpe_label); ?></option>
                    <?php endforeach; ?>
                </select>

                <span class="esfw-bpe-toolbar-spacer"></span>

                <button type="button" class="button" id="esfw-bpe-columns-btn" aria-haspopup="true" aria-expanded="false">
                    <span class="dashicons dashicons-columns"></span>
                    <?php esc_html_e('Columns', 'elevatestore-for-woocommerce'); ?>
                </button>

                <?php if ('yes' === $esfw_bpe_general['bulk_editing']) : ?>
                    <button type="button" class="button" id="esfw-bpe-bulk-btn" aria-expanded="false">
                        <span class="dashicons dashicons-edit-large"></span>
                        <?php esc_html_e('Bulk Edit', 'elevatestore-for-woocommerce'); ?>
                    </button>
                <?php endif; ?>

                <span class="esfw-bpe-unsaved" id="esfw-bpe-unsaved" hidden>
                    <span id="esfw-bpe-unsaved-count">0</span>
                    <?php esc_html_e('unsaved', 'elevatestore-for-woocommerce'); ?>
                </span>

                <button type="button" class="button" id="esfw-bpe-refresh">
                    <span class="dashicons dashicons-update"></span>
                    <?php esc_html_e('Refresh', 'elevatestore-for-woocommerce'); ?>
                </button>

                <button type="button" class="button button-primary" id="esfw-bpe-save-all" disabled>
                    <?php esc_html_e('Save all changes', 'elevatestore-for-woocommerce'); ?>
                </button>
            </div>

            <!-- Columns panel: opens full width under the toolbar, like Bulk Edit -->
            <div class="esfw-bpe-columns" id="esfw-bpe-columns-pop" hidden>
                <div class="esfw-bpe-columns-head">
                    <div>
                        <strong><?php esc_html_e('Show or hide columns', 'elevatestore-for-woocommerce'); ?></strong>
                        <span class="esfw-bpe-hint"><?php esc_html_e('Your choice is saved for your user only.', 'elevatestore-for-woocommerce'); ?></span>
                    </div>
                    <div class="esfw-bpe-columns-actions">
                        <button type="button" class="esfw-bpe-link" id="esfw-bpe-columns-reset">
                            <?php esc_html_e('Reset to default', 'elevatestore-for-woocommerce'); ?>
                        </button>
                        <button type="button" class="button" id="esfw-bpe-columns-close">
                            <?php esc_html_e('Close', 'elevatestore-for-woocommerce'); ?>
                        </button>
                    </div>
                </div>

                <div class="esfw-bpe-columns-grid">
                    <?php foreach ($esfw_bpe_groups as $esfw_bpe_group_key => $esfw_bpe_group_label) : ?>
                        <?php
                        $esfw_bpe_group_fields = array_filter($esfw_bpe_columns, function ($field) use ($esfw_bpe_group_key) {
                            return $field['group'] === $esfw_bpe_group_key;
                        });

                        if (!$esfw_bpe_group_fields) {
                            continue;
                        }
                        ?>
                        <div class="esfw-bpe-columns-group">
                            <div class="esfw-bpe-columns-title"><?php echo esc_html($esfw_bpe_group_label); ?></div>
                            <div class="esfw-bpe-columns-items">
                                <?php foreach ($esfw_bpe_group_fields as $esfw_bpe_key => $esfw_bpe_field) : ?>
                                    <label class="esfw-bpe-col-chip">
                                        <input type="checkbox" data-col-toggle="<?php echo esc_attr($esfw_bpe_key); ?>"
                                            data-default="<?php echo esc_attr($esfw_bpe_fields['show'][$esfw_bpe_key]); ?>"
                                            <?php checked('yes', $esfw_bpe_user_cols[$esfw_bpe_key]); ?>>
                                        <span><?php echo esc_html($esfw_bpe_field['label']); ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Bulk edit panel -->
            <div class="esfw-bpe-bulk" id="esfw-bpe-bulk-panel" hidden data-bulk="<?php echo esc_attr(wp_json_encode(ESFW_BPE_Bulk::get_config())); ?>">
                <div class="esfw-bpe-bulk-head">
                    <strong><?php esc_html_e('Bulk Edit', 'elevatestore-for-woocommerce'); ?></strong>
                    <span class="esfw-bpe-hint"><?php esc_html_e('Choose an action, check the preview, then apply. Every bulk edit can be undone from History.', 'elevatestore-for-woocommerce'); ?></span>
                </div>

                <div class="esfw-bpe-bulk-grid">
                    <div class="esfw-bpe-bulk-field">
                        <label for="esfw-bpe-bulk-action"><?php esc_html_e('Action', 'elevatestore-for-woocommerce'); ?></label>
                        <select id="esfw-bpe-bulk-action">
                            <option value="set"><?php esc_html_e('Set to a value', 'elevatestore-for-woocommerce'); ?></option>
                            <option value="change"><?php esc_html_e('Increase or decrease', 'elevatestore-for-woocommerce'); ?></option>
                            <option value="percent"><?php esc_html_e('Percent change', 'elevatestore-for-woocommerce'); ?></option>
                            <option value="replace"><?php esc_html_e('Find and replace', 'elevatestore-for-woocommerce'); ?></option>
                            <option value="affix"><?php esc_html_e('Add prefix or suffix', 'elevatestore-for-woocommerce'); ?></option>
                            <option value="copy"><?php esc_html_e('Copy one field to another', 'elevatestore-for-woocommerce'); ?></option>
                            <option value="code"><?php esc_html_e('Product Code: clear', 'elevatestore-for-woocommerce'); ?></option>
                        </select>
                    </div>

                    <div class="esfw-bpe-bulk-field" data-for="set change percent replace affix">
                        <label for="esfw-bpe-bulk-field"><?php esc_html_e('Field', 'elevatestore-for-woocommerce'); ?></label>
                        <select id="esfw-bpe-bulk-field"></select>
                    </div>

                    <div class="esfw-bpe-bulk-field" data-for="copy">
                        <label for="esfw-bpe-bulk-from"><?php esc_html_e('Copy from', 'elevatestore-for-woocommerce'); ?></label>
                        <select id="esfw-bpe-bulk-from">
                            <option value="regular_price"><?php esc_html_e('Regular price', 'elevatestore-for-woocommerce'); ?></option>
                            <option value="sale_price"><?php esc_html_e('Sale price', 'elevatestore-for-woocommerce'); ?></option>
                            <option value="sku"><?php esc_html_e('SKU', 'elevatestore-for-woocommerce'); ?></option>
                        </select>
                    </div>

                    <div class="esfw-bpe-bulk-field" data-for="copy">
                        <label for="esfw-bpe-bulk-to"><?php esc_html_e('Copy to', 'elevatestore-for-woocommerce'); ?></label>
                        <select id="esfw-bpe-bulk-to">
                            <option value="sale_price"><?php esc_html_e('Sale price', 'elevatestore-for-woocommerce'); ?></option>
                            <option value="regular_price"><?php esc_html_e('Regular price', 'elevatestore-for-woocommerce'); ?></option>
                            <option value="product_code"><?php esc_html_e('Product Code', 'elevatestore-for-woocommerce'); ?></option>
                        </select>
                    </div>

                    <div class="esfw-bpe-bulk-field" data-for="code">
                        <label for="esfw-bpe-bulk-code"><?php esc_html_e('Product Code', 'elevatestore-for-woocommerce'); ?></label>
                        <select id="esfw-bpe-bulk-code">
                            <option value="clear"><?php esc_html_e('Clear', 'elevatestore-for-woocommerce'); ?></option>
                        </select>
                    </div>

                    <div class="esfw-bpe-bulk-field" data-for="set change percent">
                        <label for="esfw-bpe-bulk-value" data-label-set="<?php esc_attr_e('Value', 'elevatestore-for-woocommerce'); ?>" data-label-change="<?php esc_attr_e('Amount (use − to decrease)', 'elevatestore-for-woocommerce'); ?>" data-label-percent="<?php esc_attr_e('Percent (use − to decrease)', 'elevatestore-for-woocommerce'); ?>">
                            <?php esc_html_e('Value', 'elevatestore-for-woocommerce'); ?>
                        </label>
                        <input type="text" id="esfw-bpe-bulk-value" value="10">
                        <select id="esfw-bpe-bulk-value-list" hidden></select>
                    </div>

                    <div class="esfw-bpe-bulk-field" data-for="replace" hidden>
                        <label for="esfw-bpe-bulk-find"><?php esc_html_e('Find', 'elevatestore-for-woocommerce'); ?></label>
                        <input type="text" id="esfw-bpe-bulk-find">
                    </div>
                    <div class="esfw-bpe-bulk-field" data-for="replace" hidden>
                        <label for="esfw-bpe-bulk-with"><?php esc_html_e('Replace with', 'elevatestore-for-woocommerce'); ?></label>
                        <input type="text" id="esfw-bpe-bulk-with">
                    </div>

                    <div class="esfw-bpe-bulk-field" data-for="affix" hidden>
                        <label for="esfw-bpe-bulk-prefix"><?php esc_html_e('Prefix', 'elevatestore-for-woocommerce'); ?></label>
                        <input type="text" id="esfw-bpe-bulk-prefix">
                    </div>
                    <div class="esfw-bpe-bulk-field" data-for="affix" hidden>
                        <label for="esfw-bpe-bulk-suffix"><?php esc_html_e('Suffix', 'elevatestore-for-woocommerce'); ?></label>
                        <input type="text" id="esfw-bpe-bulk-suffix">
                    </div>
                </div>

                <div class="esfw-bpe-bulk-scope">
                    <label><input type="radio" name="esfw_bpe_scope_ui" value="selected" checked>
                        <?php esc_html_e('Selected rows', 'elevatestore-for-woocommerce'); ?>
                        (<span id="esfw-bpe-selected-count">0</span>)</label>
                    <label><input type="radio" name="esfw_bpe_scope_ui" value="filter">
                        <?php esc_html_e('All results of the current filter', 'elevatestore-for-woocommerce'); ?>
                        (<span id="esfw-bpe-filter-count"><?php echo esc_html($esfw_bpe_counts['all']); ?></span>)</label>
                </div>

                <div class="esfw-bpe-bulk-actions">
                    <button type="button" class="button" id="esfw-bpe-bulk-preview">
                        <?php esc_html_e('Preview changes', 'elevatestore-for-woocommerce'); ?>
                    </button>
                    <button type="button" class="button" id="esfw-bpe-bulk-cancel">
                        <?php esc_html_e('Cancel', 'elevatestore-for-woocommerce'); ?>
                    </button>
                </div>

                <div class="esfw-bpe-bulk-result" id="esfw-bpe-bulk-result" hidden>
                    <p class="esfw-bpe-hint" id="esfw-bpe-bulk-summary"></p>
                    <table class="esfw-bpe-mini-table">
                        <thead>
                            <tr>
                                <th><?php esc_html_e('Product', 'elevatestore-for-woocommerce'); ?></th>
                                <th><?php esc_html_e('Field', 'elevatestore-for-woocommerce'); ?></th>
                                <th><?php esc_html_e('Before', 'elevatestore-for-woocommerce'); ?></th>
                                <th><?php esc_html_e('After', 'elevatestore-for-woocommerce'); ?></th>
                            </tr>
                        </thead>
                        <tbody id="esfw-bpe-bulk-rows"></tbody>
                    </table>
                    <p class="esfw-bpe-hint" data-for="change percent">
                        <?php esc_html_e('For stock quantity, the change is calculated from the current stock at the time of saving.', 'elevatestore-for-woocommerce'); ?>
                    </p>
                    <p class="esfw-bpe-hint">
                        <?php esc_html_e('Large edits are saved in batches.', 'elevatestore-for-woocommerce'); ?>
                    </p>
                    <button type="button" class="button button-primary" id="esfw-bpe-bulk-apply" disabled>
                        <?php esc_html_e('Apply changes', 'elevatestore-for-woocommerce'); ?>
                    </button>
                    <div class="esfw-bpe-bulk-progress" id="esfw-bpe-bulk-progress" aria-live="polite"></div>
                </div>
            </div>

            <!-- Stock filter chips -->
            <div class="esfw-bpe-chips" role="tablist">
                <button type="button" class="esfw-bpe-chip active" data-stock="all">
                    <?php esc_html_e('All', 'elevatestore-for-woocommerce'); ?> <span data-count="all"><?php echo esc_html($esfw_bpe_counts['all']); ?></span>
                </button>
                <button type="button" class="esfw-bpe-chip" data-stock="instock">
                    <?php esc_html_e('In stock', 'elevatestore-for-woocommerce'); ?> <span data-count="instock"><?php echo esc_html($esfw_bpe_counts['instock']); ?></span>
                </button>
                <button type="button" class="esfw-bpe-chip" data-stock="low">
                    <?php esc_html_e('Low stock', 'elevatestore-for-woocommerce'); ?> <span data-count="low"><?php echo esc_html($esfw_bpe_counts['low']); ?></span>
                </button>
                <button type="button" class="esfw-bpe-chip" data-stock="out">
                    <?php esc_html_e('Out of stock', 'elevatestore-for-woocommerce'); ?> <span data-count="out"><?php echo esc_html($esfw_bpe_counts['out']); ?></span>
                </button>
            </div>

            <!-- Editable table -->
            <div class="esfw-bpe-table-wrap">
                <table class="esfw-bpe-table" id="esfw-bpe-table">
                    <thead>
                        <tr>
                            <th class="esfw-bpe-col-check"><input type="checkbox" id="esfw-bpe-check-all" aria-label="<?php esc_attr_e('Select all', 'elevatestore-for-woocommerce'); ?>"></th>
                            <?php foreach ($esfw_bpe_columns as $esfw_bpe_key => $esfw_bpe_field) : ?>
                                <th class="esfw-bpe-col-<?php echo esc_attr($esfw_bpe_key); ?><?php echo 'yes' === $esfw_bpe_user_cols[$esfw_bpe_key] ? '' : ' is-hidden'; ?><?php echo isset($esfw_bpe_sortable[$esfw_bpe_key]) ? ' is-sortable' : ''; ?>" data-col="<?php echo esc_attr($esfw_bpe_key); ?>" <?php echo isset($esfw_bpe_sortable[$esfw_bpe_key]) ? ' data-sort="' . esc_attr($esfw_bpe_sortable[$esfw_bpe_key]) . '" tabindex="0" title="' . esc_attr__('Click to sort', 'elevatestore-for-woocommerce') . '"' : ''; ?>>
                                    <?php echo esc_html($esfw_bpe_field['label']); ?>
                                    <?php if (isset($esfw_bpe_sortable[$esfw_bpe_key])) : ?>
                                        <span class="esfw-bpe-sort-arrow" aria-hidden="true"></span>
                                    <?php endif; ?>
                                    <?php if ('yes' !== $esfw_bpe_fields['editable'][$esfw_bpe_key]) : ?>
                                        <span class="dashicons dashicons-lock esfw-bpe-lock" title="<?php esc_attr_e('View only (set in Settings)', 'elevatestore-for-woocommerce'); ?>"></span>
                                    <?php endif; ?>
                                </th>
                            <?php endforeach; ?>
                            <th class="esfw-bpe-col-bucket"><?php esc_html_e('Stock', 'elevatestore-for-woocommerce'); ?></th>
                        </tr>
                    </thead>
                    <tbody id="esfw-bpe-tbody">
                        <tr class="esfw-bpe-empty">
                            <td colspan="<?php echo esc_attr($esfw_bpe_colspan); ?>">
                                <?php esc_html_e('Loading products...', 'elevatestore-for-woocommerce'); ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="esfw-bpe-pagination">
                <span id="esfw-bpe-showing"></span>
                <span class="esfw-bpe-pager">
                    <button type="button" class="button" id="esfw-bpe-prev" disabled>&lsaquo;</button>
                    <span id="esfw-bpe-page-label"></span>
                    <button type="button" class="button" id="esfw-bpe-next" disabled>&rsaquo;</button>
                </span>
            </div>
        </div>
        <!-- Categories popup -->
        <?php
        $esfw_bpe_cat_terms = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false]);
        $esfw_bpe_cat_list  = [];

        if (!is_wp_error($esfw_bpe_cat_terms)) {
            $esfw_bpe_cat_by_id = [];

            foreach ($esfw_bpe_cat_terms as $esfw_bpe_cat) {
                $esfw_bpe_cat_by_id[$esfw_bpe_cat->term_id] = $esfw_bpe_cat;
            }

            foreach ($esfw_bpe_cat_terms as $esfw_bpe_cat) {
                $esfw_bpe_path  = [$esfw_bpe_cat->name];
                $esfw_bpe_up    = $esfw_bpe_cat->parent;
                $esfw_bpe_guard = 0;

                while ($esfw_bpe_up && isset($esfw_bpe_cat_by_id[$esfw_bpe_up]) && $esfw_bpe_guard++ < 10) {
                    array_unshift($esfw_bpe_path, $esfw_bpe_cat_by_id[$esfw_bpe_up]->name);
                    $esfw_bpe_up = $esfw_bpe_cat_by_id[$esfw_bpe_up]->parent;
                }

                $esfw_bpe_cat_list[$esfw_bpe_cat->term_id] = implode(' › ', $esfw_bpe_path);
            }

            natcasesort($esfw_bpe_cat_list);
        }
        ?>
        <div class="esfw-bpe-modal" id="esfw-bpe-terms-modal" hidden>
            <div class="esfw-bpe-modal-overlay"></div>
            <div class="esfw-bpe-modal-box" role="dialog" aria-modal="true" aria-labelledby="esfw-bpe-terms-title">
                <div class="esfw-bpe-modal-head">
                    <strong id="esfw-bpe-terms-title"><?php esc_html_e('Categories', 'elevatestore-for-woocommerce'); ?></strong>
                    <button type="button" class="esfw-bpe-modal-close" id="esfw-bpe-terms-close" aria-label="<?php esc_attr_e('Close', 'elevatestore-for-woocommerce'); ?>">&times;</button>
                </div>
                <input type="search" id="esfw-bpe-terms-search" class="esfw-bpe-terms-search" placeholder="<?php echo esc_attr__('Search categories', 'elevatestore-for-woocommerce'); ?>">
                <div class="esfw-bpe-terms-list">
                    <?php foreach ($esfw_bpe_cat_list as $esfw_bpe_cat_id => $esfw_bpe_cat_label) : ?>
                        <label class="esfw-bpe-terms-item">
                            <input type="checkbox" class="esfw-bpe-terms-check" value="<?php echo esc_attr($esfw_bpe_cat_id); ?>">
                            <span><?php echo esc_html(wp_specialchars_decode($esfw_bpe_cat_label)); ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <div class="esfw-bpe-modal-foot">
                    <button type="button" class="button" id="esfw-bpe-terms-cancel"><?php esc_html_e('Cancel', 'elevatestore-for-woocommerce'); ?></button>
                    <button type="button" class="button button-primary" id="esfw-bpe-terms-apply"><?php esc_html_e('Apply', 'elevatestore-for-woocommerce'); ?></button>
                </div>
            </div>
        </div>

        <!-- Description popup editor -->
        <div class="esfw-bpe-modal" id="esfw-bpe-modal" hidden>
            <div class="esfw-bpe-modal-overlay"></div>
            <div class="esfw-bpe-modal-box" role="dialog" aria-modal="true" aria-labelledby="esfw-bpe-modal-title">
                <div class="esfw-bpe-modal-head">
                    <strong id="esfw-bpe-modal-title"><?php esc_html_e('Edit description', 'elevatestore-for-woocommerce'); ?></strong>
                    <button type="button" class="esfw-bpe-modal-close" id="esfw-bpe-modal-close" aria-label="<?php esc_attr_e('Close', 'elevatestore-for-woocommerce'); ?>">&times;</button>
                </div>
                <?php
                wp_editor('', 'esfw-bpe-modal-text', [
                    'textarea_name' => 'esfw_bpe_modal_unused',
                    'media_buttons' => false,
                    'textarea_rows' => 10,
                    'teeny'         => false,
                    'quicktags'     => true,
                    'tinymce'       => ['wpautop' => true],
                ]);
                ?>
                <div class="esfw-bpe-modal-foot">
                    <button type="button" class="button" id="esfw-bpe-modal-cancel"><?php esc_html_e('Cancel', 'elevatestore-for-woocommerce'); ?></button>
                    <button type="button" class="button button-primary" id="esfw-bpe-modal-apply"><?php esc_html_e('Apply', 'elevatestore-for-woocommerce'); ?></button>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================= Tab 2: History ========================= -->
    <div class="esfw-tab-content" id="bpe-history">
        <div class="esfw-bpe-pane">

            <div class="esfw-bpe-toolbar">
                <input type="search" class="esfw-bpe-search" id="esfw-bpe-h-search" placeholder="<?php echo esc_attr__('Search product, SKU or batch', 'elevatestore-for-woocommerce'); ?>">

                <label class="esfw-bpe-date">
                    <span><?php esc_html_e('From', 'elevatestore-for-woocommerce'); ?></span>
                    <input type="date" id="esfw-bpe-h-from">
                </label>
                <label class="esfw-bpe-date">
                    <span><?php esc_html_e('To', 'elevatestore-for-woocommerce'); ?></span>
                    <input type="date" id="esfw-bpe-h-to">
                </label>

                <select class="esfw-bpe-filter" id="esfw-bpe-h-move" aria-label="<?php esc_attr_e('Movement', 'elevatestore-for-woocommerce'); ?>">
                    <option value=""><?php esc_html_e('Any movement', 'elevatestore-for-woocommerce'); ?></option>
                    <option value="increased"><?php esc_html_e('Increased', 'elevatestore-for-woocommerce'); ?></option>
                    <option value="decreased"><?php esc_html_e('Decreased', 'elevatestore-for-woocommerce'); ?></option>
                    <option value="manual"><?php esc_html_e('Manual', 'elevatestore-for-woocommerce'); ?></option>
                </select>

                <select class="esfw-bpe-filter" id="esfw-bpe-h-field" aria-label="<?php esc_attr_e('Field', 'elevatestore-for-woocommerce'); ?>">
                    <option value=""><?php esc_html_e('All fields', 'elevatestore-for-woocommerce'); ?></option>
                    <?php foreach ($esfw_bpe_columns as $esfw_bpe_key => $esfw_bpe_field) : ?>
                        <option value="<?php echo esc_attr($esfw_bpe_key); ?>"><?php echo esc_html($esfw_bpe_field['label']); ?></option>
                    <?php endforeach; ?>
                </select>

                <select class="esfw-bpe-filter" id="esfw-bpe-h-reason" aria-label="<?php esc_attr_e('Reason', 'elevatestore-for-woocommerce'); ?>">
                    <option value=""><?php esc_html_e('Any reason', 'elevatestore-for-woocommerce'); ?></option>
                    <?php foreach (ESFW_BPE_History::get_reasons() as $esfw_bpe_reason_key => $esfw_bpe_reason_label) : ?>
                        <option value="<?php echo esc_attr($esfw_bpe_reason_key); ?>"><?php echo esc_html($esfw_bpe_reason_label); ?></option>
                    <?php endforeach; ?>
                </select>

                <span class="esfw-bpe-toolbar-spacer"></span>

                <button type="button" class="button" id="esfw-bpe-h-refresh">
                    <span class="dashicons dashicons-update"></span>
                    <?php esc_html_e('Refresh', 'elevatestore-for-woocommerce'); ?>
                </button>
            </div>

            <div class="esfw-bpe-table-wrap">
                <table class="esfw-bpe-table esfw-bpe-history-table" id="esfw-bpe-history-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Product', 'elevatestore-for-woocommerce'); ?></th>
                            <th><?php esc_html_e('Field changed', 'elevatestore-for-woocommerce'); ?></th>
                            <th><?php esc_html_e('Old value', 'elevatestore-for-woocommerce'); ?></th>
                            <th><?php esc_html_e('New value', 'elevatestore-for-woocommerce'); ?></th>
                            <th><?php esc_html_e('Reason', 'elevatestore-for-woocommerce'); ?></th>
                            <th><?php esc_html_e('Updated by', 'elevatestore-for-woocommerce'); ?></th>
                            <th><?php esc_html_e('Date and time', 'elevatestore-for-woocommerce'); ?></th>
                            <th><?php esc_html_e('Batch', 'elevatestore-for-woocommerce'); ?></th>
                        </tr>
                    </thead>
                    <tbody id="esfw-bpe-history-body">
                        <tr class="esfw-bpe-empty">
                            <td colspan="8"><?php esc_html_e('Loading history...', 'elevatestore-for-woocommerce'); ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="esfw-bpe-pagination">
                <span id="esfw-bpe-h-showing"></span>
                <span class="esfw-bpe-pager">
                    <button type="button" class="button" id="esfw-bpe-h-prev" disabled>&lsaquo;</button>
                    <span id="esfw-bpe-h-page"></span>
                    <button type="button" class="button" id="esfw-bpe-h-next" disabled>&rsaquo;</button>
                </span>
            </div>
        </div>
    </div>

    <!-- ========================= Tab 3: Settings ========================= -->
    <div class="esfw-tab-content" id="bpe-settings">

        <!-- Sub-tabs (own classes: the plugin's .esfw-tab handler is per card, not nested) -->
        <div class="esfw-bpe-subtabs">
            <button type="button" class="esfw-bpe-subtab active" data-subtab="bpe-sub-general">
                <?php esc_html_e('General', 'elevatestore-for-woocommerce'); ?>
            </button>
            <button type="button" class="esfw-bpe-subtab" data-subtab="bpe-sub-fields">
                <?php esc_html_e('Fields & Columns', 'elevatestore-for-woocommerce'); ?>
            </button>
            <button type="button" class="esfw-bpe-subtab" data-subtab="bpe-sub-stock">
                <?php esc_html_e('Stock & Alerts', 'elevatestore-for-woocommerce'); ?>
            </button>
            <button type="button" class="esfw-bpe-subtab" data-subtab="bpe-sub-permissions">
                <?php esc_html_e('Editing & Permissions', 'elevatestore-for-woocommerce'); ?>
            </button>
        </div>

        <!-- General -->
        <div class="esfw-bpe-subcontent active" id="bpe-sub-general">
            <div class="esfw-settings-box">

                <div class="esfw-setting-row">
                    <label for="esfw_bpe_per_page"><?php esc_html_e('Products per page', 'elevatestore-for-woocommerce'); ?></label>
                    <input type="number" min="10" max="200" id="esfw_bpe_per_page" name="esfw_bpe_per_page" value="<?php echo esc_attr($esfw_bpe_general['per_page']); ?>">
                </div>

                <div class="esfw-setting-row">
                    <label for="esfw_bpe_orderby"><?php esc_html_e('Default sorting', 'elevatestore-for-woocommerce'); ?></label>
                    <select id="esfw_bpe_orderby" name="esfw_bpe_orderby">
                        <?php
                        $esfw_bpe_sort_options = [
                            'name'           => __('Name', 'elevatestore-for-woocommerce'),
                            'date'           => __('Date added', 'elevatestore-for-woocommerce'),
                            'price'          => __('Price', 'elevatestore-for-woocommerce'),
                            'sku'            => __('SKU', 'elevatestore-for-woocommerce'),
                            'stock_quantity' => __('Stock quantity', 'elevatestore-for-woocommerce'),
                        ];
                        foreach ($esfw_bpe_sort_options as $esfw_bpe_value => $esfw_bpe_label) {
                            echo '<option value="' . esc_attr($esfw_bpe_value) . '"' . selected($esfw_bpe_general['orderby'], $esfw_bpe_value, false) . '>' . esc_html($esfw_bpe_label) . '</option>';
                        }
                        ?>
                    </select>
                </div>

                <div class="esfw-setting-row">
                    <label for="esfw_bpe_order"><?php esc_html_e('Sort direction', 'elevatestore-for-woocommerce'); ?></label>
                    <select id="esfw_bpe_order" name="esfw_bpe_order">
                        <option value="asc" <?php selected($esfw_bpe_general['order'], 'asc'); ?>><?php esc_html_e('Ascending', 'elevatestore-for-woocommerce'); ?></option>
                        <option value="desc" <?php selected($esfw_bpe_general['order'], 'desc'); ?>><?php esc_html_e('Descending', 'elevatestore-for-woocommerce'); ?></option>
                    </select>
                </div>
                <div class="esfw-setting-row">
                    <label for="esfw_bpe_date_format"><?php esc_html_e('History date format', 'elevatestore-for-woocommerce'); ?></label>
                    <select id="esfw_bpe_date_format" name="esfw_bpe_date_format">
                        <?php
                        $esfw_bpe_date_options = [
                            'default' => __('Site default', 'elevatestore-for-woocommerce'),
                            'dmy'     => 'DD/MM/YYYY',
                            'mdy'     => 'MM/DD/YYYY',
                            'ymd'     => 'YYYY-MM-DD',
                            'long'    => 'DD Mon YYYY',
                        ];

                        foreach ($esfw_bpe_date_options as $esfw_bpe_value => $esfw_bpe_label) :
                        ?>
                            <option value="<?php echo esc_attr($esfw_bpe_value); ?>" <?php selected($esfw_bpe_general['date_format'], $esfw_bpe_value); ?>><?php echo esc_html($esfw_bpe_label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php
                $esfw_bpe_toggles = [
                    'esfw_bpe_bulk_editing'   => ['bulk_editing', __('Bulk editing', 'elevatestore-for-woocommerce')],
                    'esfw_bpe_confirm_bulk'   => ['confirm_bulk', __('Confirm bulk changes', 'elevatestore-for-woocommerce')],
                    'esfw_bpe_warn_unsaved'   => ['warn_unsaved', __('Warn about unsaved changes', 'elevatestore-for-woocommerce')],
                ];

                foreach ($esfw_bpe_toggles as $esfw_bpe_name => $esfw_bpe_toggle) :
                ?>
                    <div class="esfw-setting-row">
                        <div class="esfw-setting-toggle">
                            <label><?php echo esc_html($esfw_bpe_toggle[1]); ?></label>
                            <label class="esfw-switch">
                                <input type="checkbox" name="<?php echo esc_attr($esfw_bpe_name); ?>" <?php checked($esfw_bpe_general[$esfw_bpe_toggle[0]], 'yes'); ?>>
                                <span class="esfw-slider"></span>
                            </label>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="esfw-actions">
                <input type="submit" name="esfw_save" class="button button-primary" value="<?php echo esc_attr__('Save Changes', 'elevatestore-for-woocommerce'); ?>">
                <button type="submit" name="esfw_bpe_reset" value="general" class="button esfw-bpe-reset"><?php esc_html_e('Reset to default', 'elevatestore-for-woocommerce'); ?></button>
            </div>
        </div>

        <!-- Fields & Columns -->
        <div class="esfw-bpe-subcontent" id="bpe-sub-fields">
            <div class="esfw-settings-box">
                <p class="esfw-bpe-hint esfw-bpe-hint-top">
                    <?php esc_html_e('Show decides whether a column appears in the table. Turn Editable off to make a field view-only (for example, lock SKU). Each user can still change their own columns from the table.', 'elevatestore-for-woocommerce'); ?>
                </p>

                <table class="esfw-bpe-fields-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Field', 'elevatestore-for-woocommerce'); ?></th>
                            <th><?php esc_html_e('Show', 'elevatestore-for-woocommerce'); ?></th>
                            <th><?php esc_html_e('Editable', 'elevatestore-for-woocommerce'); ?></th>
                        </tr>
                    </thead>
                    <?php foreach ($esfw_bpe_groups as $esfw_bpe_group_key => $esfw_bpe_group_label) : ?>
                        <tbody>
                            <tr class="esfw-bpe-group-row">
                                <th colspan="3"><?php echo esc_html($esfw_bpe_group_label); ?></th>
                            </tr>
                            <?php foreach ($esfw_bpe_registry as $esfw_bpe_key => $esfw_bpe_field) : ?>
                                <?php if ($esfw_bpe_field['group'] !== $esfw_bpe_group_key) {
                                    continue;
                                } ?>
                                <tr>
                                    <td>
                                        <?php echo esc_html($esfw_bpe_field['label']); ?>
                                        <?php if ($esfw_bpe_field['requires_cost_module']) : ?>
                                            <span class="esfw-bpe-muted esfw-bpe-sub">
                                                <?php echo $esfw_bpe_cost_on
                                                    ? esc_html__('Uses the Product Cost Price module', 'elevatestore-for-woocommerce')
                                                    : esc_html__('Only shown when the Product Cost Price module is on', 'elevatestore-for-woocommerce'); ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <label class="esfw-switch esfw-switch-sm">
                                            <input type="checkbox" name="esfw_bpe_fields[show][<?php echo esc_attr($esfw_bpe_key); ?>]" <?php checked($esfw_bpe_fields['show'][$esfw_bpe_key], 'yes'); ?>>
                                            <span class="esfw-slider"></span>
                                        </label>
                                    </td>
                                    <td>
                                        <label class="esfw-switch esfw-switch-sm">
                                            <input type="checkbox" name="esfw_bpe_fields[editable][<?php echo esc_attr($esfw_bpe_key); ?>]" <?php checked($esfw_bpe_fields['editable'][$esfw_bpe_key], 'yes'); ?>>
                                            <span class="esfw-slider"></span>
                                        </label>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    <?php endforeach; ?>
                </table>
            </div>

            <div class="esfw-actions">
                <input type="submit" name="esfw_save" class="button button-primary" value="<?php echo esc_attr__('Save Changes', 'elevatestore-for-woocommerce'); ?>">
                <button type="submit" name="esfw_bpe_reset" value="fields" class="button esfw-bpe-reset"><?php esc_html_e('Reset to default', 'elevatestore-for-woocommerce'); ?></button>
            </div>
        </div>

        <!-- Stock & Alerts -->
        <div class="esfw-bpe-subcontent" id="bpe-sub-stock">
            <div class="esfw-settings-box">

                <div class="esfw-setting-row">
                    <div class="esfw-setting-toggle">
                        <label><?php esc_html_e('Low stock alerts', 'elevatestore-for-woocommerce'); ?></label>
                        <label class="esfw-switch">
                            <input type="checkbox" name="esfw_bpe_alerts_enabled" <?php checked($esfw_bpe_stock['alerts_enabled'], 'yes'); ?>>
                            <span class="esfw-slider"></span>
                        </label>
                    </div>
                </div>

                <div class="esfw-setting-row">
                    <div class="esfw-setting-toggle">
                        <label><?php esc_html_e('Out of stock alert', 'elevatestore-for-woocommerce'); ?></label>
                        <label class="esfw-switch">
                            <input type="checkbox" name="esfw_bpe_oos_alert" <?php checked($esfw_bpe_stock['oos_alert'], 'yes'); ?>>
                            <span class="esfw-slider"></span>
                        </label>
                    </div>
                </div>

                <div class="esfw-setting-row">
                    <div class="esfw-setting-toggle">
                        <label><?php esc_html_e('Dashboard widget', 'elevatestore-for-woocommerce'); ?></label>
                        <label class="esfw-switch">
                            <input type="checkbox" name="esfw_bpe_dashboard_widget" <?php checked($esfw_bpe_stock['dashboard_widget'], 'yes'); ?>>
                            <span class="esfw-slider"></span>
                        </label>
                    </div>
                </div>

                <div class="esfw-setting-row">
                    <div class="esfw-setting-toggle">
                        <label><?php esc_html_e('Usage widget', 'elevatestore-for-woocommerce'); ?></label>
                        <label class="esfw-switch">
                            <input type="checkbox" name="esfw_bpe_usage_widget" <?php checked($esfw_bpe_stock['usage_widget'], 'yes'); ?>>
                            <span class="esfw-slider"></span>
                        </label>
                    </div>
                </div>

                <div class="esfw-setting-row">
                    <label><?php esc_html_e('Default low stock threshold', 'elevatestore-for-woocommerce'); ?></label>
                    <p class="esfw-bpe-hint">
                        <?php
                        echo wp_kses(
                            sprintf(
                                /* translators: 1: threshold number, 2: link opening tag, 3: link closing tag */
                                __('Uses the WooCommerce threshold (currently %1$d). Change it in %2$sWooCommerce inventory settings%3$s; a product-level threshold overrides it.', 'elevatestore-for-woocommerce'),
                                $esfw_bpe_wc_threshold,
                                '<a href="' . esc_url($esfw_bpe_inventory_url) . '">',
                                '</a>'
                            ),
                            ['a' => ['href' => []]]
                        );
                        ?>
                    </p>
                </div>

                <div class="esfw-setting-row">
                    <label for="esfw_bpe_recipients"><?php esc_html_e('Alert email recipients', 'elevatestore-for-woocommerce'); ?></label>
                    <textarea id="esfw_bpe_recipients" name="esfw_bpe_recipients" rows="3" class="esfw-bpe-textarea"><?php echo esc_textarea(implode(", ", $esfw_bpe_stock['recipients'])); ?></textarea>
                    <p class="esfw-bpe-hint"><?php esc_html_e('Separate several addresses with commas or new lines.', 'elevatestore-for-woocommerce'); ?></p>
                </div>

                <div class="esfw-setting-row">
                    <label><?php esc_html_e('Status colors', 'elevatestore-for-woocommerce'); ?></label>
                    <div class="esfw-bpe-colors">
                        <label><span><?php esc_html_e('In stock', 'elevatestore-for-woocommerce'); ?></span>
                            <input type="color" class="esfw-color-input" name="esfw_bpe_color_instock" value="<?php echo esc_attr($esfw_bpe_stock['color_instock']); ?>"></label>
                        <label><span><?php esc_html_e('Low stock', 'elevatestore-for-woocommerce'); ?></span>
                            <input type="color" class="esfw-color-input" name="esfw_bpe_color_low" value="<?php echo esc_attr($esfw_bpe_stock['color_low']); ?>"></label>
                        <label><span><?php esc_html_e('Out of stock', 'elevatestore-for-woocommerce'); ?></span>
                            <input type="color" class="esfw-color-input" name="esfw_bpe_color_out" value="<?php echo esc_attr($esfw_bpe_stock['color_out']); ?>"></label>
                    </div>
                </div>
            </div>

            <div class="esfw-actions">
                <input type="submit" name="esfw_save" class="button button-primary" value="<?php echo esc_attr__('Save Changes', 'elevatestore-for-woocommerce'); ?>">
                <button type="submit" name="esfw_bpe_reset" value="stock" class="button esfw-bpe-reset"><?php esc_html_e('Reset to default', 'elevatestore-for-woocommerce'); ?></button>
            </div>
        </div>

        <!-- Editing & Permissions -->
        <div class="esfw-bpe-subcontent" id="bpe-sub-permissions">
            <div class="esfw-settings-box">

                <div class="esfw-setting-row">
                    <label for="esfw_bpe_roles"><?php esc_html_e('Roles allowed to edit', 'elevatestore-for-woocommerce'); ?> <?php esfw_bpe_tip(__('Who can save changes, run Bulk Edit and undo changes. Administrators: only admins. Administrators and Shop managers: shop managers too. Everyone with WooCommerce access can still view the table.', 'elevatestore-for-woocommerce')); ?></label>
                    <select id="esfw_bpe_roles" name="esfw_bpe_roles">
                        <option value="admin" <?php selected($esfw_bpe_permissions['roles'], 'admin'); ?>><?php esc_html_e('Administrators', 'elevatestore-for-woocommerce'); ?></option>
                        <option value="admin_shop" <?php selected($esfw_bpe_permissions['roles'], 'admin_shop'); ?>><?php esc_html_e('Administrators and Shop managers', 'elevatestore-for-woocommerce'); ?></option>
                    </select>
                </div>

                <div class="esfw-setting-row">
                    <label for="esfw_bpe_batch_size"><?php esc_html_e('Rows saved per batch', 'elevatestore-for-woocommerce'); ?></label>
                    <input type="number" min="5" max="100" id="esfw_bpe_batch_size" name="esfw_bpe_batch_size" value="<?php echo esc_attr($esfw_bpe_permissions['batch_size']); ?>">
                    <p class="esfw-bpe-hint"><?php esc_html_e('Lower this on slow hosting. Large edits are saved in batches so the site stays responsive.', 'elevatestore-for-woocommerce'); ?></p>
                </div>
            </div>

            <div class="esfw-actions">
                <input type="submit" name="esfw_save" class="button button-primary" value="<?php echo esc_attr__('Save Changes', 'elevatestore-for-woocommerce'); ?>">
                <button type="submit" name="esfw_bpe_reset" value="permissions" class="button esfw-bpe-reset"><?php esc_html_e('Reset to default', 'elevatestore-for-woocommerce'); ?></button>
            </div>
        </div>
    </div>
</div>

<div class="esfw-bpe-toast" id="esfw-bpe-toast" role="status" aria-live="polite" hidden></div>