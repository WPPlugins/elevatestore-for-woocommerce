<?php

if (!defined('ABSPATH')) {
    exit;
}

class ESFW_WhatsApp_Display
{

    /**
     * Constructor.
     *
     * Initialize WhatsApp display hooks.
     *
     * @since 1.0.0
     */
    public function __construct()
    {
        /*
         * Do nothing if the WhatsApp module is disabled.
         */
        if (get_option('esfw_whatsapp', 'no') !== 'yes') {
            return;
        }

        /*
         * Display WhatsApp button on the single product page.
         */
        if (get_option('esfw_whatsapp_product_pages', 'yes') === 'yes') {
            add_action(
                'woocommerce_single_product_summary',
                [$this, 'show_product_whatsapp_button'],
                35
            );
        }
        /*
        * Display WhatsApp button on the shop page.
        */
            if (get_option('esfw_whatsapp_shop_page', 'yes') === 'yes') {
                add_action(
                    'woocommerce_after_shop_loop',
                    [$this, 'show_shop_whatsapp_button'],
                    35
                );
            }
            /*
            * Display WhatsApp button on the cart page. 
            */
            if (get_option('esfw_whatsapp_cart_page', 'no') === 'yes') {
                add_action(
                    'woocommerce_after_cart',
                    [$this, 'show_cart_whatsapp_button'],
                    35
                );
            }
            /**Display WhatsApp button on the checkout page */
            if (get_option('esfw_whatsapp_checkout_page', 'no') === 'yes') {
                add_action(
                    'woocommerce_after_checkout_form',
                    [$this, 'show_checkout_whatsapp_button'],
                    35
                );
            }
            /**
             * Display WhatsApp on WooCommerce Cart Block pages.
             */
            if (get_option('esfw_whatsapp_cart_page', 'no') === 'yes') {
                add_action(
                    'wp_footer',
                    [$this, 'show_cart_whatsapp_block'],
                    35
                );
            }

            /**
             * Display WhatsApp on WooCommerce Checkout Block pages.
             */
            if (get_option('esfw_whatsapp_checkout_page', 'no') === 'yes') {
                add_action(
                    'wp_footer',
                    [$this, 'show_checkout_whatsapp_block'],
                    35
                );
            }
            /*
            * Display WhatsApp button on general pages.
             */
             if (get_option('esfw_whatsapp_general_pages', 'yes') === 'yes') {
                add_action(
                    'wp_footer',
                    [$this, 'show_general_whatsapp_button'],
                    35
                );
            }
            
        }

        


    /**
     * Display WhatsApp button on the product page.
     *
     * @since 1.0.0
     */
    public function show_product_whatsapp_button()
    {
        if (!$this->is_whatsapp_device_allowed()) {
         return;
        }
        global $product;

        if (!$product || !is_a($product, 'WC_Product')) {
            return;
        }
         if (get_option('esfw_whatsapp_floating_button', 'yes') !== 'yes') {
            return;
        
            }

        /*
         * Get WhatsApp number from settings.
         */
        $phone_number = get_option(
             'esfw_whatsapp_number',
            ''
        );

        /*
         * Do not display the button if
         * no WhatsApp number is configured.
         */
        if (empty($phone_number)) {
            return;
        }

        /*
         * Get button text.
         */
        $button_text = get_option(
            'esfw_whatsapp_button_text',
            'Chat on WhatsApp'
        );
        /*
        * Get Chat Button Text.
        */
        $chat_button_text = get_option(
            'esfw_whatsapp_chat_button_text',
            'Open WhatsApp'
        );

        /*
         * Get custom message.
         */
        $message = get_option(
           'esfw_whatsapp_default_message',
            'Hello, I am interested in this product.'
        );
        /*
        * Product information.
        */
        $product_name = $product->get_name();
        $product_url  = get_permalink($product->get_id());

        /*
        * Get product categories.
        */
        $categories = wp_get_post_terms(
            $product->get_id(),
            'product_cat',
            [
                'fields' => 'names',
            ]
        );

        $category_name = !empty($categories)
            ? implode(', ', $categories)
            : '';

        /*
        * Get store information.
        */
        $store_name = get_bloginfo('name');
        $home_url   = home_url();

        /*
        * Replace message variables with actual values.
        */
       $message = str_replace(
            [
                '{SITE}',
                '{TITLE}',
                '{HOME}',
                '{URL}',
                '{HREF}',
            ],
            [
                $store_name,
                $product_name,
                $home_url,
                $product_url,
                $product_url,
            ],
            $message
        );
            /*
            * Clean the phone number.
            *
            * WhatsApp requires the number without
            * spaces, + sign, brackets or hyphens.
             */
                        $phone_number = preg_replace(
                            '/[^0-9]/',
                            '',
                            $phone_number
                        );

        ?>

        <div class="esfw-whatsapp-widget esfw-whatsapp-position-<?php echo esc_attr(get_option('esfw_whatsapp_button_position', 'right')); ?>">  

            <button 
                type="button" 
                class="esfw-whatsapp-button <?php echo empty($button_text) ? 'esfw-whatsapp-button-icon-only' : ''; ?> esfw-whatsapp-open-chat"
                title="<?php echo esc_attr(get_option('esfw_whatsapp_tooltip_text', '')); ?>" 
                aria-label="<?php echo esc_attr(get_option('esfw_whatsapp_tooltip_text', '')); ?>" 
            > 
                <img 
                    src="<?php echo esc_url(ESFW_URL . 'assets/images/whatsapp/WhatsApp.svg'); ?>" 
                    alt="<?php echo esc_attr__('WhatsApp', 'elevatestore-for-woocommerce'); ?>" 
                > 
                <span class="esfw-whatsapp-button-text">
                    <?php echo esc_html($button_text); ?>
                </span>
            </button>


            <!-- =====================================================
                Notification Bubble
            ====================================================== -->

            <?php
            $notification_enabled = get_option(
                'esfw_whatsapp_notification_bubble',
                'no'
            );

            $notification_text = get_option(
                'esfw_whatsapp_notification_text',
                'Need any help? Chat with us!'
            );

            $notification_delay = get_option(
                'esfw_whatsapp_notification_delay',
                '3'
            );
            ?>

            <?php if ($notification_enabled === 'yes') : ?>

                <div
                    class="esfw-whatsapp-notification-bubble"
                    data-notification-delay="<?php echo esc_attr($notification_delay); ?>"
                >

                    <span class="esfw-whatsapp-notification-text">
                        <?php echo esc_html($notification_text); ?>
                    </span>

                    <button
                        type="button"
                        class="esfw-whatsapp-notification-close"
                        aria-label="<?php esc_attr_e(
                            'Close notification',
                            'elevatestore-for-woocommerce'
                        ); ?>"
                    >
                        &times;
                    </button>

