<?php

if (!defined('ABSPATH')) {
    exit;
}

/*
 * WhatsApp Support Settings Page
 *
 * Three tabs:
 * 1. General Settings
 * 2. Chat Window
 * 3. Visibility
 *
 * @since 1.0.0
 */

$esfw_current_active_tab = isset($esfw_active_tab) ? $esfw_active_tab : '';

$esfw_whatsapp_number = get_option('esfw_whatsapp_number', '');
$esfw_whatsapp_default_message = get_option('esfw_whatsapp_default_message', '');
$esfw_whatsapp_button_text = get_option('esfw_whatsapp_button_text', 'Chat on WhatsApp');
$esfw_whatsapp_tooltip_text = get_option('esfw_whatsapp_tooltip_text', 'Chat with us');
$esfw_whatsapp_button_position = get_option('esfw_whatsapp_button_position', 'right');


$esfw_whatsapp_active_tab = in_array(
    $esfw_current_active_tab,
    [
        'whatsapp-general-settings',
        'whatsapp-chat-window',
        'whatsapp-visibility',
    ],
    true
)
    ? $esfw_current_active_tab
    : 'whatsapp-general-settings';
?>

<!-- WhatsApp Header -->
<div class="esfw-feature-header">

    <div class="esfw-feature-head">

        <div class="heading-two">
            <?php esc_html_e('WhatsApp Support', 'elevatestore-for-woocommerce'); ?>
        </div>

        <p>
            <?php esc_html_e(
                'Allow customers to contact or place product enquiries through WhatsApp.',
                'elevatestore-for-woocommerce'
            ); ?>
        </p>

    </div>

    <div class="esfw-feature-right-toggle">

        <label class="esfw-switch">

            <input
                type="checkbox"
                name="whatsapp"
                class="esfw-whatsapp-toggle"
                data-module="whatsapp"
                <?php checked(get_option('esfw_whatsapp', 'no'), 'yes'); ?>>

            <span class="esfw-slider"></span>

        </label>

    </div>

</div>
<!-- WhatsApp Settings Wrapper -->
<div
    class="esfw-whatsapp-settings-wrapper"
    <?php
    if (get_option('esfw_whatsapp', 'no') !== 'yes') {
        echo 'style="display: none;"';
    }
    ?>>
    <!-- WhatsApp Tabs -->
    <div class="esfw-tabs">

        <!-- General Settings -->
        <button
            type="button"
            class="esfw-tab<?php echo $esfw_whatsapp_active_tab === 'whatsapp-general-settings' ? ' active' : ''; ?>"
            data-tab="whatsapp-general-settings">

            <?php esc_html_e('General Settings', 'elevatestore-for-woocommerce'); ?>

        </button>


        <!-- Chat Window -->
        <button
            type="button"
            class="esfw-tab<?php echo $esfw_whatsapp_active_tab === 'whatsapp-chat-window' ? ' active' : ''; ?>"
            data-tab="whatsapp-chat-window">

            <?php esc_html_e('Chat Window', 'elevatestore-for-woocommerce'); ?>

        </button>


        <!-- Display Settings -->
        <button
            type="button"
            class="esfw-tab<?php echo $esfw_whatsapp_active_tab === 'whatsapp-visibility' ? ' active' : ''; ?>"
            data-tab="whatsapp-visibility">

            <?php esc_html_e('Display Settings', 'elevatestore-for-woocommerce'); ?>

        </button>

    </div>


    <!-- =========================================================
     TAB 1 : GENERAL SETTINGS
