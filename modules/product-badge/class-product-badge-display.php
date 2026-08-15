<?php

if (!defined('ABSPATH')) {
    exit;
}

class ESFW_Product_Badge_Display
{

    /**
     * Constructor for the ESFW_Product_Badge_Display class.
     *
     * Initializes the class and sets up the necessary hooks for displaying
     * product badges on the cart and checkout pages.
     * @since 1.0.3
     */

    public function __construct()
    {
        if (get_option('esfw_product_badge') !== 'yes') {
            return;
        }

        if (get_option('esfw_badge_location_cart') === 'yes' || get_option('esfw_badge_location_checkout') === 'yes') {
            add_filter('woocommerce_cart_item_name', [$this, 'show_cart_item_badge'], 10, 2);
        }
    }

    /**
     * Append the product badge next to the item name on the cart and checkout pages.
     *
     * @param string $product_name
     * @param array $cart_item
     * @return string
     * @since 1.0.3
     */

    public function show_cart_item_badge($product_name, $cart_item)
    {
        if (is_cart() && get_option('esfw_badge_location_cart') !== 'yes') {
            return $product_name;
        }

        if (is_checkout() && get_option('esfw_badge_location_checkout') !== 'yes') {
            return $product_name;
        }

        if (!is_cart() && !is_checkout()) {
            return $product_name;
        }

        if (empty($cart_item['data']) || !$cart_item['data'] instanceof WC_Product) {
            return $product_name;
        }

        return $product_name . ESFW_Product_Badge::render_badges($cart_item['data'], 'inline');
    }
}