                </div>

            <?php endif; ?>


            <!-- =====================================================
                Mini Chat Window
            ====================================================== -->

            <div 
                class="esfw-whatsapp-chat-window" 
                aria-hidden="true" 
                data-auto-open="<?php echo esc_attr(get_option('esfw_whatsapp_auto_open', 'no')); ?>" 
                data-auto-open-delay="<?php echo esc_attr(get_option('esfw_whatsapp_auto_open_delay', 5)); ?>" 
                data-min-pages="<?php echo esc_attr(get_option('esfw_whatsapp_min_pages', 1)); ?>"
            > 
                        
                <div class="esfw-whatsapp-chat-header"> 

                    <div class="esfw-whatsapp-chat-brand"> 

                        <div class="esfw-whatsapp-chat-logo"> 
                            <img 
                                src="<?php echo esc_url(ESFW_URL . 'assets/images/whatsapp/WhatsApp.svg'); ?>" 
                                alt="" 
                            > 
                        </div> 

                        <div class="esfw-whatsapp-chat-title"> 

                            <strong> 
                                <?php echo esc_html__('WhatsApp', 'elevatestore-for-woocommerce'); ?> 
                            </strong> 

                             

                        </div> 

                    </div> 

                    <button 
                        type="button" 
                        class="esfw-whatsapp-close-chat" 
                        aria-label="<?php echo esc_attr__('Close chat', 'elevatestore-for-woocommerce'); ?>" 
                    > 
                        &times; 
                    </button>

                        </div>

                    <div class="esfw-whatsapp-chat-body">

                            <div class="esfw-whatsapp-message esfw-whatsapp-message-one">
                        <?php
                        $chat_message = get_option(
                            'esfw_whatsapp_chat_message',
                            ''
                        );

                        $chat_message = str_replace(
                            [
                                '{SITE}',
                                '{TITLE}',
                                '{HOME}',
                                '{URL}',
                                '{HREF}',
                            ],
                            [
                                $store_name,
                                $product_name,
                                $home_url,
                                $product_url,
                                $product_url,
                            ],
                            $chat_message
                        );

                        echo esc_html($chat_message);
                        ?>
        </div>

                                <div class="esfw-whatsapp-typing esfw-whatsapp-typing-one">
                                    <span></span>
                                    <span></span>
                                    <span></span>
                                </div>

                                <div class="esfw-whatsapp-message esfw-whatsapp-message-two">
                                    <?php
                                    echo esc_html(
                                        'I see you\'re interested in "' . $product_name . '".'
                                    );
                                    ?>
                                </div>

                                <div class="esfw-whatsapp-typing esfw-whatsapp-typing-two">
                                    <span></span>
                                    <span></span>
                                    <span></span>
                                </div>