========================================================= -->

    <?php

    if (!defined('ABSPATH')) {
        exit;
    }

    ?>

    <div
        class="esfw-settings-box esfw-tab-content<?php echo $esfw_whatsapp_active_tab === 'whatsapp-general-settings' ? ' active' : ''; ?>"
        id="whatsapp-general-settings">

        <div class="heading-three">
            <?php esc_html_e('Floating WhatsApp Button', 'elevatestore-for-woocommerce'); ?>
        </div>

        <p>
            <?php esc_html_e(
                'Configure the appearance, message, and position of your floating WhatsApp button.',
                'elevatestore-for-woocommerce'
            ); ?>
        </p>
        <!-- Enable Floating Button -->
        <div class="esfw-setting-row esfw-master-toggle">

            <div class="esfw-setting-toggle">

                <label>
                    <?php esc_html_e(
                        'Enable Floating Button',
                        'elevatestore-for-woocommerce'
                    ); ?>
                </label>

                <label class="esfw-switch">

                    <input
                        type="checkbox"
                        name="esfw_whatsapp_floating_button"
                        value="yes"
                        <?php checked(
                            get_option(
                                'esfw_whatsapp_floating_button',
                                'yes'
                            ),
                            'yes'
                        ); ?>>

                    <span class="esfw-slider"></span>

                </label>

            </div>

        </div>

        <!-- Floating Button Settings -->
        <div class="esfw-whatsapp-general-settings">
            <div class="esfw-whatsapp-settings-table">


                <!-- WhatsApp Number -->
                <div class="esfw-whatsapp-setting-row">
                    <div class="esfw-whatsapp-setting-icon">

                        <svg
                            width="22"
                            height="22"
                            viewBox="0 0 32 32"
                            fill="none"
                            xmlns="http://www.w3.org/2000/svg"
                            aria-hidden="true">
                            <g transform="matrix(1,0,0,1,-192,-192)">
                                <g transform="matrix(0.866025,-0.5,0.5,0.866025,-80.8359,134.738)">

                                    <path
                                        d="M217,197C217,195.895 216.105,195 215,195L213.766,195C210.625,195 207.868,197.092 207.024,200.118C205.549,205.376 205.549,210.624 207.053,215.873C207.893,218.886 210.638,220.97 213.766,220.97C214.197,221 214.615,221 215,221C216.105,221 217,220.105 217,219L217,215C217,214.47 216.789,213.961 216.414,213.586C216.039,213.211 215.53,213 215,213L213.404,213C212.519,213 211.739,212.419 211.486,211.571C210.829,209.188 210.829,206.812 211.508,204.436C211.757,203.597 212.528,203.022 213.404,203.022C213.899,203 214.465,203 215,203C215.53,203 216.039,202.789 216.414,202.414C216.789,202.039 217,201.53 217,201L217,197Z"
                                        fill="#7c3aed" />

                                    <path
                                        d="M218,197C218,195.343 216.657,194 215,194L213.766,194C210.176,194 207.026,196.391 206.061,199.849C204.535,205.287 204.535,210.717 206.091,216.146C207.051,219.58 210.174,221.957 213.737,221.97C214.167,221.999 214.6,222 215,222C216.657,222 218,220.657 218,219L218,215C218,214.204 217.684,213.441 217.121,212.879C216.559,212.316 215.796,212 215,212L213.403,212C212.965,212 212.578,211.715 212.448,211.297C211.844,209.097 211.843,206.907 212.467,204.717C212.592,204.304 212.972,204.022 213.404,204.022C213.418,204.022 213.433,204.021 213.447,204.021C213.929,204 214.48,204 215,204C215.796,204 216.559,203.684 217.121,203.121C217.684,202.559 218,201.796 218,201L218,197ZM216,197L216,201C216,201.265 215.895,201.52 215.707,201.707C215.52,201.895 215.265,202 215,202C214.458,202 213.884,202 213.381,202.022C212.072,202.032 210.923,202.895 210.549,204.15C210.548,204.154 210.547,204.158 210.546,204.161C209.816,206.717 209.815,209.274 210.522,211.837C210.524,211.843 210.526,211.849 210.528,211.856C210.907,213.128 212.077,214 213.404,214L215,214C215.265,214 215.52,214.105 215.707,214.293C215.895,214.48 216,214.735 216,215C216,215 216,219 216,219C216,219.552 215.552,220 215,220C214.637,220 214.242,220.001 213.835,219.973C213.812,219.971 213.789,219.97 213.766,219.97C211.087,219.97 208.736,218.185 208.016,215.605C208.015,215.602 208.015,215.6 208.014,215.598C208.711,197.794 211.074,196 213.766,196L215,196C215.552,196 216,196.448 216,197Z"
                                        fill="#7c3aed" />

                                </g>
                            </g>
                        </svg>

                    </div>

                    <div class="esfw-whatsapp-setting-label">

                        <label>
                            <?php esc_html_e('WhatsApp Number', 'elevatestore-for-woocommerce'); ?>
                            <span
                                class="tooltip"
                                data-tooltip="<?php echo esc_attr__('Enter your WhatsApp number with country code.', 'elevatestore-for-woocommerce'); ?>"
                                data-tooltip-pos="right"
                                data-tooltip-length="medium">
                                <span class="dashicons dashicons-editor-help help-icon"></span>
                            </span>
                        </label>
                    </div>

                    <div class="esfw-whatsapp-setting-field">
                        <input
                            type="tel"
                            id="esfw-whatsapp-number"
                            name="esfw_whatsapp_number"
                            value="<?php echo esc_attr($esfw_whatsapp_number); ?>" />
                    </div>

                </div>


                <!-- Default Message -->

                <div class="esfw-whatsapp-setting-row">

                    <div class="esfw-whatsapp-setting-icon">
                        <span class="dashicons dashicons-format-chat"></span>
                    </div>

                    <div class="esfw-whatsapp-setting-label">

                        <label>
                            <?php esc_html_e('Default Message', 'elevatestore-for-woocommerce'); ?>

                            <span
                                class="tooltip"
                                data-tooltip="<?php echo esc_attr__('This message will be pre-filled when WhatsApp opens.', 'elevatestore-for-woocommerce'); ?>"
                                data-tooltip-pos="right"
                                data-tooltip-length="medium">
                                <span class="dashicons dashicons-editor-help help-icon"></span>
                            </span>
                        </label>

                        <div class="esfw-whatsapp-vars">

                            <div class="esfw-whatsapp-vars-title">
                                <?php echo esc_html__('You can use vars', 'elevatestore-for-woocommerce'); ?>

                                <span
                                    class="tooltip"
                                    data-tooltip="<?php echo esc_attr__('Click a variable to insert it into the message.', 'elevatestore-for-woocommerce'); ?>"
                                    data-tooltip-pos="right"
                                    data-tooltip-length="medium">
                                    <span class="dashicons dashicons-editor-help help-icon"></span>
                                </span>
                            </div>

                            <div class="esfw-whatsapp-variable-list">

                                <a href="#" class="esfw-whatsapp-default-variable" data-parameter="{SITE}">
                                    {SITE}
                                </a>

                                <a href="#" class="esfw-whatsapp-default-variable" data-parameter="{TITLE}">
                                    {TITLE}
                                </a>

                                <a href="#" class="esfw-whatsapp-default-variable" data-parameter="{HOME}">
                                    {HOME}
                                </a>

                                <a href="#" class="esfw-whatsapp-default-variable" data-parameter="{URL}">
                                    {URL}
                                </a>

                                <a href="#" class="esfw-whatsapp-default-variable" data-parameter="{HREF}">
                                    {HREF}
                                </a>

                            </div>

                        </div>

                    </div>

                    <div class="esfw-whatsapp-setting-field">

                        <textarea
                            id="esfw-whatsapp-default-message"
                            name="esfw_whatsapp_default_message"
                            rows="3"
                            class="large-text"><?php echo esc_textarea($esfw_whatsapp_default_message); ?></textarea>



                        <p class="description">
                            <?php echo esc_html__('Pre-filled text in the first message the user will send you.', 'elevatestore-for-woocommerce'); ?>
                        </p>

                    </div>


                </div>

                <!-- Button Text -->
                <div class="esfw-whatsapp-setting-row">

                    <div class="esfw-whatsapp-setting-icon">
                        <span class="dashicons dashicons-editor-textcolor"></span>
                    </div>

                    <div class="esfw-whatsapp-setting-label">

                        <label>
                            <?php esc_html_e('Floating Button Text', 'elevatestore-for-woocommerce'); ?>

                            <span
                                class="tooltip"
                                data-tooltip="<?php echo esc_attr__('Text displayed on the WhatsApp button.', 'elevatestore-for-woocommerce'); ?>"
                                data-tooltip-pos="right"
                                data-tooltip-length="medium">
                                <span class="dashicons dashicons-editor-help help-icon"></span>
                            </span>
                        </label>
                    </div>

                    <div class="esfw-whatsapp-setting-field">

                        <input
                            type="text"
                            name="esfw_whatsapp_button_text"
                            value="<?php echo esc_attr($esfw_whatsapp_button_text); ?>"
                            class="regular-text" />

                    </div>

                </div>

                <!-- WhatsApp Icon -->
                <div class="esfw-whatsapp-setting-row">

                    <div class="esfw-whatsapp-setting-icon">
                        <svg viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg" width="20" height="20">
                            <path fill="currentColor" d="M16.02 3C9.4 3 4 8.4 4 15.02c0 2.35.68 4.55 1.86 6.4L4 29l7.77-1.82a11.9 11.9 0 0 0 4.25.78h.01c6.62 0 12.02-5.4 12.02-12.02C28.05 8.4 22.65 3 16.02 3zm0 21.9c-1.65 0-3.24-.44-4.62-1.28l-.33-.2-4.6 1.08 1.1-4.48-.22-.34a9.86 9.86 0 0 1-1.5-5.16c0-5.46 4.44-9.9 9.9-9.9 5.46 0 9.9 4.44 9.9 9.9-.01 5.46-4.45 9.9-9.9 9.9z" />
                            <path fill="currentColor" d="M21.4 18.05c-.29-.15-1.73-.85-2-.95-.27-.1-.47-.15-.66.15-.2.29-.76.95-.93 1.15-.17.2-.34.22-.63.07-.29-.15-1.24-.46-2.36-1.46-.87-.78-1.46-1.74-1.63-2.03-.17-.29-.02-.45.13-.6.13-.13.29-.34.44-.51.15-.17.2-.29.29-.49.1-.2.05-.37-.02-.51-.07-.15-.66-1.59-.9-2.18-.24-.57-.48-.5-.66-.5-.17-.01-.37-.01-.56-.01-.2 0-.51.07-.78.37-.27.29-1.02 1-1.02 2.44 0 1.44 1.05 2.83 1.2 3.02.15.2 2.06 3.15 5 4.42.7.3 1.24.48 1.67.61.7.22 1.34.19 1.84.12.56-.08 1.73-.71 1.98-1.39.24-.68.24-1.27.17-1.39-.07-.13-.27-.2-.56-.35z" />
                        </svg>
                    </div>

                    <div class="esfw-whatsapp-setting-label">

                        <label>
                            <?php esc_html_e('WhatsApp Icon', 'elevatestore-for-woocommerce'); ?>

                            <span
                                class="tooltip"
                                data-tooltip="<?php echo esc_attr__('Default icon used for the WhatsApp button.', 'elevatestore-for-woocommerce'); ?>"
                                data-tooltip-pos="right"
                                data-tooltip-length="medium">
                                <span class="dashicons dashicons-editor-help help-icon"></span>
                            </span>
                        </label>

                    </div>

                    <div class="esfw-whatsapp-setting-field">

                        <div class="esfw-whatsapp-icon-preview">

                            <div class="esfw-whatsapp-icon">
                                <img
                                    src="<?php echo esc_url(
                                                ESFW_URL . 'assets/images/whatsapp/WhatsApp.svg'
                                            ); ?>"
                                    alt="<?php echo esc_attr__('WhatsApp Icon', 'elevatestore-for-woocommerce'); ?>">
                            </div>

                            <div class="esfw-whatsapp-icon-info">
                                <strong>
                                    <?php esc_html_e('Default WhatsApp Icon', 'elevatestore-for-woocommerce'); ?>
                                </strong>

                                <span>
                                    <?php esc_html_e('Used for the floating WhatsApp button.', 'elevatestore-for-woocommerce'); ?>
                                </span>
                            </div>

                        </div>

                    </div>

                </div>


                <!-- Tooltip Text -->
                <div class="esfw-whatsapp-setting-row">

                    <div class="esfw-whatsapp-setting-icon">
                        <span class="dashicons dashicons-arrow-right-alt"></span>
                    </div>

                    <div class="esfw-whatsapp-setting-label">

                        <label>
                            <?php esc_html_e('Tooltip Text', 'elevatestore-for-woocommerce'); ?>
                            <span
                                class="tooltip"
                                data-tooltip="<?php echo esc_attr__('Text shown when the customer hovers over the WhatsApp button.', 'elevatestore-for-woocommerce'); ?>"
                                data-tooltip-pos="right"
                                data-tooltip-length="medium">
                                <span class="dashicons dashicons-editor-help help-icon"></span>
                            </span>
                        </label>

                    </div>

                    <div class="esfw-whatsapp-setting-field">

                        <input
                            type="text"
                            name="esfw_whatsapp_tooltip_text"
                            value="<?php echo esc_attr($esfw_whatsapp_tooltip_text); ?>"
                            class="regular-text" />

                    </div>

                </div>


                <!-- Button Position -->
                <div class="esfw-whatsapp-setting-row">

                    <div class="esfw-whatsapp-setting-icon">

                        <svg
                            width="28"
                            height="28"
                            viewBox="0 0 24 24"
                            fill="none"
                            xmlns="http://www.w3.org/2000/svg"
                            aria-hidden="true">
                            <path
                                d="M7 12H17M7 12L10 9M7 12L10 15M17 12L14 9M17 12L14 15"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>

                    </div>

                    <div class="esfw-whatsapp-setting-label">

                        <label>
                            <?php esc_html_e('Button Position', 'elevatestore-for-woocommerce'); ?>

                            <span
                                class="tooltip"
                                data-tooltip="<?php echo esc_attr__('Choose where the floating WhatsApp button appears on the site.', 'elevatestore-for-woocommerce'); ?>"
                                data-tooltip-pos="right"
                                data-tooltip-length="medium">
                                <span class="dashicons dashicons-editor-help help-icon"></span>
                            </span>
                        </label>

                    </div>

                    <div class="esfw-whatsapp-setting-field">

                        <div class="esfw-whatsapp-radio-group">

                            <label class="esfw-whatsapp-radio-option">

                                <input
                                    type="radio"
                                    name="esfw_whatsapp_button_position"
                                    value="left"
                                    <?php checked($esfw_whatsapp_button_position, 'left'); ?> />

                                <span>
                                    <?php esc_html_e('Left', 'elevatestore-for-woocommerce'); ?>
                                </span>

                            </label>


                            <label class="esfw-whatsapp-radio-option">

                                <input
                                    type="radio"
                                    name="esfw_whatsapp_button_position"
                                    value="right"
                                    <?php checked($esfw_whatsapp_button_position, 'right'); ?> />

                                <span>
                                    <?php esc_html_e('Right', 'elevatestore-for-woocommerce'); ?>
                                </span>

                            </label>

                        </div>

                    </div>

                </div>


            </div>

        </div>

    </div>
    <!-- =========================================================
     TAB 2 : CHAT WINDOW
