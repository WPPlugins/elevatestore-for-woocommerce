<?php

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;

// Remove plugin tables.
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}esfw_product_codes");
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}esfw_product_badges");
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}esfw_delivery_datetime");

// Remove plugin options.
$esfw_options = [
    'esfw_version',

    // Product Code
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

    // Barcode
    'esfw_product_barcode',
    'esfw_barcode_type',
    'esfw_barcode_show_text',
    'esfw_barcode_label',
    'esfw_barcode_show_name',
    'esfw_barcode_location_product',
    'esfw_barcode_location_my_account_orders',
    'esfw_barcode_location_admin_orders',
    'esfw_barcode_location_invoice',
    'esfw_barcode_location_labels',

    // Product Badge
    'esfw_product_badge',
    'esfw_badge_enable_manual',
    'esfw_badge_enable_automatic',
    'esfw_badge_enable_content',
    'esfw_badge_rule_sale',
    'esfw_badge_rule_new_arrival',
    'esfw_badge_rule_featured',
    'esfw_badge_rule_best_seller',
    'esfw_badge_rule_low_stock',
    'esfw_badge_rule_out_of_stock',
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
    'esfw_badge_text',
    'esfw_badge_bg_color',
    'esfw_badge_text_color',
    'esfw_badge_position',
    'esfw_badge_size',
    'esfw_badge_border_radius',
    'esfw_badge_font_size',
    'esfw_badge_padding',
    'esfw_badge_animation',
    'esfw_badge_shadow',
    'esfw_badge_hide_out_of_stock',
    'esfw_badge_show_multiple',
    'esfw_badge_priority',
    'esfw_badge_type',
    'esfw_badge_image_source',
    'esfw_badge_builtin_image',
    'esfw_badge_custom_image_id',
    'esfw_badge_schedule_enabled',
    'esfw_badge_schedule_start',
    'esfw_badge_schedule_end',

    
    // Delivery Date & Time
    'esfw_delivery_date_enabled',
    'esfw_processing_days',
    'esfw_shipping_days',
    'esfw_allow_delivery_date_change',
    'esfw_earlier_date_limit',
    'esfw_later_date_limit',
    'esfw_disabled_weekdays',
    'esfw_custom_delivery_time',
    'esfw_delivery_custom_start_time',
    'esfw_delivery_custom_end_time',

    // Delivery Display Locations
    'esfw_delivery_location_product',
    'esfw_delivery_location_cart',
    'esfw_delivery_location_checkout',
    'esfw_delivery_location_my_account',
    'esfw_delivery_location_order_details',
    'esfw_delivery_location_invoice',

    // Pickup Date & Time
    'esfw_delivery_pickup_scheduling',
    'esfw_pickup_enabled',
    'esfw_pickup_days',
    'esfw_pickup_additional_days',
    'esfw_pickup_disabled_weekdays',
    'esfw_pickup_custom_time',
    'esfw_pickup_custom_start_time',
    'esfw_pickup_custom_end_time',
    'esfw_pickup_message',

    // Quick Delivery
    'esfw_quick_delivery',
    'esfw_quick_delivery_options',
];

foreach ($esfw_options as $esfw_option) {
    delete_option($esfw_option);
}

// Remove plugin transients.
$esfw_transients = [
    'esfw_badge_avg_total_sales',
    'esfw_badge_top_selling_ids',
    'esfw_badge_trending_ids',
    'esfw_badge_recent_ids',
];

foreach ($esfw_transients as $esfw_transient) {
    delete_transient($esfw_transient);
}