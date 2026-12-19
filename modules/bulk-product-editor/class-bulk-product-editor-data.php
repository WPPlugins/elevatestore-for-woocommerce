<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Bulk Product Editor: data classes.
 *
 * This file holds three small classes, in this order:
 *   ESFW_BPE_History  writes the change log (one row per changed field)
 *   ESFW_BPE_Products reads products for the table (search, filters, pages, stock counts)
 *   ESFW_BPE_Saver    saves edited rows (checks, saves, logs)
 *
 * @since 1.0.6
 */

    /* ==========================================================================
    * 1. HISTORY: the one place that writes the change log
    * ========================================================================== */

/**
 * Bulk Product Editor: the ONE place that writes change history.
 * Manage Products, Bulk Edit and order stock changes all call record().
 *
 * @since 1.0.6
 */
class ESFW_BPE_History
{
    public static function get_reasons()
    {
        return [
            'order_placed'    => __('Order placed', 'elevatestore-for-woocommerce'),
            'order_cancelled' => __('Order cancelled', 'elevatestore-for-woocommerce'),
            'refunded'        => __('Refunded', 'elevatestore-for-woocommerce'),
            'manual'          => __('Manual edit', 'elevatestore-for-woocommerce'),
            'bulk'            => __('Bulk edit', 'elevatestore-for-woocommerce'),
            'undo'            => __('Undo', 'elevatestore-for-woocommerce'),
            'other'           => __('Other', 'elevatestore-for-woocommerce'),
        ];
    }

    public static function table()
    {
        global $wpdb;

        return $wpdb->prefix . 'esfw_bpe_history';
    }

    // One id groups every change of a single bulk save (used by Undo batch).
    public static function new_batch_id()
    {
        return 'BATCH-' . strtoupper(wp_generate_password(8, false, false));
    }

    /**
     * Save one field change. Returns the row id, or 0 when nothing changed.
     * $user_id: null = current user, 0 = System (orders, cron).
     */
    public static function record($product_id, $variation_id, $field, $old, $new, $reason = 'manual', $batch_id = '', $user_id = null)
    {
        global $wpdb;

        $old = is_scalar($old) || null === $old ? (string) $old : wp_json_encode($old);
        $new = is_scalar($new) || null === $new ? (string) $new : wp_json_encode($new);

        if ($old === $new) {
            return 0;
        }

        if (!isset(self::get_reasons()[$reason])) {
            $reason = 'other';
        }

        if (null === $user_id) {
            $user_id = get_current_user_id();
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Writes to the plugin's own history table.
        $inserted = $wpdb->insert(
            self::table(),
            [
                'batch_id'     => sanitize_text_field($batch_id),
                'product_id'   => absint($product_id),
                'variation_id' => absint($variation_id),
                'field'        => sanitize_key($field),
                'old_value'    => $old,
                'new_value'    => $new,
                'reason'       => $reason,
                'user_id'      => absint($user_id),
                'undone'       => 0,
                'created_at'   => current_time('mysql', true),
            ],
            ['%s', '%d', '%d', '%s', '%s', '%s', '%s', '%d', '%d', '%s']
        );

        return $inserted ? (int) $wpdb->insert_id : 0;
    }

    // Not-yet-undone rows of one batch, newest first (for Undo). $limit 0 = all.
    public static function get_batch_rows($batch_id, $limit = 0)
    {
        global $wpdb;

        $limit = absint($limit);

        if ($limit > 0) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads the plugin's own history table; always needs fresh data for Undo.
            return $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT * FROM %i WHERE batch_id = %s AND undone = 0 ORDER BY id DESC LIMIT %d",
                    self::table(),
                    $batch_id,
                    $limit
                )
            );
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads the plugin's own history table; always needs fresh data for Undo.
        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM %i WHERE batch_id = %s AND undone = 0 ORDER BY id DESC",
                self::table(),
                $batch_id
            )
        );
    }

    // How many rows of a batch are still not undone.
    public static function count_batch_rows($batch_id)
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads the plugin's own history table; always needs fresh data for Undo.
        return (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM %i WHERE batch_id = %s AND undone = 0",
                self::table(),
                $batch_id
            )
        );
    }

    // $state: 1 = undone, 2 = undo skipped (could not be restored).
    public static function mark_undone($ids, $state = 1)
    {
        global $wpdb;

        $ids = array_values(array_filter(array_map('absint', (array) $ids)));

        if (!$ids) {
            return;
        }

        foreach ($ids as $id) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Updates the plugin's own history table.
            $wpdb->update(
                self::table(),
                ['undone' => (int) $state],
                ['id' => $id],
                ['%d'],
                ['%d']
            );
        }
    }


    /* ------------------------------------------------------------------
        * AJAX: one page of history rows (History tab, read only)
        * ------------------------------------------------------------------ */
    public static function ajax_list()
    {
        check_ajax_referer('esfw_bpe_ajax', 'nonce');

        if (!current_user_can('manage_woocommerce') || !ESFW_Bulk_Product_Editor::is_enabled()) {
            wp_send_json_error(['message' => __('You are not allowed to do this.', 'elevatestore-for-woocommerce')], 403);
        }

        global $wpdb;

        $table    = self::table();
        $per_page = 25;

        // Without the table there is nothing to list: say so instead of failing.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Checks whether the plugin's own table exists.
        if ($table !== $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table)))) {
            wp_send_json_success([
                'html'  => '<tr class="esfw-bpe-empty"><td colspan="8">' . esc_html__('The history table does not exist yet. Deactivate and activate the plugin once, then try again.', 'elevatestore-for-woocommerce') . '</td></tr>',
                'total' => 0,
                'page' => 1,
                'pages' => 1,
                'from' => 0,
                'to' => 0,
            ]);
        }

        // ---- Read and clean the request -------------------------------
        $page   = isset($_POST['page']) ? max(1, absint($_POST['page'])) : 1;
        $search = isset($_POST['search']) ? sanitize_text_field(wp_unslash($_POST['search'])) : '';
        $from   = isset($_POST['from']) ? sanitize_text_field(wp_unslash($_POST['from'])) : '';
        $to     = isset($_POST['to']) ? sanitize_text_field(wp_unslash($_POST['to'])) : '';

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $from = '';
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $to = '';
        }

        $movement = isset($_POST['movement']) ? sanitize_key(wp_unslash($_POST['movement'])) : '';

        if (!in_array($movement, ['increased', 'decreased', 'manual'], true)) {
            $movement = '';
        }

        $registry = ESFW_Bulk_Product_Editor::get_field_registry();
        $field    = isset($_POST['field']) ? sanitize_key(wp_unslash($_POST['field'])) : '';

        if (!isset($registry[$field])) {
            $field = '';
        }

        $reasons = self::get_reasons();
        $reason  = isset($_POST['reason']) ? sanitize_key(wp_unslash($_POST['reason'])) : '';

        if (!isset($reasons[$reason])) {
            $reason = '';
        }

        $like = '%' . $wpdb->esc_like($search) . '%';

        // Dates are typed in the site time zone; the table keeps GMT.
        $date_from = '' !== $from ? get_gmt_from_date($from . ' 00:00:00') : '1000-01-01 00:00:00';
        $date_to   = '' !== $to ? get_gmt_from_date($to . ' 23:59:59') : '9999-12-31 23:59:59';
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads the plugin's own history table for the History tab.
        $total = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM %i h
                LEFT JOIN {$wpdb->posts} p ON p.ID = h.product_id
                LEFT JOIN {$wpdb->posts} v ON (h.variation_id > 0 AND v.ID = h.variation_id)
                LEFT JOIN {$wpdb->prefix}wc_product_meta_lookup l ON l.product_id = IF(h.variation_id > 0, h.variation_id, h.product_id)
                WHERE (%s = '' OR p.post_title LIKE %s OR v.post_title LIKE %s OR l.sku LIKE %s OR h.batch_id LIKE %s)
                AND h.created_at >= %s AND h.created_at <= %s
                AND (%s = '' OR h.field = %s)
                AND (%s = '' OR h.reason = %s)
                AND (%s <> 'increased' OR (h.field IN ('regular_price','sale_price','cost_price','stock_quantity','low_stock_amount','weight') AND CAST(h.new_value AS DECIMAL(20,4)) > CAST(h.old_value AS DECIMAL(20,4))))
                AND (%s <> 'decreased' OR (h.field IN ('regular_price','sale_price','cost_price','stock_quantity','low_stock_amount','weight') AND CAST(h.new_value AS DECIMAL(20,4)) < CAST(h.old_value AS DECIMAL(20,4))))
                AND (%s <> 'manual' OR h.reason = 'manual')",
                $table,
                $search,
                $like,
                $like,
                $like,
                $like,
                $date_from,
                $date_to,
                $field,
                $field,
                $reason,
                $reason,
                $movement,
                $movement,
                $movement
            )
        );

        $pages  = max(1, (int) ceil($total / $per_page));
        $page   = min($page, $pages);
        $offset = ($page - 1) * $per_page;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads the plugin's own history table for the History tab.
        $rows = (array) $wpdb->get_results(
            $wpdb->prepare(
                "SELECT h.*, p.post_title AS product_title, v.post_title AS variation_title, l.sku AS sku
                FROM %i h
                LEFT JOIN {$wpdb->posts} p ON p.ID = h.product_id
                LEFT JOIN {$wpdb->posts} v ON (h.variation_id > 0 AND v.ID = h.variation_id)
                LEFT JOIN {$wpdb->prefix}wc_product_meta_lookup l ON l.product_id = IF(h.variation_id > 0, h.variation_id, h.product_id)
                WHERE (%s = '' OR p.post_title LIKE %s OR v.post_title LIKE %s OR l.sku LIKE %s OR h.batch_id LIKE %s)
                AND h.created_at >= %s AND h.created_at <= %s
                AND (%s = '' OR h.field = %s)
                AND (%s = '' OR h.reason = %s)
                AND (%s <> 'increased' OR (h.field IN ('regular_price','sale_price','cost_price','stock_quantity','low_stock_amount','weight') AND CAST(h.new_value AS DECIMAL(20,4)) > CAST(h.old_value AS DECIMAL(20,4))))
                AND (%s <> 'decreased' OR (h.field IN ('regular_price','sale_price','cost_price','stock_quantity','low_stock_amount','weight') AND CAST(h.new_value AS DECIMAL(20,4)) < CAST(h.old_value AS DECIMAL(20,4))))
                AND (%s <> 'manual' OR h.reason = 'manual')
                ORDER BY h.id DESC LIMIT %d OFFSET %d",
                $table,
                $search,
                $like,
                $like,
                $like,
                $like,
                $date_from,
                $date_to,
                $field,
                $field,
                $reason,
                $reason,
                $movement,
                $movement,
                $movement,
                $per_page,
                $offset
            )
        );
        wp_send_json_success([
            'html'  => self::render_rows($rows, $registry, $reasons),
            'total' => $total,
            'page'  => $page,
            'pages' => $pages,
            'from'  => $total ? $offset + 1 : 0,
            'to'    => $total ? min($total, $offset + $per_page) : 0,
        ]);
    }

    private static function render_rows($rows, $registry, $reasons)
    {
        if (!$rows) {
            return '<tr class="esfw-bpe-empty"><td colspan="8">' . esc_html__('No history found. Changes you save in Manage Products appear here.', 'elevatestore-for-woocommerce') . '</td></tr>';
        }

        $users       = [];
        $formats     = ['dmy' => 'd/m/Y', 'mdy' => 'm/d/Y', 'ymd' => 'Y-m-d', 'long' => 'd M Y'];
        $chosen      = ESFW_Bulk_Product_Editor::get_settings('general')['date_format'];
        $date_format = (isset($formats[$chosen]) ? $formats[$chosen] : get_option('date_format')) . ', ' . get_option('time_format');
        $html        = '';
        $undoable    = [];
        $undo_shown  = [];

        // Batches that still have changes to undo (one query per batch, at most 25 per page).
        if (ESFW_Bulk_Product_Editor::can_edit()) {
            global $wpdb;

            $batch_ids = array_values(array_unique(array_filter(wp_list_pluck($rows, 'batch_id'))));

            foreach ($batch_ids as $batch_id) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Counts undoable changes in the plugin's own history table.
                $count = (int) $wpdb->get_var(
                    $wpdb->prepare(
                        "SELECT COUNT(*) FROM %i WHERE undone = 0 AND reason <> 'undo' AND batch_id = %s",
                        self::table(),
                        $batch_id
                    )
                );

                if ($count) {
                    $undoable[$batch_id] = $count;
                }
            }
        }
        foreach ($rows as $row) {
            // Product (and variation) name, SKU.
            $title = null !== $row->product_title && '' !== $row->product_title
                ? $row->product_title
                /* translators: %d: product id */
                : sprintf(__('#%d (deleted)', 'elevatestore-for-woocommerce'), $row->product_id);

            $sub = [];

            if ((int) $row->variation_id) {
                $sub[] = null !== $row->variation_title && '' !== $row->variation_title ? $row->variation_title : '#' . (int) $row->variation_id;
            }

            $sub[] = $row->sku ? $row->sku : '#' . ((int) $row->variation_id ? (int) $row->variation_id : (int) $row->product_id);

            // Who changed it.
            $user_id = (int) $row->user_id;

            if (!isset($users[$user_id])) {
                $user          = $user_id ? get_userdata($user_id) : false;
                $users[$user_id] = $user_id
                    ? ($user ? $user->display_name : '#' . $user_id)
                    : __('System', 'elevatestore-for-woocommerce');
            }

            $field_label  = isset($registry[$row->field]) ? $registry[$row->field]['label'] : ucwords(str_replace('_', ' ', $row->field));
            $reason_label = isset($reasons[$row->reason]) ? $reasons[$row->reason] : $reasons['other'];

            $html .= '<tr>';
            $html .= '<td><strong>' . esc_html($title) . '</strong><span class="esfw-bpe-muted esfw-bpe-sub">' . esc_html(implode(' · ', $sub)) . '</span></td>';
            $html .= '<td>' . esc_html($field_label) . '</td>';
            if ('image' === $row->field) {
                $html .= '<td>' . self::image_html($row->old_value) . '</td>';
                $html .= '<td>' . self::image_html($row->new_value) . '</td>';
            } else {
                $html .= '<td>' . esc_html(self::format_value($row->field, $row->old_value)) . '</td>';
                $html .= '<td><strong>' . esc_html(self::format_value($row->field, $row->new_value)) . '</strong></td>';
            }
            $html .= '<td><span class="esfw-bpe-reason">' . esc_html($reason_label) . '</span>';

            if (1 === (int) $row->undone) {
                $html .= ' <span class="esfw-bpe-reason">' . esc_html__('Undone', 'elevatestore-for-woocommerce') . '</span>';
            } elseif (2 === (int) $row->undone) {
                $html .= ' <span class="esfw-bpe-reason">' . esc_html__('Undo skipped', 'elevatestore-for-woocommerce') . '</span>';
            }

            $html .= '</td>';
            $html .= '<td>' . esc_html($users[$user_id]) . '</td>';
            $html .= '<td>' . esc_html(get_date_from_gmt($row->created_at, $date_format)) . '</td>';
            $batch_html = '' !== $row->batch_id
                ? '<code class="esfw-bpe-batch">' . esc_html($row->batch_id) . '</code>'
                : '<span class="esfw-bpe-muted">—</span>';

            // One Undo button per batch: on its first row of this page.
            if ('' !== $row->batch_id && isset($undoable[$row->batch_id]) && !isset($undo_shown[$row->batch_id])) {
                $undo_shown[$row->batch_id] = true;

                $undo_label = sprintf(
                    /* translators: %d: number of changes that can be undone */
                    __('Undo batch (%d)', 'elevatestore-for-woocommerce'),
                    $undoable[$row->batch_id]
                );

                $batch_html .= '<button type="button" class="button esfw-bpe-undo" data-batch="' . esc_attr($row->batch_id) . '">'
                    . esc_html($undo_label)
                    . '</button>';
            }

            $html .= '<td><div class="esfw-bpe-batch-box">' . $batch_html . '</div></td>';
            $html .= '</tr>';
        }

        return $html;
    }
    /**
     * An image id as a small thumbnail (HTML, already escaped).
     */
    private static function image_html($value)
    {
        $image_id = (int) $value;

        if (!$image_id) {
            return '—';
        }

        $url = wp_get_attachment_image_url($image_id, 'thumbnail');

        if (!$url) {
            /* translators: %d: image id */
            return esc_html(sprintf(__('#%d (deleted)', 'elevatestore-for-woocommerce'), $image_id));
        }

        return '<img class="esfw-bpe-h-thumb" src="' . esc_url($url) . '" alt="" title="' . esc_attr(get_the_title($image_id)) . '">';
    }

    /**
     * A stored value as readable text (names instead of ids, labels instead of codes).
     */
    public static function format_value($field, $value)
    {
        static $options = null;
        static $category_names = [];

        if (null === $options) {
            $options = ESFW_BPE_Products::get_select_options();
        }

        $value = (string) $value;

        // Lists with labels. An empty value can be a real choice here (Standard, No brand).
        if (
            in_array($field, ['status', 'stock_status', 'backorders', 'tax_class', 'shipping_class', 'brand'], true)
            && isset($options[$field][$value])
        ) {
            return (string) $options[$field][$value];
        }

        if ('' === $value) {
            return '—';
        }

        switch ($field) {
            case 'manage_stock':
                return 'yes' === $value ? __('Yes', 'elevatestore-for-woocommerce') : __('No', 'elevatestore-for-woocommerce');

            case 'categories':
                $names = [];

                foreach (explode(',', $value) as $term_id) {
                    $term_id = (int) $term_id;

                    if (!$term_id) {
                        continue;
                    }

                    if (!isset($category_names[$term_id])) {
                        $term                      = get_term($term_id, 'product_cat');
                        $category_names[$term_id] = ($term && !is_wp_error($term)) ? wp_specialchars_decode($term->name) : '#' . $term_id;
                    }

                    $names[] = $category_names[$term_id];
                }

                return implode(', ', $names);

            case 'image':
                $title = get_the_title((int) $value);

                return $title ? $title : '#' . (int) $value;

            case 'dimensions':
                $parts = json_decode($value, true);

                if (!is_array($parts)) {
                    return $value;
                }

                return implode(' × ', array_map(function ($part) {
                    return '' === (string) $part ? '–' : (string) $part;
                }, $parts));

            case 'description':
            case 'short_description':
                return wp_html_excerpt(wp_strip_all_tags($value), 80, '…');
        }

        return wp_html_excerpt($value, 120, '…');
    }
}

    /* ==========================================================================
    * 2. PRODUCTS: reads the real products for the Manage Products table
    * ========================================================================== */

