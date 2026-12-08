<?php

if (!defined('ABSPATH')) {
    exit;
}

class ESFW_Admin_Menu
{
    /*
    * Set Things Up
    */

    public function __construct()
    {
        //Register the menu page
        add_action('admin_menu', [$this, 'menu']);
        add_filter(
            'plugin_action_links_' . plugin_basename(ESFW_PATH . 'elevatestore-for-woocommerce.php'),
            [$this, 'plugin_action_links']
        );
        
    }

    /**
     * Add a Settings action link to the plugin row on the Plugins page.
     *
     * The link opens the existing ElevateStore settings page instead of
     * creating a second settings screen or duplicating any settings logic.
     *
     * @param array $links Existing plugin action links.
     * @return array
     * @since 1.0.4
     */
    public function plugin_action_links($links)
    {
        if (!current_user_can('manage_woocommerce')) {
            return $links;
        }

        $settings_url = admin_url('admin.php?page=elevatestore');
        $settings_link = sprintf(
            '<a href="%1$s">%2$s</a>',
            esc_url($settings_url),
            esc_html__('Settings', 'elevatestore-for-woocommerce')
        );

        array_unshift($links, $settings_link);

        return $links;
    }

    /**
     * Add a submenu page under WooCommerce menu
     * @since 1.0.0
     */

    public function menu()
    {
        add_submenu_page(
            'woocommerce',
            'ElevateStore',
            'ElevateStore',
            'manage_woocommerce',
            'elevatestore',
            array($this, 'settings_page')
        );
    }

    /**
     * Render the settings page
     * @since 1.0.0
     */

    public function settings_page()
    {
        require_once ESFW_PATH . 'admin/views/settings-page.php';
    }
}

new ESFW_Admin_Menu();
