<?php

if (!defined('ABSPATH')) {
    exit;
}

class ESFW_Loader
{

    /**
     * Initialize the plugin by loading necessary modules and assets.
     * @since 1.0.0
     */

    public function __construct()
    {
        $this->load_modules();

        // Enqueue admin and frontend assets
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);

        // Enqueue frontend assets only on product pages
        add_action('wp_enqueue_scripts', [$this, 'enqueue_frontend_assets']);

        require_once ESFW_PATH . 'admin/class-admin-menu.php';
    }

    /**
     * Load necessary modules for the plugin.
     * @since 1.0.0
     */

    public function load_modules()
    {
        require_once ESFW_PATH . 'modules/product-code/class-product-code.php';
        require_once ESFW_PATH . 'modules/product-code/class-product-code-display.php';
        new ESFW_Product_Code();
        new ESFW_Product_Code_Display();

        require_once ESFW_PATH . 'modules/order-duplicator/class-order-duplicator.php';
        new ESFW_Order_Duplicator();

        require_once ESFW_PATH . 'modules/product-barcode/class-code128-generator.php';
        require_once ESFW_PATH . 'modules/product-barcode/class-code39-generator.php';
        require_once ESFW_PATH . 'modules/product-barcode/class-ean-upc-common.php';
        require_once ESFW_PATH . 'modules/product-barcode/class-ean13-generator.php';
        require_once ESFW_PATH . 'modules/product-barcode/class-ean8-generator.php';
        require_once ESFW_PATH . 'modules/product-barcode/class-upca-generator.php';
        require_once ESFW_PATH . 'modules/product-barcode/class-upce-generator.php';
        require_once ESFW_PATH . 'modules/product-barcode/lib/class-qr-encoder.php';
        require_once ESFW_PATH . 'modules/product-barcode/class-qrcode-generator.php';
        require_once ESFW_PATH . 'modules/product-barcode/class-barcode-generator.php';
        require_once ESFW_PATH . 'modules/product-barcode/class-product-barcode.php';
        require_once ESFW_PATH . 'modules/product-barcode/class-product-barcode-display.php';
        new ESFW_Product_Barcode();
        new ESFW_Product_Barcode_Display();

        require_once ESFW_PATH . 'modules/product-badge/class-product-badge.php';
        require_once ESFW_PATH . 'modules/product-badge/class-product-badge-display.php';
        new ESFW_Product_Badge();
        new ESFW_Product_Badge_Display();


        require_once ESFW_PATH . 'modules/date-time-scheduling/class-date-time-scheduling.php';
        new ESFW_Date_Time_Scheduling();

        require_once ESFW_PATH . 'modules/date-time-scheduling/class-date-time-display.php';
        new ESFW_DATE_TIME_SCHEDULING_DISPLAY();
        // Load WhatsApp module files.
        require_once ESFW_PATH . 'modules/whatsapp/class-whatsapp.php';
        require_once ESFW_PATH . 'modules/whatsapp/class-whatsapp-display.php';

        new ESFW_WhatsApp();
        new ESFW_WhatsApp_Display();
    }

    /**
     * Enqueue frontend assets for the plugin.
     * @since 1.0.0
     */


    public function enqueue_frontend_assets()
    {
        /*
     * Delivery Date & Time
     * Load assets on Checkout when
     * Checkout display location is enabled.
     */
        if (
            is_checkout() ||
            is_wc_endpoint_url('view-order') ||
            is_wc_endpoint_url('orders')
        ) {
            $delivery_checkout_enabled = get_option(
                'esfw_delivery_location_checkout',
                'no'
            );

            $delivery_module_enabled = get_option(
                'esfw_delivery_pickup_scheduling',
                'no'
            );

            if (
                'yes' === $delivery_module_enabled &&
                (
                    is_wc_endpoint_url('view-order') ||
                    is_wc_endpoint_url('orders') ||
                    'yes' === $delivery_checkout_enabled
                )
            ) {
                wp_enqueue_style(
                    'esfw-delivery-picker',
                    ESFW_URL . 'assets/css/delivery-picker.css',
                    array(),
                    ESFW_VERSION . '-' . filemtime(
                        ESFW_PATH . 'assets/css/delivery-picker.css'
                    )
                );

                wp_enqueue_script(
                    'esfw-delivery-picker',
                    ESFW_URL . 'assets/js/delivery-picker.js',
                    array('jquery'),
                    ESFW_VERSION . '-' . filemtime(
                        ESFW_PATH . 'assets/js/delivery-picker.js'
                    ),
                    true
                );

                // AJAX URL + nonce so the Delivery/Pickup radio
                // selection can be saved to the WC session (needed
                // because block checkout does not submit a normal
                // $_POST body PHP can read on order creation).
                wp_localize_script(
                    'esfw-delivery-picker',
                    'esfwFrontendL10n',
                    array(
                        'ajaxUrl'                => admin_url('admin-ajax.php'),
                        'deliveryTypeNonce'      => wp_create_nonce('esfw_delivery_type_nonce'),
                        'deliveryDateNonce'      => wp_create_nonce('esfw_delivery_date_nonce'),
                        'pickupDateNonce'        => wp_create_nonce('esfw_pickup_date_nonce'),
                        'calculatedDateTooltip'  => __('Your estimated delivery date', 'elevatestore-for-woocommerce'),
                    )
                );
            }
        }


        /*
     * Existing Product Page Assets
     */
       
            $is_product_page = is_product();
            $is_shop_page    = is_shop() || is_product_category() || is_product_tag();
            $is_cart_page    = is_cart();
            $is_checkout_page = is_checkout();
            $is_general_page = (
                is_front_page()
                || is_home()
                || is_page()
            )
                && !is_shop()
                && !is_cart()
                && !is_checkout()
                && !is_product();

            if (!$is_product_page && !$is_shop_page && !$is_cart_page && !$is_checkout_page && !$is_general_page) {
                return;
            }


            $product_code_on_page = get_option('esfw_product_code') === 'yes'
                && get_option('esfw_show_product_code_product_page') === 'yes';

            $badge_on_page = get_option('esfw_product_badge') === 'yes'
                && get_option('esfw_badge_location_product') === 'yes';
            $whatsapp_on_page = get_option('esfw_whatsapp', 'no') === 'yes'
                && (
                    ($is_product_page && get_option('esfw_whatsapp_product_pages', 'yes') === 'yes')
                    || ($is_shop_page && get_option('esfw_whatsapp_shop_page', 'yes') === 'yes')
                    || ($is_cart_page && get_option('esfw_whatsapp_cart_page', 'no') === 'yes')
                    || ($is_checkout_page && get_option('esfw_whatsapp_checkout_page', 'no') === 'yes')
                    || ($is_general_page && get_option('esfw_whatsapp_general_pages', 'yes') === 'yes')
                );

            if (!$product_code_on_page && !$badge_on_page && !$whatsapp_on_page) {
                return;
            }


            wp_enqueue_style(
                'esfw-admin-style',
                ESFW_URL . 'assets/css/admin.css',
                array('dashicons'),
                ESFW_VERSION
            );
            wp_enqueue_style(
                'esfw-whatsapp',
                ESFW_URL . 'assets/css/whatsapp.css',
                ['esfw-admin-style'],
                ESFW_VERSION . '-' . filemtime(ESFW_PATH . 'assets/css/whatsapp.css')
            );


            wp_enqueue_script(
                'esfw-frontend-script',
                ESFW_URL . 'assets/js/admin.js',
                array('jquery'),
                ESFW_VERSION . '-' . filemtime(
                    ESFW_PATH . 'assets/js/admin.js'
                ),
                true
            );
            wp_enqueue_script(
                'esfw-whatsapp-script',
                ESFW_URL . 'assets/js/whatsapp.js',
                ['jquery'],
                ESFW_VERSION . '-' . filemtime(ESFW_PATH . 'assets/js/whatsapp.js'),
                true
            );
        }
    

    /**
     * Enqueue admin assets for the plugin.
     * @since 1.0.0
     */

    public function enqueue_admin_assets($hook)
    {
        global $typenow;

        if (
            $hook === 'woocommerce_page_elevatestore' ||
            ($hook === 'edit.php' && in_array($typenow, ['product', 'shop_order'], true)) ||
            $hook === 'woocommerce_page_wc-orders'
        ) {
            wp_enqueue_style(
                'esfw-admin-style',
                ESFW_URL . 'assets/css/admin.css',
                ['dashicons'],
                ESFW_VERSION
            );

            wp_enqueue_style(
                'esfw-responsive-style',
                ESFW_URL . 'assets/css/responsive.css',
                ['esfw-admin-style'],
                ESFW_VERSION
            );

            if ($hook === 'woocommerce_page_elevatestore') {
                wp_enqueue_style(
                    'esfw-product-badge',
                    ESFW_URL . 'assets/css/product-badge.css',
                    [],
                    ESFW_VERSION
                );

                wp_enqueue_style(
                    'esfw-delivery-setting',
                    ESFW_URL . 'assets/css/delivery-picker.css',
                    ['esfw-admin-style'],
                    ESFW_VERSION
                );

                wp_enqueue_script(
                    'esfw-delivery-setting',
                    ESFW_URL . 'assets/js/delivery-picker.js',
                    ['jquery'],
                    ESFW_VERSION . '-' . filemtime(ESFW_PATH . 'assets/js/delivery-picker.js'),
                    true
                );

                // Needed for the Product Badge "Custom Upload" media picker (wp.media).
                wp_enqueue_media();
            }

            // Load WhatsApp-specific assets on the plugin settings page.
            if ($hook === 'woocommerce_page_elevatestore') {



                /*
                * intl-tel-input styles.
                */
                wp_enqueue_style(
                    'esfw-intl-tel-input',
                    ESFW_URL . 'assets/vendor/intl-tel-input/intlTelInput.css',
                    [],
                    '29.2.3'
                );

                wp_enqueue_style(
                    'esfw-intl-tel-input-assets',
                    ESFW_URL . 'assets/vendor/intl-tel-input/intlTelInputWithAssets.css',
                    ['esfw-intl-tel-input'],
                    '29.2.3'
                );

                wp_enqueue_style(
                    'esfw-intl-tel-input-flags',
                    ESFW_URL . 'assets/vendor/intl-tel-input/flag-offsets.css',
                    ['esfw-intl-tel-input-assets'],
                    '29.2.3'
                );

                /*
                * WhatsApp styles.
                */
                wp_enqueue_style(
                    'esfw-whatsapp',
                    ESFW_URL . 'assets/css/whatsapp.css',
                    ['esfw-admin-style', 'esfw-intl-tel-input-flags'],
                    ESFW_VERSION . '-' . filemtime(
                        ESFW_PATH . 'assets/css/whatsapp.css'
                    )
                );

                /*
                * intl-tel-input JavaScript.
                */
                wp_enqueue_script(
                    'esfw-intl-tel-input',
                    ESFW_URL . 'assets/vendor/intl-tel-input/intlTelInput.min.js',
                    [],
                    '29.2.3',
                    true
                );

                /*
                * WhatsApp JavaScript.
                */
                wp_enqueue_script(
                    'esfw-whatsapp-script',
                    ESFW_URL . 'assets/js/whatsapp.js',
                    ['esfw-intl-tel-input'],
                    ESFW_VERSION . '-' . filemtime(
                        ESFW_PATH . 'assets/js/whatsapp.js'
                    ),
                    true
                );

                /*
                * Pass the local utils.js URL to whatsapp.js.
                * intl-tel-input 29.x loads this through loadUtils().
                */
                wp_localize_script(
                    'esfw-whatsapp-script',
                    'esfwWhatsApp',
                    [
                        'utilsUrl' => ESFW_URL . 'assets/vendor/intl-tel-input/utils.js',
                    ]
                );
            }


            wp_enqueue_script(
                'esfw-admin-script',
                ESFW_URL . 'assets/js/admin.js',
                ['jquery'],
                ESFW_VERSION . '-' . filemtime(ESFW_PATH . 'assets/js/admin.js'),
                true
            );

            $this->localize_admin_script();
        }


        if (($hook === 'post.php' || $hook === 'post-new.php') && $typenow === 'product') {
            // The Custom Badge Design grid on the product/variation edit
            // screen (badge-style-wrapper / .badge-style cards) is styled
            // entirely by admin.css. Without it enqueued here, the design
            // cards render as unstyled, unpositioned inline elements instead
            // of the intended 5-column grid.
            wp_enqueue_style(
                'esfw-admin-style',
                ESFW_URL . 'assets/css/admin.css',
                ['dashicons'],
                ESFW_VERSION
            );

            wp_enqueue_style(
                'esfw-responsive-style',
                ESFW_URL . 'assets/css/responsive.css',
                ['esfw-admin-style'],
                ESFW_VERSION
            );

            wp_enqueue_script(
                'esfw-admin-script',
                ESFW_URL . 'assets/js/admin.js',
                ['jquery'],
                ESFW_VERSION . '-' . filemtime(ESFW_PATH . 'assets/js/admin.js'),
                true
            );

            $this->localize_admin_script();
        }
    }

    /**
     * Pass translated strings used by assets/js/admin.js to JavaScript.
     * @since 1.0.1
     */

    private function localize_admin_script()
    {
        wp_localize_script('esfw-admin-script', 'esfwAdminL10n', [
            'confirmDeleteVariationCodes' => __('Delete all variation product codes too?', 'elevatestore-for-woocommerce'),
            'mediaUnavailable'            => __('The WordPress media library could not be loaded.', 'elevatestore-for-woocommerce'),
            'selectBadgeImage'            => __('Select Badge Image', 'elevatestore-for-woocommerce'),
            'useThisImage'                => __('Use this image', 'elevatestore-for-woocommerce'),
            'unsupportedFileType'         => __('Unsupported file type. Please choose an SVG, PNG, WebP or JPEG image.', 'elevatestore-for-woocommerce'),
            'scheduleStatusLabels'        => [
                'active'    => '🟢 ' . __('Active', 'elevatestore-for-woocommerce'),
                'scheduled' => '🟡 ' . __('Scheduled', 'elevatestore-for-woocommerce'),
                'expired'   => '🔴 ' . __('Expired', 'elevatestore-for-woocommerce'),
            ],
            'siteTimezone'                => get_option('timezone_string', 'UTC'),
            'barcodePreviewNonce'         => wp_create_nonce('esfw_barcode_preview'),
            'barcodePreviewError'         => __('Could not update the barcode preview.', 'elevatestore-for-woocommerce'),
            'ajaxUrl'                     => admin_url('admin-ajax.php'),
            'moduleToggleNonce'           => wp_create_nonce('esfw_module_toggle'),

            'badgeAutomaticImageMap'      => $this->get_badge_automatic_image_map(),
            'badgeAutomaticPriority'      => array_map(function ($rule) {
                return 'esfw_badge_rule_' . $rule;
            }, array_keys(ESFW_Product_Badge::AUTOMATIC_RULES)),
        ]);
    }
    private function get_badge_automatic_image_map()
    {
        $map = [];

        foreach (array_keys(ESFW_Product_Badge::AUTOMATIC_RULES) as $rule) {
            $meaning  = isset(ESFW_Product_Badge::MEANING_GROUPS[$rule]) ? ESFW_Product_Badge::MEANING_GROUPS[$rule] : $rule;
            $filename = isset(ESFW_Product_Badge::IMAGE_MEANING_MAP[$meaning]) ? ESFW_Product_Badge::IMAGE_MEANING_MAP[$meaning] : 'sale.svg';

            $map['esfw_badge_rule_' . $rule] = ESFW_URL . 'assets/images/badges/' . $filename;
        }

        return $map;
    }
}
