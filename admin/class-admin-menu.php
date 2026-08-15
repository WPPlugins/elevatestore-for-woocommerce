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