/**
 * Bulk Product Editor: reads the real products for the Manage Products table.
 *
 * This class only READS (search, filters, sorting, pagination, stock counts)
 * and draws the table rows as HTML. Saving products comes in the next step.
 *
 * @since 1.0.6
 */
class ESFW_BPE_Products
{
    /**
     * Product post statuses shown in the table (trash is never shown).
     */
    const STATUSES = ['publish', 'draft', 'pending', 'private'];

    /**
     * Settings of the query that is running right now (read by filter_clauses).
     */
    private $clause_args = [];

    public function __construct($register = true)
    {
        if ($register) {
            add_action('wp_ajax_esfw_bpe_list', [$this, 'ajax_list']);
        }
    }

    /**
     * One saved product as a plain array plus its stock badge.
     * The Saver sends this back so the browser shows exactly what was stored.
     */
    public static function row_for_response($product)
    {
        $self         = new self(false);
        $is_variation = $product->is_type('variation');
        $parent_id    = $is_variation ? $product->get_parent_id() : $product->get_id();
        $codes        = $self->get_codes([$parent_id], $is_variation ? [$product->get_id()] : []);
        $parent_row   = null;

        if ($is_variation) {
            $parent = wc_get_product($parent_id);

            if ($parent) {
                $parent_row = $self->product_row($parent, $codes);
            }
        }

        $row   = $self->product_row($product, $codes, $parent_row);
        $limit = (int) get_option('woocommerce_notify_low_stock_amount', 2);

        if ($parent_row && '' !== $parent_row['low_stock_amount']) {
            $limit = (int) $parent_row['low_stock_amount'];
        }

        // A variable product's badge depends on its variations: the page reload sets it.
        $row['bucket']       = $product->is_type('variable') ? '' : self::bucket($row, $limit);
        $row['bucket_label'] = $row['bucket'] ? self::bucket_label($row['bucket']) : '';

        return $row;
    }

    /* ------------------------------------------------------------------
        * Option lists used by the select cells and the filters.
        * ------------------------------------------------------------------ */
    public static function get_select_options()
    {
        // Tax classes: slug => label.
        $tax = ['' => __('Standard', 'elevatestore-for-woocommerce')];

        if (function_exists('wc_get_product_tax_class_options')) {
            $tax = wc_get_product_tax_class_options();
        } elseif (class_exists('WC_Tax')) {
            $slugs = WC_Tax::get_tax_class_slugs();
            $names = WC_Tax::get_tax_classes();

            foreach ($slugs as $index => $slug) {
                $tax[$slug] = isset($names[$index]) ? $names[$index] : $slug;
            }
        }

        // Shipping classes: slug => name.
        $shipping = ['' => __('No shipping class', 'elevatestore-for-woocommerce')];

        if (function_exists('WC') && WC()->shipping()) {
            foreach (WC()->shipping()->get_shipping_classes() as $term) {
                $shipping[$term->slug] = $term->name;
            }
        }

        // Brands: term id => name.
        $brand = ['' => __('No brand', 'elevatestore-for-woocommerce')];

        if (taxonomy_exists('product_brand')) {
            $brand_terms = get_terms(['taxonomy' => 'product_brand', 'hide_empty' => false]);

            if (!is_wp_error($brand_terms)) {
                foreach ($brand_terms as $brand_term) {
                    $brand[(string) $brand_term->term_id] = $brand_term->name;
                }
            }
        }

        return [
            'status'         => [
                'publish' => __('Published', 'elevatestore-for-woocommerce'),
                'draft'   => __('Draft', 'elevatestore-for-woocommerce'),
                'pending' => __('Pending', 'elevatestore-for-woocommerce'),
                'private' => __('Private', 'elevatestore-for-woocommerce'),
            ],
            'stock_status'   => [
                'instock'     => __('In stock', 'elevatestore-for-woocommerce'),
                'outofstock'  => __('Out of stock', 'elevatestore-for-woocommerce'),
                'onbackorder' => __('On backorder', 'elevatestore-for-woocommerce'),
            ],
            'backorders'     => [
                'no'     => __('Do not allow', 'elevatestore-for-woocommerce'),
                'notify' => __('Allow, notify', 'elevatestore-for-woocommerce'),
                'yes'    => __('Allow', 'elevatestore-for-woocommerce'),
            ],
            'tax_class'      => $tax,
            'shipping_class' => $shipping,
            'brand'          => $brand,
        ];
    }

    /**
     * Columns of the table: registry order, minus cost price when the
     * Product Cost Price module is off. Same list the table header uses.
     */
    public static function get_table_columns()
    {
        $columns = [];

        foreach (ESFW_Bulk_Product_Editor::get_field_registry() as $key => $field) {
            if ($field['requires_cost_module'] && !ESFW_Bulk_Product_Editor::is_cost_module_enabled()) {
                continue;
            }

            $columns[$key] = $field;
        }

        return $columns;
    }

