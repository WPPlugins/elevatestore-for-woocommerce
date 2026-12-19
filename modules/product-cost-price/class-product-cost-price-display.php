<?php

if (!defined('ABSPATH')) {
    exit;
}
/**
 * ElevateStore - Product Cost Price
 * Version: 1.0.6
 * Shows Product cost price and profit , margin , markup  details in WooCommerce.
 */

class ESFW_Product_Cost_Price_Display
{
    public function __construct()
    {
        // Do nothing when the module is switched off.
        if ('yes' !== get_option('esfw_enable_product_cost_price', 'no')) {
            return;
        }

        add_filter('manage_edit-product_columns', array($this, 'add_columns'), 20);
        add_action('manage_product_posts_custom_column', array($this, 'render_column'), 10, 2);
        add_action('admin_head-edit.php', array($this, 'print_column_css'));
        // ---- Orders ----
        if ('yes' === get_option('esfw_show_order_item_cost', 'no')) {
            add_action('woocommerce_admin_order_item_headers', array($this, 'order_item_cost_header'));
            add_action('woocommerce_admin_order_item_values', array($this, 'order_item_cost_value'), 10, 3);
        }

        add_action('woocommerce_admin_order_totals_after_total', array($this, 'render_order_totals'));

        // Orders list: HPOS and classic orders.
        add_filter('manage_woocommerce_page_wc-orders_columns', array($this, 'add_order_columns'), 20);
        add_action('manage_woocommerce_page_wc-orders_custom_column', array($this, 'render_order_column'), 10, 2);
        add_filter('manage_edit-shop_order_columns', array($this, 'add_order_columns'), 20);
        add_action('manage_shop_order_posts_custom_column', array($this, 'render_classic_order_column'), 10, 2);
        add_action('admin_head', array($this, 'print_order_css'));
        add_filter('woocommerce_hidden_order_itemmeta', array($this, 'hide_order_item_meta'));
    }


    /**
     * Add the enabled columns right after the Price column.
     */
    public function add_columns($columns)
    {
        $new_columns = array();

        foreach ($columns as $key => $label) {
            $new_columns[$key] = $label;

            if ('price' !== $key) {
                continue;
            }

            if ('yes' === get_option('esfw_show_cost_column', 'no')) {
                $new_columns['esfw_cost'] = esc_html__('Cost', 'elevatestore-for-woocommerce');
            }

            if ('yes' === get_option('esfw_show_gross_profit', 'no')) {
                $new_columns['esfw_gross_profit'] = esc_html__('Gross Profit', 'elevatestore-for-woocommerce');
            }

            if ('yes' === get_option('esfw_show_profit_margin', 'no')) {
                $new_columns['esfw_profit_margin'] = esc_html__('Profit Margin', 'elevatestore-for-woocommerce');
            }
        }

        return $new_columns;
    }

    /**
     * Print the value of one column for one product row.
     */
    public function render_column($column, $post_id)
    {
        if (!in_array($column, array('esfw_cost', 'esfw_gross_profit', 'esfw_profit_margin'), true)) {
            return;
        }

        $product = wc_get_product($post_id);

        if (!$product) {
            echo '&mdash;';
            return;
        }

        // One entry for a simple product, one per variation for a variable product.
        $list = $this->get_values_list($product);

        // Profit and margin need a selling price.
        if ('esfw_cost' !== $column) {
            $list = array_values(
                array_filter(
                    $list,
                    function ($item) {
                        return $item['price'] > 0;
                    }
                )
            );
        }

        if (empty($list)) {
            echo '&mdash;';
            return;
        }

        $decimals = (int) get_option('esfw_cost_decimals', 2);


        if ('esfw_cost' === $column) {
            echo wp_kses_post($this->money_range(array_column($list, 'cost'), $decimals));
            return;
        }

        if ('esfw_profit_margin' === $column) {
            echo esc_html($this->percent_range(array_column($list, 'margin')));
            return;
        }

        // Gross Profit column shows only the profit amount.
        echo wp_kses_post($this->money_range(array_column($list, 'profit'), $decimals));
    }

