<?php

if (!defined('ABSPATH')) {
    exit;
}

    $esfw_product_barcode = get_option('esfw_product_barcode', 'no');
$esfw_barcode_type = ESFW_Barcode_Generator::get_current_type();
$esfw_barcode_label = get_option('esfw_barcode_label', 'Barcode');
$esfw_barcode_show_text = get_option('esfw_barcode_show_text', 'yes');
$esfw_barcode_show_name = get_option('esfw_barcode_show_name', 'no');
$esfw_barcode_alignment = get_option('esfw_barcode_alignment', 'center');

$esfw_barcode_location_product = get_option('esfw_barcode_location_product', 'yes');
$esfw_barcode_location_admin_orders = get_option('esfw_barcode_location_admin_orders', 'no');
$esfw_barcode_location_invoice = get_option('esfw_barcode_location_invoice', 'no');
$esfw_barcode_location_labels = get_option('esfw_barcode_location_labels', 'yes');



?>

<!-- Feature Header -->
<div class="esfw-feature-header">
    <div class="esfw-feature-head">
        <div class="heading-two">
            <?php esc_html_e('Product Barcode Generator', 'elevatestore-for-woocommerce'); ?>
        </div>
        <p>
            <?php esc_html_e('Generate a barcode from each product\'s Product Code, in the format of your choice.', 'elevatestore-for-woocommerce'); ?>
        </p>
    </div>
    <div class="esfw-feature-right-toggle">
        <label class="esfw-switch">
            <input
                type="checkbox"
                name="product_barcode"
                class="product_barcode esfw-product-barcode-toggle"
                data-module="product_barcode"
                <?php checked($esfw_product_barcode, 'yes'); ?>>
            <span class="esfw-slider"></span>
        </label>
    </div>

</div>