                                <div class="esfw-whatsapp-message esfw-whatsapp-message-three">
                                    Need any help with this product? 
                                    Click the button below — our team is here to help!
                                </div>

                            </div>

                        

                        <div class="esfw-whatsapp-chat-footer">
                            <?php
                                $optin_text = get_option(
                                    'esfw_whatsapp_optin_text',
                                    ''
                                );

                                $require_approval = get_option(
                                    'esfw_whatsapp_require_approval',
                                    'no'
                                );
                                ?>

                            <?php if ($require_approval === 'yes' && !empty($optin_text)) : ?>

                                    <label class="esfw-whatsapp-optin">

                                        <input
                                            type="checkbox"
                                            class="esfw-whatsapp-optin-checkbox"
                                            <?php echo $require_approval === 'yes' ? 'required' : ''; ?>
                                        >

                                        <span>
                                            <?php echo esc_html($optin_text); ?>
                                        </span>

                                    </label>

                                <?php endif; ?>

                            <button
                                type="button"
                                class="esfw-whatsapp-open-chat-button"
                                data-whatsapp-number="<?php echo esc_attr($phone_number); ?>"
                                data-whatsapp-message="<?php echo esc_attr($message); ?>"
                            >
                                <span>
                                <?php echo esc_html($chat_button_text); ?>
                                </span>
                                <span class="esfw-whatsapp-action-icon">

                                    <img
                                        class="esfw-whatsapp-action-whatsapp"
                                        src="<?php echo esc_url(ESFW_URL . 'assets/images/whatsapp/WhatsApp.svg'); ?>"
                                        alt=""
                                    >

                                    <span class="esfw-whatsapp-action-send">
                                        &#10148;
                                    </span>

                                </span>
                            </button>

                        </div>

                </div>