    /**
     * Values for a simple product, or for every variation that has a cost.
     */
    private function get_values_list($product)
    {
        if ($product->is_type('variable')) {
            if ('yes' !== get_option('esfw_enable_variation_cost', 'no')) {
                return array();
            }

            $list = array();

            foreach ($product->get_children() as $variation_id) {
                $variation = wc_get_product($variation_id);

                if (!$variation) {
                    continue;
                }

                $values = $this->get_values($variation);

                if (null !== $values) {
                    $list[] = $values;
                }
            }

            return $list;
        }

        $values = $this->get_values($product);

        return null === $values ? array() : array($values);
    }

    /**
     * "₹100.00" or, when variations differ, "₹100.00 – ₹150.00".
     */
    private function money_range($numbers, $decimals)
    {
        $min = min($numbers);
        $max = max($numbers);

        if (round($min, $decimals) === round($max, $decimals)) {
            return $this->format_money($min, $decimals);
        }

        return $this->format_money($min, $decimals) . ' &ndash; ' . $this->format_money($max, $decimals);
    }

    /**
     * "33.33%" or, when variations differ, "25.00% – 33.33%".
     */
    private function percent_range($numbers)
    {
        $min = $this->format_percent(min($numbers));
        $max = $this->format_percent(max($numbers));

        return $min === $max ? $min : $min . ' – ' . $max;
    }

    /**
     * Work out cost, price, profit, markup and margin for a product.
     *
     * Uses the same rules as the live preview on the product edit page:
     * - "Get Price Method" decides whether tax is added to price AND cost.
     * - The sale price is used when the product is on sale.
     *
     * @return array|null Null when no cost price is saved.
     */
    private function get_values($product)
    {
        $cost_meta = $product->get_meta('_esfw_cost_price', true);

        if ('' === $cost_meta || !is_numeric($cost_meta)) {
            return null;
        }

        $cost  = (float) $cost_meta;
        $price = (float) $product->get_price();

        $method        = get_option('esfw_get_price_method', 'excluding_tax');
        $entered_incl  = wc_prices_include_tax();
        $rate          = $this->get_tax_rate($product);

        if ('including_tax' === $method) {
            $price = $entered_incl ? $price : $price * (1 + $rate);
            $cost  = $cost * (1 + $rate);
        } else {
            $price = $entered_incl ? $price / (1 + $rate) : $price;
        }

        $profit = $price - $cost;

        return array(
            'cost'   => $cost,
            'price'  => $price,
            'profit' => $profit,
            'markup' => $cost > 0 ? ($profit / $cost) * 100 : 0,
            'margin' => $price > 0 ? ($profit / $price) * 100 : 0,
        );
    }

    /**
     * Tax rate for a product as a multiplier (0.10 = 10%).
     */
    private function get_tax_rate($product)
    {
        if (!wc_tax_enabled() || !$product->is_taxable()) {
            return 0;
        }

        $rates = WC_Tax::get_rates($product->get_tax_class());
        $taxes = WC_Tax::calc_tax(1000000, $rates, false);

        return array_sum($taxes) / 1000000;
    }

    /**
     * Money uses the Cost Decimals setting. Negative = loss.
     */
    private function format_money($amount, $decimals)
    {
        return wc_price($amount, array('decimals' => $decimals));
    }

    /**
     * Percentages always use 2 decimals.
     */
    private function format_percent($value)
    {
        return number_format((float) $value, 2, '.', '') . '%';
    }

    /**
     * Keep the new columns a sensible width.
     */
    public function print_column_css()
    {
        $screen = get_current_screen();

        if (!$screen || 'edit-product' !== $screen->id) {
            return;
        }

        echo '<style>
            .wp-list-table .column-esfw_cost,
            .wp-list-table .column-esfw_gross_profit,
            .wp-list-table .column-esfw_profit_margin { width: 9%; }
        </style>';
    }
   
/* ==================================================================
* ORDERS
* ================================================================*/

    /**
     * Cost of one unit for an order item.
     * Saved cost first, the product's current cost as a fallback for old orders.
     *
     * @return float|null Null when no cost is known.
     */

