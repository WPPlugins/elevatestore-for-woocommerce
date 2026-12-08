<?php

/**
 * Plugin Name: ElevateStore for WooCommerce
 * Plugin URI: https://www.westerndeal.com/
 * Description: Enhance your WooCommerce store with additional features.
 * Version: 1.0.5
 * Author: westerndeal
 * Author URI: https://www.westerndeal.com/
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: elevatestore-for-woocommerce
 * Requires Plugins: woocommerce
 */

if (!defined('ABSPATH')) {
    exit;
}

define('ESFW_VERSION', '1.0.5');
define('ESFW_PATH', plugin_dir_path(__FILE__));
define('ESFW_URL', plugin_dir_url(__FILE__));

add_action('before_woocommerce_init', 'esfw_declare_hpos_compatibility');

/**
 * Declare compatibility with WooCommerce High-Performance Order Storage
 * (custom order tables). The plugin only reads/writes orders through
 * WC_Order/wc_get_order() and WooCommerce's own order-admin hooks, so it
 * works the same whether HPOS is enabled or not
 * @since 1.0.1
 */

function esfw_declare_hpos_compatibility()
{
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
    }
}

register_activation_hook(__FILE__, 'esfw_activate');

/**
 * Verify WooCommerce is active before creating tables, deactivating
 * gracefully with an explanation if it is not.
 * @since 1.0.0
 */

function esfw_activate()
{
    if (!class_exists('WooCommerce')) {
        deactivate_plugins(plugin_basename(__FILE__));

        wp_die(
            esc_html__('ElevateStore for WooCommerce requires WooCommerce to be installed and active.', 'elevatestore-for-woocommerce'),
            esc_html__('Plugin activation error', 'elevatestore-for-woocommerce'),
            ['back_link' => true]
        );
    }

    require_once ESFW_PATH . 'includes/class-install.php';
    ESFW_Install::create_tables();

    update_option('esfw_version', ESFW_VERSION);
}
add_action('plugins_loaded', 'esfw_init');




/**
 * Boot the plugin once all active plugins have loaded, so WooCommerce's
 * availability can be checked reliably.
 * @since 1.0.0
 */

function esfw_init()
{
    if (!class_exists('WooCommerce')) {
        add_action('admin_notices', 'esfw_woocommerce_missing_notice');
        return;
    }

    esfw_maybe_upgrade();

    require_once ESFW_PATH . 'includes/class-loader.php';

    new ESFW_Loader();
}

/**
 * Re-run table creation when the plugin version changes, so sites upgrading
 * from an earlier version (without deactivating/reactivating) still get new
 * tables such as the one added for the Product Badge module.
 * @since 1.0.3
 */

function esfw_maybe_upgrade()
{
    global $wpdb;

    require_once ESFW_PATH . 'includes/class-install.php';

    $badges_table_name = $wpdb->prefix . 'esfw_product_badges';
    $delivery_datetime_table_name = $wpdb->prefix . 'esfw_delivery_datetime';

    $installed_version = get_option('esfw_version', '0');

    if (version_compare($installed_version, ESFW_VERSION, '<')) {

        require_once ESFW_PATH . 'includes/class-install.php';

        ESFW_Install::create_tables();

        update_option('esfw_version', ESFW_VERSION);
    }

    // Check if Product Badges table exists.
    $badges_exists = $wpdb->get_var(
        $wpdb->prepare(
            "SHOW TABLES LIKE %s",
            $badges_table_name
        )
    );

    // Check if Delivery & Pickup Date/Time table exists.
    $datetime_exists = $wpdb->get_var(
        $wpdb->prepare(
            "SHOW TABLES LIKE %s",
            $delivery_datetime_table_name
        )
    );

    // Create all plugin tables if any required table is missing.
    if (
        $badges_exists !== $badges_table_name ||
        $datetime_exists !== $delivery_datetime_table_name
    ) {
        ESFW_Install::create_tables();
    }
    ESFW_Install::create_tables();
    // Check whether badge_design column exists.
    $badge_design_exists = $wpdb->get_var(
        $wpdb->prepare(
            'SHOW COLUMNS FROM `' . esc_sql($badges_table_name) . '` LIKE %s',
            'badge_design'
        )
    );

    if (!$badge_design_exists && $badges_exists === $badges_table_name) {
        $wpdb->query(
            'ALTER TABLE `' . esc_sql($badges_table_name) . '`
             ADD COLUMN `badge_design` VARCHAR(32) DEFAULT \'01\'
             AFTER `custom_text`'
        );
    }

    // Store current database/plugin version.
    update_option('esfw_version', ESFW_VERSION);
}

/**
 * Show an admin notice when WooCommerce is missing or inactive.
 * @since 1.0.0
 */

function esfw_woocommerce_missing_notice()
{
    if (!current_user_can('activate_plugins')) {
        return;
    }

    printf(
        '<div class="notice notice-error"><p>%s</p></div>',
        esc_html__('ElevateStore for WooCommerce requires WooCommerce to be installed and active. Please install/activate WooCommerce.', 'elevatestore-for-woocommerce')
    );
}