========================================================= -->
    <div
        class="esfw-settings-box esfw-tab-content<?php echo $esfw_whatsapp_active_tab === 'whatsapp-chat-window' ? ' active' : ''; ?>"
        id="whatsapp-chat-window">

        <div class="heading-three">
            <?php esc_html_e('Chat Window Settings', 'elevatestore-for-woocommerce'); ?>
        </div>

        <p>
            <?php esc_html_e(
                'Configure the chat popup that appears before WhatsApp opens.',
                'elevatestore-for-woocommerce'
            ); ?>
        </p>

        <!-- Enable Chat Window -->
        <div class="esfw-setting-row esfw-master-toggle">

            <div class="esfw-setting-toggle">

                <label>
                    <?php esc_html_e(
                        'Enable Chat Window',
                        'elevatestore-for-woocommerce'
                    ); ?>
                </label>

                <label class="esfw-switch">

                    <input
                        type="checkbox"
                        name="esfw_whatsapp_chat_window"
                        value="yes"
                        <?php checked(
                            get_option(
                                'esfw_whatsapp_chat_window',
                                'yes'
                            ),
                            'yes'
                        ); ?>>

                    <span class="esfw-slider"></span>

                </label>

            </div>

        </div>

        <div class="esfw-whatsapp-chat-window-settings">

            <div class="esfw-whatsapp-settings-table">


                <!-- Call to Action -->
                <div class="esfw-whatsapp-setting-row">

                    <div class="esfw-whatsapp-setting-icon">
                        <span class="dashicons dashicons-format-chat"></span>
                    </div>

                    <div class="esfw-whatsapp-setting-label">
                        <label>
                            <?php esc_html_e('Call to Action', 'elevatestore-for-woocommerce'); ?>

                            <span
                                class="tooltip"
                                data-tooltip="<?php echo esc_attr__(
                                                    'Message displayed before the user opens WhatsApp.',
                                                    'elevatestore-for-woocommerce'
                                                ); ?>"
                                data-tooltip-pos="right"
                                data-tooltip-length="medium">
                                <span class="dashicons dashicons-editor-help help-icon"></span>
                            </span>
                        </label>
                    </div>

                    <div class="esfw-whatsapp-setting-field">

                        <textarea
                            id="esfw-whatsapp-chat-message"
                            name="esfw_whatsapp_chat_message"
                            rows="4"
                            class="large-text"
                            placeholder="<?php echo esc_attr__(
                                                'Hi! How can we help you today?',
                                                'elevatestore-for-woocommerce'
                                            ); ?>"><?php echo esc_textarea(
                                                        get_option(
                                                            'esfw_whatsapp_chat_message',
                                                            'Hi! How can we help you today?'
                                                        )
                                                    ); ?></textarea>

                        <p class="description">
                            <?php esc_html_e(
                                'Define an attractive message that encourages users to contact you.',
                                'elevatestore-for-woocommerce'
                            ); ?>
                        </p>

                        <p class="description">
                            <?php esc_html_e(
                                'Available variables:',
                                'elevatestore-for-woocommerce'
                            ); ?>

                            <a href="#" class="esfw-whatsapp-variable" data-parameter="{SITE}">
                                {SITE}
                            </a>

                            <a href="#" class="esfw-whatsapp-variable" data-parameter="{TITLE}">
                                {TITLE}
                            </a>

                            <a href="#" class="esfw-whatsapp-variable" data-parameter="{HOME}">
                                {HOME}
                            </a>

                            <a href="#" class="esfw-whatsapp-variable" data-parameter="{URL}">
                                {URL}
                            </a>

                            <a href="#" class="esfw-whatsapp-variable" data-parameter="{HREF}">
                                {HREF}
                            </a>
                        </p>

                    </div>

                </div>


                <!-- Button Text -->
                <div class="esfw-whatsapp-setting-row">

                    <div class="esfw-whatsapp-setting-icon">
                        <span class="dashicons dashicons-editor-textcolor"></span>
                    </div>

                    <div class="esfw-whatsapp-setting-label">
                        <label>
                            <?php esc_html_e('Chat Button Text', 'elevatestore-for-woocommerce'); ?>

                            <span
                                class="tooltip"
                                data-tooltip="<?php echo esc_attr__(
                                                    'Text displayed on the Chat Window button.',
                                                    'elevatestore-for-woocommerce'
                                                ); ?>"
                                data-tooltip-pos="right"
                                data-tooltip-length="medium">
                                <span class="dashicons dashicons-editor-help help-icon"></span>
                            </span>
                        </label>
                    </div>

                    <div class="esfw-whatsapp-setting-field">

                        <input
                            type="text"
                            name="esfw_whatsapp_chat_button_text"
                            value="<?php echo esc_attr(
                                        get_option(
                                            'esfw_whatsapp_chat_button_text',
                                            'Open WhatsApp'
                                        )
                                    ); ?>"
                            class="regular-text" />

                    </div>

                </div>
                <!-- User Approval -->
                <div class="esfw-whatsapp-setting-row">

                    <div class="esfw-whatsapp-setting-icon">
                        <span class="dashicons dashicons-lock"></span>
                    </div>

                    <div class="esfw-whatsapp-setting-label">
                        <label>
                            <?php esc_html_e('User Approval', 'elevatestore-for-woocommerce'); ?>
                        </label>
                    </div>

                    <div class="esfw-whatsapp-setting-field">

                        <label class="esfw-switch">

                            <input
                                type="checkbox"
                                name="esfw_whatsapp_require_approval"
                                value="yes"
                                <?php checked(
                                    get_option(
                                        'esfw_whatsapp_require_approval',
                                        'no'
                                    ),
                                    'yes'
                                ); ?>>

                            <span class="esfw-slider"></span>

                        </label>

                        <p class="description">
                            <?php esc_html_e(
                                'User approval is required before enabling the contact button.',
                                'elevatestore-for-woocommerce'
                            ); ?>
                        </p>

                    </div>

                </div>

                <!-- Opt-in -->
                <div class="esfw-whatsapp-setting-row esfw-optin-setting">

                    <div class="esfw-whatsapp-setting-icon">
                        <span class="dashicons dashicons-yes-alt"></span>
                    </div>

                    <div class="esfw-whatsapp-setting-label">
                        <label>
                            <?php esc_html_e('Opt-in Text', 'elevatestore-for-woocommerce'); ?>
                        </label>
                    </div>

                    <div class="esfw-whatsapp-setting-field">

                        <textarea
                            name="esfw_whatsapp_optin_text"
                            rows="3"
                            class="large-text"
                            placeholder="<?php echo esc_attr__(
                                                'I agree to be contacted through WhatsApp.',
                                                'elevatestore-for-woocommerce'
                                            ); ?>"><?php echo esc_textarea(
                                                        get_option(
                                                            'esfw_whatsapp_optin_text',
                                                            ''
                                                        )
                                                    ); ?></textarea>

                        <p class="description">
                            <?php esc_html_e(
                                'Add legal or consent information about how the user’s contact will be used.',
                                'elevatestore-for-woocommerce'
                            ); ?>
                        </p>

                    </div>

                </div>
                <!-- Auto Open -->
                <div class="esfw-whatsapp-setting-row">

                    <div class="esfw-whatsapp-setting-icon">
                        <span class="dashicons dashicons-clock"></span>
                    </div>

                    <div class="esfw-whatsapp-setting-label">
                        <label>
                            <?php esc_html_e('Auto Open', 'elevatestore-for-woocommerce'); ?>
                        </label>
                    </div>

                    <div class="esfw-whatsapp-setting-field">

                        <label class="esfw-switch">

                            <input
                                type="checkbox"
                                name="esfw_whatsapp_auto_open"
                                value="yes"
                                <?php checked(
                                    get_option(
                                        'esfw_whatsapp_auto_open',
                                        'no'
                                    ),
                                    'yes'
                                ); ?>>

                            <span class="esfw-slider"></span>

                        </label>

                        <p class="description">
                            <?php esc_html_e(
                                'Automatically show the Chat Window after a delay.',
                                'elevatestore-for-woocommerce'
                            ); ?>
                        </p>

                    </div>

                </div>


                <!-- Auto Open Delay -->
                <div class="esfw-whatsapp-setting-row esfw-auto-open-setting">

                    <div class="esfw-whatsapp-setting-icon">
                        <span class="dashicons dashicons-backup"></span>
                    </div>

                    <div class="esfw-whatsapp-setting-label">
                        <label>
                            <?php esc_html_e('Auto Open Delay', 'elevatestore-for-woocommerce'); ?>
                        </label>
                    </div>

                    <div class="esfw-whatsapp-setting-field">

                        <input
                            type="number"
                            name="esfw_whatsapp_auto_open_delay"
                            value="<?php echo esc_attr(
                                        get_option(
                                            'esfw_whatsapp_auto_open_delay',
                                            '5'
                                        )
                                    ); ?>"
                            min="0"
                            class="small-text" />

                        <span> <?php esc_html_e('seconds', 'elevatestore-for-woocommerce'); ?></span>

                    </div>

                </div>


                <!-- Minimum Pages -->
                <div class="esfw-whatsapp-setting-row esfw-auto-open-setting">

                    <div class="esfw-whatsapp-setting-icon">
                        <span class="dashicons dashicons-admin-page"></span>
                    </div>

                    <div class="esfw-whatsapp-setting-label">
                        <label>
                            <?php esc_html_e('Minimum Pages Visited', 'elevatestore-for-woocommerce'); ?>
                        </label>
                    </div>

                    <div class="esfw-whatsapp-setting-field">

                        <input
                            type="number"
                            name="esfw_whatsapp_min_pages"
                            value="<?php echo esc_attr(
                                        get_option(
                                            'esfw_whatsapp_min_pages',
                                            '1'
                                        )
                                    ); ?>"
                            min="1"
                            class="small-text" />

                        <span> <?php esc_html_e('pages', 'elevatestore-for-woocommerce'); ?></span>

                    </div>

                </div>


                <!-- =========================================================
     NOTIFICATION BUBBLE