    private function get_order_item_unit_cost($item)
    {
        $saved   = $item->get_meta('_esfw_cost_price', true);
        $product = $item->get_product();
        $current = $product
            ? $product->get_meta('_esfw_cost_price', true)
            : '';


        if ('' !== $saved && is_numeric($saved)) {
            return (float) $saved;
        }

        if ('' !== $current && is_numeric($current)) {
            return (float) $current;
        }

        return null;
    }


    /**
     * Cost, revenue and profit of an order.
     *
     * Only items with a known cost are counted. Shipping and fees are not
     * included. Cancelled and failed orders return null.
     * "Get Price Method" decides whether tax is added to item total and cost.
     *
     * @return array|null Null when no item has a cost.
     */
    public function get_order_figures($order, $force_excluding = false)
    {
        if (!$order || in_array($order->get_status(), array('cancelled', 'failed'), true)) {
            return null;
        }

        $including = !$force_excluding && 'including_tax' === get_option('esfw_get_price_method', 'excluding_tax');

        $cost    = 0.0;
        $revenue = 0.0;
        $found   = false;

        foreach ($order->get_items('line_item') as $item_id => $item) {
            $unit_cost = $this->get_order_item_unit_cost($item);

            if (null === $unit_cost) {
                continue;
            }

            $found = true;

            $qty        = (float) $item->get_quantity();
            $total_orig = (float) $item->get_total();
            $tax_orig   = (float) $item->get_total_tax();

            // What has been refunded for this item (WooCommerce gives qty as a negative number).
            $refunded_total = (float) $order->get_total_refunded_for_item($item_id);
            $refunded_qty   = abs((float) $order->get_qty_refunded_for_item($item_id));
            // Tax refunded for this item. WooCommerce stores it per tax rate, as a negative number.
            $refunded_tax = 0.0;
            $item_taxes   = $item->get_taxes();

            if (!empty($item_taxes['total']) && is_array($item_taxes['total'])) {
                foreach (array_keys($item_taxes['total']) as $tax_id) {
                    $refunded_tax += (float) $order->get_tax_refunded_for_item($item_id, $tax_id);
                }
            }

            $refunded_tax = abs($refunded_tax);

            // Money kept and cost still carried, after refunds.
            $net_total = $total_orig - $refunded_total;
            $net_tax   = $tax_orig - $refunded_tax;
            $net_line  = $unit_cost * ($qty - $refunded_qty);

            if ($including) {
                $factor     = $total_orig > 0 ? 1 + ($tax_orig / $total_orig) : 1;
                $net_total += $net_tax;
                $net_line  *= $factor;
            }

            $revenue += $net_total;
            $cost    += $net_line;
        }

        if (!$found) {
            return null;
        }

        return array(
            'cost'    => $cost,
            'revenue' => $revenue,
            'profit'  => $revenue - $cost,
        );
    }

    /**
     * Profit in green, loss in red.
     */
    private function order_profit_html($profit)
    {
        $class = $profit < 0 ? 'esfw-order-loss' : 'esfw-order-profit';

        return '<span class="' . esc_attr($class) . '">'
            . $this->format_money($profit, (int) get_option('esfw_cost_decimals', 2))
            . '</span>';
    }

    /* ---- Order edit page ---- */

    public function order_item_cost_header()
    {
        echo '<th class="esfw-item-cost">' . esc_html__('Cost', 'elevatestore-for-woocommerce') . '</th>';
    }

    public function order_item_cost_value($product, $item, $item_id)
    {
        // Shipping, fee and refund rows need an empty cell to keep the table aligned.
        if (!($item instanceof WC_Order_Item_Product)) {
            echo '<td class="esfw-item-cost"></td>';
            return;
        }

        $unit_cost = $this->get_order_item_unit_cost($item);

        echo '<td class="esfw-item-cost" width="1%">';
        echo null === $unit_cost
            ? '&ndash;'
            : wp_kses_post($this->format_money($unit_cost, (int) get_option('esfw_cost_decimals', 2)));
        echo '</td>';
    }

