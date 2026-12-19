<?php

/**
 * Bulk Product Editor - usage stats box on the WordPress Dashboard.
 *
 * Reads the History table only (nothing new is tracked). Shown together with
 * the Stock alerts widget, controlled by Settings > Stock & Alerts > Dashboard widget.
 *
 * @package ElevateStore_For_WooCommerce
 * @since   1.0.6
 */

if (!defined('ABSPATH')) {
    exit;
}

class ESFW_BPE_Usage
{
    /**
     * Stats look back this many days.
     */
    const DAYS = 30;

    /**
     * Estimated seconds saved for every product changed by a bulk edit
     * (compared with opening each product and editing it by hand).
     */
    const SECONDS_PER_BULK_ROW = 20;

    public function __construct()
    {
        add_action('wp_dashboard_setup', [$this, 'register_widget']);
    }

    public function register_widget()
    {
        $settings = ESFW_Bulk_Product_Editor::get_settings('stock');

        if ('yes' !== $settings['usage_widget'] || !current_user_can('manage_woocommerce')) {
            return;
        }

        wp_add_dashboard_widget(
            'esfw_bpe_usage_widget',
            __('Bulk Product Editor Usage', 'elevatestore-for-woocommerce'),
            [$this, 'render_widget']
        );
    }

    /**
     * Numbers for the last DAYS days. Active (not undone) rows only.
     *
     * @return array modified, bulk_edits, bulk_rows, orders, undone
     */
    public static function get_stats()
    {
        global $wpdb;

        $cache_key = 'esfw_bpe_usage_stats';
        $cached    = wp_cache_get($cache_key, 'esfw_bpe');

        if (is_array($cached)) {
            return $cached;
        }

        $table = esc_sql(ESFW_BPE_History::table());
        $since = gmdate('Y-m-d H:i:s', time() - self::DAYS * DAY_IN_SECONDS);

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Plugin's own table; result is cached below.
        $modified = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(DISTINCT product_id, variation_id) FROM $table WHERE undone = 0 AND reason IN ('manual','bulk') AND created_at >= %s",
                $since
            )
        );

        $bulk_edits = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(DISTINCT batch_id) FROM $table WHERE undone = 0 AND reason = 'bulk' AND created_at >= %s",
                $since
            )
        );

        $bulk_rows = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM $table WHERE undone = 0 AND reason = 'bulk' AND created_at >= %s",
                $since
            )
        );

        $orders = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM $table WHERE reason IN ('order_placed','order_cancelled','refunded') AND created_at >= %s",
                $since
            )
        );

        $undone = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(DISTINCT batch_id) FROM $table WHERE undone = 1 AND reason <> 'undo' AND created_at >= %s",
                $since
            )
        );
        // phpcs:enable

        $stats = [
            'modified'   => $modified,
            'bulk_edits' => $bulk_edits,
            'bulk_rows'  => $bulk_rows,
            'orders'     => $orders,
            'undone'     => $undone,
        ];

        // Short cache: the numbers should follow a bulk edit quickly.
        wp_cache_set($cache_key, $stats, 'esfw_bpe', 60);

        return $stats;
    }

    /**
     * "45 mins" or "1.5 hrs".
     */
    private static function format_time($seconds)
    {
        $minutes = (int) round($seconds / 60);

        if ($minutes < 60) {
            /* translators: %s: number of minutes */
            return sprintf(_n('%s min', '%s mins', $minutes, 'elevatestore-for-woocommerce'), number_format_i18n($minutes));
        }

        /* translators: %s: number of hours */
        return sprintf(__('%s hrs', 'elevatestore-for-woocommerce'), number_format_i18n($minutes / 60, 1));
    }

    public function render_widget()
    {
        $stats = self::get_stats();
        $time  = self::format_time($stats['bulk_rows'] * self::SECONDS_PER_BULK_ROW);
        $page  = admin_url('admin.php?page=elevatestore&esfw_card=bulk-product-editor-card');

        $boxes = [
            [number_format_i18n($stats['modified']), __('Products changed', 'elevatestore-for-woocommerce')],
            [number_format_i18n($stats['bulk_edits']), __('Bulk edits', 'elevatestore-for-woocommerce')],
            [$time, __('Time saved (estimated)', 'elevatestore-for-woocommerce')],
        ];
?>
        <style>
            .esfw-bpe-usage {
                text-align: center;
            }

            .esfw-bpe-usage-note {
                margin: 0 0 10px;
                color: #646970;
            }

            .esfw-bpe-usage-row {
                display: flex;
                gap: 8px;
                justify-content: space-around;
                margin-bottom: 12px;
            }

            .esfw-bpe-usage-num {
                font-size: 26px;
                line-height: 1.2;
                font-weight: 600;
                color: #1d7a3c;
            }

            .esfw-bpe-usage-label {
                color: #646970;
                font-size: 12px;
            }

            .esfw-bpe-usage-foot {
                margin: 0 0 10px;
                color: #646970;
            }
        </style>
        <div class="esfw-bpe-usage">
            <p class="esfw-bpe-usage-note">
                <?php
                echo esc_html(
                    sprintf(
                        /* translators: %d: number of days */
                        _n('Last %d day', 'Last %d days', self::DAYS, 'elevatestore-for-woocommerce'),
                        self::DAYS
                    )
                );
                ?>
            </p>

            <div class="esfw-bpe-usage-row">
                <?php foreach ($boxes as $box) : ?>
                    <div>
                        <div class="esfw-bpe-usage-num"><?php echo esc_html($box[0]); ?></div>
                        <div class="esfw-bpe-usage-label"><?php echo esc_html($box[1]); ?></div>
                    </div>
                <?php endforeach; ?>
            </div>

            <p class="esfw-bpe-usage-foot">
                <?php
                echo esc_html(
                    sprintf(
                        /* translators: 1: stock changes from orders, 2: number of bulk edits undone */
                        __('%1$s stock changes from orders recorded · %2$s bulk edits undone', 'elevatestore-for-woocommerce'),
                        number_format_i18n($stats['orders']),
                        number_format_i18n($stats['undone'])
                    )
                );
                ?>
            </p>

            <a class="button button-primary" href="<?php echo esc_url($page); ?>"><?php esc_html_e('Open Bulk Product Editor', 'elevatestore-for-woocommerce'); ?></a>
        </div>
<?php
    }
}