    /* ------------------------------------------------------------------
        * AJAX: one page of products
        * ------------------------------------------------------------------ */
    public function ajax_list()
    {
        check_ajax_referer('esfw_bpe_ajax', 'nonce');

        if (!current_user_can('manage_woocommerce') || !ESFW_Bulk_Product_Editor::is_enabled()) {
            wp_send_json_error(['message' => __('You are not allowed to do this.', 'elevatestore-for-woocommerce')], 403);
        }

        $general = ESFW_Bulk_Product_Editor::get_settings('general');

        // ---- Read and clean the request -------------------------------
        $page     = isset($_POST['page']) ? max(1, absint($_POST['page'])) : 1;
        $search   = isset($_POST['search']) ? sanitize_text_field(wp_unslash($_POST['search'])) : '';
        $category = isset($_POST['category']) ? absint($_POST['category']) : 0;

        $type = isset($_POST['type']) ? sanitize_key(wp_unslash($_POST['type'])) : '';
        if (!in_array($type, ['simple', 'variable'], true)) {
            $type = '';
        }

        $status = isset($_POST['status']) ? sanitize_key(wp_unslash($_POST['status'])) : '';
        if (!in_array($status, self::STATUSES, true)) {
            $status = '';
        }

        $stock = isset($_POST['stock']) ? sanitize_key(wp_unslash($_POST['stock'])) : 'all';
        if (!in_array($stock, ['all', 'instock', 'low', 'out'], true)) {
            $stock = 'all';
        }

        $orderby = isset($_POST['orderby']) ? sanitize_key(wp_unslash($_POST['orderby'])) : $general['orderby'];
        if (!in_array($orderby, ['name', 'date', 'price', 'sku', 'stock_quantity'], true)) {
            $orderby = $general['orderby'];
        }

        $order = isset($_POST['order']) ? sanitize_key(wp_unslash($_POST['order'])) : $general['order'];
        if (!in_array($order, ['asc', 'desc'], true)) {
            $order = $general['order'];
        }

        $per_page = (int) $general['per_page'];

        // ---- Query ----------------------------------------------------
        $args = [
            'post_type'      => 'product',
            'post_status'    => $status ? [$status] : self::STATUSES,
            'posts_per_page' => $per_page,
            'paged'          => $page,
            'fields'         => 'ids',
        ];

        $tax_query = [];

        if ($type) {
            $tax_query[] = ['taxonomy' => 'product_type', 'field' => 'slug', 'terms' => [$type]];
        }

        if ($category) {
            $tax_query[] = ['taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => [$category], 'include_children' => true];
        }

        if ($tax_query) {
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Needed to filter by product type and category; added only when a filter is selected.
            $args['tax_query'] = array_merge(['relation' => 'AND'], $tax_query);
        }

        if ('' !== $search) {
            $args['post__in'] = self::search_ids($search);
        }

        // Name and date are plain WP_Query sorting; price, SKU and stock are
        // sorted from the WooCommerce lookup table (see filter_clauses).
        if ('name' === $orderby) {
            $args['orderby'] = 'title';
            $args['order']   = strtoupper($order);
        } elseif ('date' === $orderby) {
            $args['orderby'] = 'date';
            $args['order']   = strtoupper($order);
        } else {
            $args['orderby'] = 'none';
        }

        $this->clause_args = [
            'stock'   => $stock,
            'orderby' => $orderby,
            'order'   => strtoupper($order),
        ];

        add_filter('posts_clauses', [$this, 'filter_clauses'], 10, 2);
        $query = new WP_Query($args);
        remove_filter('posts_clauses', [$this, 'filter_clauses'], 10);

        $ids   = array_map('absint', $query->posts);
        $total = (int) $query->found_posts;

        // The summary numbers do not depend on the page: the browser skips them when only the page changes.
        $with_counts = !isset($_POST['counts']) || '0' !== sanitize_text_field(wp_unslash($_POST['counts']));

        // ---- Rows -----------------------------------------------------
        $rows = $this->build_rows($ids);
        $html = $this->render_rows($rows);

        $pages = $per_page > 0 ? (int) ceil($total / $per_page) : 1;
        $from  = $total ? (($page - 1) * $per_page) + 1 : 0;
        $to    = $total ? min($total, $page * $per_page) : 0;

        wp_send_json_success([
            'html'     => $html,
            'counts'   => $with_counts ? self::get_counts() : null,
            'total'    => $total,
            'page'     => $page,
            'pages'    => max(1, $pages),
            'from'     => $from,
            'to'       => $to,
            'orderby'  => $orderby,
            'order'    => $order,
        ]);
    }
    /**
     * Product ids of a filter (search box, category, type, status, stock chips). Used by Bulk Edit.
     */
    public static function filtered_ids($filters, $limit)
    {
        $self     = new self(false);
        $search   = isset($filters['search']) ? (string) $filters['search'] : '';
        $category = isset($filters['category']) ? absint($filters['category']) : 0;
        $type     = (isset($filters['type']) && in_array($filters['type'], ['simple', 'variable'], true)) ? $filters['type'] : '';
        $status   = (isset($filters['status']) && in_array($filters['status'], self::STATUSES, true)) ? $filters['status'] : '';
        $stock    = (isset($filters['stock']) && in_array($filters['stock'], ['instock', 'low', 'out'], true)) ? $filters['stock'] : 'all';

        $args = [
            'post_type'      => 'product',
            'post_status'    => $status ? [$status] : self::STATUSES,
            'posts_per_page' => (int) $limit,
            'fields'         => 'ids',
            'orderby'        => 'ID',
            'order'          => 'ASC',
            'no_found_rows'  => true,
        ];

        $tax_query = [];

        if ($type) {
            $tax_query[] = ['taxonomy' => 'product_type', 'field' => 'slug', 'terms' => [$type]];
        }

        if ($category) {
            $tax_query[] = ['taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => [$category], 'include_children' => true];
        }

        if ($tax_query) {
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Needed to filter by product type and category; added only when a filter is selected.
            $args['tax_query'] = array_merge(['relation' => 'AND'], $tax_query);
        }

        if ('' !== $search) {
            $args['post__in'] = self::search_ids($search);
        }

        $self->clause_args = ['stock' => $stock, 'orderby' => '', 'order' => 'ASC'];

        add_filter('posts_clauses', [$self, 'filter_clauses'], 10, 2);
        $query = new WP_Query($args);
        remove_filter('posts_clauses', [$self, 'filter_clauses'], 10);

        return array_map('absint', $query->posts);
    }
    /* ------------------------------------------------------------------
        * Search: product name, SKU (also variation SKU) and Product Code.
        * Returns product ids for post__in. [0] means "nothing found".
        * ------------------------------------------------------------------ */
    private static function search_ids($term)
    {
        global $wpdb;

        $like = '%' . $wpdb->esc_like($term) . '%';
        $ids  = [];

        // Name.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Product search for the table; results change with every search.
        $found = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT ID FROM {$wpdb->posts}
                    WHERE post_type = 'product' AND post_title LIKE %s
                    LIMIT 1000",
                $like
            )
        );
        $ids = array_merge($ids, $found);

        // SKU. A variation match returns its parent product.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Searches the WooCommerce lookup table; results change with every search.
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT p.ID, p.post_parent
                    FROM {$wpdb->posts} p
                    INNER JOIN {$wpdb->prefix}wc_product_meta_lookup l ON l.product_id = p.ID
                    WHERE p.post_type IN ('product', 'product_variation') AND l.sku LIKE %s
                    LIMIT 1000",
                $like
            )
        );

        foreach ((array) $rows as $row) {
            $ids[] = $row->post_parent ? $row->post_parent : $row->ID;
        }

        // Product Code (table of the Product Code module; product_id is the parent product).
        $codes_table = $wpdb->prefix . 'esfw_product_codes';
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Checks whether the plugin's own table exists.
        if ($codes_table === $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $codes_table))) {
            $found = $wpdb->get_col(
                $wpdb->prepare(
                    "SELECT DISTINCT product_id FROM %i
                        WHERE product_code LIKE %s AND status != 'deleted'
                        LIMIT 1000",
                    $codes_table,
                    $like
                )
            );
            $ids = array_merge($ids, $found);
        }

        $ids = array_values(array_unique(array_filter(array_map('absint', $ids))));

        return $ids ? $ids : [0];
    }

    /* ------------------------------------------------------------------
        * Stock buckets in SQL (uses the WooCommerce lookup table).
        *
        * out     = stock status "outofstock"
        * low     = managed quantity <= low stock threshold (product value, else
        *           the WooCommerce default). A variable product is low when any
        *           of its variations is low.
        * instock = everything else
        * ------------------------------------------------------------------ */
    private static function bucket_sql($bucket)
    {
        global $wpdb;

        $posts  = $wpdb->posts;
        $meta   = $wpdb->postmeta;
        $lookup = $wpdb->prefix . 'wc_product_meta_lookup';
        $global = absint(get_option('woocommerce_notify_low_stock_amount', 2));

        $out = "(COALESCE(esfw_l.stock_status, 'instock') = 'outofstock')";

        $low_simple = "(COALESCE(esfw_l.stock_status, 'instock') <> 'outofstock'
                AND esfw_l.stock_quantity IS NOT NULL
                AND esfw_l.stock_quantity <= CAST(COALESCE(NULLIF(esfw_pl.meta_value, ''), $global) AS SIGNED))";

        $low_variable = "EXISTS (
                SELECT 1 FROM $posts esfw_v
                INNER JOIN $lookup esfw_vl ON esfw_vl.product_id = esfw_v.ID
                LEFT JOIN $meta esfw_vm ON (esfw_vm.post_id = esfw_v.ID AND esfw_vm.meta_key = '_low_stock_amount')
                WHERE esfw_v.post_parent = {$posts}.ID
                AND esfw_v.post_type = 'product_variation'
                AND esfw_vl.stock_status <> 'outofstock'
                AND esfw_vl.stock_quantity IS NOT NULL
                AND esfw_vl.stock_quantity <= CAST(COALESCE(NULLIF(esfw_vm.meta_value, ''), NULLIF(esfw_pl.meta_value, ''), $global) AS SIGNED)
            )";

        $low = "($low_simple OR $low_variable)";

        switch ($bucket) {
            case 'out':
                return $out;
            case 'low':
                return "(NOT $out AND $low)";
            case 'instock':
                return "(NOT $out AND NOT $low)";
        }

        return '1=1';
    }

    /**
     * The two joins every bucket expression needs.
     */
    private static function bucket_joins()
    {
        global $wpdb;

        return " LEFT JOIN {$wpdb->prefix}wc_product_meta_lookup AS esfw_l ON esfw_l.product_id = {$wpdb->posts}.ID"
            . " LEFT JOIN {$wpdb->postmeta} AS esfw_pl ON (esfw_pl.post_id = {$wpdb->posts}.ID AND esfw_pl.meta_key = '_low_stock_amount')";
    }

    /**
     * posts_clauses filter: stock filter and sorting by lookup-table columns.
     * Only added around our own WP_Query, then removed again.
     */
    public function filter_clauses($clauses, $query)
    {
        $args = $this->clause_args;

        $clauses['join'] .= self::bucket_joins();

        if (!empty($args['stock']) && 'all' !== $args['stock']) {
            $clauses['where'] .= ' AND ' . self::bucket_sql($args['stock']);
        }

        global $wpdb;

        $order = 'DESC' === $args['order'] ? 'DESC' : 'ASC';

        // ID is the tie-break, so the same product never repeats or goes missing between pages.
        switch ($args['orderby']) {
            case 'price':
                $clauses['orderby'] = "esfw_l.min_price $order, {$wpdb->posts}.ID ASC";
                break;
            case 'sku':
                $clauses['orderby'] = "esfw_l.sku $order, {$wpdb->posts}.ID ASC";
                break;
            case 'stock_quantity':
                $clauses['orderby'] = "esfw_l.stock_quantity $order, {$wpdb->posts}.ID ASC";
                break;
        }

        return $clauses;
    }

    /**
     * Store-wide counts for the summary cards and the stock chips.
     * The low stock rule here must match bucket_sql().
     */
    public static function get_counts()
    {
        global $wpdb;

        $limit = absint(get_option('woocommerce_notify_low_stock_amount', 2));
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Live stock counts for the summary cards.
        $row = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN COALESCE(l.stock_status, 'instock') = 'outofstock' THEN 1 ELSE 0 END) AS out_count,
                    SUM(CASE WHEN COALESCE(l.stock_status, 'instock') <> 'outofstock' AND (
                        (l.stock_quantity IS NOT NULL AND l.stock_quantity <= CAST(COALESCE(NULLIF(pl.meta_value, ''), %d) AS SIGNED))
                        OR EXISTS (
                            SELECT 1 FROM {$wpdb->posts} v
                            INNER JOIN {$wpdb->prefix}wc_product_meta_lookup vl ON vl.product_id = v.ID
                            LEFT JOIN {$wpdb->postmeta} vm ON (vm.post_id = v.ID AND vm.meta_key = '_low_stock_amount')
                            WHERE v.post_parent = p.ID AND v.post_type = 'product_variation'
                            AND vl.stock_status <> 'outofstock' AND vl.stock_quantity IS NOT NULL
                            AND vl.stock_quantity <= CAST(COALESCE(NULLIF(vm.meta_value, ''), NULLIF(pl.meta_value, ''), %d) AS SIGNED)
                        )
                    ) THEN 1 ELSE 0 END) AS low_count
                FROM {$wpdb->posts} p
                LEFT JOIN {$wpdb->prefix}wc_product_meta_lookup l ON l.product_id = p.ID
                LEFT JOIN {$wpdb->postmeta} pl ON (pl.post_id = p.ID AND pl.meta_key = '_low_stock_amount')
                WHERE p.post_type = 'product' AND p.post_status IN ('publish', 'draft', 'pending', 'private')",
                $limit,
                $limit
            )
        );

        $total = $row ? (int) $row->total : 0;
        $out   = $row ? (int) $row->out_count : 0;
        $low   = $row ? (int) $row->low_count : 0;

        return [
            'all'     => $total,
            'instock' => max(0, $total - $out - $low),
            'low'     => $low,
            'out'     => $out,
        ];
    }
    /* ------------------------------------------------------------------
        * Product data: one plain array per row (same keys as the old sample rows).
        * ------------------------------------------------------------------ */
    private function build_rows($ids)
    {
        $products = [];
        $child_ids = [];

        // Load the meta and terms of the whole page in two queries (instead of two per product).
        if ($ids) {
            update_meta_cache('post', $ids);
            update_object_term_cache($ids, 'product');
        }

        foreach ($ids as $id) {
            $product = wc_get_product($id);

            if (!$product) {
                continue;
            }

            $products[$id] = $product;

            if ($product->is_type('variable')) {
                $child_ids = array_merge($child_ids, $product->get_children());
            }
        }
        // Same for the variations of the variable products on this page.
        if ($child_ids) {
            update_meta_cache('post', $child_ids);
        }
        $codes = $this->get_codes(array_keys($products), $child_ids);
        $rows  = [];

        foreach ($products as $id => $product) {
            $row = $this->product_row($product, $codes);

            if ($product->is_type('variable')) {
                foreach ($product->get_children() as $child_id) {
                    $variation = wc_get_product($child_id);

                    if ($variation) {
                        $row['variations'][] = $this->product_row($variation, $codes, $row);
                    }
                }
            }

            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Product Codes of the products on this page: 'p<id>' for a product,
     * 'v<id>' for a variation. One query for the whole page.
     */
    private function get_codes($product_ids, $variation_ids)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'esfw_product_codes';
        $codes = [];
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Checks whether the plugin's own table exists.
        if (!$product_ids || $table !== $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table))) {
            return $codes;
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads the plugin's own Product Code table for the page.
        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT product_id, variation_id, product_code FROM %i
                    WHERE status != 'deleted' AND (FIND_IN_SET(product_id, %s) OR FIND_IN_SET(variation_id, %s))",
                $table,
                implode(',', array_map('absint', $product_ids)),
                implode(',', array_map('absint', $variation_ids))
            )
        );

        foreach ((array) $results as $row) {
            if ($row->variation_id) {
                $codes['v' . (int) $row->variation_id] = $row->product_code;
            } else {
                $codes['p' . (int) $row->product_id] = $row->product_code;
            }
        }

        return $codes;
    }

    /**
     * One product or variation as a plain array.
     *
     * @param WC_Product $product
     * @param array      $codes  Product Codes of the page.
     * @param array|null $parent Parent row (for variations).
     */
    private function product_row($product, $codes, $parent = null)
    {
        $is_variation = $product->is_type('variation');
        $id           = $product->get_id();

        // Stock management: a variation can leave it to the parent ('parent').
        $manage   = $product->get_manage_stock('edit');
        $manage   = (true === $manage || 'yes' === $manage) ? 'yes' : 'no';
        $quantity = $product->get_stock_quantity('edit');
        $image_id  = (int) $product->get_image_id('edit');
        $image_url = $image_id ? (string) wp_get_attachment_image_url($image_id, 'thumbnail') : '';
        $categories       = '';
        $categories_names = '';
        $tags             = '';
        $brand            = '';

        if (!$is_variation) {
            $categories = ESFW_BPE_Saver::read_field($product, 'categories');
            $tags       = ESFW_BPE_Saver::read_field($product, 'tags');
            $brand      = ESFW_BPE_Saver::read_field($product, 'brand');
            $names      = wc_get_product_terms($id, 'product_cat', ['fields' => 'names']);

            $categories_names = is_array($names) ? wp_specialchars_decode(implode(', ', $names)) : '';
        }

        return [
            'id'                => $id,
            'parent_id'         => $is_variation ? $product->get_parent_id() : 0,
            'type'              => $is_variation ? 'variation' : $product->get_type(),
            'name'              => $product->get_name(),
            'image'             => $image_id ? (string) $image_id : '',
            'image_url'         => $image_url,
            'status'            => $is_variation && $parent ? $parent['status'] : $product->get_status('edit'),
            'categories'        => $categories,
            'categories_names'  => $categories_names,
            'tags'              => $tags,
            'brand'             => $brand,
            'sku'               => $product->get_sku('edit'),
            'product_code'      => isset($codes[($is_variation ? 'v' : 'p') . $id]) ? $codes[($is_variation ? 'v' : 'p') . $id] : '',
            'regular_price'     => $product->get_regular_price('edit'),
            'sale_price'        => $product->get_sale_price('edit'),
            'cost_price'        => (string) $product->get_meta('_esfw_cost_price', true),
            'tax_class'         => $product->get_tax_class(),
            'manage_stock'      => $manage,
            'stock_quantity'    => (null === $quantity || '' === $quantity) ? '' : (string) $quantity,
            'stock_status'      => $product->get_stock_status('edit'),
            'backorders'        => $product->get_backorders(),
            'low_stock_amount'  => (string) $product->get_low_stock_amount('edit'),
            'weight'            => $product->get_weight('edit'),
            'dim'               => [$product->get_length('edit'), $product->get_width('edit'), $product->get_height('edit')],
            'shipping_class'    => $product->get_shipping_class(),
            'description'       => $product->get_description('edit'),
            'short_description' => $is_variation ? '' : $product->get_short_description('edit'),
            'variations'        => [],
            'error'             => '',
        ];
    }

    /**
     * Stock bucket of one row: instock, low or out.
     * $default_limit is the threshold used when the row has none of its own
     * (a variation uses its parent's threshold, then the WooCommerce default).
     */
    public static function bucket($row, $default_limit)
    {
        if ('outofstock' === $row['stock_status']) {
            return 'out';
        }

        if ('yes' === $row['manage_stock'] && '' !== $row['stock_quantity']) {
            $limit = '' !== $row['low_stock_amount'] ? (int) $row['low_stock_amount'] : $default_limit;

            if ((int) $row['stock_quantity'] <= $limit) {
                return 'low';
            }
        }

        return 'instock';
    }

    private static function bucket_label($bucket)
    {
        if ('out' === $bucket) {
            return __('Out of stock', 'elevatestore-for-woocommerce');
        }

        return 'low' === $bucket ? __('Low stock', 'elevatestore-for-woocommerce') : __('In stock', 'elevatestore-for-woocommerce');
    }

    /* ------------------------------------------------------------------
        * HTML of the table body
        * ------------------------------------------------------------------ */
    private function render_rows($rows)
    {
        $ctx = [
            'columns'  => self::get_table_columns(),
            'fields'   => ESFW_Bulk_Product_Editor::get_settings('fields'),
            'user'     => ESFW_Bulk_Product_Editor::get_user_columns(),
            'general'  => ESFW_Bulk_Product_Editor::get_settings('general'),
            'can_edit' => ESFW_Bulk_Product_Editor::can_edit(),
            'options'  => self::get_select_options(),
            'global'   => (int) get_option('woocommerce_notify_low_stock_amount', 2),
        ];

        $colspan = count($ctx['columns']) + 2; // check box + stock badge
        $html    = '';

        if (!$rows) {
            return '<tr class="esfw-bpe-empty"><td colspan="' . esc_attr($colspan) . '">'
                . esc_html__('No products match your search or filters.', 'elevatestore-for-woocommerce')
                . '</td></tr>';
        }

        foreach ($rows as $row) {
            $is_variable = 'variable' === $row['type'];
            $product_limit = '' !== $row['low_stock_amount'] ? (int) $row['low_stock_amount'] : $ctx['global'];

            if ($is_variable) {
                $buckets = [];

                foreach ($row['variations'] as $variation) {
                    $buckets[] = self::bucket($variation, $product_limit);
                }

                $bucket = 'outofstock' === $row['stock_status'] ? 'out' : (in_array('low', $buckets, true) ? 'low' : 'instock');
            } else {
                $bucket = self::bucket($row, $ctx['global']);
            }

            $html .= $this->render_row($row, $bucket, $ctx, false, $is_variable);

            foreach ($row['variations'] as $variation) {
                $variation_bucket = self::bucket($variation, $product_limit);
                $html .= $this->render_row($variation, $variation_bucket, $ctx, true, false, $row);
            }
        }

        return $html;
    }

    private function render_row($row, $bucket, $ctx, $is_variation, $is_variable, $parent = null)
    {
        $classes = 'esfw-bpe-row' . ($is_variation ? ' esfw-bpe-variation' : '');

        $html  = '<tr class="' . esc_attr($classes) . '"' . ($is_variation ? ' hidden' : '');
        $html .= ' data-id="' . esc_attr($row['id']) . '"';
        $html .= ' data-type="' . esc_attr($row['type']) . '"';
        $html .= ' data-status="' . esc_attr($row['status']) . '"';
        $html .= ' data-stock="' . esc_attr($bucket) . '"';

        if ($is_variation && $parent) {
            $html .= ' data-parent="' . esc_attr($parent['id']) . '"';
        }

        $html .= '>';

        // Check box (and the expand arrow of a variable product).
        $html .= '<td class="esfw-bpe-col-check">';
        $html .= '<input type="checkbox" class="esfw-bpe-check" aria-label="' . esc_attr__('Select row', 'elevatestore-for-woocommerce') . '">';

        if ($is_variable) {
            $html .= '<button type="button" class="esfw-bpe-expand" aria-expanded="false" aria-label="' . esc_attr__('Show variations', 'elevatestore-for-woocommerce') . '">';
            $html .= '<span class="dashicons dashicons-arrow-right-alt2"></span></button>';
        }

        $html .= '</td>';

        foreach ($ctx['columns'] as $key => $field) {
            $html .= $this->render_cell($key, $field, $row, $is_variable, $is_variation, $ctx);
        }

        $html .= '<td class="esfw-bpe-col-bucket"><span class="esfw-bpe-badge is-' . esc_attr($bucket) . '">' . esc_html(self::bucket_label($bucket)) . '</span></td>';
        $html .= '</tr>';

        return $html;
    }

    /**
     * One table cell. Inputs have NO name attribute on purpose: the table lives
     * inside the shared settings <form>, and unnamed inputs are never submitted.
     */
    private function render_cell($key, $field, $row, $is_parent, $is_variation, $ctx)
    {
        $editable = 'yes' === $ctx['fields']['editable'][$key] && $ctx['can_edit'];
        $shown    = 'yes' === $ctx['user'][$key];
        $classes  = 'esfw-bpe-cell esfw-bpe-col-' . $key . ($shown ? '' : ' is-hidden');

        // A variable parent keeps price and stock on its variations.
        $parent_only = ['name', 'image', 'status', 'categories', 'tags', 'brand', 'sku', 'product_code', 'description', 'short_description'];
        $open = '<td class="' . esc_attr($classes) . '" data-col="' . esc_attr($key) . '">';

        if ($is_parent && !in_array($key, $parent_only, true)) {
            return $open . '<span class="esfw-bpe-muted" title="' . esc_attr__('Edit this on each variation', 'elevatestore-for-woocommerce') . '">—</span></td>';
        }

        // A variation has no status, categories or short description of its own, and its name is generated.
        if ($is_variation && in_array($key, ['status', 'categories', 'tags', 'brand', 'short_description'], true)) {
            return $open . '<span class="esfw-bpe-muted">—</span></td>';
        }

        if ($is_variation && 'name' === $key) {
            return $open . '<span class="esfw-bpe-varname">' . esc_html($row['name']) . '</span></td>';
        }

        $value    = 'dimensions' === $key ? '' : (isset($row[$key]) ? $row[$key] : '');
        $disabled = $editable ? '' : ' disabled';

        switch ($field['type']) {

            case 'select':
                $list = isset($ctx['options'][$key]) ? $ctx['options'][$key] : [];

                // A value that is not in the list (custom class, old status) stays selectable.
                if (!isset($list[$value])) {
                    $list = [$value => $value] + $list;
                }

                $html = '<select class="esfw-bpe-input" data-field="' . esc_attr($key) . '" data-original="' . esc_attr($value) . '"' . $disabled . '>';

                foreach ($list as $option_value => $option_label) {
                    $html .= '<option value="' . esc_attr($option_value) . '"' . selected((string) $value, (string) $option_value, false) . '>' . esc_html($option_label) . '</option>';
                }

                return $open . $html . '</select></td>';

            case 'checkbox':
                return $open . '<input type="checkbox" class="esfw-bpe-input" data-field="' . esc_attr($key) . '" data-original="' . esc_attr($value) . '"' . checked('yes', $value, false) . $disabled . '></td>';

            case 'price':
            case 'number':
                $step = in_array($key, ['stock_quantity', 'low_stock_amount'], true) ? '1' : '0.01';

                return $open . '<input type="number" min="0" step="' . esc_attr($step) . '" class="esfw-bpe-input esfw-bpe-input-num" data-field="' . esc_attr($key) . '" data-original="' . esc_attr($value) . '" value="' . esc_attr($value) . '"' . $disabled . '></td>';

            case 'dimensions':
                $html = '<span class="esfw-bpe-dims">';

                foreach (['L', 'W', 'H'] as $index => $label) {
                    $dim   = isset($row['dim'][$index]) ? $row['dim'][$index] : '';
                    $html .= '<input type="number" min="0" step="0.01" class="esfw-bpe-input esfw-bpe-input-dim" placeholder="' . esc_attr($label) . '" data-field="dimensions" data-original="' . esc_attr($dim) . '" value="' . esc_attr($dim) . '"' . $disabled . '>';
                }

                return $open . $html . '</span></td>';

            case 'popup':
                $excerpt = '' === $value ? '—' : wp_trim_words(wp_strip_all_tags($value), 4, '…');

                return $open . '<button type="button" class="esfw-bpe-popup-open" data-field="' . esc_attr($key) . '" data-original="' . esc_attr($value) . '" data-value="' . esc_attr($value) . '"' . ($editable ? '' : ' disabled') . '>'
                    . '<span class="esfw-bpe-excerpt">' . esc_html($excerpt) . '</span><span class="dashicons dashicons-edit"></span></button></td>';
            case 'image':
                $thumb = isset($row['image_url']) ? $row['image_url'] : '';

                return $open . '<span class="esfw-bpe-image-cell">'
                    . '<button type="button" class="esfw-bpe-image-open" data-field="image" data-original="' . esc_attr($value) . '" data-value="' . esc_attr($value) . '"' . ($editable ? '' : ' disabled') . ' aria-label="' . esc_attr__('Choose image', 'elevatestore-for-woocommerce') . '">'
                    . ($thumb ? '<img src="' . esc_url($thumb) . '" alt="">' : '<span class="dashicons dashicons-format-image"></span>')
                    . '</button>'
                    . '<button type="button" class="esfw-bpe-image-clear"' . ($editable ? '' : ' disabled') . ('' === $value ? ' hidden' : '') . ' aria-label="' . esc_attr__('Remove image', 'elevatestore-for-woocommerce') . '">&times;</button>'
                    . '</span></td>';
            case 'terms':
                // Categories: a button that opens the checkbox popup. The value is a list of term ids.
                $names = isset($row['categories_names']) ? $row['categories_names'] : '';

                return $open . '<button type="button" class="esfw-bpe-terms-open" data-field="' . esc_attr($key) . '" data-original="' . esc_attr($value) . '" data-value="' . esc_attr($value) . '"' . ($editable ? '' : ' disabled') . '>'
                    . '<span class="esfw-bpe-excerpt">' . esc_html('' === $names ? '—' : $names) . '</span><span class="dashicons dashicons-edit"></span></button></td>';
        }
        // text: name, SKU, Product Code.
        $class       = in_array($key, ['sku', 'product_code'], true) ? ' esfw-bpe-input-code' : '';
        $placeholder = 'name' === $key ? ' placeholder="' . esc_attr__('(no title)', 'elevatestore-for-woocommerce') . '"' : '';

        if ('tags' === $key) {
            $placeholder = ' placeholder="' . esc_attr__('tag 1, tag 2', 'elevatestore-for-woocommerce') . '"';
        }

        return $open . '<input type="text"' . $placeholder . ' class="esfw-bpe-input' . esc_attr($class) . '" data-field="' . esc_attr($key) . '" data-original="' . esc_attr($value) . '" value="' . esc_attr($value) . '"' . $disabled . '></td>';
    }
}

    /* ==========================================================================
    * 3. SAVER: saves the edited rows (validation + History)
    * ========================================================================== */

