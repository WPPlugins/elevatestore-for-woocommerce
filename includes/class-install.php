<?php

if (!defined('ABSPATH')) {
    exit;
}

class ESFW_Install
{

    /**
     * Create the necessary database tables for the plugin.
     * @since 1.0.0
     */

    public static function create_tables()
    {
        global $wpdb;

        $table_name = $wpdb->prefix . 'esfw_product_codes';
        $charset_collate = $wpdb->get_charset_collate();

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $sql = "CREATE TABLE $table_name (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            product_id BIGINT(20) UNSIGNED NOT NULL,
            variation_id BIGINT(20) UNSIGNED DEFAULT NULL,
            product_code VARCHAR(255) NOT NULL,
            product_type VARCHAR(50) NOT NULL,
            sku VARCHAR(255) DEFAULT NULL,
            status VARCHAR(20) DEFAULT 'active',
            source VARCHAR(50) DEFAULT 'manual',
            created_by BIGINT(20) UNSIGNED DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY product_code (product_code),
            KEY product_id (product_id),
            KEY variation_id (variation_id)
        ) $charset_collate;";

        dbDelta($sql);

        $badges_table_name = $wpdb->prefix . 'esfw_product_badges';

        $badges_sql = "CREATE TABLE $badges_table_name (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            product_id BIGINT(20) UNSIGNED NOT NULL,
            variation_id BIGINT(20) UNSIGNED DEFAULT NULL,
            badge_type VARCHAR(20) NOT NULL,
            custom_text VARCHAR(255) DEFAULT NULL,
            badge_design VARCHAR(32) DEFAULT '01',
            status VARCHAR(20) DEFAULT 'active',
            source VARCHAR(50) DEFAULT 'manual',
            created_by BIGINT(20) UNSIGNED DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY product_id (product_id),
            KEY variation_id (variation_id)
        ) $charset_collate;";

        dbDelta($badges_sql);

        $column_exists = $wpdb->get_var(
            $wpdb->prepare(
                'SHOW COLUMNS FROM `' . esc_sql($badges_table_name) . '` LIKE %s',
                'badge_design'
            )
        );

        if (!$column_exists) {
            $wpdb->query(
                'ALTER TABLE `' . esc_sql($badges_table_name) . '`
         ADD COLUMN `badge_design` VARCHAR(32) DEFAULT \'01\'
         AFTER `custom_text`'
            );
        }

        /**
         * Create the Delivery and Pickup Date & Time database table.
         *
         * @since 1.0.5
         */
        $delivery_datetime_table_name = $wpdb->prefix . 'esfw_delivery_datetime';

        $delivery_datetime_sql = "CREATE TABLE $delivery_datetime_table_name (
          id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            order_id BIGINT(20) UNSIGNED NOT NULL,
            type VARCHAR(20) NOT NULL,              
            date DATE NOT NULL,                    
            custom_time_start TIME DEFAULT NULL,    
            custom_time_end TIME DEFAULT NULL,     
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY order_id (order_id),
            KEY type (type),
            KEY date (date)
        ) $charset_collate;";
        dbDelta($delivery_datetime_sql);
    }
}
