<?php

if (!defined('ABSPATH')) {
    exit;
}

class ESFW_Order_Duplicator
{

    /**
     * Constructor to initialize hooks and actions.
     * @since 1.0.1
     */

    public function __construct()
    {
        // Settings are saved from the shared ESFW settings page regardless of whether the module is currently enabled.
        add_action('admin_init', [$this, 'save_settings']);

        // Register the "Draft" order status and expose it via wc_get_order_statuses().
        add_filter('woocommerce_register_shop_order_post_statuses', [$this, 'register_draft_order_status']);

        // Expose the "Draft" order status label via wc_get_order_statuses() so it appears in order status dropdowns/reports.
        add_filter('wc_order_statuses', [$this, 'add_draft_order_status']);

        if (get_option('esfw_order_duplicator') !== 'yes') {
            return;
        }

        // Single order edit screen: "Order actions" dropdown
        add_filter('woocommerce_order_actions', [$this, 'add_order_action']);

        // Handle the "Duplicate order" Order Actions dropdown action.
        add_action('woocommerce_order_action_esfw_duplicate_order', [$this, 'handle_order_action']);

        // Orders list: row action link
        add_filter('woocommerce_admin_order_actions', [$this, 'add_row_action'], 10, 2);

        // Handle the row action request to duplicate a single order.
        add_action('admin_post_esfw_duplicate_order', [$this, 'handle_row_action']);

        // Ensure the Actions column is visible on the orders list screen so the Duplicate icon is always visible.
        add_filter('default_hidden_columns', [$this, 'ensure_actions_column_visible'], 20, 2);

        // Register the "Duplicate" bulk action on the orders list screens.
        add_filter('bulk_actions-edit-shop_order', [$this, 'add_bulk_action']);

        // Handle the "Duplicate" bulk action on the orders list screens.
        add_filter('bulk_actions-woocommerce_page_wc-orders', [$this, 'add_bulk_action']);

        // Handle the "Duplicate" bulk action on the orders list screens.
        add_filter('handle_bulk_actions-edit-shop_order', [$this, 'handle_bulk_action'], 10, 3);

        // Handle the "Duplicate" bulk action on the orders list screens.
        add_filter('handle_bulk_actions-woocommerce_page_wc-orders', [$this, 'handle_bulk_action'], 10, 3);

        // Show admin notices after single or bulk order duplication.
        add_action('admin_notices', [$this, 'admin_notice']);
    }

    /**
     * Save Order Duplicator settings posted from the shared ESFW settings page.
     * @since 1.0.1
     */

    public function save_settings()
    {
        if (!isset($_POST['esfw_save'])) {
            return;
        }

        check_admin_referer('esfw_settings');

        if (!current_user_can('manage_woocommerce')) {
            return;
        }

        update_option('esfw_order_duplicator', isset($_POST['order_duplicator']) ? 'yes' : 'no');
        update_option('esfw_od_duplicate_notes', isset($_POST['esfw_od_duplicate_notes']) ? 'yes' : 'no');
        update_option('esfw_od_duplicate_coupons', isset($_POST['esfw_od_duplicate_coupons']) ? 'yes' : 'no');
        update_option('esfw_od_duplicate_fees', isset($_POST['esfw_od_duplicate_fees']) ? 'yes' : 'no');
        update_option('esfw_od_duplicate_shipping', isset($_POST['esfw_od_duplicate_shipping']) ? 'yes' : 'no');

        $allowed_statuses = ['draft', 'pending', 'processing'];

        $status = isset($_POST['esfw_od_duplicate_status'])
            ? sanitize_text_field(wp_unslash($_POST['esfw_od_duplicate_status']))
            : 'draft';

        if (!in_array($status, $allowed_statuses, true)) {
            $status = 'draft';
        }

        update_option('esfw_od_duplicate_status', $status);
    }

    /**
     * Register the "wc-draft" order post status via WooCommerce's own
     * registration filter, so it is a valid post status for legacy
     * (CPT-based) order storage.
     * @param array $statuses
     * @return array
     * @since 1.0.1
     */

    public function register_draft_order_status($statuses)
    {
        $statuses['wc-draft'] = [
            'label'                     => _x('Draft', 'Order status', 'elevatestore-for-woocommerce'),
            'public'                    => false,
            'exclude_from_search'       => false,
            'show_in_admin_all_list'    => true,
            'show_in_admin_status_list' => true,
            /* translators: %s: Number of orders with Draft status. */
            'label_count'               => _n_noop(
                'Draft <span class="count">(%s)</span>',
                'Draft <span class="count">(%s)</span>',
                'elevatestore-for-woocommerce'
            ),
        ];

        return $statuses;
    }

