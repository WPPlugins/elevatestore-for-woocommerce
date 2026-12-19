<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Product Cost Price - WooCommerce Analytics.
 *
 * Adds Cost / Profit / Margin to the built-in WooCommerce > Analytics reports.
 * Controlled by ElevateStore > Product Cost Price > Analytics tab:
 *
 *  - Profitability Table  -> Analytics > Orders   (columns)
 *  - Product-wise Report  -> Analytics > Products (columns)
 *  - Category-wise Report -> Analytics > Categories (columns)
 *  - Date-wise Report     -> Analytics > Revenue  (columns, one row per day/week/month)
 *  - Summary Cards / Graphs -> Cost and Profit cards + graphs on the Revenue,
 *                              Orders, Products and Categories reports
 *
 * Analytics works on net sales (after discounts, without tax), so every number
 * here is "excluding tax", whatever the Get Price Method setting is.
 *
 * Cost of an order item = the cost saved on the item when the order was made
 * (_esfw_cost_price). Old items without it use the original item (refund rows)
 * and then the product's current cost.
 */
class ESFW_Product_Cost_Price_Analytics
{
    // Meta keys used to store each order's cost and profit (used by the Orders table).
    const META_COST   = '_esfw_order_cost';
    const META_PROFIT = '_esfw_order_profit';

    // Orders processed per request while recalculating old orders.
    const BATCH = 50;

    // Prevents an infinite loop (saving meta can trigger the save hooks again).
    private static $syncing = false;

    // Display class object. It has get_order_figures().
    private $display;

    // Which parts are switched on (filled in the constructor).
    private $on = array();
    /**
     * Read one value from the page address (the part after the ?), cleaned.
     * Used only to look at report settings, never to change anything.
     *
     * @param string $key Name of the value.
     * @return string Empty string when it is not there.
     */
    private static function get_query_value($key)
    {
        $value = filter_input(INPUT_GET, $key, FILTER_SANITIZE_FULL_SPECIAL_CHARS);

        return is_string($value) ? sanitize_text_field($value) : '';
    }

    public function __construct($display)
    {
        $this->display = $display;
        // Clear WooCommerce's analytics cache whenever something changes that
        // the reports depend on, so nobody has to clear it by hand.
        $this->register_cache_clearing();


        // Do nothing when the module is switched off.
        if ('yes' !== get_option('esfw_enable_product_cost_price', 'no')) {
            return;
        }

        // Keep the saved order cost/profit up to date.
        add_action('woocommerce_update_order', array($this, 'sync_order'));
        add_action('woocommerce_new_order', array($this, 'sync_order'));
        add_action('woocommerce_after_order_object_save', array($this, 'sync_order'));
        add_action('woocommerce_process_shop_order_meta', array($this, 'sync_order'));
        add_action('woocommerce_checkout_order_processed', array($this, 'sync_order'));
        add_action('woocommerce_order_refunded', array($this, 'sync_order'));

        // Recalculate old orders (button on the Analytics settings tab).
        add_action('admin_post_esfw_recalculate', array($this, 'handle_recalculate'));

        // Which analytics parts are ON.
        $this->on = array(
            'orders'     => 'yes' === get_option('esfw_analytics_profitability_table', 'no'),
            'products'   => 'yes' === get_option('esfw_analytics_product_wise', 'no'),
            'categories' => 'yes' === get_option('esfw_analytics_category_wise', 'no'),
            'revenue'    => 'yes' === get_option('esfw_analytics_date_wise', 'no'),
            'cards'      => 'yes' === get_option('esfw_analytics_summary_cards', 'no'),
        );

        if (!in_array(true, $this->on, true)) {
            return;
        }

        // Orders table: send saved cost/profit with every row.
        if ($this->on['orders']) {
            add_filter('woocommerce_rest_prepare_report_orders', array($this, 'add_to_report_row'), 10, 3);
        }

        // Products / Categories / Revenue / cards / graphs: extra SQL columns.
        add_filter('woocommerce_admin_report_columns', array($this, 'add_report_columns'), 10, 3);
        add_filter('woocommerce_rest_reports_column_types', array($this, 'add_column_types'), 10, 2);
        // Footer totals: ask the stats reports for our two fields as well.
        add_filter('rest_request_before_callbacks', array($this, 'add_summary_fields'), 10, 3);

        // Load the JS.
        add_action('admin_enqueue_scripts', array($this, 'enqueue_script'));
    }
    /* ------------------------------------------------------------------
     * Automatic analytics cache clearing.
     * ----------------------------------------------------------------*/

