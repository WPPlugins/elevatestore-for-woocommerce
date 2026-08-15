<?php

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;

$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}esfw_product_codes");
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}esfw_product_badges");

$esfw_options = [
    'esfw_version',
    'esfw_product_code',
    'esfw_auto_product_code',
    'esfw_auto_variation_product_code',
    'esfw_field_title',
    'esfw_column_title',
    'esfw_prefix_simple',
    'esfw_prefix_variable',
    'esfw_prefix_grouped',
    'esfw_prefix_external',
    'esfw_show_product_code_product_page',
    'esfw_show_product_code_admin_column',
    'esfw_show_product_code_checkout',
    'esfw_show_product_code_order_details',
    'esfw_show_product_code_order_emails',
    'esfw_show_product_code_invoice',
    'esfw_show_product_code_cart',
    'esfw_product_barcode',
    'esfw_barcode_type',
    'esfw_barcode_show_text',
    'esfw_barcode_show_name',
    'esfw_barcode_location_product',
    'esfw_barcode_location_my_account_orders',
    'esfw_barcode_location_admin_orders',
    'esfw_barcode_location_invoice',
    'esfw_barcode_location_labels',
    'esfw_product_badge',
    'esfw_badge_enable_manual',
    'esfw_badge_enable_automatic',
    'esfw_badge_enable_custom_text',
    'esfw_badge_enable_dynamic',
    'esfw_badge_rule_sale',
    'esfw_badge_rule_new_arrival',
    'esfw_badge_rule_featured',
    'esfw_badge_rule_best_seller',
    'esfw_badge_rule_low_stock',
    'esfw_badge_rule_out_of_stock',
    'esfw_badge_rule_limited_stock',
    'esfw_badge_rule_trending',
    'esfw_badge_rule_recently_added',
    'esfw_badge_rule_popular',
    'esfw_badge_location_shop',
    'esfw_badge_location_category',
    'esfw_badge_location_product',
    'esfw_badge_location_search',
    'esfw_badge_location_related',
    'esfw_badge_location_upsells',
    'esfw_badge_location_cross_sells',
    'esfw_badge_location_cart',
    'esfw_badge_location_checkout',
    'esfw_badge_text',
    'esfw_badge_bg_color',
    'esfw_badge_text_color',
    'esfw_badge_shape',
    'esfw_badge_position',
    'esfw_badge_size',
    'esfw_badge_border_radius',
    'esfw_badge_font_size',
    'esfw_badge_padding',
    'esfw_badge_animation',
    'esfw_badge_shadow',
    'esfw_badge_hide_mobile',
    'esfw_badge_hide_logged_out',
    'esfw_badge_hide_out_of_stock',
    'esfw_badge_show_multiple',
    'esfw_badge_priority',
    'esfw_badge_type',
    'esfw_badge_image_source',
    'esfw_badge_builtin_image',
    'esfw_badge_custom_image_id',
    'esfw_badge_image_width',
    'esfw_badge_schedule_enabled',
    'esfw_badge_schedule_start',
    'esfw_badge_schedule_end',
];

foreach ($esfw_options as $esfw_option) {
    delete_option($esfw_option);
}

$esfw_transients = [
    'esfw_badge_avg_total_sales',
    'esfw_badge_top_selling_ids',
    'esfw_badge_trending_ids',
    'esfw_badge_recent_ids',
];

foreach ($esfw_transients as $esfw_transient) {
    delete_transient($esfw_transient);
}