/**
 * Bulk Product Editor: saves the edited rows of the Manage Products table.
 *
 * The browser sends only the CHANGED fields of each edited row. For every row
 * this class: checks permission and the Settings rules, validates each value,
 * saves with the WooCommerce CRUD setters, and writes one History row per
 * changed field (all rows of one Save all share one batch id).
 *
 * @since 1.0.6
 */
class ESFW_BPE_Saver
{
    public function __construct($register = true)
    {
        if ($register) {
            add_action('wp_ajax_esfw_bpe_save', [$this, 'ajax_save']);
            add_action('wp_ajax_esfw_bpe_undo', [$this, 'ajax_undo']);
        }
    }

    /* ------------------------------------------------------------------
            * AJAX: save one batch of edited rows
            * ------------------------------------------------------------------ */
    public function ajax_save()
    {
        check_ajax_referer('esfw_bpe_ajax', 'nonce');

        if (!ESFW_Bulk_Product_Editor::is_enabled() || !ESFW_Bulk_Product_Editor::can_edit()) {
            wp_send_json_error(['message' => __('You are not allowed to do this.', 'elevatestore-for-woocommerce')], 403);
        }

        $general     = ESFW_Bulk_Product_Editor::get_settings('general');
        $permissions = ESFW_Bulk_Product_Editor::get_settings('permissions');


        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON string; IDs, field names and values are sanitized after decoding, in ajax_save() and save_row().
        $raw     = isset($_POST['changes']) ? wp_unslash($_POST['changes']) : '';
        $changes = json_decode(is_string($raw) ? $raw : '', true);

        if (!is_array($changes) || !$changes) {
            wp_send_json_error(['message' => __('Nothing to save.', 'elevatestore-for-woocommerce')], 400);
        }

        // The browser sends at most "Rows saved per batch" rows per request.
        if (count($changes) > (int) $permissions['batch_size']) {
            wp_send_json_error(['message' => __('Too many rows in one request.', 'elevatestore-for-woocommerce')], 400);
        }

        // One id for the whole Save all (the first request creates it, later ones reuse it).
        $batch_id = isset($_POST['batch_id']) ? sanitize_text_field(wp_unslash($_POST['batch_id'])) : '';

        if (!preg_match('/^BATCH-[A-Z0-9]{8}$/', $batch_id)) {
            $batch_id = ESFW_BPE_History::new_batch_id();
        }

        $results = [];

        foreach ($changes as $change) {
            $id     = isset($change['id']) ? absint($change['id']) : 0;
            $fields = (isset($change['fields']) && is_array($change['fields'])) ? $change['fields'] : [];

            $results[] = $this->save_row($id, $fields, $batch_id);
        }

        wp_send_json_success([
            'batch_id' => $batch_id,
            'results'  => $results,
            'counts'   => ESFW_BPE_Products::get_counts(),
        ]);
    }
    /* ------------------------------------------------------------------
        * AJAX: undo one batch (up to 100 rows per request, the browser repeats)
        * ------------------------------------------------------------------ */
    public function ajax_undo()
    {
        check_ajax_referer('esfw_bpe_ajax', 'nonce');

        if (!ESFW_Bulk_Product_Editor::is_enabled() || !ESFW_Bulk_Product_Editor::can_edit()) {
            wp_send_json_error(['message' => __('You are not allowed to do this.', 'elevatestore-for-woocommerce')], 403);
        }

        $batch_id = isset($_POST['batch_id']) ? sanitize_text_field(wp_unslash($_POST['batch_id'])) : '';

        if (!preg_match('/^BATCH-[A-Z0-9]{8}$/', $batch_id)) {
            wp_send_json_error(['message' => __('Invalid batch.', 'elevatestore-for-woocommerce')], 400);
        }

        // The undo itself is saved under one new batch id (the first request creates it).
        $undo_batch = isset($_POST['undo_batch']) ? sanitize_text_field(wp_unslash($_POST['undo_batch'])) : '';

        if (!preg_match('/^BATCH-[A-Z0-9]{8}$/', $undo_batch)) {
            $undo_batch = ESFW_BPE_History::new_batch_id();
        }

        $rows = ESFW_BPE_History::get_batch_rows($batch_id, 100);

        if (!$rows) {
            wp_send_json_error(['message' => __('Nothing left to undo in this batch.', 'elevatestore-for-woocommerce')], 400);
        }

        if ('undo' === $rows[0]->reason) {
            wp_send_json_error(['message' => __('An undo cannot be undone.', 'elevatestore-for-woocommerce')], 400);
        }

        // Group the rows by product or variation. The order (newest first) stays.
        $groups = [];

        foreach ($rows as $row) {
            $target            = (int) $row->variation_id ? (int) $row->variation_id : (int) $row->product_id;
            $groups[$target][] = $row;
        }

        $restored = 0;
        $skipped  = 0;

        foreach ($groups as $target_id => $group) {
            $result    = $this->undo_group($target_id, $group, $undo_batch);
            $restored += $result[0];
            $skipped  += $result[1];
        }

        wp_send_json_success([
            'restored'   => $restored,
            'skipped'    => $skipped,
            'remaining'  => ESFW_BPE_History::count_batch_rows($batch_id),
            'undo_batch' => $undo_batch,
        ]);
    }

