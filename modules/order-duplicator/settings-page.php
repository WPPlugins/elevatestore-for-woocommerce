<?php

if (!defined('ABSPATH')) {
    exit;
}

$esfw_order_duplicator = get_option('esfw_order_duplicator', 'no');
$esfw_od_duplicate_notes = get_option('esfw_od_duplicate_notes', 'no');
$esfw_od_duplicate_coupons = get_option('esfw_od_duplicate_coupons', 'no');
$esfw_od_duplicate_fees = get_option('esfw_od_duplicate_fees', 'no');
$esfw_od_duplicate_shipping = get_option('esfw_od_duplicate_shipping', 'no');
$esfw_od_duplicate_status = get_option('esfw_od_duplicate_status', 'draft');

?>

<!-- Feature Header -->
<div class="esfw-feature-header">
    <div class="esfw-feature-head">
        <div class="heading-two">
            <?php esc_html_e('Order Duplicator', 'elevatestore-for-woocommerce'); ?>
        </div>
        <p>
            <?php esc_html_e('Duplicate WooCommerce orders from the orders list or the single order screen.', 'elevatestore-for-woocommerce'); ?>
        </p>
    </div>
    <div class="esfw-feature-right-toggle">
        <label class="esfw-switch">
        <input
            type="checkbox"
            name="order_duplicator"
            class="esfw-product-duplicate-toggle"
            data-module="order_duplicator"
            <?php checked($esfw_order_duplicator, 'yes'); ?>>
        <span class="esfw-slider"></span>
    </label>
    </div>
    
</div>

<div class="esfw-module-body">
    <div class="esfw-settings-box active">
        <div class="esfw-setting-row">
            <div class="esfw-setting-toggle">
            <label>
                <?php esc_html_e('Duplicate Order Notes', 'elevatestore-for-woocommerce'); ?>
            </label>
            <label class="esfw-switch">
                <input
                    type="checkbox"
                    name="esfw_od_duplicate_notes"
                    <?php checked($esfw_od_duplicate_notes, 'yes'); ?>>
                <span class="esfw-slider"></span>
            </label>
            </div>
        </div>

        <div class="esfw-setting-row">
            <div class="esfw-setting-toggle">
                <label>
                    <?php esc_html_e('Duplicate Coupons', 'elevatestore-for-woocommerce'); ?>
                </label>
                <label class="esfw-switch">
                    <input
                        type="checkbox"
                        name="esfw_od_duplicate_coupons"
                        <?php checked($esfw_od_duplicate_coupons, 'yes'); ?>>
                    <span class="esfw-slider"></span>
                </label>
            </div>
        </div>

        <div class="esfw-setting-row">
            <div class="esfw-setting-toggle" >
            <label>
                <?php esc_html_e('Duplicate Fees', 'elevatestore-for-woocommerce'); ?>
            </label>
            <label class="esfw-switch">
                <input
                    type="checkbox"
                    name="esfw_od_duplicate_fees"
                    <?php checked($esfw_od_duplicate_fees, 'yes'); ?>>
                <span class="esfw-slider"></span>
            </label>
            </div>
        </div>

        <div class="esfw-setting-row">
            <div class="esfw-setting-toggle">
            <label>
                <?php esc_html_e('Duplicate Shipping', 'elevatestore-for-woocommerce'); ?>
            </label>
            <label class="esfw-switch">
                <input
                    type="checkbox"
                    name="esfw_od_duplicate_shipping"
                    <?php checked($esfw_od_duplicate_shipping, 'yes'); ?>>
                <span class="esfw-slider"></span>
            </label>
            </div>
        </div>

        <div class="esfw-setting-row">
            <label>
                <?php esc_html_e('Duplicated Order Status', 'elevatestore-for-woocommerce'); ?>
            </label>
            <select name="esfw_od_duplicate_status">
                <option value="draft" <?php selected($esfw_od_duplicate_status, 'draft'); ?>>
                    <?php esc_html_e('Draft', 'elevatestore-for-woocommerce'); ?>
                </option>
                <option value="pending" <?php selected($esfw_od_duplicate_status, 'pending'); ?>>
                    <?php esc_html_e('Pending Payment', 'elevatestore-for-woocommerce'); ?>
                </option>
                <option value="processing" <?php selected($esfw_od_duplicate_status, 'processing'); ?>>
                    <?php esc_html_e('Processing', 'elevatestore-for-woocommerce'); ?>
                </option>
            </select>
        </div>
        
                           <!-- Save Button (shared across all module cards) -->
                <div class="esfw-actions">
                    <input
                        type="submit"
                        name="esfw_save"
                        class="button button-primary"
                        value="<?php echo esc_attr__('Save Changes', 'elevatestore-for-woocommerce'); ?>">
                </div>

    </div>
</div>