========================================================= -->
                <div class="esfw-whatsapp-setting-row">

                    <div class="esfw-whatsapp-setting-icon">
                        <span class="dashicons dashicons-format-status"></span>
                    </div>

                    <div class="esfw-whatsapp-setting-label">

                        <label>
                            <?php esc_html_e(
                                'Notification Bubble',
                                'elevatestore-for-woocommerce'
                            ); ?>
                        </label>

                    </div>

                    <div class="esfw-whatsapp-setting-field">

                        <label class="esfw-switch">

                            <input
                                type="checkbox"
                                name="esfw_whatsapp_notification_bubble"
                                value="yes"
                                <?php checked(
                                    get_option(
                                        'esfw_whatsapp_notification_bubble',
                                        'no'
                                    ),
                                    'yes'
                                ); ?>>

                            <span class="esfw-slider"></span>

                        </label>

                        <p class="description">
                            <?php esc_html_e(
                                'Show a notification bubble near the WhatsApp button.',
                                'elevatestore-for-woocommerce'
                            ); ?>
                        </p>

                    </div>

                </div>


                <!-- Notification Text -->
                <div class="esfw-whatsapp-setting-row esfw-notification-setting">

                    <div class="esfw-whatsapp-setting-icon">
                        <span class="dashicons dashicons-editor-textcolor"></span>
                    </div>

                    <div class="esfw-whatsapp-setting-label">

                        <label>
                            <?php esc_html_e(
                                'Notification Text',
                                'elevatestore-for-woocommerce'
                            ); ?>

                            <span
                                class="tooltip"
                                data-tooltip="<?php echo esc_attr__(
                                                    'Text displayed inside the notification bubble.',
                                                    'elevatestore-for-woocommerce'
                                                ); ?>"
                                data-tooltip-pos="right"
                                data-tooltip-length="medium">
                                <span class="dashicons dashicons-editor-help help-icon"></span>
                            </span>

                        </label>

                    </div>

                    <div class="esfw-whatsapp-setting-field">

                        <input
                            type="text"
                            name="esfw_whatsapp_notification_text"
                            value="<?php echo esc_attr(
                                        get_option(
                                            'esfw_whatsapp_notification_text',
                                            'Need any help? Chat with us!'
                                        )
                                    ); ?>"
                            class="regular-text" />

                        <p class="description">
                            <?php esc_html_e(
                                'Text displayed inside the notification bubble.',
                                'elevatestore-for-woocommerce'
                            ); ?>
                        </p>

                    </div>

                </div>


                <!-- Notification Display Delay -->
                <div class="esfw-whatsapp-setting-row esfw-notification-setting">

                    <div class="esfw-whatsapp-setting-icon">
                        <span class="dashicons dashicons-backup"></span>
                    </div>

                    <div class="esfw-whatsapp-setting-label">

                        <label>
                            <?php esc_html_e(
                                'Display Delay',
                                'elevatestore-for-woocommerce'
                            ); ?>

                            <span
                                class="tooltip"
                                data-tooltip="<?php echo esc_attr__(
                                                    'Time before the notification bubble appears.',
                                                    'elevatestore-for-woocommerce'
                                                ); ?>"
                                data-tooltip-pos="right"
                                data-tooltip-length="medium">
                                <span class="dashicons dashicons-editor-help help-icon"></span>
                            </span>

                        </label>

                    </div>

                    <div class="esfw-whatsapp-setting-field">

                        <input
                            type="number"
                            name="esfw_whatsapp_notification_delay"
                            value="<?php echo esc_attr(
                                        get_option(
                                            'esfw_whatsapp_notification_delay',
                                            '3'
                                        )
                                    ); ?>"
                            min="0"
                            step="1"
                            class="small-text" />

                        <span>
                            <?php esc_html_e(
                                'seconds',
                                'elevatestore-for-woocommerce'
                            ); ?>
                        </span>

                        <p class="description">
                            <?php esc_html_e(
                                'Time before the notification bubble appears.',
                                'elevatestore-for-woocommerce'
                            ); ?>
                        </p>

                    </div>

                </div>

            </div>
        </div>

    </div>


    <!-- =========================================================
     TAB 3 : DISPLAY SETTINGS
