<?php

/**
 * Bulk Product Editor - low stock alerts.
 *
 * - Sends ONE email each time a product crosses into "low" or "out of stock".
 * - Re-arms itself when the stock goes back above the threshold.
 * - Shows a dashboard widget with low / out of stock products.
 *
 * Settings used (ElevateStore > Bulk Product Editor > Settings > Stock & Alerts):
 * alerts_enabled, oos_alert, recipients, dashboard_widget, color_low, color_out.
 *
 * @package ElevateStore_For_WooCommerce
 * @since   1.0.6
 */

if (!defined('ABSPATH')) {
    exit;
}

class ESFW_BPE_Alerts
{
    /**
     * Product meta that remembers the last alert state: ok | low | out.
     */
    const META_STATE = '_esfw_bpe_alert_state';

    /**
     * Product+state pairs already mailed in this request.
     *
     * @var array
     */
    private static $sent = [];

    public function __construct()
    {
        // Fired by WooCommerce whenever stock_quantity is saved (orders, edits, bulk edit, refunds).
        add_action('woocommerce_product_set_stock', [$this, 'check_stock'], 20);
        add_action('woocommerce_variation_set_stock', [$this, 'check_stock'], 20);

        add_action('wp_dashboard_setup', [$this, 'register_widget']);
    }

    /**
     * Work out the state of a product: ok, low, out or '' (stock not managed).
     */
    public static function get_state($product)
    {
        if (!$product->managing_stock()) {
            return '';
        }

        $qty       = (float) $product->get_stock_quantity();
        $out_limit = (int) get_option('woocommerce_notify_no_stock_amount', 0);

        if (function_exists('wc_get_low_stock_amount')) {
            $low_limit = (int) wc_get_low_stock_amount($product);
        } else {
            $low_limit = (int) get_option('woocommerce_notify_low_stock_amount', 2);
        }

        if ($qty <= $out_limit) {
            return 'out';
        }

        return $qty <= $low_limit ? 'low' : 'ok';
    }

    /**
     * Stock changed: email once when the state gets worse.
     *
     * @param WC_Product $product Product or variation.
     */
    public function check_stock($product)
    {
        if (!($product instanceof WC_Product)) {
            return;
        }

        $id    = $product->get_id();
        $state = self::get_state($product);
        $prev  = (string) get_post_meta($id, self::META_STATE, true);

        if ($state === $prev) {
            return;
        }

        // Always remember the new state, so the alert re-arms when stock recovers.
        update_post_meta($id, self::META_STATE, $state);

        $settings = ESFW_Bulk_Product_Editor::get_settings('stock');

        if ('low' === $state && in_array($prev, ['', 'ok'], true) && 'yes' === $settings['alerts_enabled']) {
            $this->send($product, 'low', $settings);
        }

        if ('out' === $state && 'yes' === $settings['oos_alert']) {
            $this->send($product, 'out', $settings);
        }
    }

    /**
     * Send the alert email.
     */
    private function send($product, $type, $settings)
    {
        $key = $product->get_id() . ':' . $type;

        if (isset(self::$sent[$key])) {
            return;
        }

        self::$sent[$key] = true;

        $recipients = array_filter(array_map('sanitize_email', (array) $settings['recipients']));

        if (empty($recipients)) {
            return;
        }

        $site  = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
        $name  = wp_strip_all_tags($product->get_name());
        $sku   = $product->get_sku();
        $qty   = (float) $product->get_stock_quantity();
        $edit  = get_edit_post_link($product->is_type('variation') ? $product->get_parent_id() : $product->get_id(), 'raw');

        if ('out' === $type) {
            /* translators: 1: site name, 2: product name */
            $subject = sprintf(__('[%1$s] Out of stock: %2$s', 'elevatestore-for-woocommerce'), $site, $name);
            $intro   = __('This product is now out of stock.', 'elevatestore-for-woocommerce');
        } else {
            /* translators: 1: site name, 2: product name */
            $subject = sprintf(__('[%1$s] Low stock: %2$s', 'elevatestore-for-woocommerce'), $site, $name);
            $intro   = __('This product is running low on stock.', 'elevatestore-for-woocommerce');
        }

        $lines   = [];
        $lines[] = $intro;
        $lines[] = '';
        /* translators: %s: product name */
        $lines[] = sprintf(__('Product: %s', 'elevatestore-for-woocommerce'), $name);

        if ('' !== $sku) {
            /* translators: %s: SKU */
            $lines[] = sprintf(__('SKU: %s', 'elevatestore-for-woocommerce'), $sku);
        }

        /* translators: %s: stock quantity */
        $lines[] = sprintf(__('Stock left: %s', 'elevatestore-for-woocommerce'), wc_format_decimal($qty));

        if ($edit) {
            $lines[] = '';
            /* translators: %s: edit link */
            $lines[] = sprintf(__('Edit product: %s', 'elevatestore-for-woocommerce'), $edit);
        }

        wp_mail($recipients, $subject, implode("\n", $lines));
    }

