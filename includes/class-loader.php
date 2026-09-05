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
    }

    /**
     * Enqueue frontend assets for the plugin.
     * @since 1.0.0
     */

    public function enqueue_frontend_assets()
    {
        if (!is_product()) {
            return;
        }

        $product_code_on_page = get_option('esfw_product_code') === 'yes'
            && get_option('esfw_show_product_code_product_page') === 'yes';
        $badge_on_page = get_option('esfw_product_badge') === 'yes'
            && get_option('esfw_badge_location_product') === 'yes';

        if (!$product_code_on_page && !$badge_on_page) {
            return;
        }

        wp_enqueue_style(
            'esfw-admin-style',
            ESFW_URL . 'assets/css/admin.css',
            ['dashicons'],
            ESFW_VERSION
        );

        wp_enqueue_script(
            'esfw-frontend-script',
            ESFW_URL . 'assets/js/admin.js',
            ['jquery'],
            ESFW_VERSION . '-' . filemtime(ESFW_PATH . 'assets/js/admin.js'),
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

                // Needed for the Product Badge "Custom Upload" media picker (wp.media).
                wp_enqueue_media();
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
