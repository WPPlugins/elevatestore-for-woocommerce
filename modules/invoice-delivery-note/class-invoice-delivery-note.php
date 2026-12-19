<?php
if (! defined('ABSPATH')) {
    exit;
}

class ESFW_Invoice_Delivery_Note
{

    /**
     * Order IDs for which a button is already added to WooCommerce's own
     * "Actions:" row, per document type. Used so a button is never
     * shown twice. Example: $action_added['invoice'][613] = true
     */
    private $action_added = array();

    /** True while building a narrow (A5 portrait) PDF. */
    private $pdf_narrow = false;

    public function __construct()
    {
        add_action('admin_init', array($this, 'save_settings'));


        add_action('woocommerce_order_item_add_action_buttons', array($this, 'render_generate_document_buttons'), 20, 1);

        foreach (self::DOC_TYPES as $type) {
            add_action('admin_post_' . $this->action('generate', $type), function () use ($type) {
                $this->handle_generate($type);
            });

            add_action('admin_post_' . $this->action('view', $type), function () use ($type) {
                $this->handle_view($type);
            });

            // All selected orders of a bulk "Generate" on one page.
            add_action('admin_post_' . $this->action('bulk_view', $type), function () use ($type) {
                $this->handle_bulk_view($type);
            });

            add_action('admin_post_' . $this->action('remove', $type), function () use ($type) {
                $this->handle_remove($type);
            });

            add_action('admin_post_esfw_customer_' . $type, function () use ($type) {
                $this->handle_customer_document($type);
            });

            add_action('admin_post_nopriv_esfw_customer_' . $type, function () use ($type) {
                $this->handle_customer_document($type);
            });
        }


        add_action('woocommerce_order_details_after_order_table', array($this, 'render_customer_document_buttons'), 20, 1);
        add_filter('woocommerce_my_account_my_orders_actions', array($this, 'add_customer_orders_list_actions'), 20, 2);

        // Orders list: columns, bulk actions, notices (
        add_filter('manage_edit-shop_order_columns', array($this, 'add_order_list_columns'), 30);
        add_filter('manage_woocommerce_page_wc-orders_columns', array($this, 'add_order_list_columns'), 30);
        add_action('manage_shop_order_posts_custom_column', array($this, 'render_order_list_column'), 30, 2);
        add_action('manage_woocommerce_page_wc-orders_custom_column', array($this, 'render_order_list_column'), 30, 2);

        add_filter('bulk_actions-edit-shop_order', array($this, 'add_document_bulk_actions'), 30);
        add_filter('bulk_actions-woocommerce_page_wc-orders', array($this, 'add_document_bulk_actions'), 30);
        add_filter('handle_bulk_actions-edit-shop_order', array($this, 'handle_document_bulk_actions'), 30, 3);
        add_filter('handle_bulk_actions-woocommerce_page_wc-orders', array($this, 'handle_document_bulk_actions'), 30, 3);

        add_action('admin_notices', array($this, 'document_bulk_admin_notice'));


        // Priority 99: run after other plugins so our PDFs are not dropped.
        add_filter(
            'woocommerce_email_attachments',
            array($this, 'attach_invoice_to_order_email'),
            99,
            4
        );

        add_action(
            'woocommerce_email_after_order_table',
            array($this, 'add_document_links_to_email'),
            20,
            4
        );

        if ('yes' !== get_option('esfw_invoice_enabled', 'yes')) {
            return;
        }

        add_action(
            'wp_ajax_esfw_invoice_delivery_preview',
            array($this, 'ajax_live_preview')
        );

        add_action(
            'wp_ajax_esfw_preview_document_action',
            array($this, 'ajax_preview_document_action')
        );
    }