            </div>
        <?php 
    }

    /**
     * Display WhatsApp button on the shop page.
     *
     * @since 1.0.0
     */
    public function show_shop_whatsapp_button()
    {
        if (!$this->is_whatsapp_device_allowed()) {
            return;
        }
        if (get_option('esfw_whatsapp_floating_button', 'yes') !== 'yes') {
            return;
        }

        $phone_number = get_option(
            'esfw_whatsapp_number',
            ''
        );

        if (empty($phone_number)) {
            return;
        }

        $chat_button_text = get_option(
            'esfw_whatsapp_chat_button_text',
            'Open WhatsApp'
        );

        $notification_enabled = get_option(
            'esfw_whatsapp_notification_bubble',
            'no'
        );

        $notification_text = get_option(
            'esfw_whatsapp_notification_text',
            'Need any help? Chat with us!'
        );

        $notification_delay = get_option(
            'esfw_whatsapp_notification_delay',
            '3'
        );

        $optin_text = get_option(
            'esfw_whatsapp_optin_text',
            ''
        );

        $require_approval = get_option(
            'esfw_whatsapp_require_approval',
            'no'
        );
        $button_text = get_option(
            'esfw_whatsapp_button_text',
            'Chat on WhatsApp'
        );

        $phone_number = preg_replace(
            '/[^0-9]/',
            '',
            $phone_number
        );

        ?>

        <div class="esfw-whatsapp-widget esfw-whatsapp-position-<?php echo esc_attr(get_option('esfw_whatsapp_button_position', 'right')); ?>">

            <button
                type="button"
              class="esfw-whatsapp-button <?php echo empty($button_text) ? 'esfw-whatsapp-button-icon-only' : ''; ?> esfw-whatsapp-open-chat"
                title="<?php echo esc_attr(get_option('esfw_whatsapp_tooltip_text', 'Chat with us')); ?>"
                aria-label="<?php echo esc_attr(get_option('esfw_whatsapp_tooltip_text', 'Chat with us')); ?>"
            >
                <img
                    src="<?php echo esc_url(ESFW_URL . 'assets/images/whatsapp/WhatsApp.svg'); ?>"
                    alt="<?php echo esc_attr__('WhatsApp', 'elevatestore-for-woocommerce'); ?>"
                >
                <span class="esfw-whatsapp-button-text">
                     <?php echo esc_html($button_text); ?>
                </span>
            </button>

            <!-- =====================================================
                 Notification Bubble
            ====================================================== -->

            <?php if ($notification_enabled === 'yes') : ?>

                <div
                    class="esfw-whatsapp-notification-bubble"
                    data-notification-delay="<?php echo esc_attr($notification_delay); ?>"
                >

                    <span class="esfw-whatsapp-notification-text">
                        <?php echo esc_html($notification_text); ?>
                    </span>

                    <button
                        type="button"
                        class="esfw-whatsapp-notification-close"
                        aria-label="<?php esc_attr_e(
                            'Close notification',
                            'elevatestore-for-woocommerce'
                        ); ?>"
                    >
                        &times;
                    </button>

                </div>

            <?php endif; ?>

            <!-- =====================================================
                 Mini Chat Window
            ====================================================== -->

            <div
                class="esfw-whatsapp-chat-window"
                aria-hidden="true"
                data-auto-open="<?php echo esc_attr(get_option('esfw_whatsapp_auto_open', 'no')); ?>"
                data-auto-open-delay="<?php echo esc_attr(get_option('esfw_whatsapp_auto_open_delay', 5)); ?>"
                data-min-pages="<?php echo esc_attr(get_option('esfw_whatsapp_min_pages', 1)); ?>"
            >

                <div class="esfw-whatsapp-chat-header">

                    <div class="esfw-whatsapp-chat-brand">

                        <div class="esfw-whatsapp-chat-logo">
                            <img
                                src="<?php echo esc_url(ESFW_URL . 'assets/images/whatsapp/WhatsApp.svg'); ?>"
                                alt=""
                            >
                        </div>

                        <div class="esfw-whatsapp-chat-title">

                            <strong>
                                <?php echo esc_html__('WhatsApp', 'elevatestore-for-woocommerce'); ?>
                            </strong>

                           

                        </div>

                    </div>

                    <button
                        type="button"
                        class="esfw-whatsapp-close-chat"
                        aria-label="<?php echo esc_attr__('Close chat', 'elevatestore-for-woocommerce'); ?>"
                    >
                        &times;
                    </button>

                </div>

               <div class="esfw-whatsapp-chat-body">

                        <div class="esfw-whatsapp-message esfw-whatsapp-message-one">
                            <?php
                            echo esc_html(
                                str_replace(
                                    '{SITE}',
                                    get_bloginfo('name'),
                                    'Hi! 👋 Welcome to {SITE}.'
                                )
                            );
                            ?>
                        </div>

                        <div class="esfw-whatsapp-typing esfw-whatsapp-typing-one">
                            <span></span>
                            <span></span>
                            <span></span>
                        </div>

                        <div class="esfw-whatsapp-message esfw-whatsapp-message-two">
                            Looking for a particular product?
                        </div>

                        <div class="esfw-whatsapp-typing esfw-whatsapp-typing-two">
                            <span></span>
                            <span></span>
                            <span></span>
                        </div>

                        <div class="esfw-whatsapp-message esfw-whatsapp-message-three">
                            Our team is here to help you find exactly what you need!😊
                        </div>

                </div>

                <div class="esfw-whatsapp-chat-footer">

                    <?php if ($require_approval === 'yes' && !empty($optin_text)) : ?>

                        <label class="esfw-whatsapp-optin">

                            <input
                                type="checkbox"
                                class="esfw-whatsapp-optin-checkbox"
                                required
                            >

                            <span>
                                <?php echo esc_html($optin_text); ?>
                            </span>

                        </label>

                    <?php endif; ?>

                    <button
                        type="button"
                        class="esfw-whatsapp-open-chat-button"
                        data-whatsapp-number="<?php echo esc_attr($phone_number); ?>"
                        data-whatsapp-message=""
                    >
                        <span>
                            <?php echo esc_html($chat_button_text); ?>
                        </span>

                        <span class="esfw-whatsapp-action-icon">

                            <img
                                class="esfw-whatsapp-action-whatsapp"
                                src="<?php echo esc_url(ESFW_URL . 'assets/images/whatsapp/WhatsApp.svg'); ?>"
                                alt=""
                            >

                            <span class="esfw-whatsapp-action-send">
                                &#10148;
                            </span>

                        </span>

                    </button>

                </div>

            </div>

        </div>

        <?php
    }
    /**
 * Display WhatsApp button on the cart page.
 *
 * @since 1.0.0
 */
