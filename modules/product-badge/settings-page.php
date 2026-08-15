<?php

if (!defined('ABSPATH')) {
    exit;
}

$esfw_product_badge = get_option('esfw_product_badge', 'no');

$esfw_badge_enable_manual = get_option('esfw_badge_enable_manual', 'yes');
$esfw_badge_enable_automatic = get_option('esfw_badge_enable_automatic', 'yes');
$esfw_badge_enable_custom_text = get_option('esfw_badge_enable_custom_text', 'no');
$esfw_badge_enable_dynamic = get_option('esfw_badge_enable_dynamic', 'no');

$esfw_badge_rule_sale = get_option('esfw_badge_rule_sale', 'yes');
$esfw_badge_rule_new_arrival = get_option('esfw_badge_rule_new_arrival', 'yes');
$esfw_badge_rule_featured = get_option('esfw_badge_rule_featured', 'no');
$esfw_badge_rule_best_seller = get_option('esfw_badge_rule_best_seller', 'no');
$esfw_badge_rule_low_stock = get_option('esfw_badge_rule_low_stock', 'no');
$esfw_badge_rule_out_of_stock = get_option('esfw_badge_rule_out_of_stock', 'yes');
$esfw_badge_rule_limited_stock = get_option('esfw_badge_rule_limited_stock', 'no');
$esfw_badge_rule_trending = get_option('esfw_badge_rule_trending', 'no');
$esfw_badge_rule_recently_added = get_option('esfw_badge_rule_recently_added', 'no');
$esfw_badge_rule_popular = get_option('esfw_badge_rule_popular', 'no');

$esfw_badge_location_shop = get_option('esfw_badge_location_shop', 'yes');
$esfw_badge_location_category = get_option('esfw_badge_location_category', 'yes');
$esfw_badge_location_product = get_option('esfw_badge_location_product', 'yes');
$esfw_badge_location_search = get_option('esfw_badge_location_search', 'no');
$esfw_badge_location_related = get_option('esfw_badge_location_related', 'no');
$esfw_badge_location_upsells = get_option('esfw_badge_location_upsells', 'no');
$esfw_badge_location_cross_sells = get_option('esfw_badge_location_cross_sells', 'no');
$esfw_badge_location_cart = get_option('esfw_badge_location_cart', 'no');
$esfw_badge_location_checkout = get_option('esfw_badge_location_checkout', 'no');

$esfw_badge_text = get_option('esfw_badge_text', 'Sale');
$esfw_badge_bg_color = get_option('esfw_badge_bg_color', '#7c3aed');
$esfw_badge_text_color = get_option('esfw_badge_text_color', '#ffffff');
$esfw_badge_shape = get_option('esfw_badge_shape', 'rounded-rectangle');
$esfw_badge_position = get_option('esfw_badge_position', 'top-left');
$esfw_badge_size = get_option('esfw_badge_size', 'medium');
$esfw_badge_animation = get_option('esfw_badge_animation', 'none');
$esfw_badge_shadow = get_option('esfw_badge_shadow', 'no');

$esfw_badge_hide_mobile = get_option('esfw_badge_hide_mobile', 'no');
$esfw_badge_hide_logged_out = get_option('esfw_badge_hide_logged_out', 'no');
$esfw_badge_hide_out_of_stock = get_option('esfw_badge_hide_out_of_stock', 'no');
$esfw_badge_show_multiple = get_option('esfw_badge_show_multiple', 'yes');
$esfw_badge_priority = get_option('esfw_badge_priority', 1);

