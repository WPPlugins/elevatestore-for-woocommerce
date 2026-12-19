<?php

if (!defined('ABSPATH')) {
    exit;
}
$esfw_invoice_data = ESFW_Invoice_Data::get_invoice_data();

if (isset($_POST['esfw_save'])) {

    check_admin_referer('esfw_settings');

    if (!current_user_can('manage_woocommerce')) {
        wp_die(
            esc_html__('You are not allowed to do this.', 'elevatestore-for-woocommerce')
        );
    }
}

/*
 * Feature card -> allowed tabs.
 */
$esfw_card_tabs = [
    'product-code-card'     => ['code-labels', 'general-settings', 'display-settings'],
    'order-duplicator-card' => [''],
    'product-barcode-card'  => ['barcode-general-settings', 'barcode-display-settings', 'barcode-advanced-settings'],
    'product-badge-card'    => ['badge-general-settings', 'badge-appearance', 'badge-display-locations', 'badge-scheduling'],
    'delivery-date-time'    => ['delivery-date-time', 'pickup-date-time', 'delivery-display-locations'],
    'whatsapp-card'         => ['whatsapp-general-settings', 'whatsapp-chat-window', 'whatsapp-display-settings'],
    'invoice-delivery-note' => ['invoice', 'delivery_note', 'delivery-note-display-setting'],
    'cost-price-card'       => ['cost-general-settings', 'cost-order-settings', 'cost-analytics-settings'],
    'bulk-product-editor-card' => ['bpe-manage', 'bpe-history', 'bpe-settings'],
];

$esfw_valid_cards = array_keys($esfw_card_tabs);

/*
 * Active card.
 */
$esfw_active_card = isset($_POST['esfw_active_card'])
    ? sanitize_key(wp_unslash($_POST['esfw_active_card']))
    : (
        isset($_GET['esfw_card'])
        ? sanitize_key(wp_unslash($_GET['esfw_card']))
        : 'product-code-card'
    );

if (!in_array($esfw_active_card, $esfw_valid_cards, true)) {
    $esfw_active_card = 'product-code-card';
}

/*
 * Requested tab.
 */
$esfw_requested_tab = isset($_POST['esfw_active_tab'])
    ? sanitize_key(wp_unslash($_POST['esfw_active_tab']))
    : (
        isset($_GET['esfw_tab'])
        ? sanitize_key(wp_unslash($_GET['esfw_tab']))
        : ''
    );

/*
 * Only allow a tab that belongs to the currently active card.
 */
$esfw_active_tab = in_array(
    $esfw_requested_tab,
    $esfw_card_tabs[$esfw_active_card],
    true
)
    ? $esfw_requested_tab
    : ($esfw_card_tabs[$esfw_active_card][0] ?? '');

/*
 * Product Code master status is required by the right sidebar.
 */
$esfw_product_code = get_option('esfw_product_code', 'no');

/*
 * WhatsApp preview values.
 */
$esfw_whatsapp_number = get_option('esfw_whatsapp_number', '');
$esfw_whatsapp_default_message = get_option('esfw_whatsapp_default_message', '');
$esfw_whatsapp_button_text = get_option(
    'esfw_whatsapp_button_text',
    'Chat on WhatsApp'
);
$esfw_whatsapp_tooltip_text = get_option(
    'esfw_whatsapp_tooltip_text',
    'Chat with us'
);
$esfw_whatsapp_button_position = get_option(
    'esfw_whatsapp_button_position',
    'right'
);
/*
 * Product Badge preview values.
 */
$esfw_badge_text = get_option('esfw_badge_text', 'Sale');

if (trim((string) $esfw_badge_text) === '') {
    $esfw_badge_text = 'Sale';
}

$esfw_badge_style = get_option('esfw_badge_style', '01');

/*
 * Product Barcode preview value.
 */
$esfw_barcode_type = ESFW_Barcode_Generator::get_current_type();

?>