public function show_cart_whatsapp_button()
{
    if (!$this->is_whatsapp_device_allowed()) {
        return;
    }
    if (get_option('esfw_whatsapp_floating_button', 'yes') !== 'yes') {
        return;
    }

    $phone_number = get_option(
        'esfw_whatsapp_number',
        ''
    );

    if (empty($phone_number)) {
        return;
    }

    $chat_button_text = get_option(
        'esfw_whatsapp_chat_button_text',
        'Open WhatsApp'
    );

    $notification_enabled = get_option(
        'esfw_whatsapp_notification_bubble',
        'no'
    );

    $notification_text = get_option(
        'esfw_whatsapp_notification_text',
        'Need any help? Chat with us!'
    );

    $notification_delay = get_option(
        'esfw_whatsapp_notification_delay',
        '3'
    );

    $optin_text = get_option(
        'esfw_whatsapp_optin_text',
        ''
    );

    $require_approval = get_option(
        'esfw_whatsapp_require_approval',
        'no'
    );
    $button_text = get_option(
    'esfw_whatsapp_button_text',
    'Chat on WhatsApp'
  );

    $phone_number = preg_replace(
        '/[^0-9]/',
        '',
        $phone_number
    );

    ?>

            <div class="esfw-whatsapp-widget esfw-whatsapp-position-<?php echo esc_attr(get_option('esfw_whatsapp_button_position', 'right')); ?>">

                <button
                    type="button"
                   class="esfw-whatsapp-button <?php echo empty($button_text) ? 'esfw-whatsapp-button-icon-only' : ''; ?> esfw-whatsapp-open-chat"
                    title="<?php echo esc_attr(get_option('esfw_whatsapp_tooltip_text', 'Chat with us')); ?>"
                    aria-label="<?php echo esc_attr(get_option('esfw_whatsapp_tooltip_text', 'Chat with us')); ?>"
                >
                    <img
                        src="<?php echo esc_url(ESFW_URL . 'assets/images/whatsapp/WhatsApp.svg'); ?>"
                        alt="<?php echo esc_attr__('WhatsApp', 'elevatestore-for-woocommerce'); ?>"
                    >
                    <span class="esfw-whatsapp-button-text">
                        <?php echo esc_html($button_text); ?>
                    </span>
                </button>

                <?php if ($notification_enabled === 'yes') : ?>

                    <div
                        class="esfw-whatsapp-notification-bubble"
                        data-notification-delay="<?php echo esc_attr($notification_delay); ?>"
                    >

                        <span class="esfw-whatsapp-notification-text">
                            <?php echo esc_html($notification_text); ?>
                        </span>

                        <button
                            type="button"
                            class="esfw-whatsapp-notification-close"
                            aria-label="<?php esc_attr_e(
                                'Close notification',
                                'elevatestore-for-woocommerce'
                            ); ?>"
                        >
                            &times;
                        </button>

                    </div>

                <?php endif; ?>

                <div
                    class="esfw-whatsapp-chat-window"
                    aria-hidden="true"
                    data-auto-open="<?php echo esc_attr(get_option('esfw_whatsapp_auto_open', 'no')); ?>"
                    data-auto-open-delay="<?php echo esc_attr(get_option('esfw_whatsapp_auto_open_delay', 5)); ?>"
                    data-min-pages="<?php echo esc_attr(get_option('esfw_whatsapp_min_pages', 1)); ?>"
                >

                    <div class="esfw-whatsapp-chat-header">

                        <div class="esfw-whatsapp-chat-brand">

                            <div class="esfw-whatsapp-chat-logo">
                                <img
                                    src="<?php echo esc_url(ESFW_URL . 'assets/images/whatsapp/WhatsApp.svg'); ?>"
                                    alt=""
                                >
                            </div>

                            <div class="esfw-whatsapp-chat-title">

                                <strong>
                                    <?php echo esc_html__('WhatsApp', 'elevatestore-for-woocommerce'); ?>
                                </strong>

                               
                            </div>

                        </div>

                        <button
                            type="button"
                            class="esfw-whatsapp-close-chat"
                            aria-label="<?php echo esc_attr__('Close chat', 'elevatestore-for-woocommerce'); ?>"
                        >
                            &times;
                        </button>

                    </div>

                    <div class="esfw-whatsapp-chat-body">

                        <div class="esfw-whatsapp-message esfw-whatsapp-message-one">
                            <?php
                            echo esc_html(
                                str_replace(
                                    '{SITE}',
                                    get_bloginfo('name'),
                                    'Hi! 👋 Welcome to {SITE}.'
                                )
                            );
                            ?>
                        </div>

                        <div class="esfw-whatsapp-typing esfw-whatsapp-typing-one">
                            <span></span>
                            <span></span>
                            <span></span>
                        </div>

                        <div class="esfw-whatsapp-message esfw-whatsapp-message-two">
                            Need help with your order?
                        </div>

                        <div class="esfw-whatsapp-typing esfw-whatsapp-typing-two">
                            <span></span>
                            <span></span>
                            <span></span>
                        </div>

                        <div class="esfw-whatsapp-message esfw-whatsapp-message-three">
                            Our team is here to help you with your order! 😊
                        </div>

                    </div>

                    <div class="esfw-whatsapp-chat-footer">

                        <?php if ($require_approval === 'yes' && !empty($optin_text)) : ?>

                            <label class="esfw-whatsapp-optin">

                                <input
                                    type="checkbox"
                                    class="esfw-whatsapp-optin-checkbox"
                                    required
                                >

                                <span>
                                    <?php echo esc_html($optin_text); ?>
                                </span>

                            </label>

                        <?php endif; ?>

                        <button
                            type="button"
                            class="esfw-whatsapp-open-chat-button"
                            data-whatsapp-number="<?php echo esc_attr($phone_number); ?>"
                            data-whatsapp-message=""
                        >
                            <span>
                                <?php echo esc_html($chat_button_text); ?>
                            </span>

                            <span class="esfw-whatsapp-action-icon">

                                <img
                                    class="esfw-whatsapp-action-whatsapp"
                                    src="<?php echo esc_url(ESFW_URL . 'assets/images/whatsapp/WhatsApp.svg'); ?>"
                                    alt=""
                                >

                                <span class="esfw-whatsapp-action-send">
                                    &#10148;
                                </span>

                            </span>

                        </button>

                    </div>

                </div>

            </div>

    <?php
    }
        /**
     * Display WhatsApp button on the WooCommerce Cart Block.
     *
     * @since 1.0.0
     */
    public function show_cart_whatsapp_block()
    {
        if (!is_cart()) {
            return;
        }

        if (!has_block('woocommerce/cart')) {
            return;
        }

        $this->show_cart_whatsapp_button();
    }
    /**
 * Display WhatsApp button on the checkout page.
 *
 * @since 1.0.0
 */
