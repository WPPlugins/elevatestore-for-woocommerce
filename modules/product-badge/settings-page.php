<?php

if (!defined('ABSPATH')) {
    exit;
}

$esfw_product_badge = get_option('esfw_product_badge', 'no');

$esfw_badge_enable_manual = get_option('esfw_badge_enable_manual', 'yes');
$esfw_badge_enable_automatic = get_option('esfw_badge_enable_automatic', 'yes');
$esfw_badge_enable_content = get_option('esfw_badge_enable_content', 'yes');


// Automatic Badge and Badge Content are mutually exclusive (see
// ESFW_Product_Badge::get_active_global_source()). If legacy/imported data
// somehow has both saved as "yes", reflect the same resolution here that the
// frontend uses (Automatic wins) so the admin screen never shows both
// switches on at once.
if ($esfw_badge_enable_automatic === 'yes') {
    $esfw_badge_enable_content = 'no';
}


$esfw_badge_rule_sale = get_option('esfw_badge_rule_sale', 'yes');
$esfw_badge_rule_new_arrival = get_option('esfw_badge_rule_new_arrival', 'yes');

$esfw_badge_rule_featured = get_option('esfw_badge_rule_featured', 'no');
$esfw_badge_rule_best_seller = get_option('esfw_badge_rule_best_seller', 'no');
$esfw_badge_rule_low_stock = get_option('esfw_badge_rule_low_stock', 'no');
$esfw_badge_rule_out_of_stock = get_option('esfw_badge_rule_out_of_stock', 'yes');
$esfw_badge_rule_trending = get_option('esfw_badge_rule_trending', 'no');
$esfw_badge_rule_recently_added = get_option('esfw_badge_rule_recently_added', 'no');
$esfw_badge_rule_popular = get_option('esfw_badge_rule_popular', 'no');

$esfw_badge_location_shop = get_option('esfw_badge_location_shop', 'yes');
$esfw_badge_location_category = get_option('esfw_badge_location_category', 'yes');
$esfw_badge_location_product = get_option('esfw_badge_location_product', 'yes');
$esfw_badge_location_related = get_option('esfw_badge_location_related', 'no');

$esfw_badge_text = get_option('esfw_badge_text', 'Sale');
// Keep the default badge text visible even when an older/legacy setting was saved as empty.
if (trim((string) $esfw_badge_text) === '') {
    $esfw_badge_text = 'Sale';
}
$esfw_badge_style = get_option('esfw_badge_style', '01');
$esfw_badge_bg_color = get_option('esfw_badge_bg_color', '#7c3aed');
$esfw_badge_text_color = get_option('esfw_badge_text_color', '#ffffff');
$esfw_badge_position = get_option('esfw_badge_position', 'top-left');
$esfw_badge_size = get_option('esfw_badge_size', 'medium');
$esfw_badge_animation = get_option('esfw_badge_animation', 'none');
$esfw_badge_shadow = get_option('esfw_badge_shadow', 'no');
$esfw_badge_apply = get_option('esfw_badge_apply', 'all');

$esfw_badge_type = get_option('esfw_badge_type', 'text');
$esfw_badge_image_source = get_option('esfw_badge_image_source', 'builtin');
$esfw_badge_builtin_image = get_option('esfw_badge_builtin_image', 'sale.svg');
$esfw_badge_custom_image_id = absint(get_option('esfw_badge_custom_image_id', 0));
$esfw_badge_custom_image_url = $esfw_badge_custom_image_id ? wp_get_attachment_image_url($esfw_badge_custom_image_id, 'thumbnail') : '';

$esfw_badge_schedule_enabled = get_option('esfw_badge_schedule_enabled', 'no');
$esfw_badge_schedule_start = get_option('esfw_badge_schedule_start', '');
$esfw_badge_schedule_end = get_option('esfw_badge_schedule_end', '');
$esfw_badge_schedule_status = ESFW_Product_Badge::get_schedule_status();

?>

<!-- Feature Header -->
<div class="esfw-feature-header">
    <div class="esfw-feature-head">
        <div class="heading-two">
            <?php esc_html_e('Product Badge', 'elevatestore-for-woocommerce'); ?>
        </div>
        <p>
            <?php esc_html_e('Add manual, automatic and dynamic badges to your products with full control over appearance and placement.', 'elevatestore-for-woocommerce'); ?>
        </p>
    </div>
    <div class="esfw-feature-right-toggle">
        <label class="esfw-switch">
            <input
                type="checkbox"
                name="product_badge"
                class="esfw-product-badge-toggle"
                data-module="product_badge"
                <?php checked($esfw_product_badge, 'yes'); ?>>
            <span class="esfw-slider"></span>
        </label>
    </div>