========================================================= -->

    <div
        class="esfw-settings-box esfw-tab-content<?php echo $esfw_whatsapp_active_tab === 'whatsapp-visibility' ? ' active' : ''; ?>"
        id="whatsapp-visibility">

        <div class="heading-three">
            <?php esc_html_e('Display Settings', 'elevatestore-for-woocommerce'); ?>
        </div>

        <p>
            <?php esc_html_e(
                'Choose where and on which devices the WhatsApp button should appear.',
                'elevatestore-for-woocommerce'
            ); ?>
        </p>

        <div class="esfw-display-card">

            <div class="heading-three">
                <?php esc_html_e('Show On', 'elevatestore-for-woocommerce'); ?>
            </div>


            <div class="esfw-display-list">

                <div class="esfw-display-item">

                    <label>
                        <?php esc_html_e(
                            'Product Pages',
                            'elevatestore-for-woocommerce'
                        ); ?>
                    </label>

                    <label class="esfw-switch">

                        <input
                            type="checkbox"
                            name="esfw_whatsapp_product_pages"
                            <?php checked(
                                get_option(
                                    'esfw_whatsapp_product_pages',
                                    'yes'
                                ),
                                'yes'
                            ); ?>>

                        <span class="esfw-slider"></span>

                    </label>

                </div>


                <div class="esfw-display-item">

                    <label>
                        <?php esc_html_e(
                            'Shop Page',
                            'elevatestore-for-woocommerce'
                        ); ?>
                    </label>

                    <label class="esfw-switch">

                        <input
                            type="checkbox"
                            name="esfw_whatsapp_shop_page"
                            <?php checked(
                                get_option(
                                    'esfw_whatsapp_shop_page',
                                    'yes'
                                ),
                                'yes'
                            ); ?>>

                        <span class="esfw-slider"></span>

                    </label>

                </div>


                <div class="esfw-display-item">

                    <label>
                        <?php esc_html_e(
                            'Cart Page',
                            'elevatestore-for-woocommerce'
                        ); ?>
                    </label>

                    <label class="esfw-switch">

                        <input
                            type="checkbox"
                            name="esfw_whatsapp_cart_page"
                            <?php checked(
                                get_option(
                                    'esfw_whatsapp_cart_page',
                                    'no'
                                ),
                                'yes'
                            ); ?>>

                        <span class="esfw-slider"></span>

                    </label>

                </div>


                <div class="esfw-display-item">

                    <label>
                        <?php esc_html_e(
                            'Checkout Page',
                            'elevatestore-for-woocommerce'
                        ); ?>
                    </label>

                    <label class="esfw-switch">

                        <input
                            type="checkbox"
                            name="esfw_whatsapp_checkout_page"
                            <?php checked(
                                get_option(
                                    'esfw_whatsapp_checkout_page',
                                    'no'
                                ),
                                'yes'
                            ); ?>>

                        <span class="esfw-slider"></span>

                    </label>

                </div>
                <div class="esfw-display-item">

                    <label>
                        <?php esc_html_e(
                            'General Pages',
                            'elevatestore-for-woocommerce'
                        ); ?>
                    </label>

                    <label class="esfw-switch">

                        <input
                            type="checkbox"
                            name="esfw_whatsapp_general_pages"
                            <?php checked(
                                get_option(
                                    'esfw_whatsapp_general_pages',
                                    'yes'
                                ),
                                'yes'
                            ); ?>>

                        <span class="esfw-slider"></span>

                    </label>

                </div>

            </div>

        </div>


        <div class="esfw-display-card">

            <div class="heading-three">
                <?php esc_html_e('Devices', 'elevatestore-for-woocommerce'); ?>
            </div>


            <div class="esfw-display-list">

                <div class="esfw-display-item">

                    <label>
                        <?php esc_html_e(
                            'Show on Mobile',
                            'elevatestore-for-woocommerce'
                        ); ?>
                    </label>

                    <label class="esfw-switch">

                        <input
                            type="checkbox"
                            name="esfw_whatsapp_mobile"
                            <?php checked(
                                get_option(
                                    'esfw_whatsapp_mobile',
                                    'yes'
                                ),
                                'yes'
                            ); ?>>

                        <span class="esfw-slider"></span>

                    </label>

                </div>


                <div class="esfw-display-item">

                    <label>
                        <?php esc_html_e(
                            'Show on Desktop',
                            'elevatestore-for-woocommerce'
                        ); ?>
                    </label>

                    <label class="esfw-switch">

                        <input
                            type="checkbox"
                            name="esfw_whatsapp_desktop"
                            <?php checked(
                                get_option(
                                    'esfw_whatsapp_desktop',
                                    'yes'
                                ),
                                'yes'
                            ); ?>>

                        <span class="esfw-slider"></span>

                    </label>

                </div>

            </div>

        </div>

    </div>
    <!-- Save Button (shared across all module cards) -->
    <div class="esfw-actions">
        <input
            type="submit"
            name="esfw_save"
            class="button button-primary"
            value="<?php echo esc_attr__('Save Changes', 'elevatestore-for-woocommerce'); ?>">
    </div>
</div>