public function show_checkout_whatsapp_button()
{
    if (!$this->is_whatsapp_device_allowed()) {
        return;
    }
    if (get_option('esfw_whatsapp_floating_button', 'yes') !== 'yes') {
        return;
    }

    $phone_number = get_option('esfw_whatsapp_number', '');

    if (empty($phone_number)) {
        return;
    }

    $chat_button_text = get_option(
        'esfw_whatsapp_chat_button_text',
        'Open WhatsApp'
    );

    $notification_enabled = get_option(
        'esfw_whatsapp_notification_bubble',
        'no'
    );

    $notification_text = get_option(
        'esfw_whatsapp_notification_text',
        'Need any help? Chat with us!'
    );

    $notification_delay = get_option(
        'esfw_whatsapp_notification_delay',
        '3'
    );

    $optin_text = get_option(
        'esfw_whatsapp_optin_text',
        ''
    );

    $require_approval = get_option(
        'esfw_whatsapp_require_approval',
        'no'
    );
    $button_text = get_option(
    'esfw_whatsapp_button_text',
    'Chat on WhatsApp'
);

    $phone_number = preg_replace
    ('/[^0-9]/', '', $phone_number);

    ?>

    <div class="esfw-whatsapp-widget esfw-whatsapp-position-<?php echo esc_attr(get_option('esfw_whatsapp_button_position', 'right')); ?>">

        <button
            type="button"
            class="esfw-whatsapp-button <?php echo empty($button_text) ? 'esfw-whatsapp-button-icon-only' : ''; ?> esfw-whatsapp-open-chat"
            title="<?php echo esc_attr(get_option('esfw_whatsapp_tooltip_text', 'Chat with us')); ?>"
            aria-label="<?php echo esc_attr(get_option('esfw_whatsapp_tooltip_text', 'Chat with us')); ?>"
        >
            <img
                src="<?php echo esc_url(ESFW_URL . 'assets/images/whatsapp/WhatsApp.svg'); ?>"
                alt="<?php echo esc_attr__('WhatsApp', 'elevatestore-for-woocommerce'); ?>"
            >
            <span class="esfw-whatsapp-button-text">
                <?php echo esc_html($button_text); ?>
            </span>
        </button>

        <?php if ($notification_enabled === 'yes') : ?>

            <div
                class="esfw-whatsapp-notification-bubble"
                data-notification-delay="<?php echo esc_attr($notification_delay); ?>"
            >
                <span class="esfw-whatsapp-notification-text">
                    <?php echo esc_html($notification_text); ?>
                </span>

                <button
                    type="button"
                    class="esfw-whatsapp-notification-close"
                    aria-label="<?php esc_attr_e('Close notification', 'elevatestore-for-woocommerce'); ?>"
                >
                    &times;
                </button>
            </div>

        <?php endif; ?>

        <div
            class="esfw-whatsapp-chat-window"
            aria-hidden="true"
            data-auto-open="<?php echo esc_attr(get_option('esfw_whatsapp_auto_open', 'no')); ?>"
            data-auto-open-delay="<?php echo esc_attr(get_option('esfw_whatsapp_auto_open_delay', 5)); ?>"
            data-min-pages="<?php echo esc_attr(get_option('esfw_whatsapp_min_pages', 1)); ?>"
        >

            <div class="esfw-whatsapp-chat-header">

                <div class="esfw-whatsapp-chat-brand">

                    <div class="esfw-whatsapp-chat-logo">
                        <img
                            src="<?php echo esc_url(ESFW_URL . 'assets/images/whatsapp/WhatsApp.svg'); ?>"
                            alt=""
                        >
                    </div>

                    <div class="esfw-whatsapp-chat-title">

                        <strong>
                            <?php echo esc_html__('WhatsApp', 'elevatestore-for-woocommerce'); ?>
                        </strong>

                       
                    </div>

                </div>

                <button
                    type="button"
                    class="esfw-whatsapp-close-chat"
                    aria-label="<?php echo esc_attr__('Close chat', 'elevatestore-for-woocommerce'); ?>"
                >
                    &times;
                </button>

            </div>

            <div class="esfw-whatsapp-chat-body">

                <div class="esfw-whatsapp-message esfw-whatsapp-message-one">
                    <?php
                    echo esc_html(
                        str_replace(
                            '{SITE}',
                            get_bloginfo('name'),
                            'Hi! 👋 Need any help with your order?'
                        )
                    );
                    ?>
                </div>

                <div class="esfw-whatsapp-typing esfw-whatsapp-typing-one">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>

                <div class="esfw-whatsapp-message esfw-whatsapp-message-two">
                    Have a question before completing your purchase?
                </div>

                <div class="esfw-whatsapp-typing esfw-whatsapp-typing-two">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>

                <div class="esfw-whatsapp-message esfw-whatsapp-message-three">
                    Our team is here to help! 😊
                </div>

            </div>

            <div class="esfw-whatsapp-chat-footer">

                <?php if ($require_approval === 'yes' && !empty($optin_text)) : ?>

                    <label class="esfw-whatsapp-optin">

                        <input
                            type="checkbox"
                            class="esfw-whatsapp-optin-checkbox"
                            required
                        >

                        <span>
                            <?php echo esc_html($optin_text); ?>
                        </span>

                    </label>

                <?php endif; ?>

                <button
                    type="button"
                    class="esfw-whatsapp-open-chat-button"
                    data-whatsapp-number="<?php echo esc_attr($phone_number); ?>"
                    data-whatsapp-message=""
                >
                    <span>
                        <?php echo esc_html($chat_button_text); ?>
                    </span>

                    <span class="esfw-whatsapp-action-icon">

                        <img
                            class="esfw-whatsapp-action-whatsapp"
                            src="<?php echo esc_url(ESFW_URL . 'assets/images/whatsapp/WhatsApp.svg'); ?>"
                            alt=""
                        >

                        <span class="esfw-whatsapp-action-send">
                            &#10148;
                        </span>

                    </span>

                </button>

            </div>

        </div>

    </div>

    <?php
}
/**
 * Display WhatsApp button on the WooCommerce Checkout Block.
 *
 * @since 1.0.0
 */