    /**
     * Put the old values of one product (or variation) back. Returns [restored rows, skipped rows].
     */
    private function undo_group($target_id, $rows, $undo_batch)
    {
        $all_ids = array_map('intval', wp_list_pluck($rows, 'id'));
        $product = wc_get_product($target_id);

        if (!$product) {
            ESFW_BPE_History::mark_undone($all_ids, 2);

            return [0, count($all_ids)];
        }

        $is_variation = $product->is_type('variation');
        $parent_id    = $is_variation ? $product->get_parent_id() : $target_id;

        if (!current_user_can('edit_post', $parent_id)) {
            ESFW_BPE_History::mark_undone($all_ids, 2);

            return [0, count($all_ids)];
        }

        $items    = [];
        $skip_ids = [];

        foreach ($rows as $row) {
            $field = $row->field;
            $raw   = $row->old_value;

            if ('dimensions' === $field) {
                $raw = json_decode($raw, true);
            } elseif ('stock_quantity' === $field) {
                // Undo the change, not the number: an order placed since then stays counted.
                $current = self::read_field($product, 'stock_quantity');

                if (is_numeric($current) && is_numeric($row->old_value) && is_numeric($row->new_value)) {
                    $raw = (string) ((int) $current + ((int) $row->old_value - (int) $row->new_value));
                }
            }

            $value = $this->clean_field($product, $field, $raw);

            if (is_wp_error($value)) {
                $skip_ids[] = (int) $row->id;
                continue;
            }

            if (!isset($items[$field])) {
                $items[$field] = ['value' => $value, 'ids' => []];
            }

            // Rows come newest first, so the oldest row of a field decides the final value.
            $items[$field]['value'] = $value;
            $items[$field]['ids'][] = (int) $row->id;
        }

        $apply    = [];
        $done_ids = [];

        foreach ($items as $field => $item) {
            if (self::same($field, self::read_field($product, $field), $item['value'])) {
                // Already has this value: nothing to change.
                $done_ids = array_merge($done_ids, $item['ids']);
            } else {
                $apply[$field] = $item;
            }
        }

        if ($apply) {
            $before = [];

            foreach ($apply as $field => $item) {
                $before[$field] = self::read_field($product, $field);
            }

            try {
                foreach ($apply as $field => $item) {
                    $this->apply_field($product, $field, $item['value']);
                }

                $product->save();

                if (isset($apply['product_code'])) {
                    $this->write_code($product, $apply['product_code']['value']);
                }

                if (isset($apply['brand'])) {
                    wp_set_object_terms($target_id, '' === $apply['brand']['value'] ? [] : [(int) $apply['brand']['value']], 'product_brand');
                }

                foreach ($apply as $field => $item) {
                    ESFW_BPE_History::record($parent_id, $is_variation ? $target_id : 0, $field, $before[$field], $item['value'], 'undo', $undo_batch);
                    $done_ids = array_merge($done_ids, $item['ids']);
                }
            } catch (Exception $e) {
                foreach ($apply as $item) {
                    $skip_ids = array_merge($skip_ids, $item['ids']);
                }
            }
        }

        ESFW_BPE_History::mark_undone($done_ids, 1);
        ESFW_BPE_History::mark_undone($skip_ids, 2);

        return [count($done_ids), count($skip_ids)];
    }
    /* ------------------------------------------------------------------
    * One row (a product or a variation)
    * ------------------------------------------------------------------ */
    public function save_row($id, $fields, $batch_id, $reason = 'manual', $with_row = true)
    {
        $product = $id ? wc_get_product($id) : false;

        if (!$product) {
            return $this->fail($id, __('Product not found.', 'elevatestore-for-woocommerce'));
        }

        $is_variation = $product->is_type('variation');
        $parent_id    = $is_variation ? $product->get_parent_id() : $id;

        if (!current_user_can('edit_post', $parent_id)) {
            return $this->fail($id, __('You are not allowed to edit this product.', 'elevatestore-for-woocommerce'));
        }

        $allowed = self::allowed_fields($product);
        $errors  = [];
        $clean   = [];

        // ---- 1. Check every submitted field ---------------------------
        foreach ($fields as $key => $value) {
            $key = sanitize_key($key);

            if (!isset($allowed[$key])) {
                /* translators: %s: field name */
                $errors[] = sprintf(__('"%s" cannot be edited here.', 'elevatestore-for-woocommerce'), $key);
                continue;
            }

            $result = $this->clean_field($product, $key, $value);

            if (is_wp_error($result)) {
                $errors[] = $result->get_error_message();
                continue;
            }

            // Unchanged after cleaning: nothing to save, nothing to record.
            if (self::same($key, self::read_field($product, $key), $result)) {
                continue;
            }

            $clean[$key] = $result;
        }

        // ---- 2. Sale price may not be above the regular price ----------
        if (!$errors && (isset($clean['regular_price']) || isset($clean['sale_price']))) {
            $regular = isset($clean['regular_price']) ? $clean['regular_price'] : $product->get_regular_price('edit');
            $sale    = isset($clean['sale_price']) ? $clean['sale_price'] : $product->get_sale_price('edit');

            if ('' !== $regular && '' !== $sale && (float) $sale > (float) $regular) {
                $errors[] = __('Sale price cannot be higher than regular price.', 'elevatestore-for-woocommerce');
            }
        }

        // One bad field stops the whole row, so a row is never half saved.
        if ($errors) {
            return $this->fail($id, implode(' ', $errors));
        }

        if (!$clean) {
            return ['id' => $id, 'ok' => true, 'errors' => [], 'changed' => 0, 'row' => $with_row ? ESFW_BPE_Products::row_for_response($product) : null];
        }

        // ---- 3. Remember old values, then save --------------------------
        $old = [];

        foreach (array_keys($clean) as $key) {
            $old[$key] = self::read_field($product, $key);
        }

        try {
            foreach ($clean as $key => $value) {
                $this->apply_field($product, $key, $value);
            }

            $product->save();

            // The Product Code lives in its own table, not on the product.
            if (array_key_exists('product_code', $clean)) {
                $this->write_code($product, $clean['product_code']);
            }

            // WooCommerce has no setter for brands, so they are written after the product is saved.
            if (array_key_exists('brand', $clean)) {
                wp_set_object_terms($id, '' === $clean['brand'] ? [] : [(int) $clean['brand']], 'product_brand');
            }
        } catch (Exception $e) {
            return $this->fail($id, $e->getMessage());
        }

        // ---- 4. One History row per changed field -----------------------
        foreach ($clean as $key => $value) {
            ESFW_BPE_History::record(
                $parent_id,
                $is_variation ? $id : 0,
                $key,
                $old[$key],
                $value,
                $reason,
                $batch_id
            );
        }

        // Fresh values, so the browser shows exactly what was stored.
        $fresh = wc_get_product($id);

        return [
            'id'      => $id,
            'ok'      => true,
            'errors'  => [],
            'changed' => count($clean),
            'row'     => ($with_row && $fresh) ? ESFW_BPE_Products::row_for_response($fresh) : null,
        ];
    }

    /**
     * Check one field value on one product WITHOUT saving (Bulk Edit preview).
     * Returns status (change, same, skip), the current value, the new value and a note.
     */
    public function dry_run($product, $field, $value)
    {
        $before  = self::read_field($product, $field);
        $allowed = self::allowed_fields($product);

        if (!isset($allowed[$field])) {
            return ['status' => 'skip', 'before' => $before, 'after' => '', 'note' => __('This field cannot be edited on this product.', 'elevatestore-for-woocommerce')];
        }

        $clean = $this->clean_field($product, $field, $value);

        if (is_wp_error($clean)) {
            return ['status' => 'skip', 'before' => $before, 'after' => '', 'note' => $clean->get_error_message()];
        }

        if (self::same($field, $before, $clean)) {
            return ['status' => 'same', 'before' => $before, 'after' => $before, 'note' => ''];
        }

        if (in_array($field, ['regular_price', 'sale_price'], true)) {
            $regular = 'regular_price' === $field ? $clean : $product->get_regular_price('edit');
            $sale    = 'sale_price' === $field ? $clean : $product->get_sale_price('edit');

            if ('' !== $regular && '' !== $sale && (float) $sale > (float) $regular) {
                return ['status' => 'skip', 'before' => $before, 'after' => '', 'note' => __('Sale price cannot be higher than regular price.', 'elevatestore-for-woocommerce')];
            }
        }

        return ['status' => 'change', 'before' => $before, 'after' => $clean, 'note' => ''];
    }