</div>

<div class="esfw-module-body">

    <!-- Tabs -->
    <div class="esfw-tabs">
        <button
            type="button"
            class="esfw-tab<?php echo isset($esfw_active_tab) && $esfw_active_tab === 'badge-general-settings' ? ' active' : ''; ?>"
            data-tab="badge-general-settings">
            <?php esc_html_e('General Settings', 'elevatestore-for-woocommerce'); ?>
        </button>

        <button
            type="button"
            class="esfw-tab<?php echo isset($esfw_active_tab) && $esfw_active_tab === 'badge-appearance' ? ' active' : ''; ?>"
            data-tab="badge-appearance">
            <?php esc_html_e('Badge Appearance', 'elevatestore-for-woocommerce'); ?>
        </button>

        <button
            type="button"
            class="esfw-tab<?php echo isset($esfw_active_tab) && $esfw_active_tab === 'badge-display-locations' ? ' active' : ''; ?>"
            data-tab="badge-display-locations">
            <?php esc_html_e('Display Settings', 'elevatestore-for-woocommerce'); ?>
        </button>


        <button
            type="button"
            class="esfw-tab<?php echo isset($esfw_active_tab) && $esfw_active_tab === 'badge-scheduling' ? ' active' : ''; ?>"
            data-tab="badge-scheduling">
            <?php esc_html_e('Scheduling', 'elevatestore-for-woocommerce'); ?>
        </button>
    </div>

    <!-- General Settings -->
    <div
        class="esfw-settings-box esfw-tab-content<?php echo isset($esfw_active_tab) && $esfw_active_tab === 'badge-general-settings' ? ' active' : ''; ?>"
        id="badge-general-settings">

        <div class="esfw-display-card">
            <div class="heading-three">
                <?php esc_html_e('Badge Sources', 'elevatestore-for-woocommerce'); ?>
            </div>
            <p>
                <?php esc_html_e('Choose which badge sources are allowed to appear on your products.', 'elevatestore-for-woocommerce'); ?>
            </p>
            <div class="esfw-display-list">
                <div class="esfw-display-item">
                    <label><?php esc_html_e('Enable Manual Badges', 'elevatestore-for-woocommerce'); ?>
                        <span
                            class="tooltip"
                            data-tooltip="<?php echo esc_attr__('Turn this on to choose badges for individual products from Product Edit → Inventory → Badge.', 'elevatestore-for-woocommerce'); ?>"
                            data-tooltip-pos="right"
                            data-tooltip-length="medium">
                            <span class="dashicons dashicons-editor-help help-icon"></span>
                        </span>
                    </label>
                    <label class="esfw-switch">
                        <input type="checkbox" id="esfw_badge_enable_manual" name="esfw_badge_enable_manual" <?php checked($esfw_badge_enable_manual, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>

                </div>


                <div class="esfw-display-item">
                    <label><?php esc_html_e('Enable Badge Content', 'elevatestore-for-woocommerce'); ?>
                        <span
                            class="tooltip"
                            data-tooltip="<?php echo esc_attr__('Turn this on to display Badge Content on your products. You can choose a custom badge design and customize its text, colors, and appearance from Badge Appearance.', 'elevatestore-for-woocommerce'); ?>"
                            data-tooltip-pos="right"
                            data-tooltip-length="medium">
                            <span class="dashicons dashicons-editor-help help-icon"></span>
                        </span>
                    </label>
                    <label class="esfw-switch">
                        <input type="checkbox" id="esfw_badge_enable_content" name="esfw_badge_enable_content" class="esfw-content-badse-showhide esfw-global-source-toggle" data-source="content" <?php checked($esfw_badge_enable_content, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>
                <div class="esfw-display-item">
                    <label><?php esc_html_e('Enable Automatic Badges', 'elevatestore-for-woocommerce'); ?>
                        <span
                            class="tooltip"
                            data-tooltip="<?php echo esc_attr__('Turn this on to automatically show badges when products match the selected badge rules.', 'elevatestore-for-woocommerce'); ?>"
                            data-tooltip-pos="right"
                            data-tooltip-length="medium">
                            <span class="dashicons dashicons-editor-help help-icon"></span>
                        </span>
                    </label>
                    <label class="esfw-switch">
                        <input type="checkbox" id="esfw_badge_enable_automatic" name="esfw_badge_enable_automatic" class="esfw-automatic-badse-showhide esfw-global-source-toggle" data-source="automatic" <?php checked($esfw_badge_enable_automatic, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>
            </div>
        </div>

        <div class="esfw-display-card esfw-mt-20 " id="esgfw-automatic-badge-role" style="display:none;">
            <div class="heading-three">
                <?php esc_html_e('Automatic Badge Rules', 'elevatestore-for-woocommerce'); ?>
            </div>
            <p>
                <?php esc_html_e('Automatically display a badge on products that match these conditions.', 'elevatestore-for-woocommerce'); ?>
            </p>
            <div>
                <p id="esfw-automatic-rule-error" class="esfw-badge-auto-error" style="display:none; color:#d63638; font-weight:600;">
                    <?php esc_html_e('Only one automatic badge rule can be active at a time. Turn off the current one first.', 'elevatestore-for-woocommerce'); ?>
                </p>
            </div>

            <div class="esfw-display-list">
                <div class="esfw-display-item">
                    <label><?php esc_html_e('Sale Badge', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_badge_rule_sale" class="esfw-automatic-rule-checkbox" <?php checked($esfw_badge_rule_sale, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>

                </div>

                <div class="esfw-display-item">
                    <label><?php esc_html_e('New Arrival Badge', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_badge_rule_new_arrival" id="esfw_badge_rule_new_arrival_toggle" class="esfw-automatic-rule-checkbox" <?php checked($esfw_badge_rule_new_arrival, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>

                <div class="esfw-display-item">
                    <label><?php esc_html_e('Featured Badge', 'elevatestore-for-woocommerce'); ?>
                        <span class="tooltip" data-tooltip="<?php echo esc_attr__('Shows automatically on products marked as Featured (Product edit screen -> Catalog visibility -> Featured).', 'elevatestore-for-woocommerce'); ?>" data-tooltip-pos="right" data-tooltip-length="medium">
                            <span class="dashicons dashicons-editor-help help-icon"></span>
                        </span>
                    </label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_badge_rule_featured" class="esfw-automatic-rule-checkbox" <?php checked($esfw_badge_rule_featured, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>

                <div class="esfw-display-item">
                    <label><?php esc_html_e('Best Seller Badge', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_badge_rule_best_seller" class="esfw-automatic-rule-checkbox" <?php checked($esfw_badge_rule_best_seller, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>

                <div class="esfw-display-item">
                    <label><?php esc_html_e('Low Stock Badge', 'elevatestore-for-woocommerce'); ?>
                        <span
                            class="tooltip"
                            data-tooltip="<?php echo esc_attr__('Shows automatically when a product\'s stock quantity drops to or below your WooCommerce "Low stock threshold" (Settings -> Products -> Inventory). Requires "Manage stock?" to be enabled on the product.', 'elevatestore-for-woocommerce'); ?>"
                            data-tooltip-pos="right"
                            data-tooltip-length="medium">
                            <span class="dashicons dashicons-editor-help help-icon"></span>
                        </span>
                    </label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_badge_rule_low_stock" class="esfw-automatic-rule-checkbox" <?php checked($esfw_badge_rule_low_stock, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>

                <div class="esfw-display-item">
                    <label><?php esc_html_e('Out of Stock Badge', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_badge_rule_out_of_stock" class="esfw-automatic-rule-checkbox" <?php checked($esfw_badge_rule_out_of_stock, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>

                <div class="esfw-display-item">
                    <label><?php esc_html_e('Trending Badge', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_badge_rule_trending" class="esfw-automatic-rule-checkbox" <?php checked($esfw_badge_rule_trending, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>

                <div class="esfw-display-item">
                    <label><?php esc_html_e('Recently Added Badge', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_badge_rule_recently_added" class="esfw-automatic-rule-checkbox" <?php checked($esfw_badge_rule_recently_added, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>

                <div class="esfw-display-item">
                    <label><?php esc_html_e('Popular Badge', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_badge_rule_popular" class="esfw-automatic-rule-checkbox" <?php checked($esfw_badge_rule_popular, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>
            </div>
        </div>
    </div>

    <!-- Display Locations -->
    <div
        class="esfw-settings-box esfw-tab-content<?php echo isset($esfw_active_tab) && $esfw_active_tab === 'badge-display-locations' ? ' active' : ''; ?>"
        id="badge-display-locations">
        <div class="esfw-display-card">
            <div class="heading-three">
                <?php esc_html_e('Where to Show Badges', 'elevatestore-for-woocommerce'); ?>
            </div>
            <p>
                <?php esc_html_e('Choose where badges are allowed to appear across your store.', 'elevatestore-for-woocommerce'); ?>
            </p>
            <div class="esfw-display-list">
                <div class="esfw-display-item">
                    <label><?php esc_html_e('Shop Page', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_badge_location_shop" <?php checked($esfw_badge_location_shop, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>

                <div class="esfw-display-item">
                    <label><?php esc_html_e('Category Page', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_badge_location_category" <?php checked($esfw_badge_location_category, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>

                <div class="esfw-display-item">
                    <label><?php esc_html_e('Product Page', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_badge_location_product" <?php checked($esfw_badge_location_product, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>

                <div class="esfw-display-item">
                    <label><?php esc_html_e('Related Products', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_badge_location_related" <?php checked($esfw_badge_location_related, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>

            </div>
        </div>

    </div>

    <!-- Badge Appearance -->
    <div
        class="esfw-settings-box esfw-tab-content<?php echo isset($esfw_active_tab) && $esfw_active_tab === 'badge-appearance' ? ' active' : ''; ?>"
        id="badge-appearance">

        <!-- Badge Content Type: Text vs Image -->
        <div class="esfw-display-card esfw-mt-20 esfw-badge-display" id="esfw-badge-content-wrapper">
            <div class="esfw-badge-subsection" id="esfw-image-source-wrapper">
                <div class="heading-three"><?php esc_html_e('Badge Content Type', 'elevatestore-for-woocommerce'); ?></div>
                <p><?php esc_html_e('Use a colored text badge, or swap in a graphic image badge instead.', 'elevatestore-for-woocommerce'); ?></p>

                <div id="esfw-automatic-locked-notice" class="esfw-locked-notice" style="display:none;">
                    <span class="dashicons dashicons-info-outline"></span>
                    <span><?php esc_html_e('These settings are available when Automatic Badge is turned off.', 'elevatestore-for-woocommerce'); ?></span>
                </div>

                <div id="esfw-content-disabled-notice" class="esfw-locked-notice" style="display:none;">
                    <span class="dashicons dashicons-info-outline"></span>
                    <span><?php esc_html_e('Badge Content is currently disabled. Turn on "Enable Badge Content" under Badge Sources in General Settings to unlock and use these settings.', 'elevatestore-for-woocommerce'); ?></span>
                </div>

                <div class="esfw-radio-row">
                    <label class="esfw-radio-option">
                        <input type="radio" name="esfw_badge_type" value="text" id="esfw_badge_type_text" class="esfw-radio-input" <?php checked($esfw_badge_type, 'text'); ?>>
                        <span class="esfw-radio-card">
                            <span class="esfw-radio-icon dashicons dashicons-editor-textcolor"></span>
                            <span class="esfw-radio-card-text">
                                <span class="esfw-radio-card-title"><?php esc_html_e('Text Badge', 'elevatestore-for-woocommerce'); ?></span>
                                <span class="esfw-radio-card-desc"><?php esc_html_e('A colored label with your own text', 'elevatestore-for-woocommerce'); ?></span>
                            </span>
                            <span class="esfw-radio-check dashicons dashicons-yes-alt"></span>
                        </span>
                    </label>
                    <label class="esfw-radio-option">
                        <input type="radio" name="esfw_badge_type" value="image" id="esfw_badge_type_image" class="esfw-radio-input" <?php checked($esfw_badge_type, 'image'); ?>>
                        <span class="esfw-radio-card">
                            <span class="esfw-radio-icon dashicons dashicons-format-image"></span>
                            <span class="esfw-radio-card-text">
                                <span class="esfw-radio-card-title"><?php esc_html_e('Image Badge', 'elevatestore-for-woocommerce'); ?></span>
                                <span class="esfw-radio-card-desc"><?php esc_html_e('Upload your own graphic instead', 'elevatestore-for-woocommerce'); ?></span>
                            </span>
                            <span class="esfw-radio-check dashicons dashicons-yes-alt"></span>
                        </span>
                    </label>
                </div>
            </div>

            <div id="esfw-badge-text-setting" class="esfw-badge-text-setting">
                <hr class="esfw-badge-divider">

                <input type="hidden" name="esfw_text_content_tab" id="esfw_text_content_tab" value="design">

                <!-- Design / Text sub-tabs -->
                <div class="esfw-subtabs" id="esfw-text-content-subtabs">
                    <button type="button" class="esfw-subtab active" data-subtab-target="esfw-text-design-panel">

                        <?php esc_html_e('Badge Designs', 'elevatestore-for-woocommerce'); ?>
                    </button>
                    <button type="button" class="esfw-subtab" data-subtab-target="esfw-text-fields-panel">

                        <?php esc_html_e('Badge Text', 'elevatestore-for-woocommerce'); ?>
                    </button>
                </div>

                <!-- Panel 1: Designs -->
                <div id="esfw-text-design-panel" class="esfw-subtab-panel active">
                    <div class="badge-style-wrapper">
                        <?php foreach (ESFW_Product_Badge::get_badge_design_keys() as $esfw_design_key) :
                            $esfw_defaults = ESFW_Product_Badge::BADGE_DESIGN_DEFAULTS[$esfw_design_key];
                            $esfw_svg = ESFW_Product_Badge::get_badge_design_svg(
                                $esfw_design_key,
                                $esfw_badge_text ? $esfw_badge_text : 'Sale',
                                $esfw_defaults['bg'],
                                $esfw_defaults['text']
                            );
                        ?>
                            <label class="badge-style premium-images">
                                <input type="radio" name="esfw_badge_style" value="<?php echo esc_attr($esfw_design_key); ?>"
                                    data-default-bg="<?php echo esc_attr($esfw_defaults['bg']); ?>"
                                    data-default-color="<?php echo esc_attr($esfw_defaults['text']); ?>"
                                    <?php checked($esfw_badge_style, $esfw_design_key); ?>>
                                <span class="esfw-badge-design-preview esfw-badge-design-<?php echo esc_attr($esfw_design_key); ?>">
                                    <?php echo $esfw_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- generated from trusted plugin SVG templates. 
                                    ?>
                                    <span class="esfw-badge-design-live-text" aria-hidden="true"><?php echo esc_html($esfw_badge_text ? $esfw_badge_text : 'Sale'); ?></span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Panel 2: Badge Text + Colors -->
                <div id="esfw-text-fields-panel" class="esfw-subtab-panel">

                    <div class="esfw-setting-row esfw-mt-20" id="esfw-badge-text-row">
                        <label>
                            <?php esc_html_e('Badge Text', 'elevatestore-for-woocommerce'); ?>
                            <span
                                class="tooltip"
                                data-tooltip="<?php echo esc_attr__('Enter the text you want to display on the badge', 'elevatestore-for-woocommerce'); ?>"
                                data-tooltip-pos="right"
                                data-tooltip-length="medium">
                                <span class="dashicons dashicons-editor-help help-icon"></span>
                            </span>
                        </label>
                        <input
                            type="text"
                            name="esfw_badge_text"
                            id="esfw_badge_text"
                            value="<?php echo esc_attr($esfw_badge_text); ?>"
                            class="regular-text badge-content-text">
                    </div>

                    <div class="esfw-color-pair-row" id="esfw-color-pair-row" style="display: flex; justify-content:space-evenly;">
                        <div class="esfw-setting-row esfw-color-setting" id="esfw-badge-bg-row">
                            <label><?php esc_html_e('Background Color', 'elevatestore-for-woocommerce'); ?></label>
                            <span class="esfw-color-field">
                                <input
                                    type="color"
                                    name="esfw_badge_bg_color"
                                    id="esfw_badge_bg_color"
                                    value="<?php echo esc_attr($esfw_badge_bg_color); ?>"
                                    class="esfw-color-input">
                                <span class="esfw-color-hex"><?php echo esc_html($esfw_badge_bg_color); ?></span>
                            </span>

                        </div>

                        <div class="esfw-setting-row esfw-color-setting">
                            <label><?php esc_html_e('Text Color', 'elevatestore-for-woocommerce'); ?></label>
                            <span class="esfw-color-field">
                                <input
                                    type="color"
                                    name="esfw_badge_text_color"
                                    id="esfw_badge_text_color"
                                    value="<?php echo esc_attr($esfw_badge_text_color); ?>"
                                    class="esfw-color-input">
                                <span class="esfw-color-hex"><?php echo esc_html($esfw_badge_text_color); ?></span>
                            </span>
                        </div>
                        <div class="esfw-lf-field esfw-lf-field-toggle" id="esfw-badge-shadow">
                            <label><?php esc_html_e('Badge Shadow', 'elevatestore-for-woocommerce'); ?></label>
                            <label class="esfw-switch">
                                <input type="checkbox" name="esfw_badge_shadow" id="esfw_badge_shadow" <?php checked($esfw_badge_shadow, 'yes'); ?>>
                                <span class="esfw-slider"></span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Panel 3: Custome Image Upload -->
            <div id="esfw-badge-image-settings" class="esfw-badge-image-settings">
                <hr class="esfw-badge-divider">

                <input type="hidden" name="esfw_badge_image_source" value="custom">

                <div class="esfw-badge-subsection">
                    <div class="heading-four"><?php esc_html_e('Custom Image', 'elevatestore-for-woocommerce'); ?></div>
                    <p class="description"><?php esc_html_e('Upload the image you want to use for this badge.', 'elevatestore-for-woocommerce'); ?></p>
                </div>

                <div id="esfw-custom-image-locked-notice" class="esfw-locked-notice" style="display:none;">
                    <span class="dashicons dashicons-info-outline"></span>
                    <span><?php esc_html_e('These settings are available when Automatic Badge is turned off.', 'elevatestore-for-woocommerce'); ?></span>
                </div>

                <div id="esfw-badge-custom-upload" class="esfw-badge-custom-upload-card">
                    <input type="hidden" name="esfw_badge_custom_image_id" id="esfw_badge_custom_image_id" value="<?php echo esc_attr($esfw_badge_custom_image_id); ?>">

                    <div id="esfw-badge-custom-preview" class="esfw-badge-custom-preview<?php echo $esfw_badge_custom_image_url ? '' : ' esfw-is-empty'; ?>">
                        <?php if ($esfw_badge_custom_image_url) : ?>
                            <img src="<?php echo esc_url($esfw_badge_custom_image_url); ?>" alt="">
                        <?php endif; ?>
                    </div>

                    <p class="esfw-upload-actions">
                        <button type="button" class="button" id="esfw-badge-upload-btn" <?php echo $esfw_badge_custom_image_id ? ' style="display:none;"' : ''; ?>>
                            <?php esc_html_e('Upload Badge', 'elevatestore-for-woocommerce'); ?>
                        </button>
                        <button type="button" class="button" id="esfw-badge-replace-btn" <?php echo $esfw_badge_custom_image_id ? '' : ' style="display:none;"'; ?>>
                            <?php esc_html_e('Replace Badge', 'elevatestore-for-woocommerce'); ?>
                        </button>
                        <button type="button" class="button" id="esfw-badge-remove-btn" <?php echo $esfw_badge_custom_image_id ? '' : ' style="display:none;"'; ?>>
                            <?php esc_html_e('Remove Badge', 'elevatestore-for-woocommerce'); ?>
                        </button>
                    </p>

                    <p class="description">
                        <?php esc_html_e('Supported: SVG, PNG, WebP, JPEG', 'elevatestore-for-woocommerce'); ?><br>
                        <?php esc_html_e('Recommended: 256×256 transparent image', 'elevatestore-for-woocommerce'); ?>
                    </p>

                    <p class="esfw-upload-error" id="esfw-badge-upload-error" style="display:none;"></p>
                </div>

                <hr class="esfw-badge-divider">
            </div>
        </div>

        <!-- Badge Look & Feel -->
        <div class="esfw-display-card esfw-mt-20">
            <div class="heading-three"><?php esc_html_e('Look & Feel', 'elevatestore-for-woocommerce'); ?></div>
            <p><?php esc_html_e('Choose how your badge looks and where it appears on your products.', 'elevatestore-for-woocommerce'); ?></p>

            <div class="esfw-lf-grid">

                <div class="esfw-lf-field" id="esfw-badge-apply-field">
                    <label for="esfw_badge_apply">
                        <?php esc_html_e('Apply', 'elevatestore-for-woocommerce'); ?>
                        <span
                            class="tooltip"
                            data-tooltip="<?php echo esc_attr__('Select where you want this badge to appear on your products.', 'elevatestore-for-woocommerce'); ?>"
                            data-tooltip-pos="right"
                            data-tooltip-length="medium">
                            <span class="dashicons dashicons-editor-help help-icon"></span>
                        </span>
                    </label>
                    <select name="esfw_badge_apply" id="esfw_badge_apply">
                        <option value="all" <?php selected($esfw_badge_apply, 'all'); ?>><?php esc_html_e('All Products', 'elevatestore-for-woocommerce'); ?></option>
                        <option value="sale" <?php selected($esfw_badge_apply, 'sale'); ?>><?php esc_html_e('On Sale', 'elevatestore-for-woocommerce'); ?></option>
                        <option value="new_arrival" <?php selected($esfw_badge_apply, 'new_arrival'); ?>><?php esc_html_e('New Arrival', 'elevatestore-for-woocommerce'); ?></option>
                        <option value="featured" <?php selected($esfw_badge_apply, 'featured'); ?>><?php esc_html_e('Featured', 'elevatestore-for-woocommerce'); ?></option>
                        <option value="best_seller" <?php selected($esfw_badge_apply, 'best_seller'); ?>><?php esc_html_e('Best Seller', 'elevatestore-for-woocommerce'); ?></option>
                        <option value="low_stock" <?php selected($esfw_badge_apply, 'low_stock'); ?>><?php esc_html_e('Low Stock', 'elevatestore-for-woocommerce'); ?></option>
                        <option value="out_of_stock" <?php selected($esfw_badge_apply, 'out_of_stock'); ?>><?php esc_html_e('Out of Stock', 'elevatestore-for-woocommerce'); ?></option>
                        <option value="trending" <?php selected($esfw_badge_apply, 'trending'); ?>><?php esc_html_e('Trending', 'elevatestore-for-woocommerce'); ?></option>
                        <option value="recently_added" <?php selected($esfw_badge_apply, 'recently_added'); ?>><?php esc_html_e('Recently Added', 'elevatestore-for-woocommerce'); ?></option>
                        <option value="popular" <?php selected($esfw_badge_apply, 'popular'); ?>><?php esc_html_e('Popular', 'elevatestore-for-woocommerce'); ?></option>
                    </select>
                </div>
                <div class="esfw-lf-field">
                    <label for="esfw_badge_size"><?php esc_html_e('Badge Size', 'elevatestore-for-woocommerce'); ?></label>
                    <select name="esfw_badge_size" id="esfw_badge_size">
                        <option value="small" <?php selected($esfw_badge_size, 'small'); ?>><?php esc_html_e('Small', 'elevatestore-for-woocommerce'); ?></option>
                        <option value="medium" <?php selected($esfw_badge_size, 'medium'); ?>><?php esc_html_e('Medium', 'elevatestore-for-woocommerce'); ?></option>
                        <option value="large" <?php selected($esfw_badge_size, 'large'); ?>><?php esc_html_e('Large', 'elevatestore-for-woocommerce'); ?></option>
                    </select>
                </div>

                <div class="esfw-lf-field">
                    <label for="esfw_badge_position"><?php esc_html_e('Badge Position', 'elevatestore-for-woocommerce'); ?></label>
                    <select name="esfw_badge_position" id="esfw_badge_position">
                        <option value="top-left" <?php selected($esfw_badge_position, 'top-left'); ?>><?php esc_html_e('Top Left', 'elevatestore-for-woocommerce'); ?></option>
                        <option value="top-right" <?php selected($esfw_badge_position, 'top-right'); ?>><?php esc_html_e('Top Right', 'elevatestore-for-woocommerce'); ?></option>
                        <option value="bottom-left" <?php selected($esfw_badge_position, 'bottom-left'); ?>><?php esc_html_e('Bottom Left', 'elevatestore-for-woocommerce'); ?></option>
                        <option value="bottom-right" <?php selected($esfw_badge_position, 'bottom-right'); ?>><?php esc_html_e('Bottom Right', 'elevatestore-for-woocommerce'); ?></option>
                    </select>
                </div>

                <div class="esfw-lf-field">
                    <label for="esfw_badge_animation"><?php esc_html_e('Badge Animation', 'elevatestore-for-woocommerce'); ?></label>
                    <select name="esfw_badge_animation" id="esfw_badge_animation">
                        <option value="none" <?php selected($esfw_badge_animation, 'none'); ?>><?php esc_html_e('None', 'elevatestore-for-woocommerce'); ?></option>
                        <option value="fade" <?php selected($esfw_badge_animation, 'fade'); ?>><?php esc_html_e('Fade', 'elevatestore-for-woocommerce'); ?></option>
                        <option value="bounce" <?php selected($esfw_badge_animation, 'bounce'); ?>><?php esc_html_e('Bounce', 'elevatestore-for-woocommerce'); ?></option>
                        <option value="pulse" <?php selected($esfw_badge_animation, 'pulse'); ?>><?php esc_html_e('Pulse', 'elevatestore-for-woocommerce'); ?></option>
                    </select>
                </div>


            </div>
        </div>
    </div>


    <!-- Scheduling -->
    <div
        class="esfw-settings-box esfw-tab-content<?php echo isset($esfw_active_tab) && $esfw_active_tab === 'badge-scheduling' ? ' active' : ''; ?>"
        id="badge-scheduling">
        <div class="esfw-display-card">
            <div class="heading-three">
                <?php esc_html_e('Badge Scheduling', 'elevatestore-for-woocommerce'); ?>
            </div>

            <p>
                <?php esc_html_e('Set a start and end date to control when your badges are displayed.', 'elevatestore-for-woocommerce'); ?>
            </p>

            <div class="esfw-setting-row esfw-display-item">
                <label>
                    <?php esc_html_e('Enable Scheduling', 'elevatestore-for-woocommerce'); ?>
                </label>

                <label class="esfw-switch">
                    <input
                        type="checkbox"
                        name="esfw_badge_schedule_enabled"
                        id="esfw_badge_schedule_enabled"
                        <?php checked($esfw_badge_schedule_enabled, 'yes'); ?>>
                    <span class="esfw-slider"></span>
                </label>
            </div>

            <div
                id="esfw-badge-schedule-fields"
                class="esfw-badge-schedule-fields">
                <p class="description">
                    <?php esc_html_e('Your badge will show at the Start Date/Time and hide at the End Date/Time automatically.', 'elevatestore-for-woocommerce'); ?>
                </p>
                <p class="description">
                    <?php
                    $esfw_site_timezone = get_option('timezone_string');

                    if (empty($esfw_site_timezone)) {
                        $esfw_site_timezone = 'UTC';
                    }

                    $esfw_current_timestamp = current_time('timestamp');
                    $esfw_current_date_time = date_i18n('M j, Y g:i A', $esfw_current_timestamp);

                    printf(
                        /* translators: 1: WordPress timezone, 2: Current date and time. */
                        esc_html__(
                            'Schedule times follow your WordPress timezone: %1$s (%2$s).',
                            'elevatestore-for-woocommerce'
                        ),
                        esc_html($esfw_site_timezone),
                        esc_html($esfw_current_date_time)
                    );
                    ?>
                </p>

                <div style="display: flex; justify-content:flex-end; align-items:end;">
                    <div class="esfw-badge-schedule-header">
                        <div class="esfw-setting-row">
                            <label>
                                <?php esc_html_e('Current Status', 'elevatestore-for-woocommerce'); ?>

                                <span
                                    class="tooltip"
                                    data-tooltip="<?php echo esc_attr__('Shows whether your badge schedule is currently active, waiting to start, or has ended.', 'elevatestore-for-woocommerce'); ?>"
                                    data-tooltip-pos="left"
                                    data-tooltip-length="medium">
                                    <span class="dashicons dashicons-editor-help help-icon"></span>
                                </span>
                            </label>

                            <span
                                id="esfw-badge-schedule-status"
                                class="esfw-badge-schedule-status esfw-badge-schedule-status-<?php echo esc_attr($esfw_badge_schedule_status); ?>">
                                <?php
                                $esfw_status_labels = [
                                    'active'    => __('Active', 'elevatestore-for-woocommerce'),
                                    'scheduled' => __('Scheduled', 'elevatestore-for-woocommerce'),
                                    'expired'   => __('Expired', 'elevatestore-for-woocommerce'),
                                ];

                                echo esc_html($esfw_status_labels[$esfw_badge_schedule_status]);
                                ?>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="esfw-badge-schedule-time">
                    <div class="esfw-setting-row">
                        <label>
                            <?php esc_html_e('Start Date', 'elevatestore-for-woocommerce'); ?>
                        </label>

                        <input
                            type="datetime-local"
                            name="esfw_badge_schedule_start"
                            id="esfw_badge_schedule_start"
                            value="<?php echo esc_attr($esfw_badge_schedule_start); ?>">
                    </div>

                    <div class="esfw-setting-row">
                        <label>
                            <?php esc_html_e('End Date', 'elevatestore-for-woocommerce'); ?>
                        </label>

                        <input
                            type="datetime-local"
                            name="esfw_badge_schedule_end"
                            id="esfw_badge_schedule_end"
                            value="<?php echo esc_attr($esfw_badge_schedule_end); ?>">
                    </div>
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