public function show_checkout_whatsapp_block()
{
    if (!is_checkout()) {
        return;
    }

    if (!has_block('woocommerce/checkout')) {
        return;
    }

    $this->show_checkout_whatsapp_button();
}
/**
 * Display WhatsApp button on general pages.
 *
 * @since 1.0.0
 */
public function show_general_whatsapp_button()
{
    if (!$this->is_whatsapp_device_allowed()) {
    return;
}
    if (
        !is_front_page()
        && !is_home()
        && !is_page()
    ) {
        return;
    }

    if (
        is_shop()
        || is_cart()
        || is_checkout()
        || is_product()
    ) {
        return;
    }
    

    $phone_number = get_option(
        'esfw_whatsapp_number',
        ''
    );

    if (empty($phone_number)) {
        return;
    }
    $button_text = get_option(
    'esfw_whatsapp_button_text',
    'Chat on WhatsApp'
    );
    $chat_button_text = get_option(
        'esfw_whatsapp_chat_button_text',
        'Open WhatsApp'
    );

    $notification_enabled = get_option(
        'esfw_whatsapp_notification_bubble',
        'no'
    );

    $notification_text = get_option(
        'esfw_whatsapp_notification_text',
        'Need any help? Chat with us!'
    );

    $notification_delay = get_option(
        'esfw_whatsapp_notification_delay',
        '3'
    );

    $optin_text = get_option(
        'esfw_whatsapp_optin_text',
        ''
    );

    $require_approval = get_option(
        'esfw_whatsapp_require_approval',
        'no'
    );

    $phone_number = preg_replace(
        '/[^0-9]/',
        '',
        $phone_number
    );

    ?>

    <div class="esfw-whatsapp-widget esfw-whatsapp-position-<?php echo esc_attr(get_option('esfw_whatsapp_button_position', 'right')); ?>">

       <button
    type="button"
    class="esfw-whatsapp-button <?php echo empty($button_text) ? 'esfw-whatsapp-button-icon-only' : ''; ?> esfw-whatsapp-open-chat"
    title="<?php echo esc_attr(get_option('esfw_whatsapp_tooltip_text', 'Chat with us')); ?>"
    aria-label="<?php echo esc_attr(get_option('esfw_whatsapp_tooltip_text', 'Chat with us')); ?>"
>
    <img
        src="<?php echo esc_url(ESFW_URL . 'assets/images/whatsapp/WhatsApp.svg'); ?>"
        alt="<?php echo esc_attr__('WhatsApp', 'elevatestore-for-woocommerce'); ?>"
    >

    <span class="esfw-whatsapp-button-text">
        <?php echo esc_html($button_text); ?>
    </span>
</button>

        <?php if ($notification_enabled === 'yes') : ?>

            <div
                class="esfw-whatsapp-notification-bubble"
                data-notification-delay="<?php echo esc_attr($notification_delay); ?>"
            >

                <span class="esfw-whatsapp-notification-text">
                    <?php echo esc_html($notification_text); ?>
                </span>

                <button
                    type="button"
                    class="esfw-whatsapp-notification-close"
                    aria-label="<?php esc_attr_e(
                        'Close notification',
                        'elevatestore-for-woocommerce'
                    ); ?>"
                >
                    &times;
                </button>

            </div>

        <?php endif; ?>

        <div
            class="esfw-whatsapp-chat-window"
            aria-hidden="true"
            data-auto-open="<?php echo esc_attr(get_option('esfw_whatsapp_auto_open', 'no')); ?>"
            data-auto-open-delay="<?php echo esc_attr(get_option('esfw_whatsapp_auto_open_delay', 5)); ?>"
            data-min-pages="<?php echo esc_attr(get_option('esfw_whatsapp_min_pages', 1)); ?>"
        >

            <div class="esfw-whatsapp-chat-header">

                <div class="esfw-whatsapp-chat-brand">

                    <div class="esfw-whatsapp-chat-logo">
                        <img
                            src="<?php echo esc_url(ESFW_URL . 'assets/images/whatsapp/WhatsApp.svg'); ?>"
                            alt=""
                        >
                    </div>

                    <div class="esfw-whatsapp-chat-title">

                        <strong>
                            <?php echo esc_html__('WhatsApp', 'elevatestore-for-woocommerce'); ?>
                        </strong>

                       

                    </div>

                </div>

                <button
                    type="button"
                    class="esfw-whatsapp-close-chat"
                    aria-label="<?php echo esc_attr__('Close chat', 'elevatestore-for-woocommerce'); ?>"
                >
                    &times;
                </button>

            </div>

            <div class="esfw-whatsapp-chat-body">

                <div class="esfw-whatsapp-message esfw-whatsapp-message-one">
                    <?php
                    echo esc_html(
                        str_replace(
                            '{SITE}',
                            get_bloginfo('name'),
                            'Hi! 👋 Welcome to {SITE}.'
                        )
                    );
                    ?>
                </div>

                <div class="esfw-whatsapp-typing esfw-whatsapp-typing-one">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>

                <div class="esfw-whatsapp-message esfw-whatsapp-message-two">
                    How can we help you today?
                </div>

                <div class="esfw-whatsapp-typing esfw-whatsapp-typing-two">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>

                <div class="esfw-whatsapp-message esfw-whatsapp-message-three">
                    Our team is here to help you! 😊
                </div>

            </div>

            <div class="esfw-whatsapp-chat-footer">

                <?php if ($require_approval === 'yes' && !empty($optin_text)) : ?>

                    <label class="esfw-whatsapp-optin">

                        <input
                            type="checkbox"
                            class="esfw-whatsapp-optin-checkbox"
                            required
                        >

                        <span>
                            <?php echo esc_html($optin_text); ?>
                        </span>

                    </label>

                <?php endif; ?>

                <button
                    type="button"
                    class="esfw-whatsapp-open-chat-button"
                    data-whatsapp-number="<?php echo esc_attr($phone_number); ?>"
                    data-whatsapp-message=""
                >
                    <span>
                        <?php echo esc_html($chat_button_text); ?>
                    </span>

                    <span class="esfw-whatsapp-action-icon">

                        <img
                            class="esfw-whatsapp-action-whatsapp"
                            src="<?php echo esc_url(ESFW_URL . 'assets/images/whatsapp/WhatsApp.svg'); ?>"
                            alt=""
                        >

                        <span class="esfw-whatsapp-action-send">
                            &#10148;
                        </span>

                    </span>

                </button>

            </div>

        </div>

    </div>

    <?php
}
/**
 * Check whether WhatsApp should be displayed on the current device.
 *
 * @return bool
 */
private function is_whatsapp_device_allowed()
{
    $mobile_enabled = get_option(
        'esfw_whatsapp_mobile',
        'yes'
    );

    $desktop_enabled = get_option(
        'esfw_whatsapp_desktop',
        'yes'
    );

    if (wp_is_mobile()) {
        return $mobile_enabled === 'yes';
    }

    return $desktop_enabled === 'yes';
}
}