    private function fail($id, $message)
    {
        return ['id' => $id, 'ok' => false, 'errors' => [$message], 'changed' => 0];
    }

    /* ------------------------------------------------------------------
            * Which fields may be edited on this product?
            * Settings > Fields & Columns > Editable, plus the rules of the product type.
            * ------------------------------------------------------------------ */
    private static function allowed_fields($product)
    {
        $settings = ESFW_Bulk_Product_Editor::get_settings('fields');
        $allowed  = [];

        foreach (ESFW_Bulk_Product_Editor::get_field_registry() as $key => $field) {
            if ('yes' !== $settings['editable'][$key]) {
                continue;
            }

            if ($field['requires_cost_module'] && !ESFW_Bulk_Product_Editor::is_cost_module_enabled()) {
                continue;
            }

            $allowed[$key] = true;
        }



        if ($product->is_type('variation')) {
            // A variation has no status, short description, categories, tags or brand, and its name is generated.
            unset($allowed['name'], $allowed['status'], $allowed['short_description'], $allowed['categories'], $allowed['tags'], $allowed['brand']);
        } elseif ($product->is_type('variable')) {
            // A variable product keeps price and stock on its variations.
            $parent_only = ['name', 'image', 'status', 'categories', 'tags', 'brand', 'sku', 'product_code', 'description', 'short_description'];

            foreach (array_keys($allowed) as $key) {
                if (!in_array($key, $parent_only, true)) {
                    unset($allowed[$key]);
                }
            }
        }

        return $allowed;
    }

    /* ------------------------------------------------------------------
            * Read the current stored value of one field (as a string, or an array for dimensions).
            * ------------------------------------------------------------------ */
    public static function read_field($product, $key)
    {
        switch ($key) {
            case 'name':
                return $product->get_name('edit');
            case 'status':
                return $product->get_status('edit');
            case 'sku':
                return $product->get_sku('edit');
            case 'product_code':
                return self::get_code($product);
            case 'regular_price':
                return (string) $product->get_regular_price('edit');
            case 'sale_price':
                return (string) $product->get_sale_price('edit');
            case 'cost_price':
                return (string) $product->get_meta('_esfw_cost_price', true);
            case 'tax_class':
                return $product->get_tax_class();
            case 'manage_stock':
                $manage = $product->get_manage_stock('edit');
                return (true === $manage || 'yes' === $manage) ? 'yes' : 'no';
            case 'stock_quantity':
                $quantity = $product->get_stock_quantity('edit');
                return (null === $quantity || '' === $quantity) ? '' : (string) $quantity;
            case 'stock_status':
                return $product->get_stock_status('edit');
            case 'backorders':
                return $product->get_backorders();
            case 'low_stock_amount':
                return (string) $product->get_low_stock_amount('edit');
            case 'weight':
                return (string) $product->get_weight('edit');
            case 'dimensions':
                return [
                    (string) $product->get_length('edit'),
                    (string) $product->get_width('edit'),
                    (string) $product->get_height('edit'),
                ];
            case 'shipping_class':
                return $product->get_shipping_class();
            case 'description':
                return $product->get_description('edit');
            case 'short_description':
                return $product->get_short_description('edit');
            case 'categories':
                $ids = array_map('intval', $product->get_category_ids('edit'));
                sort($ids);
                return implode(',', $ids);
            case 'tags':
                $names = wc_get_product_terms($product->get_id(), 'product_tag', ['fields' => 'names']);
                $names = is_array($names) ? array_map('wp_specialchars_decode', $names) : [];
                natcasesort($names);
                return implode(', ', $names);

            case 'brand':
                if (!taxonomy_exists('product_brand')) {
                    return '';
                }
                $ids = wc_get_product_terms($product->get_id(), 'product_brand', ['fields' => 'ids']);
                return (is_array($ids) && $ids) ? (string) $ids[0] : '';
            case 'image':
                $image_id = (int) $product->get_image_id('edit');
                return $image_id ? (string) $image_id : '';
        }

        return '';
    }

    /**
     * Are two values the same? Numbers are compared as numbers ("10" = "10.00").
     */
    private static function same($key, $old, $new)
    {
        if (is_array($old) || is_array($new)) {
            return wp_json_encode(array_map('strval', (array) $old)) === wp_json_encode(array_map('strval', (array) $new))
                || self::same_numbers((array) $old, (array) $new);
        }

        if (
            in_array($key, ['regular_price', 'sale_price', 'cost_price', 'weight', 'stock_quantity', 'low_stock_amount'], true)
            && '' !== $old && '' !== $new && is_numeric($old) && is_numeric($new)
        ) {
            return (float) $old === (float) $new;
        }

        return (string) $old === (string) $new;
    }

    private static function same_numbers($old, $new)
    {
        if (count($old) !== count($new)) {
            return false;
        }

        foreach ($old as $index => $value) {
            $other = isset($new[$index]) ? $new[$index] : '';

            if ('' === $value || '' === $other) {
                if ((string) $value !== (string) $other) {
                    return false;
                }

                continue;
            }

            if (!is_numeric($value) || !is_numeric($other) || (float) $value !== (float) $other) {
                return false;
            }
        }

        return true;
    }

    /* ------------------------------------------------------------------
            * Validate and clean one submitted value.
            * Returns the clean value, or a WP_Error with a message for the user.
            * ------------------------------------------------------------------ */
    private function clean_field($product, $key, $value)
    {
        $options = ESFW_BPE_Products::get_select_options();

        // Dimensions are the only array; every other field is a plain value.
        if ('dimensions' !== $key && !is_scalar($value)) {
            return new WP_Error('esfw_bpe', __('Invalid value.', 'elevatestore-for-woocommerce'));
        }

        switch ($key) {

            case 'name':
                $name = sanitize_text_field($value);

                if ('' === $name) {
                    return new WP_Error('esfw_bpe', __('Name cannot be empty.', 'elevatestore-for-woocommerce'));
                }

                return $name;

            case 'status':
                return isset($options['status'][$value])
                    ? (string) $value
                    : new WP_Error('esfw_bpe', __('Invalid status.', 'elevatestore-for-woocommerce'));

            case 'sku':
                $sku = wc_clean($value);

                if ('' !== $sku && !wc_product_has_unique_sku($product->get_id(), $sku)) {
                    return new WP_Error('esfw_bpe', __('This SKU is already used by another product.', 'elevatestore-for-woocommerce'));
                }

                return $sku;

            case 'product_code':
                return $this->clean_code($product, sanitize_text_field($value));

            case 'regular_price':
            case 'sale_price':
            case 'cost_price':
                return $this->clean_decimal($value, __('Price must be a number, zero or more.', 'elevatestore-for-woocommerce'));

            case 'weight':
                return $this->clean_decimal($value, __('Weight must be a number, zero or more.', 'elevatestore-for-woocommerce'));

            case 'dimensions':
                if (!is_array($value) || 3 !== count($value)) {
                    return new WP_Error('esfw_bpe', __('Invalid dimensions.', 'elevatestore-for-woocommerce'));
                }

                $clean = [];

                foreach (array_values($value) as $part) {
                    if (!is_scalar($part)) {
                        return new WP_Error('esfw_bpe', __('Invalid dimensions.', 'elevatestore-for-woocommerce'));
                    }

                    $part = $this->clean_decimal($part, __('Dimensions must be numbers, zero or more.', 'elevatestore-for-woocommerce'));

                    if (is_wp_error($part)) {
                        return $part;
                    }

                    $clean[] = $part;
                }

                return $clean;

            case 'tax_class':
                return isset($options['tax_class'][$value])
                    ? (string) $value
                    : new WP_Error('esfw_bpe', __('Invalid tax class.', 'elevatestore-for-woocommerce'));

            case 'manage_stock':
                return in_array($value, ['yes', 'no'], true)
                    ? (string) $value
                    : new WP_Error('esfw_bpe', __('Invalid value.', 'elevatestore-for-woocommerce'));

            case 'stock_quantity':
                $quantity = trim((string) $value);

                // Whole numbers only. A minus sign is allowed (backorders).
                if ('' !== $quantity && !preg_match('/^-?\d+$/', $quantity)) {
                    return new WP_Error('esfw_bpe', __('Stock quantity must be a whole number.', 'elevatestore-for-woocommerce'));
                }

                return $quantity;

            case 'stock_status':
                return isset($options['stock_status'][$value])
                    ? (string) $value
                    : new WP_Error('esfw_bpe', __('Invalid stock status.', 'elevatestore-for-woocommerce'));

            case 'backorders':
                return isset($options['backorders'][$value])
                    ? (string) $value
                    : new WP_Error('esfw_bpe', __('Invalid backorders value.', 'elevatestore-for-woocommerce'));

            case 'low_stock_amount':
                $amount = trim((string) $value);

                if ('' !== $amount && !preg_match('/^\d+$/', $amount)) {
                    return new WP_Error('esfw_bpe', __('Low stock threshold must be a whole number, zero or more.', 'elevatestore-for-woocommerce'));
                }

                return $amount;

            case 'shipping_class':
                if (!isset($options['shipping_class'][$value])) {
                    return new WP_Error('esfw_bpe', __('Invalid shipping class.', 'elevatestore-for-woocommerce'));
                }

                return (string) $value;

            case 'description':
            case 'short_description':
                return wp_kses_post($value);
            case 'categories':
                $ids = array_values(array_unique(array_filter(array_map('absint', explode(',', (string) $value)))));

                if (!$ids) {
                    return new WP_Error('esfw_bpe', __('Select at least one category.', 'elevatestore-for-woocommerce'));
                }

                foreach ($ids as $category_id) {
                    if (!term_exists($category_id, 'product_cat')) {
                        return new WP_Error('esfw_bpe', __('Invalid category.', 'elevatestore-for-woocommerce'));
                    }
                }

                sort($ids);

                return implode(',', $ids);

            case 'tags':
                $names = [];

                foreach (explode(',', (string) $value) as $name) {
                    $name = trim(sanitize_text_field($name));

                    if ('' !== $name) {
                        $names[strtolower($name)] = $name;
                    }
                }

                $names = array_values($names);
                natcasesort($names);

                return implode(', ', $names);

            case 'brand':
                return isset($options['brand'][$value])
                    ? (string) $value
                    : new WP_Error('esfw_bpe', __('Invalid brand.', 'elevatestore-for-woocommerce'));


            case 'image':
                $image_id = trim((string) $value);

                if ('' === $image_id) {
                    return '';
                }

                if (!ctype_digit($image_id) || !wp_attachment_is_image((int) $image_id)) {
                    return new WP_Error('esfw_bpe', __('Invalid image.', 'elevatestore-for-woocommerce'));
                }

                return (string) (int) $image_id;
        }

        return new WP_Error('esfw_bpe', __('Invalid field.', 'elevatestore-for-woocommerce'));
    }

    /**
     * Empty stays empty. Otherwise a number that is zero or more.
     */
    private function clean_decimal($value, $message)
    {
        $value = trim((string) $value);

        if ('' === $value) {
            return '';
        }

        $number = wc_format_decimal($value);

        if (!is_numeric($number) || (float) $number < 0) {
            return new WP_Error('esfw_bpe', $message);
        }

        return $number;
    }