<div class="wrap esfw-admin-wrap">

    <div class="esfw-header">
        <div class="esfw-header-left">

            <div class="esfw-logo">⚙</div>

            <div>

                <div class="heading-one">
                    <?php
                    esc_html_e(
                        'ElevateStore for WooCommerce',
                        'elevatestore-for-woocommerce'
                    );
                    ?>
                </div>

                <p>
                    <?php
                    esc_html_e(
                        'Powerful enhancements for your store and admin productivity.',
                        'elevatestore-for-woocommerce'
                    );
                    ?>
                </p>

                <span class="esfw-version">
                    <?php echo esc_html('Version : ' . ESFW_VERSION); ?>
                </span>

            </div>

        </div>
    </div>

    <?php settings_errors('esfw_messages'); ?>

    <form method="post">

        <?php wp_nonce_field('esfw_settings'); ?>

        <input
            type="hidden"
            name="esfw_active_card"
            id="esfw_active_card"
            value="<?php echo esc_attr($esfw_active_card); ?>">

        <input
            type="hidden"
            name="esfw_active_tab"
            id="esfw_active_tab"
            value="<?php echo esc_attr($esfw_active_tab); ?>">

        <div class="esfw-layout">

            <!-- Left Sidebar -->
            <div class="esfw-sidebar">

                <div class="esfw-sidebar-menu">

                    <div
                        class="esfw-submenu<?php echo $esfw_active_card === 'product-code-card' ? ' active' : ''; ?>"
                        data-target="product-code-card">
                        <?php
                        esc_html_e(
                            'Advanced Product Code',
                            'elevatestore-for-woocommerce'
                        );
                        ?>
                    </div>

                    <div
                        class="esfw-menu-item<?php echo $esfw_active_card === 'order-duplicator-card' ? ' active' : ''; ?>"
                        data-target="order-duplicator-card">
                        <?php
                        esc_html_e(
                            'Order Duplicator',
                            'elevatestore-for-woocommerce'
                        );
                        ?>
                    </div>

                    <div
                        class="esfw-menu-item<?php echo $esfw_active_card === 'product-barcode-card' ? ' active' : ''; ?>"
                        data-target="product-barcode-card">
                        <?php
                        esc_html_e(
                            'Product Barcode Generator',
                            'elevatestore-for-woocommerce'
                        );
                        ?>
                    </div>

                    <div
                        class="esfw-menu-item<?php echo $esfw_active_card === 'product-badge-card' ? ' active' : ''; ?>"
                        data-target="product-badge-card">
                        <?php
                        esc_html_e(
                            'Product Badge',
                            'elevatestore-for-woocommerce'
                        );
                        ?>
                    </div>

                    <div
                        class="esfw-menu-item<?php echo $esfw_active_card === 'delivery-date-time' ? ' active' : ''; ?>"
                        data-target="delivery-date-time">
                        <?php
                        esc_html_e(
                            'Delivery & Pickup Scheduling',
                            'elevatestore-for-woocommerce'
                        );
                        ?>
                    </div>

                    <div
                        class="esfw-menu-item<?php echo $esfw_active_card === 'whatsapp-card' ? ' active' : ''; ?>"
                        data-target="whatsapp-card">
                        <?php
                        esc_html_e(
                            'WhatsApp Support',
                            'elevatestore-for-woocommerce'
                        );
                        ?>
                    </div>
                    <div
                        class="esfw-menu-item<?php echo $esfw_active_card === 'cost-price-card' ? ' active' : ''; ?>"
                        data-target="cost-price-card">

                        <?php
                        esc_html_e(
                            'Product Cost Price',
                            'elevatestore-for-woocommerce'
                        );
                        ?>

                    </div>

                    <div
                        class="esfw-menu-item<?php echo $esfw_active_card === 'bulk-product-editor-card' ? ' active' : ''; ?>"
                        data-target="bulk-product-editor-card">
                        <?php
                        esc_html_e(
                            'Bulk Product Editor',
                            'elevatestore-for-woocommerce'
                        );
                        ?>
                    </div>

                    <!-- invoice Delivery note -->
                    <div
                        class="esfw-menu-item<?php echo $esfw_active_card === 'invoice-delivery-note' ? ' active' : ''; ?>"
                        data-target="invoice-delivery-note">
                        <?php
                        esc_html_e(
                            'Invoice & Delivery Note',
                            'elevatestore-for-woocommerce'
                        );
                        ?>
                    </div>



                </div>

            </div>

            <!-- Main Content -->
            <div class="esfw-main-content">

                <?php
                require ESFW_PATH . 'modules/product-code/setting-page.php';
                ?>

                <div
                    class="esfw-feature-card<?php echo $esfw_active_card === 'order-duplicator-card' ? ' active' : ''; ?>"
                    id="order-duplicator-card">
                    <?php
                    require ESFW_PATH . 'modules/order-duplicator/settings-page.php';
                    ?>
                </div>

                <div
                    class="esfw-feature-card<?php echo $esfw_active_card === 'product-barcode-card' ? ' active' : ''; ?>"
                    id="product-barcode-card">
                    <?php
                    require ESFW_PATH . 'modules/product-barcode/settings-page.php';
                    ?>
                </div>

                <div
                    class="esfw-feature-card<?php echo $esfw_active_card === 'product-badge-card' ? ' active' : ''; ?>"
                    id="product-badge-card">
                    <?php
                    require ESFW_PATH . 'modules/product-badge/settings-page.php';
                    ?>
                </div>

                <div
                    class="esfw-feature-card<?php echo $esfw_active_card === 'delivery-date-time' ? ' active' : ''; ?>"
                    id="delivery-date-time">
                    <?php
                    require ESFW_PATH . 'modules/date-time-scheduling/settings-page.php';
                    ?>
                </div>

                <div
                    class="esfw-feature-card<?php echo $esfw_active_card === 'whatsapp-card' ? ' active' : ''; ?>"
                    id="whatsapp-card">
                    <?php
                    require ESFW_PATH . 'modules/whatsapp/settings-page.php';
                    ?>
                </div>

                <div
                    class="esfw-feature-card<?php echo $esfw_active_card === 'invoice-delivery-note' ? ' active' : ''; ?>"
                    id="invoice-delivery-note">
                    <?php
                    require ESFW_PATH . 'modules/invoice-delivery-note/settings-page.php';
                    ?>
                </div>

                <div
                    class="esfw-feature-card<?php echo $esfw_active_card === 'cost-price-card' ? ' active' : ''; ?>"
                    id="cost-price-card">
                    <?php
                    require ESFW_PATH . 'modules/product-cost-price/settings-page.php';
                    ?>
                </div>


                <div
                    class="esfw-feature-card<?php echo $esfw_active_card === 'bulk-product-editor-card' ? ' active' : ''; ?>"
                    id="bulk-product-editor-card">
                    <?php
                    require ESFW_PATH . 'modules/bulk-product-editor/settings-page.php';
                    ?>
                </div>

            </div>

            <!-- Right Sidebar -->
            <div class="esfw-right-sidebar">

                <!-- Status -->
                <div class="esfw-side-card">

                    <div class="heading-three">
                        <?php
                        esc_html_e(
                            'Status',
                            'elevatestore-for-woocommerce'
                        );
                        ?>
                    </div>

                    <?php

                    $esfw_status_map = [
                        'product-code-card'     => $esfw_product_code,
                        'order-duplicator-card' => get_option(
                            'esfw_order_duplicator',
                            'no'
                        ),
                        'product-barcode-card'  => get_option(
                            'esfw_product_barcode',
                            'no'
                        ),
                        'product-badge-card'    => get_option(
                            'esfw_product_badge',
                            'no'
                        ),
                        'delivery-date-time'    => get_option(
                            'esfw_delivery_pickup_scheduling',
                            'no'
                        ),
                        'whatsapp-card'         => get_option(
                            'esfw_whatsapp',
                            'no'
                        ),
                        'invoice-delivery-note' => get_option(
                            'esfw_invoice_enabled',
                            'no'
                        ),

                        'cost-price-card' => get_option(
                            'esfw_product_cost_price',
                            'no'
                        ),

                        'bulk-product-editor-card' => get_option(
                            'esfw_bulk_product_editor',
                            'no'
                        ),
                    ];

                    $esfw_current_status = isset(
                        $esfw_status_map[$esfw_active_card]
                    )
                        ? $esfw_status_map[$esfw_active_card]
                        : 'no';

                    ?>

                    <span
                        class="esfw-status <?php echo esc_attr(
                                                $esfw_current_status === 'yes'
                                                    ? 'enabled'
                                                    : 'disabled'
                                            ); ?>">
                        <?php
                        echo $esfw_current_status === 'yes'
                            ? esc_html__(
                                'Enabled',
                                'elevatestore-for-woocommerce'
                            )
                            : esc_html__(
                                'Disabled',
                                'elevatestore-for-woocommerce'
                            );
                        ?>
                    </span>

                </div>

                <!-- Product Badge Live Preview -->
                <div
                    class="esfw-display-card esfw-badge-preview-card esfw-badge-preview-sidebar"
                    style="<?php echo $esfw_active_card === 'product-badge-card' ? '' : 'display:none;'; ?>">

                    <div class="heading-three">
                        <?php
                        esc_html_e(
                            'Live Preview',
                            'elevatestore-for-woocommerce'
                        );
                        ?>
                    </div>

                    <p>
                        <?php
                        esc_html_e(
                            'Updates instantly as you change any setting below — no need to save first.',
                            'elevatestore-for-woocommerce'
                        );
                        ?>
                    </p>

                    <div class="esfw-badge-preview-stage">

                        <div
                            id="esfw-badge-preview-wrap"
                            class="esfw-badge-position-wrap esfw-badge-pos-top-left">

                            <span
                                id="esfw-badge-preview-badge"
                                class="esfw-product-badge esfw-badge-design-<?php echo esc_attr($esfw_badge_style); ?>">
                                <?php
                                echo esc_html(
                                    $esfw_badge_text
                                        ? $esfw_badge_text
                                        : 'Sale'
                                );
                                ?>
                            </span>

                        </div>

                    </div>

                </div>

                <!-- Product Barcode Live Preview -->
                <div
                    class="esfw-display-card esfw-barcode-preview-card"
                    style="<?php echo $esfw_active_card === 'product-barcode-card' ? '' : 'display:none;'; ?>">

                    <div>

                        <div class="heading-three">
                            <?php
                            esc_html_e(
                                'Live Preview',
                                'elevatestore-for-woocommerce'
                            );
                            ?>
                        </div>

                        <p>
                            <?php
                            esc_html_e(
                                'Updates instantly as you change any setting below - no need to save first.',
                                'elevatestore-for-woocommerce'
                            );
                            ?>
                        </p>

                        <div class="esfw-barcode-preview-stage">

                            <div id="esfw-barcode-preview-wrap">

                                <span
                                    id="esfw-barcode-preview-image"
                                    class="esfw-barcode-preview-image">

                                    <?php
                                    echo wp_kses(
                                        ESFW_Barcode_Generator::generate_svg(
                                            ESFW_Barcode_Generator::get_types()[$esfw_barcode_type]['sample'],
                                            $esfw_barcode_type
                                        ),
                                        ESFW_Barcode_Generator::get_allowed_svg_tags()
                                    );
                                    ?>

                                </span>

                            </div>

                        </div>

                        <p
                            id="esfw-barcode-preview-desc"
                            class="esfw-barcode-preview-desc">
                            <?php
                            echo esc_html(
                                ESFW_Barcode_Generator::get_types()[$esfw_barcode_type]['description-in-details']
                            );
                            ?>
                        </p>

                    </div>

                </div>

                <!-- WhatsApp Live Preview -->
                <div
                    class="esfw-display-card esfw-whatsapp-preview-card"
                    style="<?php echo $esfw_active_card === 'whatsapp-card' ? '' : 'display:none;'; ?>">

                    <div class="heading-three">
                        <?php
                        esc_html_e(
                            'Live Preview',
                            'elevatestore-for-woocommerce'
                        );
                        ?>
                    </div>

                    <p>
                        <?php
                        esc_html_e(
                            'Updates instantly as you change any setting below — no need to save first.',
                            'elevatestore-for-woocommerce'
                        );
                        ?>
                    </p>

                    <!-- Closed State -->
                    <div
                        class="esfw-whatsapp-preview-box"
                        style="<?php echo $esfw_active_tab === 'whatsapp-general-settings' ? '' : 'display:none;'; ?>">

                        <div class="esfw-whatsapp-preview-box-header">

                            <span class="esfw-whatsapp-preview-status"></span>

                            <strong>
                                <?php
                                esc_html_e(
                                    'Product Page (Closed State)',
                                    'elevatestore-for-woocommerce'
                                );
                                ?>
                            </strong>

                            <span class="esfw-whatsapp-preview-label">
                                <?php
                                esc_html_e(
                                    'Floating Button',
                                    'elevatestore-for-woocommerce'
                                );
                                ?>
                            </span>

                        </div>

                        <div class="esfw-whatsapp-preview-product">

                            <div class="esfw-whatsapp-product-image">
                                <span class="esfw-whatsapp-product-image-icon">
                                    <span></span>
                                </span>
                            </div>

                            <div class="esfw-whatsapp-product-content">

                                <span></span>
                                <span></span>

                                <div class="esfw-whatsapp-product-price"></div>

                                <div class="esfw-whatsapp-product-button">
                                    Add to cart
                                </div>

                            </div>

                            <div
                                id="esfw-whatsapp-preview-floating"
                                class="esfw-whatsapp-preview-floating esfw-whatsapp-preview-position-<?php echo esc_attr($esfw_whatsapp_button_position); ?>">

                                <span
                                    id="esfw-whatsapp-preview-tooltip"
                                    class="esfw-whatsapp-preview-tooltip">
                                    <?php
                                    echo esc_html($esfw_whatsapp_tooltip_text);
                                    ?>
                                </span>

                                <span class="esfw-whatsapp-preview-floating-content">

                                    <img
                                        src="<?php echo esc_url(
                                                    ESFW_URL . 'assets/images/whatsapp/WhatsApp.svg'
                                                ); ?>"
                                        alt="<?php echo esc_attr__(
                                                    'WhatsApp',
                                                    'elevatestore-for-woocommerce'
                                                ); ?>">

                                    <span id="esfw-whatsapp-preview-text">
                                        <?php
                                        echo esc_html($esfw_whatsapp_button_text);
                                        ?>
                                    </span>

                                </span>

                            </div>

                        </div>

                    </div>

                    <!-- Open State -->
                    <div
                        class="esfw-whatsapp-preview-box"
                        style="<?php echo $esfw_active_tab === 'whatsapp-chat-window' ? '' : 'display:none;'; ?>">

                        <div class="esfw-whatsapp-preview-box-header">

                            <span class="esfw-whatsapp-preview-status"></span>

                            <strong>
                                <?php
                                esc_html_e(
                                    'Chat Window (Open State)',
                                    'elevatestore-for-woocommerce'
                                );
                                ?>
                            </strong>

                            <span class="esfw-whatsapp-preview-label">
                                <?php
                                esc_html_e(
                                    'Chat Interface',
                                    'elevatestore-for-woocommerce'
                                );
                                ?>
                            </span>

                        </div>

                        <div class="esfw-whatsapp-preview-chat">

                            <div class="esfw-whatsapp-preview-chat-header">

                                <img
                                    src="<?php echo esc_url(
                                                ESFW_URL . 'assets/images/whatsapp/WhatsApp.svg'
                                            ); ?>"
                                    alt="<?php echo esc_attr__(
                                                'WhatsApp',
                                                'elevatestore-for-woocommerce'
                                            ); ?>">

                                <strong>
                                    <?php
                                    esc_html_e(
                                        'WhatsApp',
                                        'elevatestore-for-woocommerce'
                                    );
                                    ?>
                                </strong>

                                <span class="esfw-whatsapp-preview-chat-close">
                                    ×
                                </span>

                            </div>

                            <div class="esfw-whatsapp-preview-chat-body">

                                <div class="esfw-whatsapp-preview-message">

                                    <span id="esfw-whatsapp-preview-chat-message">
                                        <?php
                                        echo esc_html(
                                            get_option(
                                                'esfw_whatsapp_chat_message',
                                                'Hi! How can we help you?'
                                            )
                                        );
                                        ?>
                                    </span>

                                    <small>10:24 AM</small>

                                </div>

                            </div>

                            <div class="esfw-whatsapp-preview-chat-footer">

                                <div class="esfw-whatsapp-preview-optin">

                                    <input
                                        type="checkbox"
                                        disabled>

                                    <span id="esfw-whatsapp-preview-optin-text">
                                        <?php
                                        echo esc_html(
                                            get_option(
                                                'esfw_whatsapp_optin_text',
                                                'I agree to be contacted through WhatsApp.'
                                            )
                                        );
                                        ?>
                                    </span>

                                </div>

                                <button
                                    type="button"
                                    id="esfw-whatsapp-preview-chat-button"
                                    class="esfw-whatsapp-preview-chat-button">

                                    <span class="esfw-whatsapp-preview-chat-button-text">
                                        <?php
                                        echo esc_html(
                                            get_option(
                                                'esfw_whatsapp_chat_button_text',
                                                'Message us on WhatsApp'
                                            )
                                        );
                                        ?>
                                    </span>

                                    <span class="esfw-whatsapp-preview-chat-button-icon">
                                        ➤
                                    </span>

                                </button>

                            </div>

                        </div>

                    </div>

                    <!-- Preview Settings -->
                    <div
                        class="esfw-whatsapp-preview-settings"
                        style="<?php echo $esfw_active_tab === 'whatsapp-general-settings' ? '' : 'display:none;'; ?>">

                        <div class="esfw-whatsapp-preview-settings-title">
                            <?php
                            esc_html_e(
                                'Preview Settings',
                                'elevatestore-for-woocommerce'
                            );
                            ?>
                        </div>

                        <div class="esfw-whatsapp-preview-setting">

                            <span>
                                <?php
                                esc_html_e(
                                    'Position',
                                    'elevatestore-for-woocommerce'
                                );
                                ?>
                            </span>

                            <strong id="esfw-whatsapp-preview-position">
                                <?php
                                echo esc_html(
                                    $esfw_whatsapp_button_position === 'left'
                                        ? 'Left'
                                        : 'Right'
                                );
                                ?>
                            </strong>

                        </div>

                        <div class="esfw-whatsapp-preview-setting">

                            <span>
                                <?php
                                esc_html_e(
                                    'Button Text',
                                    'elevatestore-for-woocommerce'
                                );
                                ?>
                            </span>

                            <strong id="esfw-whatsapp-preview-setting-text">
                                <?php
                                echo esc_html(
                                    $esfw_whatsapp_button_text
                                        ? $esfw_whatsapp_button_text
                                        : 'Chat with us'
                                );
                                ?>
                            </strong>

                        </div>

                        <div class="esfw-whatsapp-preview-setting">

                            <span>
                                <?php
                                esc_html_e(
                                    'Tooltip Text',
                                    'elevatestore-for-woocommerce'
                                );
                                ?>
                            </span>

                            <strong id="esfw-whatsapp-preview-setting-tooltip">
                                <?php
                                echo esc_html(
                                    $esfw_whatsapp_tooltip_text
                                        ? $esfw_whatsapp_tooltip_text
                                        : 'Chat with us'
                                );
                                ?>
                            </strong>

                        </div>

                    </div>

                </div>

                <!-- Invoice Live Preview -->
                <div
                    class="esfw-display-card"
                    id="esfw-invoice-delivery-preview-card"
                    style="<?php echo $esfw_active_card === 'invoice-delivery-note' ? '' : 'display:none;'; ?>">

                    <div class="heading-three">
                        <?php esc_html_e('Live Preview', 'elevatestore-for-woocommerce'); ?>
                    </div>

                    <p>
                        <?php esc_html_e(
                            'Preview your invoice or delivery note before generating the PDF.',
                            'elevatestore-for-woocommerce'
                        ); ?>
                    </p>

                    <!-- Invoice Small Preview -->
                    <div
                        class="esfw-invoice-preview-stage"
                        id="esfw-invoice-small-preview"
                        style="<?php echo in_array($esfw_active_tab, array('invoice', 'delivery-note-display-setting'), true) ? '' : 'display:none;'; ?>">
                        <div class="esfw-invoice-mini-viewport">
                            <div class="esfw-invoice-mini-a4  esfw-paper-<?php echo esc_attr(get_option('esfw_invoice_paper_size', 'a4')); ?>">
                                <?php
                                $esfw_active_document = 'invoice';
                                require ESFW_PATH . 'modules/invoice-delivery-note/class-invoice-live-preview.php';
                                ?>
                            </div>
                        </div>

                    </div>

                    <!-- Delivery Note Small Preview -->
                    <div
                        class="esfw-delivery-note-preview-stage"
                        id="esfw-delivery-note-small-preview"
                        style="<?php echo $esfw_active_tab === 'delivery_note' ? '' : 'display:none;'; ?>">

                        <div class="esfw-invoice-mini-viewport">
                            <div class="esfw-invoice-mini-a4  esfw-paper-<?php echo esc_attr(get_option('esfw_invoice_paper_size', 'a4')); ?>">
                                <?php
                                $esfw_active_document = 'delivery_note';
                                require ESFW_PATH . 'modules/invoice-delivery-note/class-delivery-note-live-preview.php';
                                ?>
                            </div>
                        </div>

                    </div>

                    <!-- Open Full Preview -->
                    <button
                        type="button"
                        class="button esfw-invoice-open-preview"
                        id="esfw-invoice-open-preview">

                        <?php esc_html_e('Open Full Preview', 'elevatestore-for-woocommerce'); ?>

                    </button>

                    <!-- Full Preview Modal -->
                    <div
                        id="esfw-invoice-full-preview"
                        class="esfw-invoice-full-preview"
                        aria-hidden="true">

                        <div class="esfw-invoice-preview-overlay"></div>

                        <div class="esfw-invoice-preview-modal">

                            <div class="esfw-invoice-preview-modal-header">

                                <div class="heading-three">
                                    <?php esc_html_e('Document Preview', 'elevatestore-for-woocommerce'); ?>
                                    <span class="esfw-paper-badge" id="esfw-paper-badge">
                                        <?php echo esc_html(strtoupper(get_option('esfw_invoice_paper_size', 'a4'))); ?>
                                    </span>
                                </div>

                                <div class="esfw-invoice-preview-actions">
                                    <button type="button" id="esfw-preview-print" class="button">
                                        <?php esc_html_e('Print', 'elevatestore-for-woocommerce'); ?>
                                    </button>

                                    <button
                                        type="button"
                                        id="esfw-preview-download-pdf"
                                        class="button button-primary">
                                        <?php esc_html_e('Download PDF', 'elevatestore-for-woocommerce'); ?>
                                    </button>
                                </div>

                                <button
                                    type="button"
                                    class="esfw-invoice-preview-modal-close"
                                    id="esfw-invoice-preview-modal-close"
                                    aria-label="<?php esc_attr_e('Close Preview', 'elevatestore-for-woocommerce'); ?>">
                                    &times;
                                </button>

                            </div>

                            <div class="esfw-invoice-preview-modal-body">

                                <!-- Full Invoice Preview -->
                                <div
                                    class="esfw-invoice-preview-a4  esfw-paper-<?php echo esc_attr(get_option('esfw_invoice_paper_size', 'a4')); ?>"
                                    data-full-preview-type="invoice">

                                    <?php
                                    $esfw_active_document = 'invoice';
                                    require ESFW_PATH . 'modules/invoice-delivery-note/class-invoice-live-preview.php';
                                    ?>

                                </div>

                                <!-- Full Delivery Note Preview -->
                                <div
                                    class="esfw-invoice-preview-a4  esfw-paper-<?php echo esc_attr(get_option('esfw_invoice_paper_size', 'a4')); ?>"
                                    data-full-preview-type="delivery_note"
                                    style="display:none;">

                                    <?php
                                    $esfw_active_document = 'delivery_note';
                                    require ESFW_PATH . 'modules/invoice-delivery-note/class-delivery-note-live-preview.php';
                                    ?>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>

                <!-- Help -->
                <div class="esfw-side-card">

                    <div class="heading-three">
                        <?php
                        esc_html_e(
                            'Need Help?',
                            'elevatestore-for-woocommerce'
                        );
                        ?>
                    </div>

                    <p>
                        <?php
                        esc_html_e(
                            'Documentation coming soon.',
                            'elevatestore-for-woocommerce'
                        );
                        ?>
                    </p>

                </div>

            </div>

        </div>

    </form>

</div>