    /**
     * Expose the "Draft" order status label via wc_get_order_statuses() so
     * WC_Order::set_status() recognises it as valid (instead of silently
     * falling back to "Pending payment") and it appears in order status
     * dropdowns/reports (both legacy and HPOS).
     * @param array $statuses
     * @return array
     * @since 1.0.1
     */

    public function add_draft_order_status($statuses)
    {
        $statuses['wc-draft'] = _x('Draft', 'Order status', 'elevatestore-for-woocommerce');

        return $statuses;
    }

    /**
     * Add "Duplicate order" to the Order Actions dropdown on the single order edit screen.
     * @param array $actions
     * @return array
     * @since 1.0.1
     */

    public function add_order_action($actions)
    {
        $actions['esfw_duplicate_order'] = __('Duplicate order', 'elevatestore-for-woocommerce');

        return $actions;
    }

    /**
     * Handle the "Duplicate order" Order Actions dropdown action.
     * @param WC_Order $order
     * @since 1.0.1
     */

    public function handle_order_action($order)
    {
        $new_order_id = $this->duplicate_order($order->get_id());

        if (is_wp_error($new_order_id)) {
            return;
        }

        // The order edit screen (legacy and HPOS) redirects back to itself after processing order actions, so bridge the notice across that redirect with a short-lived transient instead of an exit()-ing redirect here.
        set_transient('esfw_order_duplicated_' . get_current_user_id(), $new_order_id, MINUTE_IN_SECONDS);
    }

    /**
     * Add a "Duplicate" row action link to the orders list actions column.
     * @param array $actions
     * @param WC_Order $order
     * @return array
     * @since 1.0.1
     */

    public function add_row_action($actions, $order)
    {
        $url = wp_nonce_url(
            add_query_arg(
                [
                    'action'   => 'esfw_duplicate_order',
                    'order_id' => $order->get_id(),
                ],
                admin_url('admin-post.php')
            ),
            'esfw_duplicate_order_' . $order->get_id()
        );

        $actions['esfw_duplicate'] = [
            'url'    => $url,
            'name'   => __('Duplicate Order', 'elevatestore-for-woocommerce'),
            'action' => 'esfw-duplicate',
        ];

        return $actions;
    }

    /**
     * Remove "wc_actions" from the orders screen's default hidden columns
     * so the Actions column (and our Duplicate icon within it) is visible
     * without the user having to opt in via Screen Options. Only affects
     * the orders list screen, and only until the user saves their own
     * Screen Options preference (which then takes over).
     * @param array $hidden
     * @param WP_Screen $screen
     * @return array
     * @since 1.0.1
     */

    public function ensure_actions_column_visible($hidden, $screen)
    {
        if (!isset($screen->id) || !function_exists('wc_get_page_screen_id')) {
            return $hidden;
        }

        if ($screen->id !== wc_get_page_screen_id('shop-order')) {
            return $hidden;
        }

        return array_values(array_diff($hidden, ['wc_actions']));
    }

    /**
     * Handle the row action request to duplicate a single order.
     * @since 1.0.1
     */

    public function handle_row_action()
    {
        $order_id = isset($_GET['order_id']) ? absint($_GET['order_id']) : 0;

        check_admin_referer('esfw_duplicate_order_' . $order_id);

        if (!current_user_can('manage_woocommerce')) {
            wp_die(esc_html__('You are not allowed to do this.', 'elevatestore-for-woocommerce'));
        }

        $new_order_id = $this->duplicate_order($order_id);

        $redirect = wp_get_referer() ? wp_get_referer() : admin_url('admin.php?page=wc-orders');

        if (!is_wp_error($new_order_id)) {
            $redirect = add_query_arg('esfw_order_duplicated', $new_order_id, $redirect);
        }

        wp_safe_redirect($redirect);
        exit;
    }

    /**
     * Register the "Duplicate" bulk action on the orders list screens.
     * @param array $bulk_actions
     * @return array
     * @since 1.0.1
     */

    public function add_bulk_action($bulk_actions)
    {
        $bulk_actions['esfw_duplicate_order'] = __('Duplicate', 'elevatestore-for-woocommerce');

        return $bulk_actions;
    }

    /**
     * Handle the "Duplicate" bulk action on the orders list screens.
     * @param string $redirect_to
     * @param string $action
     * @param array $order_ids
     * @return string
     * @since 1.0.1
     */

    public function handle_bulk_action($redirect_to, $action, $order_ids)
    {
        if ($action !== 'esfw_duplicate_order') {
            return $redirect_to;
        }

        $count = 0;

        foreach ($order_ids as $order_id) {
            if (!is_wp_error($this->duplicate_order($order_id))) {
                $count++;
            }
        }

        return add_query_arg('esfw_bulk_duplicated', $count, $redirect_to);
    }

    /**
     * Show admin notices after single or bulk order duplication.
     * @since 1.0.1
     */