    /**
     * Product Code rules are the same as in the Product Code module:
     * letters, numbers and hyphens, 4 to 20 characters, unique.
     */
    private function clean_code($product, $code)
    {
        global $wpdb;

        if ('' === $code) {
            return '';
        }

        if (!preg_match('/^[A-Za-z0-9\-]+$/', $code)) {
            return new WP_Error('esfw_bpe', __('Product Code can only contain letters, numbers and hyphens.', 'elevatestore-for-woocommerce'));
        }

        if (strlen($code) < 4) {
            return new WP_Error('esfw_bpe', __('Product Code must be at least 4 characters long.', 'elevatestore-for-woocommerce'));
        }

        if (strlen($code) > 20) {
            return new WP_Error('esfw_bpe', __('Product Code cannot exceed 20 characters.', 'elevatestore-for-woocommerce'));
        }

        $table = $wpdb->prefix . 'esfw_product_codes';

        // Any other active product or variation that already has this code.
        if ($product->is_type('variation')) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Duplicate check in the plugin's own Product Code table.
            $duplicate = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT id FROM %i
                        WHERE product_code = %s AND status != 'deleted' AND (variation_id IS NULL OR variation_id != %d)
                        LIMIT 1",
                    $table,
                    $code,
                    $product->get_id()
                )
            );
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Duplicate check in the plugin's own Product Code table.
            $duplicate = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT id FROM %i
                        WHERE product_code = %s AND status != 'deleted' AND NOT (product_id = %d AND variation_id IS NULL)
                        LIMIT 1",
                    $table,
                    $code,
                    $product->get_id()
                )
            );
        }

        if ($duplicate) {
            return new WP_Error('esfw_bpe', __('Duplicate Product Code found. Please use a unique code.', 'elevatestore-for-woocommerce'));
        }

        return $code;
    }

    /* ------------------------------------------------------------------
            * Put one clean value on the product object (saved afterwards with save()).
            * ------------------------------------------------------------------ */
    private function apply_field($product, $key, $value)
    {
        switch ($key) {
            case 'name':
                $product->set_name($value);
                break;
            case 'status':
                $product->set_status($value);
                break;
            case 'sku':
                $product->set_sku($value);
                break;
            case 'regular_price':
                $product->set_regular_price($value);
                break;
            case 'sale_price':
                $product->set_sale_price($value);
                break;
            case 'cost_price':
                if ('' === $value) {
                    $product->delete_meta_data('_esfw_cost_price');
                } else {
                    $product->update_meta_data('_esfw_cost_price', $value);
                }
                break;
            case 'tax_class':
                $product->set_tax_class($value);
                break;
            case 'manage_stock':
                $product->set_manage_stock('yes' === $value);
                break;
            case 'stock_quantity':
                $product->set_stock_quantity('' === $value ? null : (int) $value);
                break;
            case 'stock_status':
                $product->set_stock_status($value);
                break;
            case 'backorders':
                $product->set_backorders($value);
                break;
            case 'low_stock_amount':
                $product->set_low_stock_amount('' === $value ? '' : (int) $value);
                break;
            case 'weight':
                $product->set_weight($value);
                break;
            case 'dimensions':
                $product->set_length($value[0]);
                $product->set_width($value[1]);
                $product->set_height($value[2]);
                break;
            case 'shipping_class':
                $term = '' === $value ? false : get_term_by('slug', $value, 'product_shipping_class');
                $product->set_shipping_class_id($term ? (int) $term->term_id : 0);
                break;
            case 'description':
                $product->set_description($value);
                break;
            case 'short_description':
                $product->set_short_description($value);
                break;
            case 'categories':
                $product->set_category_ids(array_map('absint', explode(',', $value)));
                break;
            case 'tags':
                $ids = [];

                foreach (array_filter(array_map('trim', explode(',', $value))) as $name) {
                    $term = get_term_by('name', $name, 'product_tag');

                    if ($term) {
                        $ids[] = (int) $term->term_id;
                        continue;
                    }

                    $new = wp_insert_term($name, 'product_tag');

                    if (!is_wp_error($new)) {
                        $ids[] = (int) $new['term_id'];
                    } elseif ('term_exists' === $new->get_error_code()) {
                        $ids[] = (int) $new->get_error_data();
                    }
                }

                $product->set_tag_ids(array_values(array_unique($ids)));
                break;
            case 'image':
                $product->set_image_id('' === $value ? '' : (int) $value);
                break;
        }
    }

    /* ------------------------------------------------------------------
            * Product Code table (shared with the Product Code module)
            * ------------------------------------------------------------------ */
    public static function get_code($product)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'esfw_product_codes';
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Checks whether the plugin's own table exists.
        if ($table !== $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table))) {
            return '';
        }

        if ($product->is_type('variation')) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads the plugin's own Product Code table.
            $code = $wpdb->get_var(
                $wpdb->prepare("SELECT product_code FROM %i WHERE variation_id = %d AND status != 'deleted'", $table, $product->get_id())
            );
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads the plugin's own Product Code table.
            $code = $wpdb->get_var(
                $wpdb->prepare("SELECT product_code FROM %i WHERE product_id = %d AND variation_id IS NULL AND status != 'deleted'", $table, $product->get_id())
            );
        }
        return (string) $code;
    }

    private function write_code($product, $code)
    {
        global $wpdb;

        $table        = $wpdb->prefix . 'esfw_product_codes';
        $is_variation = $product->is_type('variation');
        $id           = $product->get_id();

        // Same meaning as in the Product Code module: an empty code removes it (status "deleted").
        if ('' === $code) {
            if ($is_variation) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Updates the plugin's own Product Code table.
                $wpdb->query($wpdb->prepare("UPDATE %i SET status = 'deleted' WHERE variation_id = %d", $table, $id));
            } else {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Updates the plugin's own Product Code table.
                $wpdb->query($wpdb->prepare("UPDATE %i SET status = 'deleted' WHERE product_id = %d AND variation_id IS NULL", $table, $id));
            }

            return;
        }

        // The code column is UNIQUE, so a "deleted" row of another product that still
        // holds this code would block us. It is already removed, so clean it out.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Cleans an already removed code from the plugin's own table.
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM %i WHERE product_code = %s AND status = 'deleted'",
                $table,
                $code
            )
        );

        if ($is_variation) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads the plugin's own Product Code table.
            $existing = $wpdb->get_var($wpdb->prepare("SELECT id FROM %i WHERE variation_id = %d", $table, $id));
            $data     = [
                'product_code' => $code,
                'product_type' => 'variation',
                'sku'          => $product->get_sku('edit'),
                'status'       => 'active',
                'source'       => 'manual',
            ];

            if ($existing) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Updates the plugin's own Product Code table.
                $wpdb->update($table, $data, ['id' => (int) $existing]);
            } else {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Writes to the plugin's own Product Code table.
                $wpdb->insert($table, array_merge(['product_id' => $product->get_parent_id(), 'variation_id' => $id, 'created_by' => get_current_user_id()], $data));
            }

            return;
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads the plugin's own Product Code table.
        $existing = $wpdb->get_var($wpdb->prepare("SELECT id FROM %i WHERE product_id = %d AND variation_id IS NULL", $table, $id));
        $data     = [
            'product_code' => $code,
            'product_type' => $product->get_type(),
            'sku'          => $product->get_sku('edit'),
            'status'       => 'active',
            'source'       => 'manual',
        ];

        if ($existing) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Updates the plugin's own Product Code table.
            $wpdb->update($table, $data, ['id' => (int) $existing]);
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Writes to the plugin's own Product Code table.
            $wpdb->insert($table, array_merge(['product_id' => $id, 'created_by' => get_current_user_id()], $data));
        }
    }
}

    
    /* ==========================================================================
    * 4. ORDER STOCK: writes stock changes caused by orders to History
    * ========================================================================== */

/**
 * Bulk Product Editor: records stock changes made by orders.
 *
 * Before WooCommerce changes the stock of an order's products we note the
 * numbers (priority 1); after it has finished we look again (priority 99) and
 * write the difference to History as "System". Nothing changed = nothing written.
 *
 * @since 1.0.6
 */
class ESFW_BPE_Order_Stock
{
    /**
     * Stock numbers noted before the change: "order id:reason" => levels.
     */
    private $snapshots = [];

    public function __construct()
    {
        // WooCommerce hook => History reason.
        $hooks = [
            'woocommerce_payment_complete'        => 'order_placed',
            'woocommerce_order_status_completed'  => 'order_placed',
            'woocommerce_order_status_processing' => 'order_placed',
            'woocommerce_order_status_on-hold'    => 'order_placed',
            'woocommerce_order_status_cancelled'  => 'order_cancelled',
            'woocommerce_order_status_pending'    => 'order_cancelled',

        ];

        foreach ($hooks as $hook => $reason) {
            add_action($hook, function ($order_id) use ($reason) {
                $this->take_snapshot($order_id, $reason);
            }, 1, 1);

            add_action($hook, function ($order_id) use ($reason) {
                $this->record_changes($order_id, $reason);
            }, 99, 1);
        }


        // Refunds: WooCommerce tells us the old and the new stock of every item it puts back.
        add_action('woocommerce_restock_refunded_item', [$this, 'record_refund_restock'], 10, 5);
    }

    /**
     * A refunded item went back into stock: write it to History.
     */
    public function record_refund_restock($product_id, $old_stock, $new_stock, $order = null, $product = null)
    {
        if (!$product || !is_callable([$product, 'get_stock_managed_by_id'])) {
            return;
        }

        // A variation that leaves stock to its parent is counted on the parent.
        $managed_id = (int) $product->get_stock_managed_by_id();
        $own        = $product->is_type('variation') && $managed_id === (int) $product->get_id();

        ESFW_BPE_History::record(
            $own ? (int) $product->get_parent_id() : $managed_id,
            $own ? $managed_id : 0,
            'stock_quantity',
            (string) wc_stock_amount($old_stock),
            (string) wc_stock_amount($new_stock),
            'refunded',
            '',
            0
        );
    }

    /**
     * Stock quantity and status of every stock-managed product of an order.
     * A variation that leaves stock to its parent is counted on the parent.
     */
    private function levels($order)
    {
        $levels = [];

        foreach ($order->get_items() as $item) {
            if (!is_callable([$item, 'get_product'])) {
                continue;
            }

            $product = $item->get_product();

            if (!$product || !$product->managing_stock()) {
                continue;
            }

            $managed_id = (int) $product->get_stock_managed_by_id();
            $own        = $product->is_type('variation') && $managed_id === (int) $product->get_id();

            $levels[$managed_id] = [
                'product_id'   => $own ? (int) $product->get_parent_id() : $managed_id,
                'variation_id' => $own ? $managed_id : 0,
                'qty'          => get_post_meta($managed_id, '_stock', true),
                'status'       => get_post_meta($managed_id, '_stock_status', true),
            ];
        }

        return $levels;
    }

    private function take_snapshot($order_id, $reason, $overwrite = false)
    {
        $key = absint($order_id) . ':' . $reason;

        // An inner call of the same event must not replace the first (earlier) numbers.
        if (!$overwrite && isset($this->snapshots[$key])) {
            return;
        }

        $order = wc_get_order($order_id);

        if (!$order) {
            return;
        }

        $this->snapshots[$key] = $this->levels($order);
    }

    private function record_changes($order_id, $reason)
    {
        $key = absint($order_id) . ':' . $reason;

        if (!isset($this->snapshots[$key])) {
            return;
        }

        $before = $this->snapshots[$key];

        unset($this->snapshots[$key]);

        $order = wc_get_order($order_id);

        if (!$order) {
            return;
        }

        $after = $this->levels($order);

        foreach ($before as $managed_id => $old) {
            if (!isset($after[$managed_id])) {
                continue;
            }

            $new = $after[$managed_id];

            // record() writes nothing when old and new are the same.
            if ('' !== $old['qty'] && '' !== $new['qty']) {
                ESFW_BPE_History::record(
                    $old['product_id'],
                    $old['variation_id'],
                    'stock_quantity',
                    (string) wc_stock_amount($old['qty']),
                    (string) wc_stock_amount($new['qty']),
                    $reason,
                    '',
                    0
                );
            }

            if ('' !== $old['status'] && '' !== $new['status']) {
                ESFW_BPE_History::record(
                    $old['product_id'],
                    $old['variation_id'],
                    'stock_status',
                    $old['status'],
                    $new['status'],
                    $reason,
                    '',
                    0
                );
            }
        }
    }
}



    /* ==========================================================================
    * 5. BULK: Bulk Edit (preview and apply)
    * ========================================================================== */

/**
 * Bulk Product Editor: Bulk Edit.
 *
 * Preview checks the first products without saving. Apply saves in batches
 * with the same Saver as the table, under one History batch (reason "bulk").
 *
 * @since 1.0.6
 */
class ESFW_BPE_Bulk
{
    // Most products one Bulk Edit may touch.
    const MAX_TARGETS = 2000;

    const OPS = ['set', 'change', 'percent', 'replace', 'affix', 'copy', 'code'];

    // Which kinds of field an action can be used on.
    const OP_KINDS = [
        'set'     => ['number', 'text', 'list'],
        'change'  => ['number'],
        'percent' => ['number'],
        'replace' => ['text'],
        'affix'   => ['text'],
    ];

    // Whole numbers only.
    const INT_FIELDS = ['stock_quantity', 'low_stock_amount'];

    // Fields a variable product keeps itself (the rest are edited on its variations).
    const PARENT_LEVEL = ['name', 'image', 'status', 'categories', 'tags', 'brand', 'sku', 'product_code', 'description', 'short_description'];

    public function __construct()
    {
        add_action('wp_ajax_esfw_bpe_bulk_preview', [$this, 'ajax_preview']);
        add_action('wp_ajax_esfw_bpe_bulk_apply', [$this, 'ajax_apply']);
    }

    /* ------------------------------------------------------------------
        * Fields that can be bulk edited (and the choices of list fields)
        * ------------------------------------------------------------------ */
    public static function get_fields()
    {
        $registry = ESFW_Bulk_Product_Editor::get_field_registry();
        $options  = ESFW_BPE_Products::get_select_options();

        $kinds = [
            'name'             => 'text',
            'sku'              => 'text',
            'product_code'     => 'text',
            'regular_price'    => 'number',
            'sale_price'       => 'number',
            'cost_price'       => 'number',
            'stock_quantity'   => 'number',
            'low_stock_amount' => 'number',
            'weight'           => 'number',
            'status'           => 'list',
            'stock_status'     => 'list',
            'backorders'       => 'list',
            'tax_class'        => 'list',
            'shipping_class'   => 'list',
            'brand'            => 'list',
            'manage_stock'     => 'list',
        ];

        $fields = [];

        foreach ($kinds as $key => $kind) {
            if (!isset($registry[$key])) {
                continue;
            }

            if ($registry[$key]['requires_cost_module'] && !ESFW_Bulk_Product_Editor::is_cost_module_enabled()) {
                continue;
            }

            $choices = [];

            if ('list' === $kind) {
                $list = 'manage_stock' === $key
                    ? ['yes' => __('Yes', 'elevatestore-for-woocommerce'), 'no' => __('No', 'elevatestore-for-woocommerce')]
                    : (isset($options[$key]) ? $options[$key] : []);

                foreach ($list as $value => $label) {
                    $choices[] = ['value' => (string) $value, 'label' => (string) $label];
                }
            }

            $fields[$key] = ['label' => $registry[$key]['label'], 'kind' => $kind, 'choices' => $choices];
        }

        return $fields;
    }

    // What the browser needs to build the panel (printed as JSON on the panel).
    public static function get_config()
    {
        $fields = [];

        foreach (self::get_fields() as $key => $field) {
            $fields[] = ['key' => $key, 'label' => $field['label'], 'kind' => $field['kind'], 'choices' => $field['choices']];
        }

        return ['fields' => $fields, 'ops' => self::OP_KINDS];
    }