    private function register_cache_clearing()
    {
        // Analytics settings (and the module switch) changed.
        $watched_options = array(
            'esfw_enable_product_cost_price',
            'esfw_analytics_product_wise',
            'esfw_analytics_category_wise',
            'esfw_analytics_date_wise',
            'esfw_analytics_summary_cards',
            'esfw_analytics_profitability_table',
        );

        foreach ($watched_options as $watched_option) {
            add_action('update_option_' . $watched_option, array($this, 'clear_analytics_cache'));
            add_action('add_option_' . $watched_option, array($this, 'clear_analytics_cache'));
        }

        // Product cost changed (used for old order items that have no saved cost).
        add_action('added_post_meta', array($this, 'maybe_clear_cache_for_meta'), 10, 3);
        add_action('updated_post_meta', array($this, 'maybe_clear_cache_for_meta'), 10, 3);
        add_action('deleted_post_meta', array($this, 'maybe_clear_cache_for_meta'), 10, 3);

        // Product categories added, renamed or deleted.
        add_action('created_product_cat', array($this, 'clear_analytics_cache'));
        add_action('edited_product_cat', array($this, 'clear_analytics_cache'));
        add_action('delete_product_cat', array($this, 'clear_analytics_cache'));

        // A product moved to another category.
        add_action('set_object_terms', array($this, 'maybe_clear_cache_for_terms'), 10, 4);
    }

    /**
     * Clear WooCommerce's analytics report cache (once per request).
     * New and changed orders are already handled by WooCommerce itself.
     */
    public function clear_analytics_cache()
    {
        static $done = false;

        if ($done) {
            return;
        }

        if (class_exists('\Automattic\WooCommerce\Admin\API\Reports\Cache')) {
            \Automattic\WooCommerce\Admin\API\Reports\Cache::invalidate();
            $done = true;
        }
    }

    /**
     * Clear the cache when a product's cost price changes.
     */
    public function maybe_clear_cache_for_meta($meta_id, $object_id, $meta_key)
    {
        if ('_esfw_cost_price' === $meta_key) {
            $this->clear_analytics_cache();
        }
    }

    /**
     * Clear the cache when a product is put in another category.
     */
    public function maybe_clear_cache_for_terms($object_id, $terms, $tt_ids, $taxonomy)
    {
        if ('product_cat' === $taxonomy) {
            $this->clear_analytics_cache();
        }
    }
    /* ------------------------------------------------------------------
     * 1. Order cost/profit saved on the order (used by the Orders table).
     * ----------------------------------------------------------------*/

    /**
     * Calculate and store the cost and profit of one order.
     *
     * @param int|WC_Order $order_or_id Order ID or order object.
     */
    public function sync_order($order_or_id)
    {
        // Do nothing if we are already inside a sync (avoids a loop).
        if (self::$syncing) {
            return;
        }

        // Some hooks pass an order object, others pass an ID. Handle both.
        $order_id = is_object($order_or_id) && method_exists($order_or_id, 'get_id')
            ? $order_or_id->get_id()
            : absint($order_or_id);

        $order = wc_get_order($order_id);

        // Skip refunds and other types. We only want normal orders.
        if (!($order instanceof WC_Order)) {
            return;
        }

        self::$syncing = true;

        try {
            // Same numbers as the order screen, but always excluding tax (true).
            $figures = $this->display->get_order_figures($order, true);

            // Cancelled/failed orders, or orders with no known cost, are saved as 0.
            $cost   = $figures ? $figures['cost'] : 0;
            $profit = $figures ? $figures['profit'] : 0;

            $order->update_meta_data(self::META_COST, wc_format_decimal($cost, 6));
            $order->update_meta_data(self::META_PROFIT, wc_format_decimal($profit, 6));
            $order->save_meta_data();
        } finally {
            // Always allow the next sync, even if something failed above.
            self::$syncing = false;
        }
    }


