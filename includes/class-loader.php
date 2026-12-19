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
        require_once ESFW_PATH . 'modules/date-time-scheduling/class-date-time-display.php';

        new ESFW_Date_Time_Scheduling();
        new ESFW_DATE_TIME_SCHEDULING_DISPLAY();

        // Load WhatsApp module files.
        require_once ESFW_PATH . 'modules/whatsapp/class-whatsapp.php';
        require_once ESFW_PATH . 'modules/whatsapp/class-whatsapp-display.php';

        new ESFW_WhatsApp();
        new ESFW_WhatsApp_Display();

        // load invoice Delivery note file
        require_once ESFW_PATH . 'modules/invoice-delivery-note/class-invoice-delivery-note.php';
        require_once ESFW_PATH . 'modules/invoice-delivery-note/class-invoice-data.php';
        new ESFW_Invoice_Delivery_Note();

        // Load Product Cost Price module.
        require_once ESFW_PATH . 'modules/product-cost-price/class-product-cost-price.php';
        new ESFW_Product_Cost_Price();

        // Load Product Cost Price display.
        require_once ESFW_PATH . 'modules/product-cost-price/class-product-cost-price-display.php';
        $esfw_cost_price_display = new ESFW_Product_Cost_Price_Display();

        // Load Product Cost Price analytics.
        require_once ESFW_PATH . 'modules/product-cost-price/class-product-cost-price-analytics.php';
        new ESFW_Product_Cost_Price_Analytics($esfw_cost_price_display);

        // Load Bulk Product Editor module.
        require_once ESFW_PATH . 'modules/bulk-product-editor/class-bulk-product-editor.php';
        new ESFW_Bulk_Product_Editor();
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
            ['dashicons'],
            ESFW_VERSION . '-' . filemtime(ESFW_PATH . 'assets/css/admin.css')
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
                ESFW_VERSION . '-' . filemtime(ESFW_PATH . 'assets/css/admin.css')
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
                    'esfw-product-cost-price',
                    ESFW_URL . 'assets/css/product-cost-price.css',
                    ['esfw-admin-style'],
                    ESFW_VERSION . '-' . filemtime(
                        ESFW_PATH . 'assets/css/product-cost-price.css'
                    )
                );

                wp_enqueue_script(
                    'esfw-product-cost-price',
                    ESFW_URL . 'assets/js/cost-price.js',
                    ['jquery'],
                    ESFW_VERSION . '-' . filemtime(
                        ESFW_PATH . 'assets/js/cost-price.js'
                    ),
                    true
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

                wp_enqueue_style(
                    'esfw-invoice-delivery-note',
                    ESFW_URL . 'assets/css/invoice-delivery-note.css',
                    ['esfw-admin-style'],
                    ESFW_VERSION
                );

                wp_enqueue_script(
                    'esfw-invoice-delivery-note',
                    ESFW_URL . 'assets/js/invoice-delivery-note.js',
                    ['jquery'],
                    ESFW_VERSION . '-' . filemtime(ESFW_PATH . 'assets/js/invoice-delivery-note.js'),
                    true
                );

                wp_localize_script(
                    'esfw-invoice-delivery-note',
                    'esfwInvoicePreview',
                    array(
                        'ajaxUrl' => admin_url('admin-ajax.php'),
                        'nonce'   => wp_create_nonce('esfw_invoice_delivery_preview'),
                        'document_action_nonce'  => wp_create_nonce('esfw_preview_document_action'),
                    )
                );

                // Needed for the Product Badge "Custom Upload" media picker (wp.media).
                wp_enqueue_media();


                // Bulk Product Editor.
                wp_enqueue_style(
                    'esfw-bulk-product-editor',
                    ESFW_URL . 'assets/css/bulk-product-editor.css',
                    ['esfw-admin-style'],
                    ESFW_VERSION . '-' . filemtime(
                        ESFW_PATH . 'assets/css/bulk-product-editor.css'
                    )
                );

                wp_enqueue_script(
                    'esfw-bulk-product-editor',
                    ESFW_URL . 'assets/js/bulk-product-editor.js',
                    [],
                    ESFW_VERSION . '-' . filemtime(
                        ESFW_PATH . 'assets/js/bulk-product-editor.js'
                    ),
                    true
                );

                wp_localize_script(
                    'esfw-bulk-product-editor',
                    'esfwBpe',
                    [
                        'ajaxUrl'      => admin_url('admin-ajax.php'),
                        'nonce'        => wp_create_nonce('esfw_bpe_toggle'),
                        'ajaxNonce'    => wp_create_nonce('esfw_bpe_ajax'),
                        'confirmReset' => __('Reset this tab to its default settings?', 'elevatestore-for-woocommerce'),
                        'confirmUndo'  => __('Undo this whole batch? Every change in it is restored.', 'elevatestore-for-woocommerce'),
                        'dupSku'       => __('This SKU is already used by another product.', 'elevatestore-for-woocommerce'),
                        'salePrice'    => __('Sale price cannot be higher than regular price.', 'elevatestore-for-woocommerce'),
                        'fixErrors'    => __('Fix the highlighted rows before saving.', 'elevatestore-for-woocommerce'),
                        'discardEdits'    => __('You have unsaved changes. Discard them and continue?', 'elevatestore-for-woocommerce'),
                        'loading'         => __('Loading...', 'elevatestore-for-woocommerce'),
                        /* translators: 1: first row number, 2: last row number, 3: total products. */
                        'showing'         => __('Showing %1$s-%2$s of %3$s products', 'elevatestore-for-woocommerce'),
                        /* translators: 1: current page, 2: total pages. */
                        'pageOf'          => __('Page %1$s of %2$s', 'elevatestore-for-woocommerce'),
                        'loadError'       => __('Could not load products. Please reload the page.', 'elevatestore-for-woocommerce'),
                        'checkError'      => __('Could not check the products.', 'elevatestore-for-woocommerce'),
                        'historyError'    => __('Could not load history. Please reload the page.', 'elevatestore-for-woocommerce'),
                        'nothingToSave'   => __('Nothing to save.', 'elevatestore-for-woocommerce'),
                        /* translators: %1$s: number of rows saved. */
                        'saved'           => __('%1$s rows saved.', 'elevatestore-for-woocommerce'),
                        /* translators: 1: rows saved, 2: rows that failed. */
                        'savedWithErrors' => __('%1$s rows saved, %2$s need attention.', 'elevatestore-for-woocommerce'),
                        'saveError'       => __('Saving stopped because of an error. Reload the page to see what was saved.', 'elevatestore-for-woocommerce'),
                        'bulkSaveError'   => __('Bulk edit stopped because of an error. Reload the page to see what was saved.', 'elevatestore-for-woocommerce'),
                        'undoError'       => __('Undo stopped because of an error.', 'elevatestore-for-woocommerce'),
                        'selectRows'      => __('Select at least one row first.', 'elevatestore-for-woocommerce'),
                        'skipped'         => __('Skipped', 'elevatestore-for-woocommerce'),
                        'noChange'        => __('No change', 'elevatestore-for-woocommerce'),
                        /* translators: 1: number of products checked, 2: number of rows shown. */
                        'bulkSummary'     => __('%1$s products will be checked. Showing the first %2$s.', 'elevatestore-for-woocommerce'),
                        'confirmTitle'    => __('Confirm bulk edit', 'elevatestore-for-woocommerce'),
                        'cancel'          => __('Cancel', 'elevatestore-for-woocommerce'),
                        'confirmYes'      => __('Yes, apply', 'elevatestore-for-woocommerce'),
                        /* translators: %1$s: number of products. */
                        'confirmText'     => __('Are you sure you want to update %1$s product(s)? You can undo this later from History.', 'elevatestore-for-woocommerce'),
                        /* translators: 1: rows done, 2: total rows. */
                        'bulkProgress'    => __('Done %1$s of %2$s...', 'elevatestore-for-woocommerce'),
                        /* translators: 1: changed, 2: unchanged, 3: skipped. */
                        'bulkDone'        => __('Bulk edit finished: %1$s changed, %2$s unchanged, %3$s skipped.', 'elevatestore-for-woocommerce'),
                        'pickCategory'    => __('Select at least one category.', 'elevatestore-for-woocommerce'),
                        'noMedia'         => __('The media library is not available on this page.', 'elevatestore-for-woocommerce'),
                        'chooseImage'     => __('Choose product image', 'elevatestore-for-woocommerce'),
                        'useImage'        => __('Use this image', 'elevatestore-for-woocommerce'),
                        /* translators: 1: first row number, 2: last row number, 3: total records. */
                        'historyShowing'  => __('Showing %1$s-%2$s of %3$s records', 'elevatestore-for-woocommerce'),
                        /* translators: 1: changes restored, 2: changes skipped. */
                        'undone'          => __('Undo finished: %1$s changes restored, %2$s skipped.', 'elevatestore-for-woocommerce'),
                        'undoHint'        => __('You can undo this from the History tab.', 'elevatestore-for-woocommerce'),
                        'enabled'         => __('Enabled', 'elevatestore-for-woocommerce'),
                        'disabled'        => __('Disabled', 'elevatestore-for-woocommerce'),
                        'categories'      => __('Categories', 'elevatestore-for-woocommerce'),
                        'costAboveSale'   => __('Cost is above the sale price', 'elevatestore-for-woocommerce'),
                        'costAboveRegular' => __('Cost is above the regular price', 'elevatestore-for-woocommerce'),
                        'previewOnly'  => __('Design preview: this action is connected in a later step.', 'elevatestore-for-woocommerce'),
                    ]
                );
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

        if ('edit.php' === $hook && 'product' === $typenow) {
            wp_enqueue_style(
                'esfw-product-cost-price',
                ESFW_URL . 'assets/css/product-cost-price.css',
                ['esfw-admin-style'],
                ESFW_VERSION . '-' . filemtime(
                    ESFW_PATH . 'assets/css/product-cost-price.css'
                )
            );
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
                ESFW_VERSION . '-' . filemtime(ESFW_PATH . 'assets/css/admin.css')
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

            wp_enqueue_script(
                'esfw-product-cost-price',
                ESFW_URL . 'assets/js/cost-price.js',
                ['jquery'],
                ESFW_VERSION . '-' . filemtime(
                    ESFW_PATH . 'assets/js/cost-price.js'
                ),
                true
            );
            wp_enqueue_style(
                'esfw-product-cost-price',
                ESFW_URL . 'assets/css/product-cost-price.css',
                ['esfw-admin-style'],
                ESFW_VERSION . '-' . filemtime(
                    ESFW_PATH . 'assets/css/product-cost-price.css'
                )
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