    /* ------------------------------------------------------------------
        * Request helpers
        * ------------------------------------------------------------------ */
    private static function guard()
    {
        check_ajax_referer('esfw_bpe_ajax', 'nonce');

        if (!ESFW_Bulk_Product_Editor::is_enabled() || !ESFW_Bulk_Product_Editor::can_edit()) {
            wp_send_json_error(['message' => __('You are not allowed to do this.', 'elevatestore-for-woocommerce')], 403);
        }

        $general = ESFW_Bulk_Product_Editor::get_settings('general');

        if ('yes' !== $general['bulk_editing']) {
            wp_send_json_error(['message' => __('Bulk editing is turned off in Settings.', 'elevatestore-for-woocommerce')], 403);
        }
    }

    private static function input($key)
    {
        check_ajax_referer('esfw_bpe_ajax', 'nonce');

        if (!isset($_POST[$key]) || !is_scalar($_POST[$key])) {
            return '';
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Raw text keeps spaces for find, replace, prefix and suffix; values are checked by the caller and clean_field().
        return (string) wp_unslash($_POST[$key]);
    }

    private static function read_ids()
    {
        $decoded = json_decode(self::input('ids'), true);

        return is_array($decoded) ? array_values(array_unique(array_filter(array_map('absint', $decoded)))) : [];
    }

    private static function read_filters()
    {
        return [
            'search'   => sanitize_text_field(self::input('search')),
            'category' => absint(self::input('category')),
            'type'     => sanitize_key(self::input('type')),
            'status'   => sanitize_key(self::input('status')),
            'stock'    => sanitize_key(self::input('stock')),
        ];
    }

    private static function error($message)
    {
        return new WP_Error('esfw_bpe', $message);
    }

    /**
     * Read and check the action. Returns a clean array, or a WP_Error with a message.
     */
    private static function parse_request()
    {
        $fields = self::get_fields();
        $op     = sanitize_key(self::input('op'));

        if (!in_array($op, self::OPS, true)) {
            return self::error(__('Choose an action.', 'elevatestore-for-woocommerce'));
        }

        $p    = ['op' => $op, 'field' => '', 'value' => '', 'find' => '', 'with' => '', 'prefix' => '', 'suffix' => '', 'from' => '', 'mode' => ''];
        $kind = '';

        if (isset(self::OP_KINDS[$op])) {
            $field = sanitize_key(self::input('field'));

            if (!isset($fields[$field]) || !in_array($fields[$field]['kind'], self::OP_KINDS[$op], true)) {
                return self::error(__('Choose a field this action can be used on.', 'elevatestore-for-woocommerce'));
            }

            $p['field'] = $field;
            $kind       = $fields[$field]['kind'];
        }

        $bad_number = __('Enter a valid number.', 'elevatestore-for-woocommerce');

        switch ($op) {
            case 'set':
                $value = trim(self::input('value'));

                if ('list' === $kind) {
                    if (!in_array($value, wp_list_pluck($fields[$p['field']]['choices'], 'value'), true)) {
                        return self::error(__('Choose a value from the list.', 'elevatestore-for-woocommerce'));
                    }
                } elseif ('number' === $kind && '' !== $value) {
                    $bad = in_array($p['field'], self::INT_FIELDS, true) ? !preg_match('/^-?\d+$/', $value) : !is_numeric($value);

                    if ($bad) {
                        return self::error($bad_number);
                    }
                }

                $p['value'] = $value;
                break;

            case 'change':
            case 'percent':
                $value = trim(self::input('value'));
                $bad   = ('change' === $op && in_array($p['field'], self::INT_FIELDS, true)) ? !preg_match('/^-?\d+$/', $value) : !is_numeric($value);

                if ($bad) {
                    return self::error($bad_number);
                }

                $p['value'] = $value;
                break;

            case 'replace':
                $p['find'] = self::input('find');
                $p['with'] = self::input('with');

                if ('' === $p['find']) {
                    return self::error(__('Enter the text to find.', 'elevatestore-for-woocommerce'));
                }

                break;

            case 'affix':
                $p['prefix'] = self::input('prefix');
                $p['suffix'] = self::input('suffix');

                if ('' === $p['prefix'] && '' === $p['suffix']) {
                    return self::error(__('Enter a prefix or a suffix.', 'elevatestore-for-woocommerce'));
                }

                break;

            case 'copy':
                $allowed = ['regular_price', 'sale_price', 'sku', 'product_code'];

                if (ESFW_Bulk_Product_Editor::is_cost_module_enabled()) {
                    $allowed[] = 'cost_price';
                }

                $from = sanitize_key(self::input('from'));
                $to   = sanitize_key(self::input('to'));

                if (!in_array($from, $allowed, true) || !in_array($to, $allowed, true) || $from === $to) {
                    return self::error(__('Choose two different fields to copy between.', 'elevatestore-for-woocommerce'));
                }

                $p['from']  = $from;
                $p['field'] = $to;
                break;

            case 'code':
                $mode = sanitize_key(self::input('mode'));

                if ('clear' !== $mode) {
                    return self::error(__('Product Code can only be cleared here. Use the Product Code module to generate codes.', 'elevatestore-for-woocommerce'));
                }

                $p['mode']  = $mode;
                $p['field'] = 'product_code';
                break;
        }

        return $p;
    }

    /**
     * The products the action will touch. A variable product is replaced by its
     * variations when the field lives on the variations (price, stock...).
     * Returns a list of ids, or a WP_Error.
     */
    private static function resolve_ids($field, $scope, $ids, $filters)
    {
        $max = self::MAX_TARGETS;

        $base = 'filter' === $scope ? ESFW_BPE_Products::filtered_ids($filters, $max + 1) : $ids;

        if (count($base) > $max) {
            return self::error(
                /* translators: %d: most products per bulk edit */
                sprintf(__('Too many products. A bulk edit can change %d products at most: narrow the filter.', 'elevatestore-for-woocommerce'), $max)
            );
        }

        if ($base) {
            update_meta_cache('post', $base);
        }

        $targets = [];

        foreach ($base as $id) {
            $product = wc_get_product($id);

            if (!$product) {
                continue;
            }

            if ($product->is_type('variable') && !in_array($field, self::PARENT_LEVEL, true)) {
                foreach ($product->get_children() as $child_id) {
                    $targets[(int) $child_id] = true;
                }
            } else {
                $targets[(int) $id] = true;
            }
        }

        $targets = array_keys($targets);

        if (count($targets) > $max) {
            return self::error(
                /* translators: %d: most products per bulk edit */
                sprintf(__('Too many products. A bulk edit can change %d products at most: narrow the filter.', 'elevatestore-for-woocommerce'), $max)
            );
        }

        return $targets;
    }

    /**
     * The new value of the field on one product.
     * Returns ['value' => ...] or ['same' => true] or ['skip' => message].
     */
    private static function compute($product, $p)
    {
        $field   = $p['field'];
        $current = ESFW_BPE_Saver::read_field($product, $field);

        switch ($p['op']) {
            case 'set':
                return ['value' => $p['value']];

            case 'change':
            case 'percent':
                if ('' === $current || !is_numeric($current)) {
                    return ['skip' => __('The current value is empty.', 'elevatestore-for-woocommerce')];
                }

                $new = 'change' === $p['op']
                    ? (float) $current + (float) $p['value']
                    : (float) $current * (1 + ((float) $p['value'] / 100));

                if (in_array($field, self::INT_FIELDS, true)) {
                    $new = (int) round($new);

                    if ('stock_quantity' === $field && $new < 0) {
                        return ['skip' => __('Stock would go below 0.', 'elevatestore-for-woocommerce')];
                    }

                    return ['value' => (string) $new];
                }

                if ($new < 0) {
                    return ['skip' => __('The result would be below 0.', 'elevatestore-for-woocommerce')];
                }

                $decimals = 'weight' === $field ? 3 : wc_get_price_decimals();

                return ['value' => (string) wc_format_decimal($new, $decimals, 'weight' === $field)];

            case 'replace':
                $new = str_replace($p['find'], $p['with'], (string) $current);

                return $new === (string) $current ? ['same' => true] : ['value' => $new];

            case 'affix':
                if ('' === (string) $current) {
                    return ['skip' => __('The current value is empty.', 'elevatestore-for-woocommerce')];
                }

                return ['value' => $p['prefix'] . $current . $p['suffix']];

            case 'copy':
                $source = ESFW_BPE_Saver::read_field($product, $p['from']);

                if ('' === (string) $source) {
                    return ['skip' => __('The source field is empty.', 'elevatestore-for-woocommerce')];
                }

                return ['value' => (string) $source];

            case 'code':
                if ('clear' === $p['mode']) {
                    return '' === (string) $current ? ['same' => true] : ['value' => ''];
                }

                // Codes are generated by the Product Code module, not here.
                return ['skip' => __('Use the Product Code module to generate codes.', 'elevatestore-for-woocommerce')];
        }

        return ['skip' => __('Unknown action.', 'elevatestore-for-woocommerce')];
    }

    /* ------------------------------------------------------------------
        * AJAX: preview (nothing is saved)
        * ------------------------------------------------------------------ */
    public function ajax_preview()
    {
        self::guard();

        $p = self::parse_request();

        if (is_wp_error($p)) {
            wp_send_json_error(['message' => $p->get_error_message()], 400);
        }

        $scope   = 'filter' === sanitize_key(self::input('scope')) ? 'filter' : 'selected';
        $targets = self::resolve_ids($p['field'], $scope, self::read_ids(), self::read_filters());

        if (is_wp_error($targets)) {
            wp_send_json_error(['message' => $targets->get_error_message()], 400);
        }

        if (!$targets) {
            wp_send_json_error(['message' => __('No products to edit.', 'elevatestore-for-woocommerce')], 400);
        }

        $registry = ESFW_Bulk_Product_Editor::get_field_registry();
        $label    = isset($registry[$p['field']]) ? $registry[$p['field']]['label'] : $p['field'];
        $saver    = new ESFW_BPE_Saver(false);
        $slice    = array_slice($targets, 0, 25);
        $sample   = [];

        update_meta_cache('post', $slice);

        foreach ($slice as $id) {
            $product = wc_get_product($id);

            if (!$product) {
                continue;
            }

            $calc   = self::compute($product, $p);
            $before = ESFW_BPE_Saver::read_field($product, $p['field']);

            if (isset($calc['skip'])) {
                $row = ['status' => 'skip', 'before' => $before, 'after' => '', 'note' => $calc['skip']];
            } elseif (isset($calc['same'])) {
                $row = ['status' => 'same', 'before' => $before, 'after' => $before, 'note' => ''];
            } else {
                $row = $saver->dry_run($product, $p['field'], $calc['value']);
            }

            $sample[] = [
                'name'   => $product->get_name(),
                'status' => $row['status'],
                'before' => ESFW_BPE_History::format_value($p['field'], $row['before']),
                'after'  => 'skip' === $row['status'] ? '' : ESFW_BPE_History::format_value($p['field'], $row['after']),
                'note'   => $row['note'],
            ];
        }

        wp_send_json_success([
            'total'       => count($targets),
            'ids'         => $targets,
            'sample'      => $sample,
            'field_label' => $label,
        ]);
    }

    /* ------------------------------------------------------------------
        * AJAX: apply one batch of products (the browser sends them in batches)
        * ------------------------------------------------------------------ */
    public function ajax_apply()
    {
        self::guard();

        $p = self::parse_request();

        if (is_wp_error($p)) {
            wp_send_json_error(['message' => $p->get_error_message()], 400);
        }

        $ids         = self::read_ids();
        $permissions = ESFW_Bulk_Product_Editor::get_settings('permissions');

        if (!$ids) {
            wp_send_json_error(['message' => __('No products to edit.', 'elevatestore-for-woocommerce')], 400);
        }

        if (count($ids) > (int) $permissions['batch_size']) {
            wp_send_json_error(['message' => __('Too many rows in one request.', 'elevatestore-for-woocommerce')], 400);
        }

        // One History batch for the whole bulk edit (the first request creates it).
        $batch_id = self::input('batch_id');

        if (!preg_match('/^BATCH-[A-Z0-9]{8}$/', $batch_id)) {
            $batch_id = ESFW_BPE_History::new_batch_id();
        }

        $saver    = new ESFW_BPE_Saver(false);
        $changed  = 0;
        $same     = 0;
        $skipped  = 0;
        $messages = [];

        update_meta_cache('post', $ids);

        foreach ($ids as $id) {
            $product = wc_get_product($id);

            if (!$product) {
                $skipped++;
                continue;
            }

            $calc = self::compute($product, $p);

            if (isset($calc['skip'])) {
                $skipped++;

                if (count($messages) < 10) {
                    $messages[] = $product->get_name() . ': ' . $calc['skip'];
                }

                continue;
            }

            if (isset($calc['same'])) {
                $same++;
                continue;
            }

            $result = $saver->save_row($id, [$p['field'] => $calc['value']], $batch_id, 'bulk', false);

            if (empty($result['ok'])) {
                $skipped++;

                if (count($messages) < 10) {
                    $messages[] = $product->get_name() . ': ' . implode(' ', $result['errors']);
                }

                continue;
            }

            if (!empty($result['changed'])) {
                $changed++;
            } else {
                $same++;
            }
        }

        wp_send_json_success([
            'batch_id' => $batch_id,
            'changed'  => $changed,
            'same'     => $same,
            'skipped'  => $skipped,
            'messages' => $messages,
        ]);
    }
}