    /**
     * Add cost and profit to each row of the Analytics > Orders report.
     *
     * A refund is its own row (negative quantities), so the cost is read from the
     * items of THIS row. Original row: cost 400. Refund row: cost -200.
     */
    public function add_to_report_row($response, $report, $request)
    {
        $data     = $response->get_data();
        $order_id = isset($data['order_id']) ? absint($data['order_id']) : 0;
        $net      = isset($data['net_total']) ? (float) $data['net_total'] : 0.0;
        $cost     = 0.0;

        $order = $order_id ? wc_get_order($order_id) : false;

        if ($order) {
            foreach ($order->get_items() as $item) {
                $cost += (float) $item->get_quantity() * $this->get_item_unit_cost($item);
            }
        }

        $data['esfw_cost']   = $cost;
        $data['esfw_profit'] = $net - $cost;
        $response->set_data($data);

        return $response;
    }

    /**
     * Cost of ONE unit of an order item:
     * 1) cost saved on the item, 2) cost of the original item (refund lines),
     * 3) current cost of the variation, 4) current cost of the product, 5) 0.
     *
     * @param WC_Order_Item_Product $item Order item.
     * @return float
     */
    private function get_item_unit_cost($item)
    {
        $saved = $item->get_meta('_esfw_cost_price', true);

        if ('' !== $saved && is_numeric($saved)) {
            return (float) $saved;
        }

        $original_id = absint($item->get_meta('_refunded_item_id', true));

        if ($original_id) {
            $original = wc_get_order_item_meta($original_id, '_esfw_cost_price', true);

            if ('' !== $original && is_numeric($original)) {
                return (float) $original;
            }
        }

        foreach (array($item->get_variation_id(), $item->get_product_id()) as $post_id) {
            if (!$post_id) {
                continue;
            }

            $current = get_post_meta($post_id, '_esfw_cost_price', true);

            if ('' !== $current && is_numeric($current)) {
                return (float) $current;
            }
        }

        return 0.0;
    }

    /* ------------------------------------------------------------------
     * 2. Extra SQL columns for Products / Categories / Revenue / stats.
     * ----------------------------------------------------------------*/