    public function render_order_totals($order_id)
    {
        $show_cost   = 'yes' === get_option('esfw_show_order_total_cost', 'no');
        $show_profit = 'yes' === get_option('esfw_show_order_gross_profit', 'no');

        if (!$show_cost && !$show_profit) {
            return;
        }

        $figures = $this->get_order_figures(wc_get_order($order_id));

        if (!$figures) {
            return;
        }

        $decimals = (int) get_option('esfw_cost_decimals', 2);

        // Tell the user whether tax is part of these numbers.
        $suffix = 'including_tax' === get_option('esfw_get_price_method', 'excluding_tax')
            ? '<span class="esfw-tax-note">' . esc_html__('(incl. tax)', 'elevatestore-for-woocommerce') . '</span>'
            : '<span class="esfw-tax-note">' . esc_html__('(excl. tax)', 'elevatestore-for-woocommerce') . '</span>';
        // A negative profit is a loss, so name it that way.
        $profit_label = $figures['profit'] < 0
            ? esc_html__('Gross Loss', 'elevatestore-for-woocommerce')
            : esc_html__('Gross Profit', 'elevatestore-for-woocommerce');
        if ($show_cost) {
            echo '<tr><td class="label">' . esc_html__('Total Cost of Goods', 'elevatestore-for-woocommerce') . ' ' . wp_kses_post($suffix) . '</td>
    <td width="1%"></td>
    <td class="total">' . wp_kses_post($this->format_money($figures['cost'], $decimals)) . '</td></tr>';
        }

        if ($show_profit) {
            echo '<tr><td class="label">' . esc_html($profit_label) . ' ' . wp_kses_post($suffix) . '</td>
                <td width="1%"></td>
                <td class="total">' . wp_kses_post($this->order_profit_html($figures['profit'])) . '</td></tr>';
        }
    }

    /* ---- Orders list ---- */

    public function add_order_columns($columns)
    {
        $show_cost   = 'yes' === get_option('esfw_show_order_cost_column', 'no');
        $show_profit = 'yes' === get_option('esfw_show_order_profit_column', 'no');

        if (!$show_cost && !$show_profit) {
            return $columns;
        }

        $new = array();

        foreach ($columns as $key => $label) {
            $new[$key] = $label;

            if ('order_total' !== $key) {
                continue;
            }

            if ($show_cost) {
                $new['esfw_order_cost'] = esc_html__('Cost Total', 'elevatestore-for-woocommerce');
            }

            if ($show_profit) {
                $new['esfw_order_profit'] = esc_html__('Gross Profit', 'elevatestore-for-woocommerce');
            }
        }

        return $new;
    }

    /**
     * HPOS orders list. WooCommerce passes the order object.
     */
    public function render_order_column($column, $order)
    {
        if (!in_array($column, array('esfw_order_cost', 'esfw_order_profit'), true)) {
            return;
        }

        $figures = $this->get_order_figures($order);

        if (!$figures) {
            echo '&ndash;';
            return;
        }

        if ('esfw_order_cost' === $column) {
            echo wp_kses_post($this->format_money($figures['cost'], (int) get_option('esfw_cost_decimals', 2)));
            return;
        }

        echo wp_kses_post($this->order_profit_html($figures['profit']));
    }

    /**
     * Classic (post based) orders list. WooCommerce passes the post ID.
     */
    public function render_classic_order_column($column, $post_id)
    {
        $this->render_order_column($column, wc_get_order($post_id));
    }

    public function print_order_css()
    {
        echo '<style>
            .esfw-order-profit { color: #1a7f37; font-weight: 600; }
            .esfw-order-loss { color: #d63638; font-weight: 600; }
            .esfw-tax-note { color: #8c8f94; font-size: 11px; font-weight: 400; }
            .wp-list-table .column-esfw_order_cost,
            .wp-list-table .column-esfw_order_profit { width: 9%; }
            #woocommerce-order-items .esfw-item-cost { text-align: right; }
        </style>';
    }
    /**
     * Hide our internal cost meta from the order item in admin.
     */
    public function hide_order_item_meta($hidden)
    {
        $hidden[] = '_esfw_cost_price';

        return $hidden;
    }
}