<div class="esfw-module-body">

    <!-- Tabs -->
    <div class="esfw-tabs">
        <button
                type="button"
                class="esfw-tab<?php echo isset($esfw_active_tab) && $esfw_active_tab === 'barcode-general-settings' ? ' active' : ''; ?>"
                data-tab="barcode-general-settings">
            <?php esc_html_e('General Settings', 'elevatestore-for-woocommerce'); ?>
        </button>
        <button
                type="button"
                class="esfw-tab<?php echo isset($esfw_active_tab) && $esfw_active_tab === 'barcode-display-settings' ? ' active' : ''; ?>"
                data-tab="barcode-display-settings">
            <?php esc_html_e('Display Settings', 'elevatestore-for-woocommerce'); ?>
        </button>
        <button
                type="button"
                class="esfw-tab<?php echo isset($esfw_active_tab) && $esfw_active_tab === 'barcode-advanced-settings' ? ' active' : ''; ?>"
                data-tab="barcode-advanced-settings">
            <?php esc_html_e('Advanced Settings', 'elevatestore-for-woocommerce'); ?>
        </button>
    </div>

    <!-- General Settings -->
    <div
        class="esfw-settings-box esfw-tab-content<?php echo isset($esfw_active_tab) && $esfw_active_tab === 'barcode-general-settings' ? ' active' : ''; ?>"
        id="barcode-general-settings">
        <p>
            <?php esc_html_e('Barcodes are generated from the Product Code stored by the Advanced Product Code module, so make sure a product has a code assigned before expecting a barcode.', 'elevatestore-for-woocommerce'); ?>
        </p>

        <div class="esfw-display-card esfw-mt-20">
            <div class="heading-three"><?php esc_html_e('Barcode Label', 'elevatestore-for-woocommerce'); ?></div>
            <p><?php esc_html_e('Set the label shown above the barcode on the Product Edit and Variation Edit pages. The default label is Barcode.', 'elevatestore-for-woocommerce'); ?></p>
            <div class="esfw-setting-row">
                <label for="esfw_barcode_label"><?php esc_html_e('Label Text', 'elevatestore-for-woocommerce'); ?></label>
                <input
                    type="text"
                    name="esfw_barcode_label"
                    id="esfw_barcode_label"
                    value="<?php echo esc_attr($esfw_barcode_label); ?>"
                    maxlength="100"
                    class="regular-text"
                >
            </div>
        </div>

        <div class="esfw-display-card esfw-mt-20">
            <div class="heading-three"><?php esc_html_e('Barcode Type', 'elevatestore-for-woocommerce'); ?></div>
            <p><?php esc_html_e('Choose one barcode type for your entire store. Changing it updates every barcode the plugin generates.', 'elevatestore-for-woocommerce'); ?></p>

            <div id="esfw-barcode-type-gallery" class="esfw-barcode-type-gallery">
                <?php foreach (ESFW_Barcode_Generator::get_types() as $esfw_type_key => $esfw_type) : ?>
                    <label class="esfw-barcode-type-card<?php echo $esfw_barcode_type === $esfw_type_key ? ' selected' : ''; ?>">
                        <input
                            type="radio"
                            name="esfw_barcode_type"
                            value="<?php echo esc_attr($esfw_type_key); ?>"
                            data-description="<?php echo esc_attr($esfw_type['description-in-details']); ?>"
                            <?php checked($esfw_barcode_type, $esfw_type_key); ?>>
                        <span class="esfw-barcode-type-card-preview">
                            <?php
                            echo wp_kses(
                                ESFW_Barcode_Generator::generate_svg(
                                    $esfw_type['sample'],
                                    ['bar_width' => 1, 'height' => 36, 'show_text' => false],
                                    $esfw_type_key
                                ),
                                ESFW_Barcode_Generator::get_allowed_svg_tags()
                            );
                            ?>
                        </span>
                        <span class="esfw-barcode-type-card-label"><?php echo esc_html($esfw_type['label']); ?></span>
                        <span class="esfw-barcode-type-card-desc"><?php echo esc_html($esfw_type['description']); ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Display Settings -->
    <div
        class="esfw-settings-box esfw-tab-content<?php echo isset($esfw_active_tab) && $esfw_active_tab === 'barcode-display-settings' ? ' active' : ''; ?>"
        id="barcode-display-settings">
        <div class="esfw-display-card">
            <div class="heading-three"><?php esc_html_e('Where to Show Barcodes', 'elevatestore-for-woocommerce'); ?></div>
            <p><?php esc_html_e('Choose where barcodes are allowed to appear across your store.', 'elevatestore-for-woocommerce'); ?></p>
            <div class="esfw-display-list">
                <div class="esfw-display-item">
                    <label><?php esc_html_e('Single Product Page', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_barcode_location_product" <?php checked($esfw_barcode_location_product, 'yes');
                                                                                    ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>

                <div class="esfw-display-item">
                    <label><?php esc_html_e('Admin Orders', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_barcode_location_admin_orders" <?php checked($esfw_barcode_location_admin_orders, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>
                <div class="esfw-display-item">
                    <label><?php esc_html_e('Invoice / Packing Slip', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_barcode_location_invoice" <?php checked($esfw_barcode_location_invoice, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>
                <div class="esfw-display-item">
                    <label><?php esc_html_e('Barcode Labels (Bulk Print)', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_barcode_location_labels" <?php checked($esfw_barcode_location_labels, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>
            </div>
        </div>
    </div>

    <!-- Advanced Settings -->
    <div
        class="esfw-settings-box esfw-tab-content<?php echo isset($esfw_active_tab) && $esfw_active_tab === 'barcode-advanced-settings' ? ' active' : ''; ?>"
        id="barcode-advanced-settings">

        <!-- Text & Labels -->
        <div class="esfw-display-card esfw-mt-20">
            <div class="heading-three"><?php esc_html_e('Text & Labels', 'elevatestore-for-woocommerce'); ?></div>
            <div class="esfw-display-list">
                <div class="esfw-display-item">
                    <label><?php esc_html_e('Show Human Readable Text', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_barcode_show_text" id="esfw_barcode_show_text" <?php checked($esfw_barcode_show_text, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>


                <div class="esfw-display-item">
                    <label><?php esc_html_e('Show Product Name', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_barcode_show_name" <?php checked($esfw_barcode_show_name, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>
            </div>
        </div>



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