$esfw_badge_type = get_option('esfw_badge_type', 'text');
$esfw_badge_image_source = get_option('esfw_badge_image_source', 'builtin');
$esfw_badge_builtin_image = get_option('esfw_badge_builtin_image', 'sale.svg');
$esfw_badge_custom_image_id = absint(get_option('esfw_badge_custom_image_id', 0));
$esfw_badge_custom_image_url = $esfw_badge_custom_image_id ? wp_get_attachment_image_url($esfw_badge_custom_image_id, 'thumbnail') : '';
$esfw_badge_image_width = get_option('esfw_badge_image_width', 'medium');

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
            <span style="color: #7c3aed;">  (Coming soon)</span>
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
            class="esfw-tab active"
            data-tab="badge-general-settings">
            <?php esc_html_e('General Settings', 'elevatestore-for-woocommerce'); ?>
        </button>

        <button
            type="button"
            class="esfw-tab"
            data-tab="badge-display-locations">
            <?php esc_html_e('Display Locations', 'elevatestore-for-woocommerce'); ?>
        </button>

        <button
            type="button"
            class="esfw-tab"
            data-tab="badge-appearance">
            <?php esc_html_e('Badge Appearance', 'elevatestore-for-woocommerce'); ?>
        </button>

        <button
            type="button"
            class="esfw-tab"
            data-tab="badge-advanced">
            <?php esc_html_e('Advanced', 'elevatestore-for-woocommerce'); ?>
        </button>

        <button
            type="button"
            class="esfw-tab"
            data-tab="badge-scheduling">
            <?php esc_html_e('Scheduling', 'elevatestore-for-woocommerce'); ?>
        </button>
    </div>

    <!-- General Settings -->
    <div
        class="esfw-settings-box esfw-tab-content active"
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
                    <label><?php esc_html_e('Enable Manual Badges', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_badge_enable_manual" <?php checked($esfw_badge_enable_manual, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>

                <div class="esfw-display-item">
                    <label><?php esc_html_e('Enable Automatic Badges', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_badge_enable_automatic" <?php checked($esfw_badge_enable_automatic, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>

                <div class="esfw-display-item">
                    <label><?php esc_html_e('Enable Custom Badge Text', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_badge_enable_custom_text" <?php checked($esfw_badge_enable_custom_text, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>

                <div class="esfw-display-item">
                    <label>
                        <?php esc_html_e('Enable Dynamic Badges', 'elevatestore-for-woocommerce'); ?>
                        <span
                            class="tooltip"
                            data-tooltip="<?php echo esc_attr__('Dynamic badges (Best Seller, Trending, Recently Added, Popular) are computed from store sales data. Disable to skip these lookups entirely.', 'elevatestore-for-woocommerce'); ?>"
                            data-tooltip-pos="right"
                            data-tooltip-length="medium">
                            <span class="dashicons dashicons-editor-help help-icon"></span>
                        </span>
                    </label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_badge_enable_dynamic" <?php checked($esfw_badge_enable_dynamic, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>
            </div>
        </div>

        <div class="esfw-display-card esfw-mt-20">
            <div class="heading-three">
                <?php esc_html_e('Automatic Badge Rules', 'elevatestore-for-woocommerce'); ?>
            </div>
            <p>
                <?php esc_html_e('Automatically display a badge on products that match these conditions.', 'elevatestore-for-woocommerce'); ?>
            </p>
            <div class="esfw-display-list">
                <div class="esfw-display-item">
                    <label><?php esc_html_e('Sale Badge', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_badge_rule_sale" <?php checked($esfw_badge_rule_sale, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>

                <div class="esfw-display-item">
                    <label><?php esc_html_e('New Arrival Badge', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_badge_rule_new_arrival" <?php checked($esfw_badge_rule_new_arrival, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>

                <div class="esfw-display-item">
                    <label><?php esc_html_e('Featured Badge', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_badge_rule_featured" <?php checked($esfw_badge_rule_featured, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>

                <div class="esfw-display-item">
                    <label><?php esc_html_e('Best Seller Badge', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_badge_rule_best_seller" <?php checked($esfw_badge_rule_best_seller, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>

                <div class="esfw-display-item">
                    <label><?php esc_html_e('Low Stock Badge', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_badge_rule_low_stock" <?php checked($esfw_badge_rule_low_stock, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>

                <div class="esfw-display-item">
                    <label><?php esc_html_e('Out of Stock Badge', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_badge_rule_out_of_stock" <?php checked($esfw_badge_rule_out_of_stock, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>

                <div class="esfw-display-item">
                    <label><?php esc_html_e('Limited Stock Badge', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_badge_rule_limited_stock" <?php checked($esfw_badge_rule_limited_stock, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>

                <div class="esfw-display-item">
                    <label><?php esc_html_e('Trending Badge', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_badge_rule_trending" <?php checked($esfw_badge_rule_trending, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>

                <div class="esfw-display-item">
                    <label><?php esc_html_e('Recently Added Badge', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_badge_rule_recently_added" <?php checked($esfw_badge_rule_recently_added, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>

                <div class="esfw-display-item">
                    <label><?php esc_html_e('Popular Badge', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_badge_rule_popular" <?php checked($esfw_badge_rule_popular, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>
            </div>
        </div>
    </div>

    <!-- Display Locations -->
    <div
        class="esfw-settings-box esfw-tab-content"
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
                    <label><?php esc_html_e('Search Results', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_badge_location_search" <?php checked($esfw_badge_location_search, 'yes'); ?>>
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

                <div class="esfw-display-item">
                    <label><?php esc_html_e('Upsells', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_badge_location_upsells" <?php checked($esfw_badge_location_upsells, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>

                <div class="esfw-display-item">
                    <label><?php esc_html_e('Cross-sells', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_badge_location_cross_sells" <?php checked($esfw_badge_location_cross_sells, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>

                <div class="esfw-display-item">
                    <label><?php esc_html_e('Cart', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_badge_location_cart" <?php checked($esfw_badge_location_cart, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>

                <div class="esfw-display-item">
                    <label><?php esc_html_e('Checkout', 'elevatestore-for-woocommerce'); ?></label>
                    <label class="esfw-switch">
                        <input type="checkbox" name="esfw_badge_location_checkout" <?php checked($esfw_badge_location_checkout, 'yes'); ?>>
                        <span class="esfw-slider"></span>
                    </label>
                </div>
            </div>
        </div>
    </div>

    <!-- Badge Appearance -->
    <div
        class="esfw-settings-box esfw-tab-content"
        id="badge-appearance">
        <!-- Presets -->
        <div class="esfw-display-card esfw-mt-20">
            <div class="heading-three"><?php esc_html_e('Presets', 'elevatestore-for-woocommerce'); ?></div>
            <p><?php esc_html_e('One click sets color, shape, size, shadow and animation together to a look that already works. You can still fine-tune anything below afterwards.', 'elevatestore-for-woocommerce'); ?></p>
            <div class="esfw-badge-preset-list">
                <?php
                $esfw_presets = [
                    'classic'  => __('Classic', 'elevatestore-for-woocommerce'),
                    'modern'   => __('Modern', 'elevatestore-for-woocommerce'),
                    'minimal'  => __('Minimal', 'elevatestore-for-woocommerce'),
                    'luxury'   => __('Luxury', 'elevatestore-for-woocommerce'),
                    'bold'     => __('Bold', 'elevatestore-for-woocommerce'),
                    'glass'    => __('Glass', 'elevatestore-for-woocommerce'),
                    'gradient' => __('Gradient', 'elevatestore-for-woocommerce'),
                    'dark'     => __('Dark', 'elevatestore-for-woocommerce'),
                    'outline'  => __('Outline', 'elevatestore-for-woocommerce'),
                ];

                foreach ($esfw_presets as $esfw_preset_key => $esfw_preset_label) :
                ?>
                    <button
                        type="button"
                        class="esfw-badge-preset-btn"
                        data-preset="<?php echo esc_attr($esfw_preset_key); ?>">
                        <?php echo esc_html($esfw_preset_label); ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Badge Content Type: Text vs Image -->
        <div class="esfw-display-card esfw-mt-20">
            <div class="esfw-badge-subsection">
                <div class="heading-three"><?php esc_html_e('Badge Content Type', 'elevatestore-for-woocommerce'); ?></div>
                <p><?php esc_html_e('Use a colored text badge, or swap in a graphic image badge instead.', 'elevatestore-for-woocommerce'); ?></p>

                <div class="esfw-radio-row">
                    <label class="esfw-radio-option">
                        <input type="radio" name="esfw_badge_type" value="text" id="esfw_badge_type_text" <?php checked($esfw_badge_type, 'text'); ?>>
                        <?php esc_html_e('Text Badge', 'elevatestore-for-woocommerce'); ?>
                    </label>
                    <label class="esfw-radio-option">
                        <input type="radio" name="esfw_badge_type" value="image" id="esfw_badge_type_image" <?php checked($esfw_badge_type, 'image'); ?>>
                        <?php esc_html_e('Image Badge', 'elevatestore-for-woocommerce'); ?>
                    </label>
                </div>
            </div>

            <div id="esfw-badge-image-settings" class="esfw-badge-image-settings">
                <hr class="esfw-badge-divider">

                <div class="esfw-badge-subsection">
                    <div class="heading-four"><?php esc_html_e('Image Source', 'elevatestore-for-woocommerce'); ?></div>
                    <div class="esfw-radio-row">
                        <label class="esfw-radio-option">
                            <input type="radio" name="esfw_badge_image_source" value="builtin" id="esfw_badge_image_source_builtin" <?php checked($esfw_badge_image_source, 'builtin'); ?>>
                            <?php esc_html_e('Built-in Badge', 'elevatestore-for-woocommerce'); ?>
                        </label>
                        <label class="esfw-radio-option">
                            <input type="radio" name="esfw_badge_image_source" value="custom" id="esfw_badge_image_source_custom" <?php checked($esfw_badge_image_source, 'custom'); ?>>
                            <?php esc_html_e('Custom Upload', 'elevatestore-for-woocommerce'); ?>
                        </label>
                    </div>
                </div>

                <hr class="esfw-badge-divider">

                <div id="esfw-badge-builtin-gallery" class="esfw-badge-image-gallery">
                    <?php foreach (ESFW_Product_Badge::get_builtin_images() as $esfw_image_file => $esfw_image_label) : ?>
                        <label class="esfw-badge-image-card<?php echo $esfw_badge_builtin_image === $esfw_image_file ? ' selected' : ''; ?>">
                            <input
                                type="radio"
                                name="esfw_badge_builtin_image"
                                value="<?php echo esc_attr($esfw_image_file); ?>"
                                <?php checked($esfw_badge_builtin_image, $esfw_image_file); ?>>
                            <span class="esfw-badge-image-card-check dashicons dashicons-yes-alt" aria-hidden="true"></span>
                            <span class="esfw-badge-image-card-thumb">
                                <img src="<?php echo esc_url(ESFW_URL . 'assets/images/badges/' . $esfw_image_file); ?>" alt="" loading="lazy">
                            </span>
                            <span class="esfw-badge-image-card-label"><?php echo esc_html($esfw_image_label); ?></span>
                        </label>
                    <?php endforeach; ?>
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

                <!-- ***************** Remove this image width ************* -->
                <div class="esfw-setting-row">
                    <label><?php esc_html_e('Image Width', 'elevatestore-for-woocommerce'); ?></label>
                    <select name="esfw_badge_image_width" id="esfw_badge_image_width">
                        <option value="small" <?php selected($esfw_badge_image_width, 'small'); ?>><?php esc_html_e('Small', 'elevatestore-for-woocommerce'); ?></option>
                        <option value="medium" <?php selected($esfw_badge_image_width, 'medium'); ?>><?php esc_html_e('Medium', 'elevatestore-for-woocommerce'); ?></option>
                        <option value="large" <?php selected($esfw_badge_image_width, 'large'); ?>><?php esc_html_e('Large', 'elevatestore-for-woocommerce'); ?></option>
                        <option value="auto" <?php selected($esfw_badge_image_width, 'auto'); ?>><?php esc_html_e('Auto', 'elevatestore-for-woocommerce'); ?></option>
                    </select>
                </div>
            </div>
        </div>

        <div class="esfw-setting-row esfw-mt-20">
            <label>
                <?php esc_html_e('Badge Text', 'elevatestore-for-woocommerce'); ?>
                <span
                    class="tooltip"
                    data-tooltip="<?php echo esc_attr__('Used as the text for the automatic Sale badge and the manual Sale badge type.', 'elevatestore-for-woocommerce'); ?>"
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
                class="regular-text">
        </div>

        <div class="esfw-setting-row">
            <label><?php esc_html_e('Badge Background Color', 'elevatestore-for-woocommerce'); ?></label>
            <input
                type="color"
                name="esfw_badge_bg_color"
                id="esfw_badge_bg_color"
                value="<?php echo esc_attr($esfw_badge_bg_color); ?>"
                class="esfw-color-input">
        </div>

        <div class="esfw-setting-row">
            <label><?php esc_html_e('Badge Text Color', 'elevatestore-for-woocommerce'); ?></label>
            <input
                type="color"
                name="esfw_badge_text_color"
                id="esfw_badge_text_color"
                value="<?php echo esc_attr($esfw_badge_text_color); ?>"
                class="esfw-color-input">
        </div>

        <div class="esfw-setting-row">
            <label>
                <?php esc_html_e('Badge Shape', 'elevatestore-for-woocommerce'); ?>
                <span
                    class="tooltip"
                    data-tooltip="<?php echo esc_attr__('Circle automatically switches to Pill for longer text so it never looks broken.', 'elevatestore-for-woocommerce'); ?>"
                    data-tooltip-pos="right"
                    data-tooltip-length="medium">
                    <span class="dashicons dashicons-editor-help help-icon"></span>
                </span>
            </label>
            <select name="esfw_badge_shape" id="esfw_badge_shape">
                <option value="rounded-rectangle" <?php selected($esfw_badge_shape, 'rounded-rectangle'); ?>><?php esc_html_e('Rounded Rectangle', 'elevatestore-for-woocommerce'); ?></option>
                <option value="rectangle" <?php selected($esfw_badge_shape, 'rectangle'); ?>><?php esc_html_e('Rectangle', 'elevatestore-for-woocommerce'); ?></option>
                <option value="pill" <?php selected($esfw_badge_shape, 'pill'); ?>><?php esc_html_e('Pill', 'elevatestore-for-woocommerce'); ?></option>
                <option value="circle" <?php selected($esfw_badge_shape, 'circle'); ?>><?php esc_html_e('Circle (short text only)', 'elevatestore-for-woocommerce'); ?></option>
                <option value="ribbon" <?php selected($esfw_badge_shape, 'ribbon'); ?>><?php esc_html_e('Ribbon', 'elevatestore-for-woocommerce'); ?></option>
                <option value="corner-ribbon" <?php selected($esfw_badge_shape, 'corner-ribbon'); ?>><?php esc_html_e('Corner Ribbon', 'elevatestore-for-woocommerce'); ?></option>
                <option value="tag" <?php selected($esfw_badge_shape, 'tag'); ?>><?php esc_html_e('Price Tag', 'elevatestore-for-woocommerce'); ?></option>
                <option value="flag" <?php selected($esfw_badge_shape, 'flag'); ?>><?php esc_html_e('Flag', 'elevatestore-for-woocommerce'); ?></option>
                <option value="diamond" <?php selected($esfw_badge_shape, 'diamond'); ?>><?php esc_html_e('Diamond (short text only)', 'elevatestore-for-woocommerce'); ?></option>
                <option value="hexagon" <?php selected($esfw_badge_shape, 'hexagon'); ?>><?php esc_html_e('Hexagon (short text only)', 'elevatestore-for-woocommerce'); ?></option>
                <option value="outline" <?php selected($esfw_badge_shape, 'outline'); ?>><?php esc_html_e('Outline', 'elevatestore-for-woocommerce'); ?></option>
                <option value="glass" <?php selected($esfw_badge_shape, 'glass'); ?>><?php esc_html_e('Glass', 'elevatestore-for-woocommerce'); ?></option>
            </select>
        </div>

        <div class="esfw-setting-row">
            <label><?php esc_html_e('Badge Size', 'elevatestore-for-woocommerce'); ?></label>
            <select name="esfw_badge_size" id="esfw_badge_size">
                <option value="small" <?php selected($esfw_badge_size, 'small'); ?>><?php esc_html_e('Small', 'elevatestore-for-woocommerce'); ?></option>
                <option value="medium" <?php selected($esfw_badge_size, 'medium'); ?>><?php esc_html_e('Medium', 'elevatestore-for-woocommerce'); ?></option>
                <option value="large" <?php selected($esfw_badge_size, 'large'); ?>><?php esc_html_e('Large', 'elevatestore-for-woocommerce'); ?></option>
            </select>
        </div>

        <div class="esfw-setting-row">
            <label><?php esc_html_e('Badge Position', 'elevatestore-for-woocommerce'); ?></label>
            <select name="esfw_badge_position" id="esfw_badge_position">
                <option value="top-left" <?php selected($esfw_badge_position, 'top-left'); ?>><?php esc_html_e('Top Left', 'elevatestore-for-woocommerce'); ?></option>
                <option value="top-right" <?php selected($esfw_badge_position, 'top-right'); ?>><?php esc_html_e('Top Right', 'elevatestore-for-woocommerce'); ?></option>
                <option value="bottom-left" <?php selected($esfw_badge_position, 'bottom-left'); ?>><?php esc_html_e('Bottom Left', 'elevatestore-for-woocommerce'); ?></option>
                <option value="bottom-right" <?php selected($esfw_badge_position, 'bottom-right'); ?>><?php esc_html_e('Bottom Right', 'elevatestore-for-woocommerce'); ?></option>
            </select>
        </div>

        <div class="esfw-setting-row">
            <label><?php esc_html_e('Badge Animation', 'elevatestore-for-woocommerce'); ?></label>
            <select name="esfw_badge_animation" id="esfw_badge_animation">
                <option value="none" <?php selected($esfw_badge_animation, 'none'); ?>><?php esc_html_e('None', 'elevatestore-for-woocommerce'); ?></option>
                <option value="fade" <?php selected($esfw_badge_animation, 'fade'); ?>><?php esc_html_e('Fade', 'elevatestore-for-woocommerce'); ?></option>
                <option value="bounce" <?php selected($esfw_badge_animation, 'bounce'); ?>><?php esc_html_e('Bounce', 'elevatestore-for-woocommerce'); ?></option>
                <option value="pulse" <?php selected($esfw_badge_animation, 'pulse'); ?>><?php esc_html_e('Pulse', 'elevatestore-for-woocommerce'); ?></option>
            </select>
        </div>

        <div class="esfw-setting-row">
            <label><?php esc_html_e('Badge Shadow', 'elevatestore-for-woocommerce'); ?></label>
            <label class="esfw-switch">
                <input type="checkbox" name="esfw_badge_shadow" id="esfw_badge_shadow" <?php checked($esfw_badge_shadow, 'yes'); ?>>
                <span class="esfw-slider"></span>
            </label>
        </div>
    </div>

    <!-- Advanced -->
    <div
        class="esfw-settings-box esfw-tab-content"
        id="badge-advanced">

        <div class="esfw-setting-row">
            <label><?php esc_html_e('Hide Badge on Mobile', 'elevatestore-for-woocommerce'); ?></label>
            <label class="esfw-switch">
                <input type="checkbox" name="esfw_badge_hide_mobile" <?php checked($esfw_badge_hide_mobile, 'yes'); ?>>
                <span class="esfw-slider"></span>
            </label>
        </div>

        <div class="esfw-setting-row">
            <label><?php esc_html_e('Hide Badge for Logged-out Users', 'elevatestore-for-woocommerce'); ?></label>
            <label class="esfw-switch">
                <input type="checkbox" name="esfw_badge_hide_logged_out" <?php checked($esfw_badge_hide_logged_out, 'yes'); ?>>
                <span class="esfw-slider"></span>
            </label>
        </div>

        <div class="esfw-setting-row">
            <label><?php esc_html_e('Hide Badge if Product is Out of Stock', 'elevatestore-for-woocommerce'); ?></label>
            <label class="esfw-switch">
                <input type="checkbox" name="esfw_badge_hide_out_of_stock" <?php checked($esfw_badge_hide_out_of_stock, 'yes'); ?>>
                <span class="esfw-slider"></span>
            </label>
        </div>

        <div class="esfw-setting-row">
            <label><?php esc_html_e('Show Multiple Badges', 'elevatestore-for-woocommerce'); ?></label>
            <label class="esfw-switch">
                <input type="checkbox" name="esfw_badge_show_multiple" <?php checked($esfw_badge_show_multiple, 'yes'); ?>>
                <span class="esfw-slider"></span>
            </label>
        </div>

        <div class="esfw-setting-row">
            <label>
                <?php esc_html_e('Badge Priority', 'elevatestore-for-woocommerce'); ?>
                <span
                    class="tooltip"
                    data-tooltip="<?php echo esc_attr__('Controls which badge shows first when multiple badges apply to the same product. Lower numbers display first. Applies to the manual product badge; automatic badges are ranked in the order listed above (Sale first, Popular last).', 'elevatestore-for-woocommerce'); ?>"
                    data-tooltip-pos="right"
                    data-tooltip-length="medium">
                    <span class="dashicons dashicons-editor-help help-icon"></span>
                </span>
            </label>
            <input
                type="number"
                name="esfw_badge_priority"
                min="1"
                max="10"
                value="<?php echo esc_attr($esfw_badge_priority); ?>"
                class="small-text">
        </div>
    </div>

    <!-- Scheduling -->
    <div
        class="esfw-settings-box esfw-tab-content"
        id="badge-scheduling">

        <div class="esfw-display-card">
            <div class="heading-three"><?php esc_html_e('Badge Scheduling', 'elevatestore-for-woocommerce'); ?></div>
            <p><?php esc_html_e('Show badges only during a specific period (e.g. a Black Friday sale). Applies to every badge - manual, automatic, text or image.', 'elevatestore-for-woocommerce'); ?></p>

            <div class="esfw-setting-row">
                <label><?php esc_html_e('Enable Scheduling', 'elevatestore-for-woocommerce'); ?></label>
                <label class="esfw-switch">
                    <input type="checkbox" name="esfw_badge_schedule_enabled" id="esfw_badge_schedule_enabled" <?php checked($esfw_badge_schedule_enabled, 'yes'); ?>>
                    <span class="esfw-slider"></span>
                </label>
            </div>

            <div id="esfw-badge-schedule-fields" class="esfw-badge-schedule-fields">
                <div class="esfw-setting-row">
                    <label><?php esc_html_e('Start Date', 'elevatestore-for-woocommerce'); ?></label>
                    <input
                        type="datetime-local"
                        name="esfw_badge_schedule_start"
                        id="esfw_badge_schedule_start"
                        value="<?php echo esc_attr($esfw_badge_schedule_start); ?>">
                </div>

                <div class="esfw-setting-row">
                    <label><?php esc_html_e('End Date', 'elevatestore-for-woocommerce'); ?></label>
                    <input
                        type="datetime-local"
                        name="esfw_badge_schedule_end"
                        id="esfw_badge_schedule_end"
                        value="<?php echo esc_attr($esfw_badge_schedule_end); ?>">
                </div>

                <p class="description">
                    <?php esc_html_e('Leave Start Date blank to show badges immediately. Leave End Date blank for badges that never expire. Leave both blank and badges are always visible.', 'elevatestore-for-woocommerce'); ?>
                </p>

                <div class="esfw-setting-row">
                    <label><?php esc_html_e('Current Status', 'elevatestore-for-woocommerce'); ?></label>
                    <span id="esfw-badge-schedule-status" class="esfw-badge-schedule-status esfw-badge-schedule-status-<?php echo esc_attr($esfw_badge_schedule_status); ?>">
                        <?php
                        $esfw_status_labels = [
                            'active'    => '🟢 ' . __('Active', 'elevatestore-for-woocommerce'),
                            'scheduled' => '🟡 ' . __('Scheduled', 'elevatestore-for-woocommerce'),
                            'expired'   => '🔴 ' . __('Expired', 'elevatestore-for-woocommerce'),
                        ];

                        echo esc_html($esfw_status_labels[$esfw_badge_schedule_status]);
                        ?>
                    </span>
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