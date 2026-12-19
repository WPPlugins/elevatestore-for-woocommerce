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
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Checks whether a column exists in the plugin's own table.
        $column_exists = $wpdb->get_var(
            $wpdb->prepare(
                'SHOW COLUMNS FROM `' . esc_sql($badges_table_name) . '` LIKE %s',
                'badge_design'
            )
        );

        if (!$column_exists) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Adds a column to the plugin's own table on upgrade.
            $wpdb->query(
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange -- Adds a column to the plugin's own table on upgrade.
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

        /**
         * Create the inventory database table.
         *
         * @since 1.0.6
         */
        $invoice_delivery_note_table = $wpdb->prefix . 'esfw_invoice_delivery_note';

        $invoice_delivery_note_sql = " CREATE TABLE $invoice_delivery_note_table(
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        order_id bigint(20) unsigned NOT NULL,
        document_type varchar(30) NOT NULL,
        document_number varchar(100) NOT NULL,
        created_at datetime NOT NULL,
        updated_at datetime NOT NULL,
        PRIMARY KEY (id),
        KEY order_id(order_id),
        KEY document_type(document_type),
        KEY document_number(document_number) 
        )$charset_collate;";

        dbDelta($invoice_delivery_note_sql);

        // Bulk Product Editor history (one row per changed field).
        $bpe_history_table = $wpdb->prefix . 'esfw_bpe_history';

        $bpe_history_sql = "CREATE TABLE $bpe_history_table (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            batch_id VARCHAR(40) NOT NULL DEFAULT '',
            product_id BIGINT(20) UNSIGNED NOT NULL,
            variation_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
            field VARCHAR(60) NOT NULL,
            old_value LONGTEXT DEFAULT NULL,
            new_value LONGTEXT DEFAULT NULL,
            reason VARCHAR(30) NOT NULL DEFAULT 'manual',
            user_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
            undone TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY batch_id (batch_id),
            KEY product_id (product_id),
            KEY variation_id (variation_id),
            KEY field (field),
            KEY created_at (created_at)
        ) $charset_collate;";

        dbDelta($bpe_history_sql);
    }
}