    //Save All functionality
    public function save_settings()
    {

        if (! isset($_POST['esfw_save'])) {
            return;
        }

        check_admin_referer('esfw_settings');

        if (!current_user_can('manage_woocommerce')) {
            return;
        }

        $active_tab = isset($_POST['esfw_active_tab'])
            ? sanitize_key(wp_unslash($_POST['esfw_active_tab']))
            : '';

        if (in_array($active_tab, array('invoice', 'delivery_note'), true)) {
            update_option('esfw_invoice_delivery_last_document', $active_tab);
        }

        /* Invoice General Settings */
        $invoice_on       = isset($_POST['esfw_invoice_generate']);
        $delivery_note_on = isset($_POST['esfw_delivery_note_enabled']);

        update_option(
            'esfw_invoice_enabled',
            isset($_POST['esfw_invoice_enabled']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_invoice_generate',
            isset($_POST['esfw_invoice_generate']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_delivery_note_enabled',
            isset($_POST['esfw_delivery_note_enabled']) ? 'yes' : 'no'
        );

        if ($invoice_on) {

            update_option(
                'esfw_invoice_title',
                isset($_POST['esfw_invoice_title'])
                    ? sanitize_text_field(
                        wp_unslash($_POST['esfw_invoice_title'])
                    )
                    : ''
            );

            update_option(
                'esfw_invoice_number_format',
                isset($_POST['esfw_invoice_number_format'])
                    ? sanitize_text_field(
                        wp_unslash($_POST['esfw_invoice_number_format'])
                    )
                    : ''
            );

            $invoice_next_number = isset($_POST['esfw_invoice_next_number'])
                ? absint(wp_unslash($_POST['esfw_invoice_next_number']))
                : 1;

            $invoice_next_number = max(1, $invoice_next_number);

            update_option(
                'esfw_invoice_next_number',
                $invoice_next_number
            );


            /* Invoice Information */

            update_option(
                'esfw_invoice_show_number',
                isset($_POST['esfw_invoice_show_number']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_invoice_show_date',
                isset($_POST['esfw_invoice_show_date']) ? 'yes' : 'no'
            );


            update_option(
                'esfw_invoice_show_order_number',
                isset($_POST['esfw_invoice_show_order_number']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_invoice_show_order_date',
                isset($_POST['esfw_invoice_show_order_date']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_invoice_show_delivery_date',
                isset($_POST['esfw_invoice_show_delivery_date']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_invoice_show_delivery_time',
                isset($_POST['esfw_invoice_show_delivery_time']) ? 'yes' : 'no'
            );


            /* Customer Information */

            update_option(
                'esfw_invoice_show_billing',
                isset($_POST['esfw_invoice_show_billing']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_invoice_show_shipping',
                isset($_POST['esfw_invoice_show_shipping']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_invoice_show_phone',
                isset($_POST['esfw_invoice_show_phone']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_invoice_show_email',
                isset($_POST['esfw_invoice_show_email']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_invoice_show_store_details',
                isset($_POST['esfw_invoice_show_store_details']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_invoice_show_logo',
                isset($_POST['esfw_invoice_show_logo']) ? 'yes' : 'no'
            );

            /* Order Information */

            update_option(
                'esfw_invoice_show_payment_method',
                isset($_POST['esfw_invoice_show_payment_method']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_invoice_show_shipping_method',
                isset($_POST['esfw_invoice_show_shipping_method']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_invoice_show_customer_note',
                isset($_POST['esfw_invoice_show_customer_note']) ? 'yes' : 'no'
            );


            /* Product Table */

            update_option(
                'esfw_invoice_show_sku',
                isset($_POST['esfw_invoice_show_sku']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_invoice_show_product_code',
                isset($_POST['esfw_invoice_show_product_code']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_invoice_show_barcode',
                isset($_POST['esfw_invoice_show_barcode']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_invoice_show_quantity',
                isset($_POST['esfw_invoice_show_quantity']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_invoice_show_price',
                isset($_POST['esfw_invoice_show_price']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_invoice_show_discount',
                isset($_POST['esfw_invoice_show_discount']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_invoice_show_tax',
                isset($_POST['esfw_invoice_show_tax']) ? 'yes' : 'no'
            );


            /* Tax / GST Settings */

            update_option(
                'esfw_invoice_show_tax_total',
                isset($_POST['esfw_invoice_show_tax_total']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_invoice_show_tax_rate',
                isset($_POST['esfw_invoice_show_tax_rate']) ? 'yes' : 'no'
            );

            //Footer & Tearm conditions

            update_option(
                'esfw_invoice_show_footer',
                isset($_POST['esfw_invoice_show_footer']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_invoice_tab_show_terms',
                isset($_POST['esfw_invoice_tab_show_terms']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_invoice_show_return',
                isset($_POST['esfw_invoice_show_return']) ? 'yes' : 'no'
            );
        }

        /************************
         * Delivery Note Settings 
         *************************/

        if ($delivery_note_on) {

            update_option(
                'esfw_delivery_note_show_store_details',
                isset($_POST['esfw_delivery_note_show_store_details']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_delivery_note_show_logo',
                isset($_POST['esfw_delivery_note_show_logo']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_delivery_note_title',
                isset($_POST['esfw_delivery_note_title'])
                    ? sanitize_text_field(wp_unslash($_POST['esfw_delivery_note_title']))
                    : 'Delivery Note'
            );


            $delivery_note_next_number = isset($_POST['esfw_delivery_note_next_number'])
                ? absint(wp_unslash($_POST['esfw_delivery_note_next_number']))
                : 1;

            $delivery_note_next_number = max(1, $delivery_note_next_number);

            update_option(
                'esfw_delivery_note_next_number',
                $delivery_note_next_number
            );

            /* Order Information */
            update_option(
                'esfw_delivery_note_show_number',
                isset($_POST['esfw_delivery_note_show_number']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_delivery_note_show_order_number',
                isset($_POST['esfw_delivery_note_show_order_number']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_delivery_note_show_order_date',
                isset($_POST['esfw_delivery_note_show_order_date']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_delivery_note_show_shipping_method',
                isset($_POST['esfw_delivery_note_show_shipping_method']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_delivery_note_show_payment_method',
                isset($_POST['esfw_delivery_note_show_payment_method']) ? 'yes' : 'no'
            );

            /* Customer Infomration */
            update_option(
                'esfw_delivery_note_show_billing_address',
                isset($_POST['esfw_delivery_note_show_billing_address']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_delivery_note_show_shipping_address',
                isset($_POST['esfw_delivery_note_show_shipping_address']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_delivery_note_show_phone',
                isset($_POST['esfw_delivery_note_show_phone']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_delivery_note_show_email',
                isset($_POST['esfw_delivery_note_show_email']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_delivery_note_show_customer_note',
                isset($_POST['esfw_delivery_note_show_customer_note']) ? 'yes' : 'no'
            );

            /* Product Details */
            update_option(
                'esfw_delivery_note_show_product_code',
                isset($_POST['esfw_delivery_note_show_product_code']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_delivery_note_show_sku',
                isset($_POST['esfw_delivery_note_show_sku']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_delivery_note_show_barcode',
                isset($_POST['esfw_delivery_note_show_barcode']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_delivery_note_show_quantity',
                isset($_POST['esfw_delivery_note_show_quantity']) ? 'yes' : 'no'
            );

            /* Delivery Information */
            update_option(
                'esfw_delivery_note_show_delivery_date',
                isset($_POST['esfw_delivery_note_show_delivery_date']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_delivery_note_show_delivery_time',
                isset($_POST['esfw_delivery_note_show_delivery_time']) ? 'yes' : 'no'
            );

            /* Price & Tax */
            update_option(
                'esfw_delivery_note_show_price',
                isset($_POST['esfw_delivery_note_show_price']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_delivery_note_show_discount',
                isset($_POST['esfw_delivery_note_show_discount']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_delivery_note_show_tax',
                isset($_POST['esfw_delivery_note_show_tax']) ? 'yes' : 'no'
            );

            update_option(
                'esfw_delivery_note_show_total',
                isset($_POST['esfw_delivery_note_show_total']) ? 'yes' : 'no'
            );
            update_option(
                'esfw_delivery_note_show_footer',
                isset($_POST['esfw_delivery_note_show_footer']) ? 'yes' : 'no'
            );
        }


        /**************************************************
         *  Display Settings — Company / Store Information 
         **************************************************/

        /* Display Settings */

        update_option(
            'esfw_invoice_display_logo',
            isset($_POST['esfw_invoice_display_logo'])
                ? esc_url_raw(wp_unslash($_POST['esfw_invoice_display_logo']))
                : ''
        );

        update_option(
            'esfw_invoice_display_store_name',
            isset($_POST['esfw_invoice_display_store_name'])
                ? sanitize_text_field(wp_unslash($_POST['esfw_invoice_display_store_name']))
                : get_bloginfo('name')
        );

        update_option(
            'esfw_invoice_display_address',
            isset($_POST['esfw_invoice_display_address'])
                ? sanitize_textarea_field(wp_unslash($_POST['esfw_invoice_display_address']))
                : ''
        );

        update_option(
            'esfw_invoice_display_phone',
            isset($_POST['esfw_invoice_display_phone'])
                ? sanitize_text_field(wp_unslash($_POST['esfw_invoice_display_phone']))
                : ''
        );

        update_option(
            'esfw_invoice_display_email',
            isset($_POST['esfw_invoice_display_email'])
                ? sanitize_email(wp_unslash($_POST['esfw_invoice_display_email']))
                : ''
        );

        update_option(
            'esfw_invoice_display_website',
            isset($_POST['esfw_invoice_display_website'])
                ? esc_url_raw(wp_unslash($_POST['esfw_invoice_display_website']))
                : ''
        );


        update_option(
            'esfw_invoice_footer_text',
            isset($_POST['esfw_invoice_footer_text'])
                ? sanitize_textarea_field(wp_unslash($_POST['esfw_invoice_footer_text']))
                : ''
        );

        update_option(
            'esfw_invoice_show_terms',
            isset($_POST['esfw_invoice_show_terms']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_invoice_terms',
            isset($_POST['esfw_invoice_terms'])
                ? sanitize_textarea_field(wp_unslash($_POST['esfw_invoice_terms']))
                : ''
        );

        update_option(
            'esfw_invoice_show_return',
            isset($_POST['esfw_invoice_show_return']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_invoice_return_policy',
            isset($_POST['esfw_invoice_return_policy'])
                ? sanitize_textarea_field(wp_unslash($_POST['esfw_invoice_return_policy']))
                : ''
        );

        update_option(
            'esfw_invoice_primary_color',
            isset($_POST['esfw_invoice_primary_color'])
                ? (sanitize_hex_color(wp_unslash($_POST['esfw_invoice_primary_color'])) ?: '#7C3AED')
                : '#7C3AED'
        );

        update_option(
            'esfw_invoice_paper_size',
            isset($_POST['esfw_invoice_paper_size'])
                && in_array(sanitize_key(wp_unslash($_POST['esfw_invoice_paper_size'])), array('a4', 'a5', 'letter'), true)
                ? sanitize_key(wp_unslash($_POST['esfw_invoice_paper_size']))
                : 'a4'
        );

        update_option(
            'esfw_invoice_orientation',
            isset($_POST['esfw_invoice_orientation'])
                && in_array(sanitize_key(wp_unslash($_POST['esfw_invoice_orientation'])), array('portrait', 'landscape'), true)
                ? sanitize_key(wp_unslash($_POST['esfw_invoice_orientation']))
                : 'portrait'
        );


        // Save "Attach PDF to emails" checkboxes.
        update_option(
            'esfw_invoice_email_attachment_enabled',
            isset($_POST['esfw_invoice_email_attachment_enabled']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_delivery_note_email_attachment_enabled',
            isset($_POST['esfw_delivery_note_email_attachment_enabled']) ? 'yes' : 'no'
        );

        update_option(
            'esfw_email_show_links',
            isset($_POST['esfw_email_show_links']) ? 'yes' : 'no'
        );


        update_option(
            'esfw_email_customer_only',
            isset($_POST['esfw_email_customer_only']) ? 'yes' : 'no'
        );

        $allowed_statuses = array(
            'pending',
            'processing',
            'on-hold',
            'completed',
            'cancelled',
            'refunded',
            'failed'
        );

        $selected_statuses = isset($_POST['esfw_email_attachment_statuses'])
            && is_array($_POST['esfw_email_attachment_statuses'])
            ? array_map(
                'sanitize_key',
                wp_unslash($_POST['esfw_email_attachment_statuses'])
            )
            : array();

        $selected_statuses = array_values(
            array_intersect($allowed_statuses, $selected_statuses)
        );

        update_option(
            'esfw_email_attachment_statuses',
            $selected_statuses
        );
    }

    const DOC_TYPES = array('invoice', 'delivery_note');

    const NOTICE_KEYS = array(
        'esfw_doc_generated',
        'esfw_doc_existing',
        'esfw_doc_removed',
        'esfw_doc_failed',
        'esfw_doc_type',
    );

    private function action($verb, $type)
    {
        return 'esfw_' . $verb . '_' . $type;
    }

    private function get_doc($type)
    {
        $docs = array(
            'invoice' => array(
                'label'          => __('Invoice', 'elevatestore-for-woocommerce'),
                'number_label'   => __('Invoice No.', 'elevatestore-for-woocommerce'),
                'toggle_option'  => 'esfw_invoice_generate',
                'default_format' => 'INV-{number}',
                'template'       => 'class-invoice-live-preview.php',
            ),
            'delivery_note' => array(
                'label'          => __('Delivery Note', 'elevatestore-for-woocommerce'),
                'number_label'   => __('Delivery Note No.', 'elevatestore-for-woocommerce'),
                'toggle_option'  => 'esfw_delivery_note_enabled',
                'default_format' => 'DN-{number}',
                'template'       => 'class-delivery-note-live-preview.php',
            ),
        );

        $doc         = isset($docs[$type]) ? $docs[$type] : $docs['invoice'];
        $doc['type'] = isset($docs[$type]) ? $type : 'invoice';

        return $doc;
    }

    /** Is the Invoice & Delivery Note module switched on? */
    private function module_active()
    {
        return 'yes' === get_option('esfw_invoice_enabled', 'yes');
    }

    /** Is this document switched on (module ON + its own toggle ON)? */
    private function document_enabled($type)
    {
        $doc = $this->get_doc($type);

        return $this->module_active()
            && 'yes' === get_option($doc['toggle_option'], 'yes');
    }

    /** The documents that are switched on: invoice and / or delivery_note. */
    private function get_enabled_types()
    {
        return array_values(array_filter(self::DOC_TYPES, array($this, 'document_enabled')));
    }

    /** Database table that stores invoice / delivery note numbers. */
    private function get_table_name()
    {
        global $wpdb;

        return $wpdb->prefix . 'esfw_invoice_delivery_note';
    }

    /** Can the logged-in admin / shop manager work with this order? */
    private function user_can_access_order($order_id)
    {
        return current_user_can('manage_woocommerce')
            || current_user_can('edit_shop_order', $order_id);
    }

    /** Link to the WooCommerce Orders screen (HPOS or classic). */
    private function get_orders_list_url()
    {
        if (
            class_exists('\Automattic\WooCommerce\Utilities\OrderUtil')
            && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled()
        ) {
            return admin_url('admin.php?page=wc-orders');
        }

        return admin_url('edit.php?post_type=shop_order');
    }

    /** One secure link builder for all admin buttons. */
    private function get_action_url($verb, $type, $order_id)
    {
        $action = $this->action($verb, $type);

        return wp_nonce_url(
            add_query_arg(
                array('action' => $action, 'order_id' => $order_id),
                admin_url('admin-post.php')
            ),
            $action . '_' . $order_id
        );
    }

    private function check_admin_request($verb, $type)
    {
        $order_id = isset($_GET['order_id']) ? absint($_GET['order_id']) : 0;

        if (! $order_id) {
            wp_die(esc_html__('Invalid order.', 'elevatestore-for-woocommerce'));
        }

        check_admin_referer($this->action($verb, $type) . '_' . $order_id);

        if (! $this->user_can_access_order($order_id)) {
            wp_die(esc_html__('Permission denied.', 'elevatestore-for-woocommerce'), '', array('response' => 403));
        }

        return $order_id;
    }

    public function add_order_list_columns($columns)
    {
        if (! $this->get_enabled_types()) {
            return $columns;
        }

        $extra = array('esfw_documents' => __('Documents', 'elevatestore-for-woocommerce'));

        $new = array();

        foreach ($columns as $key => $label) {
            $new[$key] = $label;

            if ('order_status' === $key) {
                $new += $extra;
            }
        }


        return isset($new['esfw_documents']) ? $new : $new + $extra;
    }


    public function render_order_list_column($column, $order_or_id)
    {
        if ('esfw_documents' !== $column) {
            return;
        }

        $order_id = $order_or_id instanceof WC_Order
            ? $order_or_id->get_id()
            : absint($order_or_id);

        if (! $order_id) {
            return;
        }

        foreach ($this->get_enabled_types() as $type) {
            $doc    = $this->get_doc($type);
            $record = $this->get_document_record($type, $order_id);

            $url   = $this->get_action_url($record ? 'view' : 'generate', $type, $order_id);
            $title = $record ? $record->document_number : '';

            echo '<div style="margin:2px 0;"><a class="button button-small" target="_blank" rel="noopener" title="'
                . esc_attr($title) . '" href="' . esc_url($url) . '">'
                . esc_html($doc['label']) . '</a></div>';
        }
    }


    public function add_document_bulk_actions($actions)
    {
        foreach ($this->get_enabled_types() as $type) {
            $doc = $this->get_doc($type);

            /* translators: %s: Document type label, such as Invoice or Delivery Note. */
            $actions[$this->action('generate', $type)] = sprintf(__('Generate %s', 'elevatestore-for-woocommerce'), $doc['label']);
        }

        return $actions;
    }

    public function handle_document_bulk_actions($redirect_to, $action, $ids)
    {
        $type = '';

        foreach (self::DOC_TYPES as $candidate) {
            if ($action === $this->action('generate', $candidate)) {
                $type = $candidate;
            }
        }

        if (! $type) {
            return $redirect_to;
        }

        $redirect_to = remove_query_arg(self::NOTICE_KEYS, $redirect_to);

        if (! $this->document_enabled($type)) {
            return add_query_arg(
                array('esfw_doc_failed' => count((array) $ids), 'esfw_doc_type' => $type),
                $redirect_to
            );
        }

        $ready  = array(); // orders that now have the document
        $failed = 0;

        foreach ((array) $ids as $order_id) {
            $order_id = absint($order_id);

            if (! $order_id || ! wc_get_order($order_id) || ! $this->user_can_access_order($order_id)) {
                $failed++;
                continue;
            }

            if (
                $this->get_document_record($type, $order_id)
                || $this->get_or_create_document_record($type, $order_id, false)
            ) {
                $ready[] = $order_id;
            } else {
                $failed++;
            }
        }

        // Nothing could be created: back to the list with an error.
        if (! $ready) {
            return add_query_arg(
                array('esfw_doc_failed' => max(1, $failed), 'esfw_doc_type' => $type),
                $redirect_to
            );
        }

        return html_entity_decode($this->get_bulk_view_url($type, $ready, $failed));
    }

    public function document_bulk_admin_notice()
    {
        $type = filter_input(INPUT_GET, 'esfw_doc_type', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

        $type = sanitize_key(is_string($type) ? $type : '');

        if (! in_array($type, self::DOC_TYPES, true)) {
            return;
        }

        $label = $this->get_doc($type)['label'];

        $messages = array(
            'esfw_doc_generated' => array('notice-success', __('generated', 'elevatestore-for-woocommerce')),
            'esfw_doc_existing'  => array('notice-info', __('already existed (skipped)', 'elevatestore-for-woocommerce')),
            'esfw_doc_removed'   => array('notice-success', __('removed', 'elevatestore-for-woocommerce')),
            'esfw_doc_failed'    => array('notice-error', __('could not be processed', 'elevatestore-for-woocommerce')),
        );

        foreach ($messages as $key => $message) {
            $count = filter_input(INPUT_GET, $key, FILTER_VALIDATE_INT);

            $count = false !== $count && $count > 0 ? absint($count) : 0;

            if (! $count) {
                continue;
            }

            printf(
                '<div class="notice %s is-dismissible"><p>%s</p></div>',
                esc_attr($message[0]),
                esc_html(sprintf('%1$s %2$s: %3$d', $label, $message[1], $count))
            );
        }
    }

    public function render_generate_document_buttons($order)
    {
        if (! $order instanceof WC_Order) {
            return;
        }

        $order_id = $order->get_id();

        if (! $order_id || ! $this->user_can_access_order($order_id)) {
            return;
        }

        foreach ($this->get_enabled_types() as $type) {
            $doc = $this->get_doc($type);

            echo '<a class="button esfw-invoice-button esfw-' . esc_attr($type) . '-button" target="_blank" rel="noopener" href="'
                . esc_url($this->get_action_url('generate', $type, $order_id)) . '">'
                . esc_html($doc['label']) . '</a> ';
        }
    }

    /** Create the document (if needed), then open it. */
    public function handle_generate($type)
    {
        $order_id = $this->check_admin_request('generate', $type);

        if (! wc_get_order($order_id)) {
            wp_die(esc_html__('Order not found.', 'elevatestore-for-woocommerce'));
        }

        if (! $this->document_enabled($type)) {
            wp_die(esc_html__('This document is switched off in ElevateStore settings.', 'elevatestore-for-woocommerce'));
        }

        $this->get_or_create_document_record($type, $order_id);

        wp_safe_redirect(html_entity_decode($this->get_action_url('view', $type, $order_id)));
        exit;
    }

    /** Open an already generated document. */
    public function handle_view($type)
    {
        $order_id = $this->check_admin_request('view', $type);

        $esfw_invoice_order = wc_get_order($order_id);

        if (! $esfw_invoice_order instanceof WC_Order) {
            wp_die(esc_html__('Order not found.', 'elevatestore-for-woocommerce'));
        }

        $esfw_invoice_record = $this->get_document_record($type, $order_id);

        if (! $esfw_invoice_record) {
            wp_die(esc_html__('This document has not been generated for this order.', 'elevatestore-for-woocommerce'));
        }

        $this->render_document_page($type, $esfw_invoice_order, $esfw_invoice_record);
    }

    private function get_bulk_view_url($type, $order_ids, $skipped = 0)
    {
        $action = $this->action('bulk_view', $type);

        return wp_nonce_url(
            add_query_arg(
                array(
                    'action'    => $action,
                    'order_ids' => implode(',', array_map('absint', $order_ids)),
                    'skipped'   => absint($skipped),
                ),
                admin_url('admin-post.php')
            ),
            $action
        );
    }

    /** Show the documents of all selected orders on one page. */
    public function handle_bulk_view($type)
    {
        check_admin_referer($this->action('bulk_view', $type));

        $raw = isset($_GET['order_ids']) ? sanitize_text_field(wp_unslash($_GET['order_ids'])) : '';
        $ids = array_slice(array_filter(array_map('absint', explode(',', $raw))), 0, 200);

        $items = array();

        foreach ($ids as $order_id) {
            $order  = wc_get_order($order_id);
            $record = $this->get_document_record($type, $order_id);

            if ($order instanceof WC_Order && $record && $this->user_can_access_order($order_id)) {
                $items[] = array($order, $record);
            }
        }

        if (! $items) {
            wp_die(esc_html__('No documents found for the selected orders.', 'elevatestore-for-woocommerce'));
        }

        $this->render_documents_page($type, $items, isset($_GET['skipped']) ? absint($_GET['skipped']) : 0);
    }

    public function handle_remove($type)
    {
        $order_id = $this->check_admin_request('remove', $type);

        $removed = $this->delete_document_record($type, $order_id);

        $back = wp_get_referer() ? wp_get_referer() : $this->get_orders_list_url();
        $back = remove_query_arg(self::NOTICE_KEYS, $back);

        wp_safe_redirect(
            add_query_arg(
                array(
                    $removed ? 'esfw_doc_removed' : 'esfw_doc_failed' => 1,
                    'esfw_doc_type' => $type,
                ),
                $back
            )
        );
        exit;
    }

    private function get_document_record($type, $order_id)
    {
        global $wpdb;

        $table = $this->get_table_name();
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads the plugin's own invoice/delivery note table.
        return $wpdb->get_row(
            $wpdb->prepare(
                'SELECT * FROM ' . esc_sql($table) . '
                WHERE order_id = %d AND document_type = %s
                ORDER BY id ASC LIMIT 1',
                $order_id,
                $type
            )
        );
    }

    /** Delete the document of an order. The number is NOT reused later. */
    private function delete_document_record($type, $order_id)
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Deletes from the plugin's own invoice/delivery note table.
        return (bool) $wpdb->delete(
            $this->get_table_name(),
            array(
                'order_id'      => absint($order_id),
                'document_type' => $type,
            ),
            array('%d', '%s')
        );
    }


    private function ensure_unique_indexes()
    {
        static $done = false;

        if ($done) {
            return;
        }

        $done = true;

        global $wpdb;

        $table = $this->get_table_name();
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads the index list of the plugin's own table.
        $indexes = (array) $wpdb->get_col(
            'SHOW INDEX FROM `' . esc_sql($table) . '`',
            2
        );

        $rules = array(
            'esfw_order_doc'  => array('order_id', 'document_type'),
            'esfw_doc_number' => array('document_type', 'document_number'),
        );

        foreach ($rules as $index_name => $columns) {
            if (in_array($index_name, $indexes, true)) {
                continue;
            }

            if ('esfw_order_doc' === $index_name) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Checks duplicates in the plugin's own table before adding a unique index.
                $duplicates = (int) $wpdb->get_var(
                    'SELECT COUNT(*) FROM (
                    SELECT 1 FROM `' . esc_sql($table) . '`
                    GROUP BY `order_id`, `document_type`
                    HAVING COUNT(*) > 1
                ) AS duplicate_rows'
                );
            } elseif ('esfw_doc_number' === $index_name) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Checks duplicates in the plugin's own table before adding a unique index.
                $duplicates = (int) $wpdb->get_var(
                    'SELECT COUNT(*) FROM (
                    SELECT 1 FROM `' . esc_sql($table) . '`
                    GROUP BY `document_type`, `document_number`
                    HAVING COUNT(*) > 1
                ) AS duplicate_rows'
                );
            } else {
                continue;
            }

            if ($duplicates) {
                continue;
            }

            if ('esfw_order_doc' === $index_name) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Adds a unique index to the plugin's own table.
                $wpdb->query(
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange -- Adds a unique index to the plugin's own table.
                    'ALTER TABLE `' . esc_sql($table) . '`
                ADD UNIQUE KEY `esfw_order_doc` (`order_id`, `document_type`)'
                );
            } elseif ('esfw_doc_number' === $index_name) {
                $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time index creation on the plugin's custom table.
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange -- Adds a unique index to the plugin's own table.
                    'ALTER TABLE `' . esc_sql($table) . '`
                ADD UNIQUE KEY `esfw_doc_number` (`document_type`, `document_number`)'
                );
            }
        }
    }


    private function pick_unused_number($type, $next_number)
    {
        global $wpdb;

        $table  = $this->get_table_name();
        $doc    = $this->get_doc($type);
        $format = get_option(
            'esfw_' . $type . '_number_format',
            $doc['default_format']
        );

        if (! is_string($format) || '' === trim($format)) {
            $format = $doc['default_format'];
        }

        do {
            $number = str_replace('{number}', (string) $next_number, $format);

            if ($number === $format) {
                $number .= $next_number;
            }
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Checks whether a document number is already used; must always be fresh.
            $already_used = (int) $wpdb->get_var(
                $wpdb->prepare(
                    'SELECT COUNT(*) FROM `' . esc_sql($table) . '`
                WHERE document_type = %s AND document_number = %s',
                    $type,
                    $number
                )
            );

            if ($already_used) {
                $next_number++;
            }
        } while ($already_used);

        return array($number, $next_number);
    }

    /** Stop with an error or just return false (bulk). */
    private function document_error($message, $die, $title = '')
    {
        if ($die) {
            wp_die(
                esc_html($message),
                esc_html($title),
                array('response' => 500)
            );
        }

        return false;
    }

    private function get_or_create_document_record($type, $order_id, $die = true)
    {
        global $wpdb;

        $table = $this->get_table_name();

        $this->ensure_unique_indexes();

        // Lock: stops double clicks / two tabs from using the same number.
        $lock_name = 'esfw_' . $type . '_number_lock';
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Database lock so two requests never use the same document number.
        if (! (int) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 10)', $lock_name))) {
            return $this->document_error(
                __('Document is being generated, please try again.', 'elevatestore-for-woocommerce'),
                $die
            );
        }

        if (! $this->get_document_record($type, $order_id)) {

            $next_option = 'esfw_' . $type . '_next_number';

            list($number, $used_number) = $this->pick_unused_number(
                $type,
                max(1, absint(get_option($next_option, 1)))
            );

            $now = current_time('mysql');
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Saves a new document number in the plugin's own table.
            $inserted = $wpdb->insert(
                $table,
                array(
                    'order_id'        => $order_id,
                    'document_type'   => $type,
                    'document_number' => $number,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ),
                array('%d', '%s', '%s', '%s', '%s')
            );

            if ($inserted) {
                update_option($next_option, $used_number + 1);
            } elseif (! $this->get_document_record($type, $order_id)) {
                // Save failed and nobody else saved it either.
                $db_error = $wpdb->last_error;
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Releases the database lock.
                $wpdb->query($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock_name));

                return $this->document_error('Save failed: ' . $db_error, $die, 'Save Error');
            }
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Releases the database lock.
        $wpdb->query($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock_name));

        return $this->get_document_record($type, $order_id);
    }

    private function render_document_page($type, $esfw_invoice_order, $esfw_invoice_record)
    {
        $this->render_documents_page($type, array(array($esfw_invoice_order, $esfw_invoice_record)));
    }


    /**
     * Allowed HTML for the browser print page: everything wp_kses_post allows
     * PLUS the inline <svg> tags used by the barcode / QR code. Plain
     * wp_kses_post removes <svg>/<rect>, which made the barcode vanish when printing.
     */
    private function get_print_allowed_html()
    {
        $allowed = wp_kses_allowed_html('post');

        if (class_exists('ESFW_Barcode_Generator')) {
            $svg_tags = ESFW_Barcode_Generator::get_allowed_svg_tags();
        } else {
            $svg_tags = array(
                'svg'  => array('xmlns' => true, 'width' => true, 'height' => true, 'viewbox' => true, 'class' => true, 'role' => true, 'aria-hidden' => true),
                'g'    => array('fill' => true, 'transform' => true),
                'rect' => array('x' => true, 'y' => true, 'width' => true, 'height' => true, 'fill' => true),
                'path' => array('d' => true, 'fill' => true),
                'text' => array('x' => true, 'y' => true, 'font-size' => true, 'font-family' => true, 'text-anchor' => true, 'fill' => true),
            );
        }

        return array_merge($allowed, $svg_tags);
    }

    private function render_documents_page($type, $items, $skipped = 0)
    {
        $doc   = $this->get_doc($type);
        $pages = array();

        foreach ($items as $item) {
            list($esfw_invoice_order, $esfw_invoice_record) = $item;

            ob_start();
            require ESFW_PATH . 'modules/invoice-delivery-note/' . $doc['template'];
            $html = ob_get_clean();

            if ('' !== trim($html)) {
                $pages[] = $html;
            }
        }

        if (! $pages) {
            wp_die(esc_html__('This document is disabled in ElevateStore settings.', 'elevatestore-for-woocommerce'));
        }

        $count = count($pages);

        $paper = get_option('esfw_invoice_paper_size', 'a4');
        $paper = in_array($paper, array('a4', 'a5', 'letter'), true) ? $paper : 'a4';

        $orientation = get_option('esfw_invoice_orientation', 'portrait');
        $orientation = in_array($orientation, array('portrait', 'landscape'), true) ? $orientation : 'portrait';

        $css_file = 'assets/css/invoice-delivery-note.css';
        $css_path = ESFW_PATH . $css_file;
        $css_url  = ESFW_URL . $css_file . '?ver=' . filemtime($css_path);

        wp_enqueue_style(
            'esfw-invoice-delivery-document',
            $css_url,
            array(),
            file_exists($css_path) ? filemtime($css_path) : ESFW_VERSION
        );

        if (1 === $count) {

            $title = sprintf(
                /* translators: %s: Document type label, such as Invoice or Delivery Note. */
                __('%1$s %2$s', 'elevatestore-for-woocommerce'),
                $doc['label'],
                $items[0][1]->document_number
            );
        } else {
            $title = $doc['label'] . 's (' . $count . ')';
        }

        // Real PDF through Dompdf (built in section F below).


        if (
            isset($_GET['esfw_download_pdf']) &&
            '1' === sanitize_text_field(
                wp_unslash($_GET['esfw_download_pdf'])
            )
        ) {
            // Verify the PDF download request before generating the file.
            check_admin_referer(
                'esfw_download_pdf',
                'esfw_pdf_nonce'
            );

            $this->output_pdf($pages, $title, $paper, $orientation);
        }



        nocache_headers();
        header('Content-Type: text/html; charset=' . get_option('blog_charset'));
?>
        <!DOCTYPE html>
        <html <?php language_attributes(); ?>>

        <head>
            <meta charset="<?php bloginfo('charset'); ?>">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <meta name="robots" content="noindex, nofollow">
            <title><?php echo esc_html($title); ?></title>
            <?php wp_print_styles(array('esfw-invoice-delivery-document')); ?>

            <style>
                body {
                    margin: 0;
                    background: #f0f0f1;
                    font-family: Arial, Helvetica, sans-serif;
                }

                .esfw-invoice-toolbar {
                    display: flex;
                    gap: 8px;
                    justify-content: center;
                    padding: 14px;
                }

                .esfw-invoice-toolbar button {
                    padding: 8px 18px;
                    border: 1px solid #7c3aed;
                    border-radius: 4px;
                    background: #7c3aed;
                    color: #fff;
                    font-size: 14px;
                    cursor: pointer;
                }

                .esfw-invoice-toolbar button.secondary {
                    background: #fff;
                    color: #7c3aed;
                }

                .esfw-paper-badge {
                    align-self: center;
                    padding: 6px 12px;
                    border-radius: 999px;
                    background: #f3edff;
                    color: #5b21b6;
                    font-size: 13px;
                    font-weight: 600;
                }

                .esfw-invoice-page {
                    width: 100%;
                    max-width: 794px;
                    margin: 0 auto 30px;
                    background: #fff;
                    box-shadow: 0 1px 6px rgba(0, 0, 0, .15);
                }

                @page {
                    size: <?php echo esc_html($paper . ' ' . $orientation); ?>;
                    margin: 0;
                }

                @media print {
                    body {
                        background: #fff;
                        margin: 0 !important;
                        font-size: 0 !important;
                        line-height: 0 !important;
                    }

                    body>br,
                    body>b {
                        display: none !important;
                    }

                    .esfw-invoice-page {
                        font-size: 16px;
                        line-height: normal;
                    }

                    .esfw-invoice-toolbar {
                        display: none;
                    }

                    .esfw-invoice-page {
                        max-width: none;
                        margin: 0;
                        box-shadow: none;
                    }

                    .esfw-invoice-page {
                        page-break-after: always;
                        break-after: page;
                    }

                    .esfw-invoice-page:last-of-type {
                        page-break-after: auto;
                        break-after: auto;
                    }

                    * {
                        -webkit-print-color-adjust: exact;
                        print-color-adjust: exact;
                    }
                }
            </style>
        </head>

        <body data-esfw-paper="<?php echo esc_attr($paper); ?>" data-esfw-orientation="<?php echo esc_attr($orientation); ?>">
            <?php
            $esfw_paper_labels = array(
                'a4'     => 'A4 (210 × 297 mm)',
                'a5'     => 'A5 (148 × 210 mm)',
                'letter' => 'Letter (8.5 × 11 in)',
            );
            $esfw_paper_label = isset($esfw_paper_labels[$paper]) ? $esfw_paper_labels[$paper] : $esfw_paper_labels['a4'];
            ?>

            <div class="esfw-invoice-toolbar">
                <span class="esfw-paper-badge">Paper: <?php echo esc_html($esfw_paper_label); ?></span>
                <button type="button" id="esfw-invoice-print"><?php esc_html_e('Print', 'elevatestore-for-woocommerce'); ?></button>
                <button type="button" id="esfw-invoice-pdf" class="secondary"><?php esc_html_e('Download PDF', 'elevatestore-for-woocommerce'); ?></button>
                <?php if ($count > 1) : ?>
                    <button type="button" class="secondary" onclick="window.location.href=<?php echo esc_attr(wp_json_encode($this->get_orders_list_url())); ?>"><?php esc_html_e('Back to Orders', 'elevatestore-for-woocommerce'); ?></button>
                <?php endif; ?>
                <?php if ($skipped) : ?>
                    <span style="align-self:center;color:#b32d2e;font-size:13px;">
                        <?php
                        /* translators: %d: number of orders */
                        echo esc_html(sprintf(__('%d order(s) could not be processed.', 'elevatestore-for-woocommerce'), $skipped));
                        ?>
                    </span>
                <?php endif; ?>
            </div>
            <?php foreach ($pages as $page_html) : ?>
                <div class="esfw-invoice-page esfw-paper-<?php echo esc_attr($paper); ?>">
                    <?php echo wp_kses($page_html, $this->get_print_allowed_html()); ?>
                </div>
            <?php endforeach; ?>
            <script>
                (function() {
                    Array.prototype.slice.call(document.body.childNodes).forEach(function(n) {
                        if (n.nodeType === 3 && n.nodeValue.trim() !== '') {
                            n.parentNode.removeChild(n);
                        } else if (n.nodeType === 1 && (n.tagName === 'B' || n.tagName === 'BR')) {
                            n.parentNode.removeChild(n);
                        }
                    });
                })();
                /*
                 * Fit every document on ONE printed sheet.
                 * When an invoice is taller than the selected paper (for example an A5 invoice
                 * with two or more products), it is scaled down just enough to fit instead of
                 * spilling the Terms / Return Policy / footer onto a second sheet.
                 */
                (function() {
                    var SIZES = {
                        a4: [794, 1123],
                        a5: [559, 794],
                        letter: [816, 1056]
                    };
                    var MIN_ZOOM = 0.7; // below this, let the document flow onto extra sheets
                    var SAFETY = 6; // px kept free at the bottom so rounding never adds a blank sheet

                    function sheet() {
                        var paper = document.body.getAttribute('data-esfw-paper') || 'a4';
                        var orient = document.body.getAttribute('data-esfw-orientation') || 'portrait';
                        var s = SIZES[paper] || SIZES.a4;
                        return orient === 'landscape' ? [s[1], s[0]] : [s[0], s[1]];
                    }

                    function fitPages() {
                        var size = sheet();
                        var W = size[0];
                        var H = size[1] - SAFETY;
                        var pages = document.querySelectorAll('.esfw-invoice-page');

                        Array.prototype.forEach.call(pages, function(page) {
                            var doc = page.querySelector('.esfw-invoice-live-preview, .esfw-delivery-note-document');
                            if (!doc) {
                                return;
                            }

                            page.removeAttribute('data-esfw-fit');
                            page.style.setProperty('--esfw-fit-h', H + 'px');
                            page.style.setProperty('--esfw-fit-zoom', '1');

                            // Measure at the real sheet width, without the minimum height.
                            var oldWidth = page.style.width;
                            var oldMax = page.style.maxWidth;
                            var oldMin = doc.style.minHeight;
                            page.style.width = W + 'px';
                            page.style.maxWidth = 'none';
                            doc.style.minHeight = '0';

                            var natural = doc.offsetHeight;

                            page.style.width = oldWidth;
                            page.style.maxWidth = oldMax;
                            doc.style.minHeight = oldMin;

                            if (!natural || natural <= H) {
                                // Already fits - just make the footer sit at the bottom of the sheet.
                                page.setAttribute('data-esfw-fit', '1');
                                return;
                            }

                            var zoom = Math.floor((H / natural) * 100) / 100;
                            if (zoom >= MIN_ZOOM) {
                                page.style.setProperty('--esfw-fit-zoom', String(zoom));
                                page.setAttribute('data-esfw-fit', '1');
                            }
                            // else: too much content for one sheet - flows to more sheets, rows/boxes never split.
                        });
                    }

                    window.addEventListener('load', fitPages);
                    window.addEventListener('beforeprint', fitPages);
                    if (window.matchMedia) {
                        var mq = window.matchMedia('print');
                        if (mq.addEventListener) {
                            mq.addEventListener('change', function(e) {
                                if (e.matches) {
                                    fitPages();
                                }
                            });
                        }
                    }
                    fitPages();
                })();
                (function() {
                    var printButton = document.getElementById('esfw-invoice-print');
                    var pdfButton = document.getElementById('esfw-invoice-pdf');

                    if (printButton) {
                        printButton.addEventListener('click', function() {
                            window.print();
                        });
                    }
                    <?php if (
                        isset($_GET['esfw_auto_print']) &&
                        '1' === sanitize_text_field(
                            wp_unslash($_GET['esfw_auto_print'])
                        )
                    ) : ?>
                        window.addEventListener('load', function() {
                            window.print();
                        });
                    <?php endif; ?>

                    if (pdfButton) {
                        pdfButton.addEventListener('click', function() {
                            var pdfUrl = new URL(window.location.href);

                            pdfUrl.searchParams.set('esfw_download_pdf', '1');
                            pdfUrl.searchParams.set(
                                'esfw_pdf_nonce',
                                '<?php echo esc_js(wp_create_nonce('esfw_download_pdf')); ?>'
                            );

                            window.location.href = pdfUrl.toString();
                        });
                    }
                })();
            </script>
        </body>

        </html>
<?php
        exit;
    }

    /**
     * Dompdf options shared by the PDF download and the email attachment,
     * so both documents look identical and use the same font cache.
     *
     * @return \Dompdf\Options
     */
    private function build_dompdf_options()
    {
        $options = new \Dompdf\Options();

        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('chroot', ESFW_PATH);
        $options->set('tempDir', get_temp_dir());

        // Font metric cache must be writable, otherwise Dompdf rebuilds it on
        // every request (slow). Use the uploads folder, copy fonts once.
        $uploads   = wp_get_upload_dir();
        $font_dir  = trailingslashit($uploads['basedir']) . 'esfw-pdf-fonts/';
        $src_fonts = ESFW_PATH . 'modules/invoice-delivery-note/lib/dompdf/dompdf/lib/fonts/';

        if (! is_dir($font_dir)) {
            wp_mkdir_p($font_dir);
        }

        if (is_dir($font_dir) && wp_is_writable($font_dir)) {
            $font_files = array(
                'DejaVuSans.ttf',
                'DejaVuSans.ufm',
                'DejaVuSans-Bold.ttf',
                'DejaVuSans-Bold.ufm',
                'DejaVuSans-Oblique.ttf',
                'DejaVuSans-Oblique.ufm',
                'DejaVuSans-BoldOblique.ttf',
                'DejaVuSans-BoldOblique.ufm',
                'DejaVuSans.ufm.json',
                'DejaVuSans-Bold.ufm.json',
                'installed-fonts.dist.json',
            );

            foreach ($font_files as $font_file) {
                if (! file_exists($font_dir . $font_file) && file_exists($src_fonts . $font_file)) {
                    // phpcs:ignore WordPress.WP.AlternativeFunctions -- Copy bundled font once into a writable cache folder.
                    copy($src_fonts . $font_file, $font_dir . $font_file);
                }
            }

            $options->set('fontDir', $font_dir);
            $options->set('fontCache', $font_dir);
        }

        return $options;
    }

    private function output_pdf($pages, $title, $paper, $orientation)
    {
        if (! class_exists('\Dompdf\Dompdf')) {
            wp_die(
                esc_html__('PDF library is not available. Please check the Composer autoloader.', 'elevatestore-for-woocommerce')
            );
        }

        if (function_exists('wp_raise_memory_limit')) {
            wp_raise_memory_limit('admin');
        }

        // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- Allow sufficient time for PDF generation.       
        @set_time_limit(120);

        $this->pdf_narrow = ('a5' === $paper && 'portrait' === $orientation);

        $html  = '<!DOCTYPE html><html><head><meta charset="UTF-8">';
        $html .= '<title>' . esc_html($title) . '</title>';
        $html .= '<style>' . $this->get_pdf_css($paper, $orientation) . '</style>';
        $html .= '</head><body class="' . ($this->pdf_narrow ? 'esfw-pdf-narrow' : '') . '">';

        $last   = count($pages) - 1;
        $footer = '';
        $body   = '';

        foreach (array_values($pages) as $i => $page_html) {

            $page_html = preg_replace_callback(
                '#<footer\b[^>]*esfw-delivery-note-footer.*?</footer>#is',
                static function ($match) use (&$footer) {
                    if ('' === $footer) {
                        $footer = $match[0];
                    }

                    return '';
                },
                $page_html
            );

            $body .= '<div class="esfw-pdf-page' . ($i === $last ? ' esfw-pdf-page-last' : '') . '">'
                . $this->prepare_html_for_pdf($page_html)
                . '</div>';
        }

        if ('' !== $footer) {
            $html .= '<div class="esfw-pdf-footer">' . $footer . '</div>';
        }

        $html .= $body;

        $html .= '</body></html>';

        $options = $this->build_dompdf_options();

        $t_start = microtime(true);

        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper($paper, $orientation);
        $dompdf->render();

        $this->esfw_log(sprintf('PDF generated in %.2fs (HTML %d bytes)', microtime(true) - $t_start, strlen($html)), 'info');

        $filename = sanitize_file_name($title);
        $filename = $filename ? $filename : 'document';

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        nocache_headers();
        $dompdf->stream($filename . '.pdf', array('Attachment' => true));
        exit;
    }

    private function get_pdf_css($paper, $orientation)
    {
        $file = ESFW_PATH . 'assets/css/invoice-delivery-note-pdf.css';
        $css  = is_readable($file) ? file_get_contents($file) : '';

        if (false === $css || '' === trim($css)) {
            $this->esfw_log('PDF CSS is EMPTY or not readable: ' . $file, 'error');
            $css = '';
        }

        // Self-heal: code formatters (Prettier / VS Code "Format Document") split
        // {{placeholder}} over several lines and add a space after a minus sign.
        // Put them back together so the stylesheet always works.
        $css = preg_replace('/\{\s*\{\s*(\w+)\s*\}\s*\}/', '{{$1}}', $css);
        $css = preg_replace('/-\s+(\{\{)/', '-$1', $css);

        $primary = sanitize_hex_color((string) get_option('esfw_invoice_primary_color', '#7C3AED'));
        $primary = $primary ? $primary : '#7C3AED';

        // Paper size in points (1 pt = 1/72 inch).
        $sizes = array(
            'a4'     => array(595.28, 841.89),
            'a5'     => array(419.53, 595.28),
            'letter' => array(612.0, 792.0),
        );

        $size  = isset($sizes[$paper]) ? $sizes[$paper] : $sizes['a4'];
        $width = ('landscape' === $orientation) ? $size[1] : $size[0];

        if ('a5' === $paper && 'portrait' === $orientation) {
            $margin_x = 20;
            $margin_y = 12;
            $margin_b = 28;
            $gap      = 4;
        } else {
            $margin_x = 31;
            $margin_y = 26;
            $margin_b = 58;
            $gap      = 12;
        }

        $content_width = $width - (2 * $margin_x);

        $final_css = strtr(
            $css,
            array(
                '{{paper}}'          => $paper,
                '{{orientation}}'    => $orientation,
                '{{page_margin_x}}'  => $margin_x,
                '{{page_margin_y}}'  => $margin_y,
                '{{page_margin_bottom}}' => $margin_b,
                '{{footer_offset}}'  => $margin_b - 14, // footer bottom edge: 14pt above the page edge
                '{{gap}}'            => $gap,
                '{{wide_w}}'         => round($content_width + (2 * $gap), 2),
                '{{primary}}'        => $primary,
                '{{primary_light}}'  => $this->mix_hex_color($primary, '#ffffff', 9),
                '{{primary_border}}' => $this->mix_hex_color($primary, '#ffffff', 28),
                '{{primary_dark}}'   => $this->mix_hex_color($primary, '#111827', 72),
            )
        );

        // A formatter can also split "16{{x}}\n pt" -> "16 pt": glue number and unit.
        $final_css = preg_replace('/(\d)\s+pt\b/', '$1pt', $final_css);

        // Debug check: a broken PDF stylesheet makes Dompdf silently drop styles.
        // Problems are written to WooCommerce > Status > Logs (source: esfw-invoice).
        $plain = preg_replace('#/\*.*?\*/#s', '', $final_css);

        if (preg_match_all('/\{\{\w+\}\}/', $plain, $left)) {
            $this->esfw_log('PDF CSS has unreplaced placeholders: ' . implode(', ', array_unique($left[0])), 'error');
        }

        if (substr_count($plain, '{') !== substr_count($plain, '}')) {
            $this->esfw_log(
                sprintf(
                    'PDF CSS braces not balanced: %d "{" vs %d "}" - styles after the broken rule will be lost.',
                    substr_count($plain, '{'),
                    substr_count($plain, '}')
                ),
                'error'
            );
        }

        if (false !== strpos($plain, '...')) {
            $this->esfw_log('PDF CSS contains "..." (pasted placeholder text) - remove it.', 'error');
        }

        return $final_css;
    }

    /** Mix two hex colours: $percent % of $hex + the rest of $with. */
    private function mix_hex_color($hex, $with, $percent)
    {
        $parse = static function ($color) {
            $color = ltrim((string) $color, '#');

            if (3 === strlen($color)) {
                $color = $color[0] . $color[0] . $color[1] . $color[1] . $color[2] . $color[2];
            }

            return array(
                hexdec(substr($color, 0, 2)),
                hexdec(substr($color, 2, 2)),
                hexdec(substr($color, 4, 2)),
            );
        };

        $a = $parse($hex);
        $b = $parse($with);
        $p = max(0, min(100, $percent)) / 100;

        return sprintf(
            '#%02x%02x%02x',
            round(($a[0] * $p) + ($b[0] * (1 - $p))),
            round(($a[1] * $p) + ($b[1] * (1 - $p))),
            round(($a[2] * $p) + ($b[2] * (1 - $p)))
        );
    }

    /**
     * Make the template HTML Dompdf-friendly:
     *  - <img> (logo, product photo) -> data: URI, correct size
     *  - inline <svg> (barcode / QR) -> <img src="data:image/svg+xml...">
     */
    private function prepare_html_for_pdf($html)
    {
        $html = preg_replace_callback('/<img\b[^>]*>/i', array($this, 'pdf_replace_img_tag'), $html);
        $html = preg_replace_callback('#<svg\b.*?</svg>#is', array($this, 'pdf_replace_svg_tag'), $html);

        return $html;
    }

    /** Write a line to WooCommerce > Status > Logs (source: esfw-invoice). */
    private function esfw_log($msg, $level = 'info')
    {
        if (function_exists('wc_get_logger')) {
            wc_get_logger()->log($level, $msg, array('source' => 'esfw-invoice'));
        }
    }

    /** One <img> tag: read the file, shrink it, embed it. */
    private function pdf_replace_img_tag($matches)
    {
        $tag = $matches[0];

        if (! preg_match('/\bsrc=["\']([^"\']+)["\']/i', $tag, $src)) {
            return '';
        }

        if (0 === strpos($src[1], 'data:')) {
            return $tag;
        }

        $is_product = (false !== strpos($tag, 'esfw-invoice-product-image'));

        $max_w = $is_product ? 34 : 120;
        $max_h = $is_product ? 34 : 44;

        $bytes = $this->pdf_get_image_bytes($src[1]);

        if ('' === $bytes) {
            $this->esfw_log('PDF image NOT FOUND (file missing / URL not reachable): ' . $src[1], 'error');
            return '';
        }

        // SVG logo: GD can not read it, Dompdf can.
        if (false !== stripos(substr($bytes, 0, 3000), '<svg')) {
            $svg_img = $this->pdf_svg_bytes_to_img($bytes, $max_w, $max_h);

            if ('' === $svg_img) {
                $this->esfw_log('PDF image: SVG has no width/height/viewBox: ' . $src[1], 'error');
            }

            return $svg_img;
        }

        $image = $this->pdf_prepare_image($bytes, $max_w, $max_h);

        if (! $image) {
            $info = @getimagesizefromstring($bytes);
            $this->esfw_log(
                sprintf(
                    'PDF image found (%d bytes) but could not be converted. Mime: %s | GD: %s | URL: %s',
                    strlen($bytes),
                    $info ? $info['mime'] : 'unknown',
                    function_exists('imagecreatefromstring') ? 'yes' : 'NO',
                    $src[1]
                ),
                'error'
            );
            return '';
        }

        return sprintf(
            '<img src="%s" width="%d" height="%d" alt="">',
            $image['uri'],
            $image['width'],
            $image['height']
        );
    }

    /** SVG file bytes -> <img> that fits inside $max_w x $max_h. */
    private function pdf_svg_bytes_to_img($svg, $max_w, $max_h)
    {
        if (false === stripos($svg, 'xmlns=')) {
            $svg = preg_replace('/<svg\b/i', '<svg xmlns="http://www.w3.org/2000/svg"', $svg, 1);
        }

        $w = 0;
        $h = 0;

        if (preg_match('/viewBox=["\']\s*[-\d.]+[\s,]+[-\d.]+[\s,]+([\d.]+)[\s,]+([\d.]+)/i', $svg, $box)) {
            $w = (float) $box[1];
            $h = (float) $box[2];
        } elseif (preg_match('/\bwidth=["\']([\d.]+)/i', $svg, $sw) && preg_match('/\bheight=["\']([\d.]+)/i', $svg, $sh)) {
            $w = (float) $sw[1];
            $h = (float) $sh[1];
        }

        if ($w <= 0 || $h <= 0) {
            return '';
        }

        $scale  = min($max_w / $w, $max_h / $h);
        $show_w = max(1, (int) round($w * $scale));
        $show_h = max(1, (int) round($h * $scale));

        return sprintf(
            '<img src="data:image/svg+xml;base64,%s" width="%d" height="%d" alt="">',
            base64_encode($svg),
            $show_w,
            $show_h
        );
    }

    private function pdf_replace_svg_tag($matches)
    {
        $svg = $matches[0];

        if (false === stripos($svg, 'xmlns=')) {
            $svg = preg_replace('/<svg\b/i', '<svg xmlns="http://www.w3.org/2000/svg"', $svg, 1);
        }

        $w = 0;
        $h = 0;

        if (preg_match('/viewBox=["\']\s*[-\d.]+[\s,]+[-\d.]+[\s,]+([\d.]+)[\s,]+([\d.]+)/i', $svg, $box)) {
            $w = (float) $box[1];
            $h = (float) $box[2];
        } elseif (preg_match('/\bwidth=["\']([\d.]+)/i', $svg, $sw) && preg_match('/\bheight=["\']([\d.]+)/i', $svg, $sh)) {
            $w = (float) $sw[1];
            $h = (float) $sh[1];
        }

        if ($w <= 0 || $h <= 0) {
            return '';
        }

        $ratio   = $w / $h;
        $max_w   = ($ratio < 1.6) ? ($this->pdf_narrow ? 36 : 56) : ($this->pdf_narrow ? 52 : 96);
        $show_w  = min($w, $max_w);
        $show_h  = $show_w / $ratio;

        return sprintf(
            '<img src="data:image/svg+xml;base64,%s" width="%d" height="%d" alt="">',
            base64_encode($svg),
            round($show_w),
            max(1, round($show_h))
        );
    }

    /**
     * 
     * Local files (uploads folder / this plugin) are read from disk.
     * Anything else is downloaded once, only over http(s).
     */
    private function pdf_get_image_bytes($url)
    {
        $url = html_entity_decode((string) $url, ENT_QUOTES, 'UTF-8');

        // Compare without http / https so a mixed-scheme site still matches.
        $clean = preg_replace('#^https?:#i', '', strtok($url, '?'));

        $uploads = wp_get_upload_dir();

        $roots = array(
            array(preg_replace('#^https?:#i', '', (string) $uploads['baseurl']), (string) $uploads['basedir']),
            array(preg_replace('#^https?:#i', '', (string) ESFW_URL), (string) ESFW_PATH),
        );

        foreach ($roots as $root) {
            if ('' === $root[0] || 0 !== strpos($clean, $root[0])) {
                continue;
            }

            $base = realpath($root[1]);
            $file = realpath($root[1] . rawurldecode(substr($clean, strlen($root[0]))));

            // Stay inside the folder (no ../ tricks).
            if ($base && $file && 0 === strpos(wp_normalize_path($file), wp_normalize_path($base)) && is_readable($file)) {
                return (string) file_get_contents($file);
            }
        }

        // 2) Same file under /wp-content/uploads/ even when host / scheme differs
        //    (localhost, www, CDN, staging domain).
        $url_path = wp_parse_url($url, PHP_URL_PATH);
        $marker   = '/wp-content/uploads/';
        $pos      = is_string($url_path) ? strpos($url_path, $marker) : false;

        if (false !== $pos) {
            $relative = rawurldecode(substr($url_path, $pos + strlen($marker)));
            $base     = realpath($uploads['basedir']);
            $file     = realpath($uploads['basedir'] . '/' . $relative);

            if ($base && $file && 0 === strpos(wp_normalize_path($file), wp_normalize_path($base)) && is_readable($file)) {
                return (string) file_get_contents($file);
            }
        }

        // 3) Ask the Media Library (also try the full-size file when the URL
        //    is a resized copy like logo-300x100.png).
        $candidates = array($url, preg_replace('/-\d+x\d+(\.[a-z0-9]+)$/i', '$1', strtok($url, '?')));

        foreach (array_unique($candidates) as $candidate) {
            $attachment_id = attachment_url_to_postid($candidate);

            if ($attachment_id) {
                $path = get_attached_file($attachment_id);

                if ($path && is_readable($path)) {
                    return (string) file_get_contents($path);
                }
            }
        }

        // 4) Download it. Staging servers often fail the "safe" request
        //    (private IP / self-signed SSL), so try a normal request too.
        if (preg_match('#^(https?:)?//#i', $url)) {
            // Remember failed downloads so the same missing image is not retried
            // (each retry could cost several seconds and made the PDF very slow).
            static $failed_urls = array();

            if (isset($failed_urls[$url])) {
                return '';
            }

            $full_url = set_url_scheme($url, 'https' === wp_parse_url(home_url(), PHP_URL_SCHEME) ? 'https' : 'http');

            $response = wp_safe_remote_get($full_url, array('timeout' => 3));

            if (is_wp_error($response) || 200 !== (int) wp_remote_retrieve_response_code($response)) {
                $response = wp_remote_get($full_url, array('timeout' => 3, 'sslverify' => false));
            }

            if (! is_wp_error($response) && 200 === (int) wp_remote_retrieve_response_code($response)) {
                return (string) wp_remote_retrieve_body($response);
            }

            $failed_urls[$url] = true;
        }

        return '';
    }

    /**
     * Shrink the image and re-save it as PNG / JPEG.
     * Dompdf can not read every format (WebP, big GIF...), and a 3000 px
     * logo would make the PDF very heavy. Returns array( uri, width, height ).
     */
    private function pdf_prepare_image($bytes, $max_w, $max_h)
    {
        $info = @getimagesizefromstring($bytes);
        if (! $info || empty($info[0]) || empty($info[1])) {
            return null;
        }

        $src_w = (int) $info[0];
        $src_h = (int) $info[1];
        $mime  = (string) $info['mime'];

        // Size shown in the PDF (px), keeping the ratio.
        $scale  = min(1, $max_w / $src_w, $max_h / $src_h);
        $show_w = max(1, (int) round($src_w * $scale));
        $show_h = max(1, (int) round($src_h * $scale));


        $px_w = min($src_w, $show_w * 3);
        $px_h = min($src_h, $show_h * 3);

        if (! function_exists('imagecreatefromstring')) {

            if (! in_array($mime, array('image/png', 'image/jpeg'), true)) {
                return null;
            }

            return array(
                'uri'    => 'data:' . $mime . ';base64,' . base64_encode($bytes),
                'width'  => $show_w,
                'height' => $show_h,
            );
        }

        $image = @imagecreatefromstring($bytes);

        if (! $image) {
            return null;
        }


        if ($px_w < $src_w || $px_h < $src_h) {
            $resized = imagecreatetruecolor($px_w, $px_h);

            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagefill($resized, 0, 0, imagecolorallocatealpha($resized, 255, 255, 255, 127));
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $px_w, $px_h, $src_w, $src_h);

            if (PHP_VERSION_ID < 80000) {
                imagedestroy($image);
            }
            $image = $resized;
        }

        imagealphablending($image, false);
        imagesavealpha($image, true);

        ob_start();

        if ('image/jpeg' === $mime) {
            imagejpeg($image, null, 85);
            $out_mime = 'image/jpeg';
        } else {
            imagepng($image);
            $out_mime = 'image/png';
        }

        $data = ob_get_clean();

        if (PHP_VERSION_ID < 80000) {
            imagedestroy($image);
        }

        if (! $data) {
            return null;
        }

        return array(
            'uri'    => 'data:' . $out_mime . ';base64,' . base64_encode($data),
            'width'  => $show_w,
            'height' => $show_h,
        );
    }

    private function customer_document_available($type, $order)
    {
        if (! $order instanceof WC_Order) {
            return false;
        }

        if (! $this->document_enabled($type)) {
            return false;
        }

        if ($this->get_document_record($type, $order->get_id())) {
            return true;
        }

        $statuses = apply_filters(
            'esfw_' . $type . '_customer_statuses',
            array('processing', 'completed')
        );


        return $order->has_status($statuses);
    }

    private function customer_owns_order($order, $order_key = '')
    {
        if (! $order instanceof WC_Order) {
            return false;
        }

        if (is_user_logged_in()) {
            if (
                $order->get_user_id()
                && (int) $order->get_user_id() === get_current_user_id()
            ) {
                return true;
            }
        }

        return ! $order->get_user_id()
            && '' !== (string) $order_key
            && hash_equals($order->get_order_key(), (string) $order_key);
    }

    /** Secure link the customer clicks (order key protects guests). */
    private function get_customer_document_url($type, $order)
    {
        $action = 'esfw_customer_' . $type;

        return wp_nonce_url(
            add_query_arg(
                array(
                    'action'   => $action,
                    'order_id' => $order->get_id(),
                    'key'      => $order->get_order_key(),
                ),
                admin_url('admin-post.php')
            ),
            $action . '_' . $order->get_id()
        );
    }

    /** Link used inside emails (the secret order key protects it). */
    private function get_email_document_url($type, $order)
    {
        return add_query_arg(
            array(
                'action'     => 'esfw_customer_' . $type,
                'order_id'   => $order->get_id(),
                'key'        => $order->get_order_key(),
                'esfw_email' => 1,
            ),
            admin_url('admin-post.php')
        );
    }

    /** Print links for Invoice / Delivery Note inside WooCommerce emails. */
    public function add_document_links_to_email($order, $sent_to_admin = false, $plain_text = false, $email = null)
    {
        if (! $order instanceof WC_Order) {
            return;
        }

        if ('yes' !== get_option('esfw_email_show_links', 'yes')) {
            return;
        }



        $links = array();

        foreach (self::DOC_TYPES as $type) {
            if (! $this->customer_document_available($type, $order)) {
                continue;
            }

            $links[] = array(
                'label' => sprintf(
                    /* translators: %s: document name (Invoice / Delivery Note) */
                    __('Print %s', 'elevatestore-for-woocommerce'),
                    $this->get_doc($type)['label']
                ),
                'url'   => $this->get_email_document_url($type, $order),
            );
        }

        if (! $links) {
            return;
        }

        if ($plain_text) {
            echo "\n";

            foreach ($links as $link) {
                echo esc_html($link['label']) . ': ' . esc_url_raw($link['url']) . "\n";
            }

            echo "\n";

            return;
        }

        echo '<p style="margin:0 0 16px;">';

        foreach ($links as $link) {
            echo '<a href="' . esc_url($link['url']) . '" target="_blank" rel="noopener">'
                . esc_html($link['label']) . '</a><br>';
        }

        echo '</p>';
    }



    public function render_customer_document_buttons($order)
    {
        if (! $order instanceof WC_Order) {
            return;
        }

        $key = filter_input(INPUT_GET, 'key', FILTER_UNSAFE_RAW);
        $key = is_string($key) ? wc_clean($key) : '';

        if (! $this->customer_owns_order($order, $key)) {
            return;
        }

        foreach (self::DOC_TYPES as $type) {
            if (! $this->customer_document_available($type, $order)) {
                continue;
            }

            if (! empty($this->action_added[$type][$order->get_id()])) {
                continue;
            }

            $css = 'esfw-customer-' . str_replace('_', '-', $type);

            echo '<p class="' . esc_attr($css) . '">';
            echo '<a class="button ' . esc_attr($css) . '-button" target="_blank" rel="noopener" href="'
                . esc_url($this->get_customer_document_url($type, $order)) . '">'
                . esc_html($this->get_doc($type)['label']) . '</a></p>';
        }
    }



    public function add_customer_orders_list_actions($actions, $order)
    {
        foreach (self::DOC_TYPES as $type) {
            if (
                $this->customer_document_available($type, $order)
                && $this->customer_owns_order($order)
            ) {
                $actions['esfw_' . $type] = array(
                    'url'  => $this->get_customer_document_url($type, $order),
                    'name' => $this->get_doc($type)['label'],
                );

                $this->action_added[$type][$order->get_id()] = true;
            }
        }

        return $actions;
    }

    /**
     * Customer clicked the button: check the order is theirs, save the
     * document once (or reuse it) and show it.
     */
    public function handle_customer_document($type)
    {
        $order_id = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);
        $order_id = $order_id ? absint($order_id) : 0;

        $key = filter_input(INPUT_GET, 'key', FILTER_UNSAFE_RAW);
        $key = is_string($key) ? wc_clean($key) : '';

        $email_flag = filter_input(INPUT_GET, 'esfw_email', FILTER_UNSAFE_RAW);
        $is_email_link = is_string($email_flag)
            && '1' === sanitize_text_field($email_flag);

        if (! $order_id) {
            wp_die(
                esc_html__('Invalid order.', 'elevatestore-for-woocommerce')
            );
        }

        $order = wc_get_order($order_id);

        if (! $order instanceof WC_Order) {
            wp_die(
                esc_html__('Order not found.', 'elevatestore-for-woocommerce')
            );
        }

        if ($is_email_link) {
            $via_email_key = '' !== $key
                && hash_equals($order->get_order_key(), $key);

            if (! $via_email_key) {
                wp_die(
                    esc_html__('You are not allowed to view this document.', 'elevatestore-for-woocommerce'),
                    '',
                    array('response' => 403)
                );
            }
        } else {
            check_admin_referer(
                'esfw_customer_' . $type . '_' . $order_id
            );

            if (! $this->customer_owns_order($order, $key)) {
                wp_die(
                    esc_html__('You are not allowed to view this document.', 'elevatestore-for-woocommerce'),
                    '',
                    array('response' => 403)
                );
            }
        }

        if (! $this->customer_document_available($type, $order)) {
            wp_die(
                esc_html__('This document is not available for this order yet.', 'elevatestore-for-woocommerce')
            );
        }

        $record = $this->get_or_create_document_record($type, $order_id);

        if (! $record) {
            wp_die(
                esc_html__('The document could not be created.', 'elevatestore-for-woocommerce')
            );
        }

        $this->render_document_page($type, $order, $record);
    }

    //Ajax live Privew
    public function ajax_live_preview()
    {
        if (! current_user_can('manage_woocommerce')) {
            wp_send_json_error(
                array('message' => 'Permission denied.'),
                403
            );
        }

        check_ajax_referer('esfw_invoice_delivery_preview', 'nonce');

        $active_tab_input = filter_input(
            INPUT_POST,
            'active_tab',
            FILTER_UNSAFE_RAW
        );

        $active_tab = is_string($active_tab_input)
            ? sanitize_key($active_tab_input)
            : 'invoice';

        $allowed_tabs = array(
            'invoice',
            'delivery_note',
            'delivery-note-display-setting',
        );

        if (! in_array($active_tab, $allowed_tabs, true)) {
            wp_send_json_error(
                array('message' => 'Invalid preview tab.'),
                400
            );
        }

        $preview_document = $active_tab;

        if ('delivery-note-display-setting' === $active_tab) {
            $preview_document = get_option(
                'esfw_invoice_delivery_last_document',
                'invoice'
            );

            if (! in_array($preview_document, array('invoice', 'delivery_note'), true)) {
                $preview_document = 'invoice';
            }
        }

        $form_data_json = filter_input(
            INPUT_POST,
            'form_data',
            FILTER_UNSAFE_RAW
        );

        $form_data = is_string($form_data_json)
            ? json_decode($form_data_json, true)
            : array();

        if (! is_array($form_data)) {
            $form_data = array();
        }

        $checkbox_names_json = filter_input(
            INPUT_POST,
            'checkbox_names',
            FILTER_UNSAFE_RAW
        );

        $checkbox_names = is_string($checkbox_names_json)
            ? json_decode($checkbox_names_json, true)
            : array();

        if (! is_array($checkbox_names)) {
            $checkbox_names = array();
        }

        $preview_values = array();

        foreach ($form_data as $name => $value) {
            if (
                ! is_string($name) ||
                ! is_scalar($value)
            ) {
                continue;
            }

            $name = sanitize_key($name);

            if (strpos($name, 'esfw_') !== 0) {
                continue;
            }

            $preview_values[$name] = sanitize_text_field((string) $value);
        }

        foreach ($checkbox_names as $name) {
            if (! is_string($name)) {
                continue;
            }

            $name = sanitize_key($name);

            if (
                strpos($name, 'esfw_') === 0 &&
                ! array_key_exists($name, $preview_values)
            ) {
                $preview_values[$name] = 'no';
            }
        }

        $filters = array();

        foreach ($preview_values as $option_name => $option_value) {
            $filter_name = 'pre_option_' . $option_name;

            $callback = static function ($pre_option) use ($option_value) {
                return $option_value;
            };

            add_filter($filter_name, $callback, 10, 1);

            $filters[] = array($filter_name, $callback);
        }

        ob_start();

        if ('delivery_note' === $preview_document) {
            require ESFW_PATH . 'modules/invoice-delivery-note/class-delivery-note-live-preview.php';
        } else {
            require ESFW_PATH . 'modules/invoice-delivery-note/class-invoice-live-preview.php';
        }

        $html = ob_get_clean();

        foreach ($filters as $filter) {
            remove_filter($filter[0], $filter[1], 10);
        }

        wp_send_json_success(
            array(
                'html'     => $html,
                'document' => $preview_document,
                'tab'      => $active_tab,
            )
        );
    }

    /**
     * Open the existing order document flow from the full preview.
     */
    public function ajax_preview_document_action()
    {
        // Capture any PHP notice/warning so it can never break the JSON response.
        ob_start();

        if (! current_user_can('manage_woocommerce')) {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            wp_send_json_error(
                array('message' => 'Permission denied.'),
                403
            );
        }

        check_ajax_referer(
            'esfw_preview_document_action',
            'nonce'
        );

        $type = isset($_POST['document_type'])
            ? sanitize_key(wp_unslash($_POST['document_type']))
            : '';

        if (! in_array($type, self::DOC_TYPES, true)) {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            wp_send_json_error(
                array('message' => 'Invalid document type.'),
                400
            );
        }

        if (! $this->document_enabled($type)) {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            wp_send_json_error(
                array('message' => 'This document is disabled.'),
                400
            );
        }

        $orders = wc_get_orders(
            array(
                'limit'   => 1,
                'orderby' => 'date',
                'order'   => 'DESC',
                'return'  => 'objects',
            )
        );

        if (empty($orders) || ! $orders[0] instanceof WC_Order) {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            wp_send_json_error(
                array('message' => 'No order found for the document preview.'),
                404
            );
        }

        $order = $orders[0];

        $record = $this->get_or_create_document_record(
            $type,
            $order->get_id()
        );

        if (! $record) {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            wp_send_json_error(
                array('message' => 'Could not prepare the document.'),
                500
            );
        }

        $order_id = $order->get_id();
        $view_action = $this->action('view', $type);

        $view_url = add_query_arg(
            array(
                'action'   => $view_action,
                'order_id' => $order_id,
                '_wpnonce' => wp_create_nonce(
                    $view_action . '_' . $order_id
                ),
            ),
            admin_url('admin-post.php')
        );

        $pdf_url = add_query_arg(
            array(
                'esfw_download_pdf' => '1',
                'esfw_pdf_nonce'    => wp_create_nonce('esfw_download_pdf'),
            ),
            $view_url
        );

        $print_url = add_query_arg(
            'esfw_auto_print',
            '1',
            $view_url
        );
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        wp_send_json_success(
            array(
                'view_url'  => $view_url,
                'pdf_url'   => $pdf_url,
                'print_url' => $print_url,
            )
        );
    }
    /**
     * Writable folder for the email PDFs, or false.
     *
     * The PDF is kept inside wp-content/uploads (not the server temp folder) for
     * a day, so it is still on disk when the mail is sent, even if the mail is
     * sent later by a queue / SMTP plugin, and so mail-log plugins can show it.
     */
    private function get_email_pdf_dir()
    {
        $uploads = wp_get_upload_dir();

        if (empty($uploads['error']) && ! empty($uploads['basedir'])) {
            $dir = trailingslashit($uploads['basedir']) . 'esfw-email-pdfs/';

            if (! is_dir($dir)) {
                wp_mkdir_p($dir);
            }

            if (is_dir($dir) && wp_is_writable($dir)) {
                $this->protect_email_pdf_dir($dir);

                return $dir;
            }
        }

        $tmp = get_temp_dir();

        if (wp_is_writable($tmp)) {
            return trailingslashit($tmp);
        }

        return false;
    }

    /** Block directory listing / direct access to the email PDF folder. */
    private function protect_email_pdf_dir($dir)
    {
        $files = array(
            'index.php'  => "<?php\n// Silence is golden.\n",
            '.htaccess'  => "Options -Indexes\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n",
        );

        foreach ($files as $name => $content) {
            if (! file_exists($dir . $name)) {

                file_put_contents($dir . $name, $content);
            }
        }
    }

    /** Delete email PDFs older than $max_age seconds (default: 1 day). */
    private function cleanup_old_email_pdfs($dir, $max_age = 86400)
    {
        $old = glob($dir . '*.pdf');

        if (! is_array($old)) {
            return;
        }

        $limit = time() - (int) $max_age;

        foreach ($old as $file) {
            if (is_file($file) && filemtime($file) < $limit) {
                wp_delete_file($file);
            }
        }
    }

    /** Is this WooCommerce email sent to the customer (not the shop admin)? */
    private function is_customer_email($email_id, $email = null)
    {
        if (is_object($email) && is_callable(array($email, 'is_customer_email'))) {
            return (bool) $email->is_customer_email();
        }

        return 0 === strpos((string) $email_id, 'customer_');
    }


    public function attach_invoice_to_order_email($attachments, $email_id, $order, $email = null)
    {
        if (! is_array($attachments)) {
            $attachments = array();
        }

        if (! $order instanceof WC_Order) {
            return $attachments;
        }

        $logger = function_exists('wc_get_logger') ? wc_get_logger() : null;
        $ctx    = array('source' => 'esfw-invoice');

        $skip = function ($reason) use ($logger, $ctx, $order, $email_id) {
            if ($logger) {
                $logger->debug(
                    sprintf(
                        'No PDF for order #%d (email: %s): %s',
                        $order->get_id(),
                        $email_id,
                        $reason
                    ),
                    $ctx
                );
            }
        };

        // Restrict attachments to customer emails only when enabled.

        // Attach PDFs only to customer emails when enabled.
        if (
            'yes' === get_option('esfw_email_customer_only', 'no')
            && ! $this->is_customer_email($email_id, $email)
        ) {
            $skip('Customer emails only is enabled and this is not a customer email.');

            return $attachments;
        }


        // Attach PDFs only for selected order statuses.
        $allowed_statuses = get_option(
            'esfw_email_attachment_statuses',
            array()
        );

        if (
            is_array($allowed_statuses)
            && ! empty($allowed_statuses)
            && ! in_array(
                $order->get_status(),
                $allowed_statuses,
                true
            )
        ) {
            $skip(
                sprintf(
                    'Order status "%s" is not selected for PDF attachments.',
                    $order->get_status()
                )
            );

            return $attachments;
        }

        $types = array(
            'invoice'       => 'esfw_invoice_email_attachment_enabled',
            'delivery_note' => 'esfw_delivery_note_email_attachment_enabled',
        );

        foreach ($types as $type => $option_name) {
            if ('yes' !== get_option($option_name, 'no')) {
                $skip(sprintf('%s email attachment is disabled in settings (%s).', $type, $option_name));
                continue;
            }

            if (! $this->document_enabled($type)) {
                $skip($type . ' is switched off in its own settings.');
                continue;
            }

            $record = $this->get_or_create_document_record(
                $type,
                $order->get_id(),
                false
            );

            if (! $record) {
                if ($logger) {
                    $logger->warning(
                        sprintf(
                            '%s: no document record for order #%d (email: %s)',
                            $type,
                            $order->get_id(),
                            $email_id
                        ),
                        $ctx
                    );
                }

                continue;
            }

            $pdf_path = $this->generate_email_document_pdf(
                $type,
                $order,
                $record
            );

            if ($pdf_path && is_file($pdf_path) && is_readable($pdf_path)) {
                $attachments[] = $pdf_path;

                if ($logger) {
                    $logger->info(
                        sprintf(
                            '%s PDF attached to "%s" for order #%d.',
                            $type,
                            $email_id,
                            $order->get_id()
                        ),
                        $ctx
                    );
                }
            } else {
                if ($pdf_path && is_file($pdf_path)) {
                    wp_delete_file($pdf_path);
                }

                if ($logger) {
                    $logger->error(
                        sprintf(
                            '%s PDF could not be generated for order #%d (email: %s).',
                            $type,
                            $order->get_id(),
                            $email_id
                        ),
                        $ctx
                    );
                }
            }
        }

        return array_values(array_unique($attachments));
    }


    private function generate_email_document_pdf($type, $order, $record)
    {
        if (! class_exists('\Dompdf\Dompdf')) {
            if (function_exists('wc_get_logger')) {
                wc_get_logger()->error(
                    'Dompdf is not loaded; cannot generate the email PDF. Check modules/invoice-delivery-note/lib/autoload.php.',
                    array('source' => 'esfw-invoice')
                );
            }
            return false;
        }

        $doc = $this->get_doc($type);

        $paper = get_option('esfw_invoice_paper_size', 'a4');

        if (! in_array($paper, array('a4', 'a5', 'letter'), true)) {
            $paper = 'a4';
        }

        $orientation = get_option('esfw_invoice_orientation', 'portrait');

        if (! in_array($orientation, array('portrait', 'landscape'), true)) {
            $orientation = 'portrait';
        }

        $title = $doc['label'] . ' ' . $record->document_number;

        // Template variables (same names for invoice and delivery note).
        $esfw_invoice_order  = $order;
        $esfw_invoice_record = $record;

        ob_start();
        try {
            require ESFW_PATH . 'modules/invoice-delivery-note/' . $doc['template'];
            $page_html = ob_get_clean();
        } catch (\Throwable $exception) {
            ob_end_clean();
            if (function_exists('wc_get_logger')) {
                wc_get_logger()->error(
                    sprintf('Email PDF template failed for order #%d (%s): %s', $order->get_id(), $type, $exception->getMessage()),
                    array('source' => 'esfw-invoice')
                );
            }
            return false;
        }

        if ('' === trim($page_html)) {
            if (function_exists('wc_get_logger')) {
                wc_get_logger()->error(
                    sprintf('Email PDF template returned empty HTML for order #%d (%s).', $order->get_id(), $type),
                    array('source' => 'esfw-invoice')
                );
            }
            return false;
        }

        $this->pdf_narrow = (
            'a5' === $paper && 'portrait' === $orientation
        );

        $html  = '<!DOCTYPE html><html><head><meta charset="UTF-8">';
        $html .= '<title>' . esc_html($title) . '</title>';
        $html .= '<style>' . $this->get_pdf_css($paper, $orientation) . '</style>';
        $html .= '</head><body class="' .
            ($this->pdf_narrow ? 'esfw-pdf-narrow' : '') . '">';

        $html .= '<div class="esfw-pdf-page esfw-pdf-page-last">';
        $html .= $this->prepare_html_for_pdf($page_html);
        $html .= '</div></body></html>';

        if (function_exists('wp_raise_memory_limit')) {
            wp_raise_memory_limit('admin');
        }

        try {
            $dompdf = new \Dompdf\Dompdf($this->build_dompdf_options());

            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->setPaper($paper, $orientation);
            $dompdf->render();

            $pdf_bytes = $dompdf->output();

            // Must be a real PDF.
            if ('' === $pdf_bytes || 0 !== strpos($pdf_bytes, '%PDF')) {
                return false;
            }

            $dir = $this->get_email_pdf_dir();

            if (! $dir) {
                if (function_exists('wc_get_logger')) {
                    wc_get_logger()->error(
                        'No writable folder for the email PDF (temp folder and uploads are not writable).',
                        array('source' => 'esfw-invoice')
                    );
                }

                return false;
            }

            $this->cleanup_old_email_pdfs($dir);

            $filename = $dir . 'esfw-invoice-' . sanitize_file_name($type) . '-' . absint($order->get_id()) . '-' . wp_generate_password(6, false) . '.pdf';


            if (false === file_put_contents($filename, $pdf_bytes) || ! is_readable($filename) || filesize($filename) < 100) {
                if (is_file($filename)) {
                    wp_delete_file($filename);
                }

                return false;
            }

            return $filename;
        } catch (\Throwable $exception) {
            if (function_exists('wc_get_logger')) {
                wc_get_logger()->error(
                    sprintf(
                        'PDF generation failed for order #%d (%s): %s',
                        $order->get_id(),
                        $type,
                        $exception->getMessage()
                    ),
                    array('source' => 'esfw-invoice')
                );
            }

            return false;
        }
    }
}
