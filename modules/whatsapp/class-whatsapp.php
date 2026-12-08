<?php

if (!defined('ABSPATH')) {
    exit;
}

class ESFW_WhatsApp
{
    /**
     * Constructor.
     *
     * @since 1.0.5
     */
    public function __construct()
    {
        /*
         * AJAX handler for enabling/disabling
         * the WhatsApp module.
         */
        add_action(
            'wp_ajax_esfw_update_module_status',
            [$this, 'ajax_update_status']
        );

        /*
         * Save WhatsApp settings from the
         * shared ElevateStore settings form.
         */
        add_action(
            'admin_init',
            [$this, 'save_settings']
        );

        /*
         * If WhatsApp module is disabled,
         * do not load the remaining functionality.
         */
        if (get_option('esfw_whatsapp', 'no') !== 'yes') {
            return;
        }
    }

    /**
     * Save WhatsApp settings.
     *
     * @since 1.0.5
     */
    public function save_settings()
    {
        /*
         * Only process the main settings form.
         */
        if (!isset($_POST['esfw_save'])) {
            return;
        }

        check_admin_referer('esfw_settings');

        if (!current_user_can('manage_woocommerce')) {
            return;
        }

        update_option(
            'esfw_whatsapp_number',
            isset($_POST['esfw_whatsapp_number'])
                ? sanitize_text_field(wp_unslash($_POST['esfw_whatsapp_number']))
                : ''
        );

        update_option(
            'esfw_whatsapp_default_message',
            isset($_POST['esfw_whatsapp_default_message'])
                ? sanitize_textarea_field(wp_unslash($_POST['esfw_whatsapp_default_message']))
                : ''
        );

        update_option(
            'esfw_whatsapp_button_text',
            isset($_POST['esfw_whatsapp_button_text'])
                ? sanitize_text_field(wp_unslash($_POST['esfw_whatsapp_button_text']))
                : ''
        );

        update_option(
            'esfw_whatsapp_tooltip_text',
            isset($_POST['esfw_whatsapp_tooltip_text'])
                ? sanitize_text_field(wp_unslash($_POST['esfw_whatsapp_tooltip_text']))
                : ''
        );

        update_option(
            'esfw_whatsapp_button_position',
            isset($_POST['esfw_whatsapp_button_position'])
                ? sanitize_key(wp_unslash($_POST['esfw_whatsapp_button_position']))
                : 'right'
        );

        update_option(
            'esfw_whatsapp_chat_button_text',
            isset($_POST['esfw_whatsapp_chat_button_text'])
                ? sanitize_text_field(wp_unslash($_POST['esfw_whatsapp_chat_button_text']))
                : 'Open WhatsApp'
        );

        update_option(
            'esfw_whatsapp_chat_message',
            isset($_POST['esfw_whatsapp_chat_message'])
                ? sanitize_textarea_field(wp_unslash($_POST['esfw_whatsapp_chat_message']))
                : ''
        );

        update_option(
            'esfw_whatsapp_optin_text',
            isset($_POST['esfw_whatsapp_optin_text'])
                ? sanitize_textarea_field(wp_unslash($_POST['esfw_whatsapp_optin_text']))
                : ''
        );

        update_option(
            'esfw_whatsapp_require_approval',
            isset($_POST['esfw_whatsapp_require_approval']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_whatsapp_auto_open',
            isset($_POST['esfw_whatsapp_auto_open']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_whatsapp_auto_open_delay',
            isset($_POST['esfw_whatsapp_auto_open_delay'])
                ? absint($_POST['esfw_whatsapp_auto_open_delay'])
                : 5
        );

        update_option(
            'esfw_whatsapp_min_pages',
            isset($_POST['esfw_whatsapp_min_pages'])
                ? absint($_POST['esfw_whatsapp_min_pages'])
                : 1
        );

        update_option(
            'esfw_whatsapp_notification_bubble',
            isset($_POST['esfw_whatsapp_notification_bubble']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_whatsapp_notification_text',
            isset($_POST['esfw_whatsapp_notification_text'])
                ? sanitize_text_field(wp_unslash($_POST['esfw_whatsapp_notification_text']))
                : 'Need any help? Chat with us!'
        );

        update_option(
            'esfw_whatsapp_notification_delay',
            isset($_POST['esfw_whatsapp_notification_delay'])
                ? absint($_POST['esfw_whatsapp_notification_delay'])
                : 3
        );

        update_option(
            'esfw_whatsapp_floating_button',
            isset($_POST['esfw_whatsapp_floating_button']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_whatsapp_chat_window',
            isset($_POST['esfw_whatsapp_chat_window']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_whatsapp_product_pages',
            isset($_POST['esfw_whatsapp_product_pages']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_whatsapp_shop_page',
            isset($_POST['esfw_whatsapp_shop_page']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_whatsapp_cart_page',
            isset($_POST['esfw_whatsapp_cart_page']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_whatsapp_checkout_page',
            isset($_POST['esfw_whatsapp_checkout_page']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_whatsapp_general_pages',
            isset($_POST['esfw_whatsapp_general_pages']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_whatsapp_mobile',
            isset($_POST['esfw_whatsapp_mobile']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_whatsapp_desktop',
            isset($_POST['esfw_whatsapp_desktop']) ? 'yes' : 'no'
        );
    }

    /**
     * AJAX handler for WhatsApp module status.
     *
     * @since 1.0.5
     */
    public function ajax_update_status()
    {
        check_ajax_referer('esfw_module_toggle', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error([
                'message' => __('Permission denied.', 'elevatestore-for-woocommerce'),
            ]);
        }

        $module = isset($_POST['module'])
            ? sanitize_text_field(wp_unslash($_POST['module']))
            : '';

        $status = (
            isset($_POST['status']) &&
            $_POST['status'] === 'yes'
        ) ? 'yes' : 'no';

        if ($module === 'whatsapp') {

            update_option(
                'esfw_whatsapp',
                $status
            );

            wp_send_json_success([
                'status' => $status,
                'module' => $module,
            ]);
        }

        wp_send_json_error([
            'message' => __('Invalid module.', 'elevatestore-for-woocommerce'),
        ]);
    }
}