    public function admin_notice()
    {
        $transient_key = 'esfw_order_duplicated_' . get_current_user_id();
        $transient_order_id = get_transient($transient_key);

        if ($transient_order_id) {
            delete_transient($transient_key);
            $this->render_duplicated_notice((int) $transient_order_id);
        }

        if (isset($_GET['esfw_order_duplicated'])) {
            $this->render_duplicated_notice(absint($_GET['esfw_order_duplicated']));
        }

        if (isset($_GET['esfw_bulk_duplicated'])) {
            $count = absint($_GET['esfw_bulk_duplicated']);

            printf(
                '<div class="notice notice-success is-dismissible"><p>%s</p></div>',
                esc_html(
                    sprintf(
                        /* translators: %d: number of duplicated orders. */
                        _n('%d order duplicated successfully.', '%d orders duplicated successfully.', $count, 'elevatestore-for-woocommerce'),
                        $count
                    )
                )
            );
        }
    }

    /**
     * Render the "Order duplicated successfully" admin notice with a link to the new order.
     * @param int $new_order_id
     * @since 1.0.1
     */

    private function render_duplicated_notice($new_order_id)
    {
        $order = wc_get_order($new_order_id);
        $url = $order ? $order->get_edit_order_url() : '';

        if ($url) {
            printf(
                '<div class="notice notice-success is-dismissible"><p>%s <a href="%s">%s</a></p></div>',
                esc_html__('Order duplicated successfully.', 'elevatestore-for-woocommerce'),
                esc_url($url),
                esc_html__('View new order', 'elevatestore-for-woocommerce')
            );
        } else {
            printf(
                '<div class="notice notice-success is-dismissible"><p>%s</p></div>',
                esc_html__('Order duplicated successfully.', 'elevatestore-for-woocommerce')
            );
        }
    }

    /**
     * Duplicate a single order: customer, addresses and line items are always
     * copied; coupons, fees, shipping and notes are copied based on settings.
     * @param int $order_id The ID of the order to duplicate.
     * @return int|WP_Error The new order ID on success.
     * @since 1.0.1
     */

    private function duplicate_order($order_id)
    {
        $order = wc_get_order($order_id);

        if (!$order) {
            return new WP_Error('esfw_invalid_order', __('Order not found.', 'elevatestore-for-woocommerce'));
        }

        $new_order = wc_create_order([
            'customer_id' => $order->get_customer_id(),
        ]);

        if (is_wp_error($new_order)) {
            return $new_order;
        }

        $new_order->set_address($order->get_address('billing'), 'billing');
        $new_order->set_address($order->get_address('shipping'), 'shipping');
        $new_order->set_currency($order->get_currency());

        foreach ($order->get_items() as $item) {
            $new_item = new WC_Order_Item_Product();
            $new_item->set_props($item->get_data());
            $new_item->set_id(0);
            $new_order->add_item($new_item);
        }

        if (get_option('esfw_od_duplicate_coupons') === 'yes') {
            foreach ($order->get_items('coupon') as $item) {
                $new_item = new WC_Order_Item_Coupon();
                $new_item->set_props($item->get_data());
                $new_item->set_id(0);
                $new_order->add_item($new_item);
            }
        }

        if (get_option('esfw_od_duplicate_fees') === 'yes') {
            foreach ($order->get_items('fee') as $item) {
                $new_item = new WC_Order_Item_Fee();
                $new_item->set_props($item->get_data());
                $new_item->set_id(0);
                $new_order->add_item($new_item);
            }
        }

        if (get_option('esfw_od_duplicate_shipping') === 'yes') {
            foreach ($order->get_items('shipping') as $item) {
                $new_item = new WC_Order_Item_Shipping();
                $new_item->set_props($item->get_data());
                $new_item->set_id(0);
                $new_order->add_item($new_item);
            }
        }

        $new_order->calculate_totals();

        $allowed_statuses = ['draft', 'pending', 'processing'];
        $status = get_option('esfw_od_duplicate_status', 'draft');

        if (!in_array($status, $allowed_statuses, true)) {
            $status = 'draft';
        }

        $new_order->set_status($status);

        $new_order->update_meta_data('_esfw_duplicated_from', $order_id);

        $new_order->add_order_note(
            sprintf(
                /* translators: %s: original order number. */
                __('Duplicated from order #%s.', 'elevatestore-for-woocommerce'),
                $order->get_order_number()
            )
        );

        if (get_option('esfw_od_duplicate_notes') === 'yes') {
            $notes = wc_get_order_notes([
                'order_id' => $order_id,
                'orderby'  => 'date_created',
                'order'    => 'ASC',
            ]);

            foreach ($notes as $note) {
                $new_order->add_order_note($note->content, 0, false);
            }
        }

        $new_order->save();

        return $new_order->get_id();
    }
}