    /**
     * SQL: cost of ONE unit for a row of wc_order_product_lookup.
     * 1) cost saved on the order item, 2) cost of the original item (refund rows),
     * 3) current cost of the variation, 4) current cost of the product, 5) 0.
     *
     * @param string $l Alias or name of the lookup table in the query.
     */
    private function unit_cost_sql($l)
    {
        global $wpdb;

        $items = $wpdb->prefix . 'woocommerce_order_itemmeta';
        $posts = $wpdb->postmeta;

        return "CAST( COALESCE(
            ( SELECT NULLIF(m1.meta_value, '') FROM {$items} m1
              WHERE m1.order_item_id = {$l}.order_item_id AND m1.meta_key = '_esfw_cost_price' LIMIT 1 ),
            ( SELECT NULLIF(m3.meta_value, '') FROM {$items} m2
              INNER JOIN {$items} m3 ON m3.order_item_id = CAST(m2.meta_value AS UNSIGNED)
              WHERE m2.order_item_id = {$l}.order_item_id AND m2.meta_key = '_refunded_item_id'
                AND m3.meta_key = '_esfw_cost_price' LIMIT 1 ),
            ( SELECT NULLIF(p1.meta_value, '') FROM {$posts} p1
              WHERE p1.post_id = {$l}.variation_id AND {$l}.variation_id > 0
                AND p1.meta_key = '_esfw_cost_price' LIMIT 1 ),
            ( SELECT NULLIF(p2.meta_value, '') FROM {$posts} p2
              WHERE p2.post_id = {$l}.product_id AND p2.meta_key = '_esfw_cost_price' LIMIT 1 ),
            '0'
        ) AS DECIMAL(20,6) )";
    }

    /**
     * Add esfw_cost and esfw_profit to the columns WooCommerce reads.
     * Contexts: products, categories, products_stats (lookup table) and
     * orders_stats (wc_order_stats table, used by Revenue / Orders charts).
     *
     * @param array  $columns Report columns.
     * @param string $context Data store context.
     * @param string $table   Main table of that data store.
     */
    public function add_report_columns($columns, $context, $table)
    {
        global $wpdb;

        if (!$this->wants_columns($context)) {
            return $columns;
        }

        $lookup = $wpdb->prefix . 'wc_order_product_lookup';

        if ('orders_stats' === $context) {
            // One row per order (or refund): add up the cost of its items.
            $cost = "SUM( ( SELECT SUM( esfw_l.product_qty * " . $this->unit_cost_sql('esfw_l') . " )
                FROM {$lookup} AS esfw_l WHERE esfw_l.order_id = {$table}.order_id ) )";
            $net  = "SUM( {$table}.net_total )";
        } else {
            // One row per order item.
            $cost = "SUM( {$table}.product_qty * " . $this->unit_cost_sql($table) . " )";
            $net  = "SUM( {$table}.product_net_revenue )";
        }

        $columns['esfw_cost']   = "{$cost} AS esfw_cost";
        $columns['esfw_profit'] = "{$net} - {$cost} AS esfw_profit";

        return $columns;
    }

    /**
     * Does this report need our Cost and Profit columns?
     *
     * @param string $context Data store context.
     * @return bool
     */
    private function wants_columns($context)
    {
        // Segmented (compare) requests of the STATS reports rebuild the columns themselves:
        // leave those alone. The tables (products, categories) must keep our columns even
        // when the page has a segmentby value, e.g. when a single category is opened.
        if (
            '' !== self::get_query_value('segmentby')
            && in_array($context, array('products_stats', 'orders_stats'), true)
        ) {
            return false;
        }

        $wanted = array(
            'products'       => $this->on['products'],
            'categories'     => $this->on['categories'],
            'products_stats' => $this->on['cards'] || $this->on['products'] || $this->on['categories'],
            'orders_stats'   => $this->on['cards'] || $this->on['revenue'] || $this->on['orders'],
        );

        return !empty($wanted[$context]);
    }

    /**
     * The footer under each report table asks the stats report for a fixed list of
     * fields. Add Cost and Profit to that list so the footer can show their totals.
     *
     * @param mixed            $response Response so far (not changed here).
     * @param array            $handler  Route handler.
     * @param WP_REST_Request  $request  The request.
     * @return mixed
     */
    public function add_summary_fields($response, $handler, $request)
    {
        $contexts = array(
            '/wc-analytics/reports/products/stats' => 'products_stats',
            '/wc-analytics/reports/orders/stats'   => 'orders_stats',
            '/wc-analytics/reports/revenue/stats'  => 'orders_stats',
        );

        $route = $request->get_route();

        if (!isset($contexts[$route]) || !$this->wants_columns($contexts[$route])) {
            return $response;
        }

        $fields = $request->get_param('fields');

        // Only when the request names its fields (a request for everything already has ours).
        if (!is_array($fields) || empty($fields)) {
            return $response;
        }

        $request->set_param('fields', array_values(array_unique(array_merge($fields, array('esfw_cost', 'esfw_profit')))));

        return $response;
    }

    /**
     * Tell WooCommerce these two columns are numbers.
     */
    public function add_column_types($types, $data = null)
    {
        $types['esfw_cost']   = 'floatval';
        $types['esfw_profit'] = 'floatval';

        return $types;
    }

    /* ------------------------------------------------------------------
     * 3. Script.
     * ----------------------------------------------------------------*/

    /**
     * Load the script (the same cost-price.js file) only on WooCommerce Analytics screens.
     */
    public function enqueue_script()
    {
        $page = self::get_query_value('page');

        if ('wc-admin' !== $page) {
            return;
        }

        wp_enqueue_script(
            'esfw-cost-price-analytics',
            ESFW_URL . 'assets/js/cost-price.js',
            array('jquery', 'wp-hooks', 'wp-element', 'wp-i18n', 'wc-components'),
            ESFW_VERSION . '-' . filemtime(ESFW_PATH . 'assets/js/cost-price.js'),
            true
        );

        wp_localize_script(
            'esfw-cost-price-analytics',
            'esfwAnalytics',
            array(
                'ordersColumns'     => $this->on['orders'],
                'productsColumns'   => $this->on['products'],
                'categoriesColumns' => $this->on['categories'],
                'revenueColumns'    => $this->on['revenue'],
                'cards'             => $this->on['cards'],
            )
        );
    }

    /* ------------------------------------------------------------------
     * 4. Recalculate old orders.
     * ----------------------------------------------------------------*/

    /**
     * Echo the "Recalculate old orders" button.
     * Call it inside the Analytics tab: ESFW_Product_Cost_Price_Analytics::render_recalc_button();
     */
    public static function render_recalc_button()
    {
        // Current settings page URL (where the button is shown), without the done-message.
        $return = remove_query_arg('esfw_done');

        $url = wp_nonce_url(
            admin_url('admin-post.php?action=esfw_recalculate&offset=0&total=0&return=' . rawurlencode($return)),
            'esfw_recalc'
        );

        echo '<a href="' . esc_url($url) . '" class="button button-secondary">'
            . esc_html__('Recalculate old orders', 'elevatestore-for-woocommerce')
            . '</a>';

        $done = self::get_query_value('esfw_done');

        if ('' !== $done) {
            echo ' <span>' . sprintf(
                /* translators: %d: number of orders. */
                esc_html__('Done: %d orders updated.', 'elevatestore-for-woocommerce'),
                absint($done)
            ) . '</span>';
        }
    }

    /**
     * Recalculate old orders in batches (the page reloads itself until finished).
     */
    public function handle_recalculate()
    {
        if (!current_user_can('manage_woocommerce')) {
            wp_die('Not allowed');
        }

        check_admin_referer('esfw_recalc');

        $offset = isset($_GET['offset']) ? absint($_GET['offset']) : 0;
        $total  = isset($_GET['total']) ? absint($_GET['total']) : 0;
        $return = isset($_GET['return']) ? esc_url_raw(wp_unslash($_GET['return'])) : '';

        $ids = wc_get_orders(array(
            'limit'   => self::BATCH,
            'offset'  => $offset,
            'type'    => 'shop_order',
            'status'  => array_keys(wc_get_order_statuses()),
            'orderby' => 'ID',
            'order'   => 'ASC',
            'return'  => 'ids',
        ));

        foreach ($ids as $id) {
            $this->sync_order($id);
        }

        $total += count($ids);

        // A full batch means there may be more: go to the next batch.
        if (count($ids) === self::BATCH) {
            $next = wp_nonce_url(
                admin_url('admin-post.php?action=esfw_recalculate&offset=' . ($offset + self::BATCH) . '&total=' . $total . '&return=' . rawurlencode($return)),
                'esfw_recalc'
            );

            echo '<p>' . sprintf(
                /* translators: %d: number of orders. */
                esc_html__('Processing... %d orders done.', 'elevatestore-for-woocommerce'),
                absint($total)
            ) . '</p>';
            echo '<script>location.href=' . wp_json_encode($next) . ';</script>';
            exit;
        }

        // Finished: go back to the page where the button was clicked.
        $back = $return ? $return : admin_url('admin.php?page=wc-admin');

        wp_safe_redirect(add_query_arg('esfw_done', $total, $back));
        exit;
    }
}