    /**
     * Add the dashboard widget.
     */
    public function register_widget()
    {
        $settings = ESFW_Bulk_Product_Editor::get_settings('stock');

        if ('yes' !== $settings['dashboard_widget'] || !current_user_can('manage_woocommerce')) {
            return;
        }

        wp_add_dashboard_widget(
            'esfw_bpe_stock_widget',
            __('Stock alerts', 'elevatestore-for-woocommerce'),
            [$this, 'render_widget']
        );
    }

    /**
     * Rows for the widget: 'low' or 'out' products, with a total count.
     *
     * @return array [total, rows]
     */
    private function query($kind, $limit = 8)
    {
        global $wpdb;

        $no_stock  = (int) get_option('woocommerce_notify_no_stock_amount', 0);
        $low_stock = (int) get_option('woocommerce_notify_low_stock_amount', 2);
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Stock widget query on WooCommerce lookup table; result is shown live on the dashboard.
        $total = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*)
                FROM {$wpdb->prefix}wc_product_meta_lookup l
                INNER JOIN {$wpdb->posts} p ON p.ID = l.product_id
                LEFT JOIN {$wpdb->postmeta} m ON m.post_id = l.product_id AND m.meta_key = '_low_stock_amount'
                WHERE p.post_type IN ('product','product_variation') AND p.post_status IN ('publish','private')
                AND (
                    (%s = 'out' AND l.stock_status = 'outofstock')
                    OR (%s = 'low' AND l.stock_quantity IS NOT NULL AND l.stock_quantity > %d
                        AND l.stock_quantity <= IF(m.meta_value IS NULL OR m.meta_value = '', %d, CAST(m.meta_value AS SIGNED)))
                )",
                $kind,
                $kind,
                $no_stock,
                $low_stock
            )
        );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Stock widget query on WooCommerce lookup table; result is shown live on the dashboard.
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT l.product_id, l.stock_quantity, p.post_title, p.post_parent
                FROM {$wpdb->prefix}wc_product_meta_lookup l
                INNER JOIN {$wpdb->posts} p ON p.ID = l.product_id
                LEFT JOIN {$wpdb->postmeta} m ON m.post_id = l.product_id AND m.meta_key = '_low_stock_amount'
                WHERE p.post_type IN ('product','product_variation') AND p.post_status IN ('publish','private')
                AND (
                    (%s = 'out' AND l.stock_status = 'outofstock')
                    OR (%s = 'low' AND l.stock_quantity IS NOT NULL AND l.stock_quantity > %d
                        AND l.stock_quantity <= IF(m.meta_value IS NULL OR m.meta_value = '', %d, CAST(m.meta_value AS SIGNED)))
                )
                ORDER BY l.stock_quantity ASC, p.post_title ASC LIMIT %d",
                $kind,
                $kind,
                $no_stock,
                $low_stock,
                (int) $limit
            )
        );

        return [$total, is_array($rows) ? $rows : []];
    }
    /**
     * Widget body.
     */
    public function render_widget()
    {
        $settings = ESFW_Bulk_Product_Editor::get_settings('stock');
        $page     = admin_url('admin.php?page=elevatestore&esfw_card=bulk-product-editor-card');

        $blocks = [
            'out' => [__('Out of stock', 'elevatestore-for-woocommerce'), $settings['color_out']],
            'low' => [__('Low stock', 'elevatestore-for-woocommerce'), $settings['color_low']],
        ];

        foreach ($blocks as $kind => $info) {
            list($total, $rows) = $this->query($kind);

            echo '<p style="margin:12px 0 6px;font-weight:600;color:' . esc_attr($info[1]) . ';">';
            echo esc_html($info[0]) . ' (' . (int) $total . ')</p>';

            if (empty($rows)) {
                echo '<p style="margin:0;color:#646970;">' . esc_html__('Nothing here.', 'elevatestore-for-woocommerce') . '</p>';
                continue;
            }

            echo '<ul style="margin:0;">';

            foreach ($rows as $row) {
                $edit_id = $row->post_parent ? (int) $row->post_parent : (int) $row->product_id;
                $link    = get_edit_post_link($edit_id, 'raw');

                echo '<li style="display:flex;justify-content:space-between;gap:8px;">';
                echo '<a href="' . esc_url($link) . '">' . esc_html($row->post_title) . '</a>';
                echo '<span style="color:' . esc_attr($info[1]) . ';">' . esc_html(wc_format_decimal($row->stock_quantity)) . '</span>';
                echo '</li>';
            }

            echo '</ul>';

            if ($total > count($rows)) {
                /* translators: %d: number of products not shown */
                echo '<p style="margin:4px 0 0;color:#646970;">' . esc_html(sprintf(__('+ %d more', 'elevatestore-for-woocommerce'), $total - count($rows))) . '</p>';
            }
        }

        echo '<p style="margin:12px 0 0;"><a href="' . esc_url($page) . '">' . esc_html__('Open Bulk Product Editor', 'elevatestore-for-woocommerce') . '</a></p>';
    }
}
