<?php

if (!defined('ABSPATH')) {
    exit;
}

class ESFW_Product_Badge
{

    /**
     * Manual badge types selectable on the product/variation edit screen.
     * @since 1.0.3
     */

    const MANUAL_TYPES = ['none', 'sale', 'new', 'featured', 'bestseller', 'low_stock', 'custom'];

    /**
     * Automatic badge rules in priority order (first = highest priority).
     * The option suffix, default label and whether the rule depends on
     * computed/aggregated data ("dynamic") are listed together.
     * @since 1.0.3
     */

    const AUTOMATIC_RULES = [
        'sale'           => ['label' => 'Sale', 'dynamic' => false],
        'new_arrival'    => ['label' => 'New Arrival', 'dynamic' => false],
        'featured'       => ['label' => 'Featured', 'dynamic' => false],
        'best_seller'    => ['label' => 'Best Seller', 'dynamic' => true],
        'low_stock'      => ['label' => 'Low Stock', 'dynamic' => false],
        'out_of_stock'   => ['label' => 'Out of Stock', 'dynamic' => false],
        'limited_stock'  => ['label' => 'Limited Stock', 'dynamic' => false],
        'trending'       => ['label' => 'Trending', 'dynamic' => true],
        'recently_added' => ['label' => 'Recently Added', 'dynamic' => true],
        'popular'        => ['label' => 'Popular', 'dynamic' => true],
    ];

    /**
     * Groups badges that communicate the same meaning so only one per group
     * is ever shown at once (e.g. "New" and "New Arrival"). Keyed by
     * automatic rule / manual badge type, valued by a shared group name.
     * @since 1.0.3
     */

    const MEANING_GROUPS = [
        // 'sale', 'featured' and 'low_stock' are shared keys: the manual
        // badge type and the automatic rule use the same string for these.
        'sale'           => 'sale',
        'featured'       => 'featured',
        'low_stock'      => 'low_stock',
        // Manual-only vs. automatic-only keys that mean the same thing.
        'new'            => 'new',
        'new_arrival'    => 'new',
        'bestseller'     => 'bestseller',
        'best_seller'    => 'bestseller',
        // Remaining automatic-only rules.
        'out_of_stock'   => 'out_of_stock',
        'limited_stock'  => 'low_stock',
        'trending'       => 'trending',
        'recently_added' => 'recently_added',
        'popular'        => 'popular',
    ];

    /**
     * Supported badge shapes for the appearance settings. Every shape beyond
     * rectangle/pill/circle is rendered entirely via CSS (clip-path/gradient/
     * pseudo-elements) against the same markup, so no PHP/HTML changes are
     * needed to support them.
     * @since 1.0.3
     */

    const BADGE_SHAPES = [
        'rectangle',
        'rounded-rectangle',
        'pill',
        'circle',
        'ribbon',
        'corner-ribbon',
        'tag',
        'diamond',
        'hexagon',
        'flag',
        'outline',
        'glass',
    ];

    /**
     * Shapes with a small, fixed silhouette that can't grow to fit arbitrary
     * text without looking broken (unlike Pill/Rectangle/Ribbon, which grow
     * with the text). resolve_shape_for_text() falls these back to Pill once
     * the label is too long to read cleanly inside them.
     * @since 1.0.3
     */

    const COMPACT_SHAPES = ['circle', 'diamond', 'hexagon'];

    /**
     * Supported badge positions for the appearance settings.
     * @since 1.0.3
     */

    const BADGE_POSITIONS = ['top-left', 'top-right', 'bottom-left', 'bottom-right'];

    /**
     * Supported badge animations for the appearance settings.
     * @since 1.0.3
     */

    const BADGE_ANIMATIONS = ['none', 'fade', 'bounce', 'pulse'];

    /**
     * Badge size presets. Replaces the old raw Border Radius/Font Size/Padding
     * sliders: the user picks a size, the plugin derives sensible values so a
     * badge can't be misconfigured into looking broken.
     *
     * Values target a premium, clearly-visible badge rather than a thin label:
     * ~36-48px tall, 14-16px bold text, generous padding. Each shape's radius
     * is tuned separately (`pill_radius` grows with size like a real pill;
     * `rounded_radius`/`rect_radius` stay closer to fixed, modern-but-subtle
     * corner values) since a single radius doesn't suit every shape.
     * @since 1.0.3
     */

    const BADGE_SIZES = [
        'small'  => [
            'font_size'      => 14,
            'pad_v'          => 10,
            'pad_h'          => 18,
            'min_height'     => 36,
            'pill_radius'    => 18,
            'rounded_radius' => 10,
            'rect_radius'    => 3,
        ],
        'medium' => [
            'font_size'      => 15,
            'pad_v'          => 12,
            'pad_h'          => 22,
            'min_height'     => 42,
            'pill_radius'    => 22,
            'rounded_radius' => 12,
            'rect_radius'    => 4,
        ],
        'large'  => [
            'font_size'      => 16,
            'pad_v'          => 14,
            'pad_h'          => 28,
            'min_height'     => 48,
            'pill_radius'    => 26,
            'rounded_radius' => 14,
            'rect_radius'    => 5,
        ],
    ];

    /**
     * Supported badge content types: a colored text label, or an image.
     * @since 1.0.3
     */

    const BADGE_TYPES = ['text', 'image'];

    /**
     * Where the image comes from when Badge Type is "image".
     * @since 1.0.3
     */

    const IMAGE_SOURCES = ['builtin', 'custom'];

    /**
     * Display width presets for image badges.
     * @since 1.0.3
     */

    const IMAGE_WIDTHS = ['small', 'medium', 'large', 'auto'];

    /**
     * File extensions recognised when scanning assets/images/badges/ for the
     * built-in image library.
     * @since 1.0.3
     */

    const BUILTIN_IMAGE_EXTENSIONS = ['svg', 'png', 'webp', 'jpg', 'jpeg'];

    /**
     * Maps a badge's meaning (see MEANING_GROUPS) to the built-in image
     * filename that matches it semantically, so Image Badge mode
     * automatically shows the right picture per badge instead of repeating a
     * single generic image across every badge shown at once (which would
     * defeat the point of "respect multiple badge logic" once more than one
     * badge is visible).
     *
     * Meanings not listed here (e.g. free-form "Custom" manual text) fall
     * back to whichever image the admin picked in the built-in gallery
     * (`esfw_badge_builtin_image`). If one of these files is ever removed
     * from assets/images/badges/, get_builtin_image_url() simply returns ''
     * for it rather than erroring.
     * @since 1.0.3
     */

    const IMAGE_MEANING_MAP = [
        'sale'           => 'sale.svg',
        'new'            => 'new.svg',
        'bestseller'     => 'best-seller.svg',
        'trending'       => 'trending.svg',
        'low_stock'      => 'limited.svg',
        'featured'       => 'featured.svg',
        'popular'        => 'popular.svg',
        'out_of_stock'   => 'out-of-stock.svg',
        'recently_added' => 'coming-soon.svg',
    ];

    /**
     * Constructor to initialize hooks and actions.
     * @since 1.0.3
     */

    public function __construct()
    {
        // Settings are saved from the shared ESFW settings page regardless of whether the module is currently enabled.
        add_action('admin_init', [$this, 'save_settings']);

        if (get_option('esfw_product_badge') !== 'yes') {
            return;
        }

        // Manual badge field on the product edit screen (Simple, Variable, Grouped, External).
        add_action('woocommerce_product_options_inventory_product_data', [$this, 'add_field']);

        // Manual badge field on the variation edit screen.
        add_action('woocommerce_variation_options_pricing', [$this, 'add_variation_field'], 10, 3);

        // Save the manual badge field for the product edit screen.
        add_action('woocommerce_process_product_meta', [$this, 'save_field']);

        // Save the manual badge field for the variation edit screen.
        add_action('woocommerce_save_product_variation', [$this, 'save_variation_field'], 10, 2);

        // Add manual badge data to variation data for frontend display.
        add_filter('woocommerce_available_variation', [$this, 'add_variation_badge_data'], 10, 3);

        // Output the appearance CSS (colors, shape, position, animation, ...) as inline styles.
        add_action('wp_enqueue_scripts', [$this, 'enqueue_styles']);

        // Product page.
        if (get_option('esfw_badge_location_product') === 'yes') {
            add_action('woocommerce_before_single_product_summary', [$this, 'render_on_product_page'], 9);

            // Remove the default WooCommerce "Sale!" badge if the admin has chosen to show the Product Badge on the product page, since the ESFW badge replaces it.
            add_filter('woocommerce_sale_flash', '__return_false');
        }

        // Shop loop (archive, category, search, etc.).
        add_action('woocommerce_before_shop_loop_item_title', [$this, 'render_on_loop'], 9);

        // Related products, upsells, cross-sells.
        add_filter('upload_mimes', [$this, 'allow_svg_upload_mime']);

        // Fix the file type check for SVG uploads, since WordPress's fileinfo-based sniffing often misreports them as "text/xml" rather than "image/svg+xml".
        add_filter('wp_check_filetype_and_ext', [$this, 'fix_svg_filetype_check'], 10, 4);

        // Reject unsafe SVG uploads that contain <script> tags, inline event handlers, javascript: URIs, or <foreignObject> elements, which could allow arbitrary script execution.
        add_filter('wp_handle_upload_prefilter', [$this, 'reject_unsafe_svg_upload']);
    }

    /**
     * Save Product Badge settings posted from the shared ESFW settings page.
     * @since 1.0.3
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

        update_option('esfw_product_badge', isset($_POST['product_badge']) ? 'yes' : 'no');

        $esfw_toggle_fields = [
            'esfw_badge_enable_manual',
            'esfw_badge_enable_automatic',
            'esfw_badge_enable_custom_text',
            'esfw_badge_enable_dynamic',
            'esfw_badge_rule_sale',
            'esfw_badge_rule_new_arrival',
            'esfw_badge_rule_featured',
            'esfw_badge_rule_best_seller',
            'esfw_badge_rule_low_stock',
            'esfw_badge_rule_out_of_stock',
            'esfw_badge_rule_limited_stock',
            'esfw_badge_rule_trending',
            'esfw_badge_rule_recently_added',
            'esfw_badge_rule_popular',
            'esfw_badge_location_shop',
            'esfw_badge_location_category',
            'esfw_badge_location_product',
            'esfw_badge_location_search',
            'esfw_badge_location_related',
            'esfw_badge_location_upsells',
            'esfw_badge_location_cross_sells',
            'esfw_badge_location_cart',
            'esfw_badge_location_checkout',
            'esfw_badge_shadow',
            'esfw_badge_hide_mobile',
            'esfw_badge_hide_logged_out',
            'esfw_badge_hide_out_of_stock',
            'esfw_badge_show_multiple',
        ];

        foreach ($esfw_toggle_fields as $esfw_toggle_field) {
            update_option($esfw_toggle_field, isset($_POST[$esfw_toggle_field]) ? 'yes' : 'no');
        }

        update_option(
            'esfw_badge_text',
            isset($_POST['esfw_badge_text'])
                ? sanitize_text_field(wp_unslash($_POST['esfw_badge_text']))
                : 'Sale'
        );

        $esfw_color_fields = [
            'esfw_badge_bg_color'   => '#7c3aed',
            'esfw_badge_text_color' => '#ffffff',
        ];

        foreach ($esfw_color_fields as $esfw_option_name => $esfw_default_value) {
            $esfw_color = isset($_POST[$esfw_option_name])
                ? sanitize_hex_color(wp_unslash($_POST[$esfw_option_name]))
                : $esfw_default_value;

            update_option($esfw_option_name, $esfw_color ? $esfw_color : $esfw_default_value);
        }

        $esfw_shape = isset($_POST['esfw_badge_shape'])
            ? sanitize_key(wp_unslash($_POST['esfw_badge_shape']))
            : 'rounded-rectangle';

        update_option(
            'esfw_badge_shape',
            in_array($esfw_shape, self::BADGE_SHAPES, true) ? $esfw_shape : 'rounded-rectangle'
        );

        $esfw_position = isset($_POST['esfw_badge_position'])
            ? sanitize_key(wp_unslash($_POST['esfw_badge_position']))
            : 'top-left';

        update_option(
            'esfw_badge_position',
            in_array($esfw_position, self::BADGE_POSITIONS, true) ? $esfw_position : 'top-left'
        );

        $esfw_animation = isset($_POST['esfw_badge_animation'])
            ? sanitize_key(wp_unslash($_POST['esfw_badge_animation']))
            : 'none';

        update_option(
            'esfw_badge_animation',
            in_array($esfw_animation, self::BADGE_ANIMATIONS, true) ? $esfw_animation : 'none'
        );

        $esfw_size = isset($_POST['esfw_badge_size'])
            ? sanitize_key(wp_unslash($_POST['esfw_badge_size']))
            : 'medium';

        update_option(
            'esfw_badge_size',
            array_key_exists($esfw_size, self::BADGE_SIZES) ? $esfw_size : 'medium'
        );

        update_option(
            'esfw_badge_priority',
            isset($_POST['esfw_badge_priority']) ? min(10, max(1, absint($_POST['esfw_badge_priority']))) : 1
        );

        $esfw_badge_type = isset($_POST['esfw_badge_type'])
            ? sanitize_key(wp_unslash($_POST['esfw_badge_type']))
            : 'text';

        update_option(
            'esfw_badge_type',
            in_array($esfw_badge_type, self::BADGE_TYPES, true) ? $esfw_badge_type : 'text'
        );

        $esfw_image_source = isset($_POST['esfw_badge_image_source'])
            ? sanitize_key(wp_unslash($_POST['esfw_badge_image_source']))
            : 'builtin';

        update_option(
            'esfw_badge_image_source',
            in_array($esfw_image_source, self::IMAGE_SOURCES, true) ? $esfw_image_source : 'builtin'
        );

        $esfw_builtin_image = isset($_POST['esfw_badge_builtin_image'])
            ? sanitize_file_name(wp_unslash($_POST['esfw_badge_builtin_image']))
            : 'sale.svg';

        update_option(
            'esfw_badge_builtin_image',
            array_key_exists($esfw_builtin_image, self::get_builtin_images()) ? $esfw_builtin_image : 'sale.svg'
        );

        $esfw_custom_image_id = isset($_POST['esfw_badge_custom_image_id'])
            ? absint($_POST['esfw_badge_custom_image_id'])
            : 0;

        update_option(
            'esfw_badge_custom_image_id',
            ($esfw_custom_image_id && wp_attachment_is_image($esfw_custom_image_id)) ? $esfw_custom_image_id : 0
        );

        $esfw_image_width = isset($_POST['esfw_badge_image_width'])
            ? sanitize_key(wp_unslash($_POST['esfw_badge_image_width']))
            : 'medium';

        update_option(
            'esfw_badge_image_width',
            in_array($esfw_image_width, self::IMAGE_WIDTHS, true) ? $esfw_image_width : 'medium'
        );

        update_option('esfw_badge_schedule_enabled', isset($_POST['esfw_badge_schedule_enabled']) ? 'yes' : 'no');

        $esfw_schedule_start = isset($_POST['esfw_badge_schedule_start'])
            ? sanitize_text_field(wp_unslash($_POST['esfw_badge_schedule_start']))
            : '';

        update_option(
            'esfw_badge_schedule_start',
            self::sanitize_schedule_datetime($esfw_schedule_start)
        );

        $esfw_schedule_end = isset($_POST['esfw_badge_schedule_end'])
            ? sanitize_text_field(wp_unslash($_POST['esfw_badge_schedule_end']))
            : '';

        update_option(
            'esfw_badge_schedule_end',
            self::sanitize_schedule_datetime($esfw_schedule_end)
        );
    }

    /**
     * Validate a `<input type="datetime-local">` value ("Y-m-d\TH:i"), used
     * for the Badge Scheduling start/end fields. Anything that doesn't
     * round-trip through the expected format exactly is discarded rather
     * than guessed at.
     *
     * @param string $raw Raw, still-slashed POST value.
     * @return string Valid "Y-m-d\TH:i" string, or '' if empty/invalid.
     * @since 1.0.3
     */

    private static function sanitize_schedule_datetime($raw)
    {
        $raw = sanitize_text_field(wp_unslash($raw));

        if ($raw === '') {
            return '';
        }

        $date = DateTime::createFromFormat('Y-m-d\TH:i', $raw);

        return ($date && $date->format('Y-m-d\TH:i') === $raw) ? $raw : '';
    }

    /**
     * Add "svg" to the list of upload-able mime types, needed for the Custom
     * Upload badge image feature. WordPress excludes it by default because an
     * unsanitized SVG can carry an embedded <script>; reject_unsafe_svg_upload()
     * below is what actually keeps that safe, not this filter alone.
     *
     * @param array $mimes
     * @return array
     * @since 1.0.3
     */

    public function allow_svg_upload_mime($mimes)
    {
        $mimes['svg'] = 'image/svg+xml';

        return $mimes;
    }

    /**
     * WordPress's fileinfo-based mime sniffing frequently reports .svg files
     * as "text/xml" rather than "image/svg+xml", which then fails the exact
     * match wp_check_filetype_and_ext() normally requires and blocks the
     * upload even though the extension was just allowed above. This corrects
     * the detected type for .svg files specifically.
     *
     * @param array $data
     * @param string $file
     * @param string $filename
     * @param array $mimes
     * @return array
     * @since 1.0.3
     */

    public function fix_svg_filetype_check($data, $file, $filename, $mimes)
    {
        if (!empty($data['ext']) && !empty($data['type'])) {
            return $data;
        }

        $filetype = wp_check_filetype($filename, ['svg' => 'image/svg+xml']);

        if ($filetype['ext'] === 'svg') {
            $data['ext'] = 'svg';
            $data['type'] = 'image/svg+xml';
        }

        return $data;
    }

    /**
     * Basic SVG safety check: refuse to store any uploaded .svg file whose
     * contents contain a <script> tag, an inline event handler attribute, a
     * javascript: URI, or a <foreignObject> (all are ways to smuggle script
     * execution into an "image"). This is a blocklist, not a full sanitizer -
     * nothing is rewritten/stripped, matching files are simply rejected with
     * an error WordPress' uploader already knows how to display.
     *
     * At this early prefilter stage $file['type'] is still the client-supplied
     * mime type (unverified), so it's checked alongside the file's own
     * extension - relying on type alone would let a spoofed value skip the
     * scan for a file that is, in fact, an SVG.
     *
     * @param array $file Upload array as passed to wp_handle_upload_prefilter.
     * @return array
     * @since 1.0.3
     */

    public function reject_unsafe_svg_upload($file)
    {
        $looks_like_svg = $file['type'] === 'image/svg+xml'
            || strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) === 'svg';

        if (!$looks_like_svg) {
            return $file;
        }

        $contents = file_get_contents($file['tmp_name']);

        if ($contents === false) {
            $file['error'] = __('ElevateStore: could not read the uploaded file.', 'elevatestore-for-woocommerce');

            return $file;
        }

        if (preg_match('/<\s*script|on[a-z]+\s*=|javascript\s*:|<\s*foreignObject/i', $contents)) {
            $file['error'] = __('ElevateStore: this SVG file contains scripting and cannot be uploaded.', 'elevatestore-for-woocommerce');
        }

        return $file;
    }

    /**
     * Get the manual badge assigned to a product or variation.
     *
     * @param int $product_id
     * @param int|null $variation_id
     * @return array|null Array with 'badge_type' and 'custom_text' keys, or null if none is assigned.
     * @since 1.0.3
     */

    private static function get_manual_badge($product_id, $variation_id = null)
    {
        static $cache = [];

        $cache_key = $variation_id ? 'v' . $variation_id : 'p' . $product_id;

        if (array_key_exists($cache_key, $cache)) {
            return $cache[$cache_key];
        }

        global $wpdb;

        if ($variation_id) {
            $row = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT badge_type, custom_text
                    FROM {$wpdb->prefix}esfw_product_badges
                    WHERE variation_id = %d
                    AND status != %s",
                    $variation_id,
                    'deleted'
                ),
                ARRAY_A
            );
        } else {
            $row = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT badge_type, custom_text
                    FROM {$wpdb->prefix}esfw_product_badges
                    WHERE product_id = %d
                    AND variation_id IS NULL
                    AND status != %s",
                    $product_id,
                    'deleted'
                ),
                ARRAY_A
            );
        }

        $cache[$cache_key] = $row ? $row : null;

        return $cache[$cache_key];
    }

    /**
     * Save (upsert) the manual badge for a product or variation.
     *
     * @param int $product_id
     * @param int|null $variation_id
     * @param string $badge_type
     * @param string $custom_text
     * @since 1.0.3
     */

    private function save_manual_badge($product_id, $variation_id, $badge_type, $custom_text)
    {
        global $wpdb;
        $table = $wpdb->prefix . 'esfw_product_badges';

        if ($badge_type === 'none' || $badge_type === '') {
            $where = $variation_id
                ? ['variation_id' => $variation_id]
                : ['product_id' => $product_id, 'variation_id' => null];

            $wpdb->update($table, ['status' => 'deleted'], $where);

            return;
        }

        $existing_id = $variation_id
            ? $wpdb->get_var(
                $wpdb->prepare("SELECT id FROM {$wpdb->prefix}esfw_product_badges WHERE variation_id = %d", $variation_id)
            )
            : $wpdb->get_var(
                $wpdb->prepare("SELECT id FROM {$wpdb->prefix}esfw_product_badges WHERE product_id = %d AND variation_id IS NULL", $product_id)
            );

        $data = [
            'badge_type'  => $badge_type,
            'custom_text' => $custom_text,
            'status'      => 'active',
            'source'      => 'manual',
        ];

        if ($existing_id) {
            $wpdb->update(
                $table,
                $data,
                $variation_id ? ['variation_id' => $variation_id] : ['product_id' => $product_id, 'variation_id' => null]
            );
        } else {
            $wpdb->insert(
                $table,
                array_merge(
                    ['product_id' => $product_id, 'variation_id' => $variation_id],
                    $data,
                    ['created_by' => get_current_user_id()]
                )
            );
        }
    }

    /**
     * Add the manual badge field to the WooCommerce product edit screen.
     * Hooked to the Inventory tab (like the Product Code module) since it is
     * the only tab shown for every supported product type, including Grouped.
     * @since 1.0.3
     */

    public function add_field()
    {
        global $post;

        if (get_option('esfw_badge_enable_manual') !== 'yes') {
            return;
        }

        $badge = isset($post->ID) ? self::get_manual_badge($post->ID) : null;
        $type = $badge ? $badge['badge_type'] : 'none';
        $custom_text = $badge ? $badge['custom_text'] : '';

        woocommerce_wp_select([
            'id' => '_esfw_product_badge_type',
            'label' => __('Product Badge', 'elevatestore-for-woocommerce'),
            'value' => $type,
            'options' => $this->get_manual_type_labels(),
            'wrapper_class' => 'show_if_simple show_if_variable show_if_grouped show_if_external',
            'desc_tip' => true,
            'description' => __('Choose a badge to display for this product.', 'elevatestore-for-woocommerce'),
        ]);

        woocommerce_wp_text_input([
            'id' => '_esfw_product_badge_custom_text',
            'value' => $custom_text,
            'label' => __('Custom Badge Text', 'elevatestore-for-woocommerce'),
            'wrapper_class' => 'show_if_simple show_if_variable show_if_grouped show_if_external esfw-custom-badge-text-field',
            'desc_tip' => true,
            'description' => __('Shown only when "Custom" is selected above.', 'elevatestore-for-woocommerce'),
        ]);
    }

    /**
     * Add the manual badge field to the WooCommerce variation edit screen.
     *
     * @param int $loop
     * @param array $variation_data
     * @param WP_Post $variation
     * @since 1.0.3
     */

    public function add_variation_field($loop, $variation_data, $variation)
    {
        if (get_option('esfw_badge_enable_manual') !== 'yes') {
            return;
        }

        $variation_id = $variation->ID;
        $badge = self::get_manual_badge($variation->post_parent, $variation_id);
        $type = $badge ? $badge['badge_type'] : 'none';
        $custom_text = $badge ? $badge['custom_text'] : '';

        woocommerce_wp_select([
            'id' => '_esfw_variation_product_badge_type[' . $variation_id . ']',
            'label' => __('Product Badge', 'elevatestore-for-woocommerce'),
            'value' => $type,
            'options' => $this->get_manual_type_labels(),
            'wrapper_class' => 'form-row form-row-full',
        ]);

        woocommerce_wp_text_input([
            'id' => '_esfw_variation_product_badge_custom_text[' . $variation_id . ']',
            'value' => $custom_text,
            'label' => __('Custom Badge Text', 'elevatestore-for-woocommerce'),
            'wrapper_class' => 'form-row form-row-full esfw-custom-badge-text-field',
        ]);
    }

    /**
     * Get the translated labels for the manual badge type dropdown.
     * @return array
     * @since 1.0.3
     */

    private function get_manual_type_labels()
    {
        return [
            'none'       => __('None', 'elevatestore-for-woocommerce'),
            'sale'       => __('Sale', 'elevatestore-for-woocommerce'),
            'new'        => __('New', 'elevatestore-for-woocommerce'),
            'featured'   => __('Featured', 'elevatestore-for-woocommerce'),
            'bestseller' => __('Bestseller', 'elevatestore-for-woocommerce'),
            'low_stock'  => __('Low Stock', 'elevatestore-for-woocommerce'),
            'custom'     => __('Custom', 'elevatestore-for-woocommerce'),
        ];
    }

    /**
     * Save the manual badge field on the WooCommerce product edit screen.
     *
     * @param int $product_id
     * @since 1.0.3
     */

    public function save_field($product_id)
    {
        if (
            !isset($_POST['woocommerce_meta_nonce']) ||
            !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['woocommerce_meta_nonce'])), 'woocommerce_save_data')
        ) {
            return;
        }

        if (!current_user_can('edit_post', $product_id)) {
            return;
        }

        $type = isset($_POST['_esfw_product_badge_type'])
            ? sanitize_key(wp_unslash($_POST['_esfw_product_badge_type']))
            : 'none';

        if (!in_array($type, self::MANUAL_TYPES, true)) {
            $type = 'none';
        }

        $custom_text = isset($_POST['_esfw_product_badge_custom_text'])
            ? sanitize_text_field(wp_unslash($_POST['_esfw_product_badge_custom_text']))
            : '';

        $this->save_manual_badge($product_id, null, $type, $type === 'custom' ? $custom_text : '');
    }

    /**
     * Save the manual badge field on the WooCommerce variation edit screen.
     *
     * @param int $variation_id
     * @param int $i
     * @since 1.0.3
     */

    public function save_variation_field($variation_id, $i)
    {
        if (
            !isset($_POST['security']) ||
            !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['security'])), 'save-variations')
        ) {
            return;
        }

        if (!current_user_can('edit_products')) {
            return;
        }

        $product = wc_get_product($variation_id);

        if (!$product) {
            return;
        }

        $type = isset($_POST['_esfw_variation_product_badge_type'][$variation_id])
            ? sanitize_key(wp_unslash($_POST['_esfw_variation_product_badge_type'][$variation_id]))
            : 'none';

        if (!in_array($type, self::MANUAL_TYPES, true)) {
            $type = 'none';
        }

        $custom_text = isset($_POST['_esfw_variation_product_badge_custom_text'][$variation_id])
            ? sanitize_text_field(wp_unslash($_POST['_esfw_variation_product_badge_custom_text'][$variation_id]))
            : '';

        $this->save_manual_badge($product->get_parent_id(), $variation_id, $type, $type === 'custom' ? $custom_text : '');
    }

    /**
     * Add manual badge data to variation data so the frontend can swap the
     * badge in when a variation is selected.
     *
     * @param array $data
     * @param WC_Product $product
     * @param WC_Product_Variation $variation
     * @return array
     * @since 1.0.3
     */

    public function add_variation_badge_data($data, $product, $variation)
    {
        $data['esfw_badge_html'] = self::render_badges($variation, 'overlay');

        return $data;
    }

    /**
     * Get the average total sales across published products, used as the
     * "best seller" threshold. Cached in a transient to avoid an aggregate
     * query on every request.
     * @return float
     * @since 1.0.3
     */

    private static function get_average_total_sales()
    {
        $average = get_transient('esfw_badge_avg_total_sales');

        if ($average !== false) {
            return (float) $average;
        }

        global $wpdb;

        $average = (float) $wpdb->get_var(
            "SELECT AVG(meta_value + 0)
            FROM {$wpdb->postmeta} pm
            INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
            WHERE pm.meta_key = '_total_sales'
            AND p.post_type = 'product'
            AND p.post_status = 'publish'"
        );

        set_transient('esfw_badge_avg_total_sales', $average, HOUR_IN_SECONDS);

        return $average;
    }

    /**
     * Get the IDs of the top-selling published products (by total sales),
     * used for both the "Popular" rule and, when no analytics data is
     * available, the "Trending" rule. Cached in a transient.
     * @return int[]
     * @since 1.0.3
     */

    private static function get_top_selling_product_ids()
    {
        $ids = get_transient('esfw_badge_top_selling_ids');

        if ($ids !== false) {
            return $ids;
        }

        global $wpdb;

        $ids = $wpdb->get_col(
            "SELECT p.ID
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_total_sales'
            WHERE p.post_type = 'product'
            AND p.post_status = 'publish'
            AND pm.meta_value + 0 > 0
            ORDER BY pm.meta_value + 0 DESC
            LIMIT 10"
        );

        $ids = array_map('absint', $ids);

        set_transient('esfw_badge_top_selling_ids', $ids, HOUR_IN_SECONDS);

        return $ids;
    }

    /**
     * Get the IDs of products with the most recent sales (last 30 days) using
     * WooCommerce Analytics' order product lookup table, when it exists.
     * Falls back to the total-sales based list otherwise. Cached in a transient.
     * @return int[]
     * @since 1.0.3
     */

    private static function get_trending_product_ids()
    {
        $ids = get_transient('esfw_badge_trending_ids');

        if ($ids !== false) {
            return $ids;
        }

        global $wpdb;

        $lookup_table = $wpdb->prefix . 'wc_order_product_lookup';

        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $lookup_table)) !== $lookup_table) {
            $ids = self::get_top_selling_product_ids();
        } else {
            $ids = $wpdb->get_col(
                $wpdb->prepare(
                    "SELECT product_id
                    FROM {$wpdb->prefix}wc_order_product_lookup
                    WHERE date_created >= %s
                    GROUP BY product_id
                    ORDER BY SUM(product_qty) DESC
                    LIMIT 10",
                    gmdate('Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS)
                )
            );

            $ids = array_map('absint', $ids);
        }

        set_transient('esfw_badge_trending_ids', $ids, HOUR_IN_SECONDS);

        return $ids;
    }

    /**
     * Get the IDs of the most recently published products. Cached in a transient.
     * @return int[]
     * @since 1.0.3
     */

    private static function get_recently_added_product_ids()
    {
        $ids = get_transient('esfw_badge_recent_ids');

        if ($ids !== false) {
            return $ids;
        }

        global $wpdb;

        $ids = $wpdb->get_col(
            "SELECT ID
            FROM {$wpdb->posts}
            WHERE post_type = 'product'
            AND post_status = 'publish'
            ORDER BY post_date DESC
            LIMIT 10"
        );

        $ids = array_map('absint', $ids);

        set_transient('esfw_badge_recent_ids', $ids, HOUR_IN_SECONDS);

        return $ids;
    }

    /**
     * Evaluate the automatic badge rules for a product.
     *
     * @param WC_Product $product
     * @return array List of ['rule' => key, 'text' => label] entries.
     * @since 1.0.3
     */

    private static function get_automatic_badges($product)
    {
        if (get_option('esfw_badge_enable_automatic') !== 'yes') {
            return [];
        }

        $dynamic_enabled = get_option('esfw_badge_enable_dynamic') === 'yes';
        $product_id = $product->get_id();
        $badges = [];

        foreach (self::AUTOMATIC_RULES as $rule => $config) {
            if (get_option('esfw_badge_rule_' . $rule) !== 'yes') {
                continue;
            }

            if ($config['dynamic'] && !$dynamic_enabled) {
                continue;
            }

            if (!self::rule_matches($rule, $product, $product_id)) {
                continue;
            }

            $label = $config['label'];

            if ($rule === 'sale') {
                $label = get_option('esfw_badge_text', 'Sale');
            }

            $badges[] = ['rule' => $rule, 'text' => $label, 'meaning' => self::MEANING_GROUPS[$rule]];
        }

        return $badges;
    }

    /**
     * Check whether a single automatic badge rule matches a product.
     *
     * @param string $rule
     * @param WC_Product $product
     * @param int $product_id
     * @return bool
     * @since 1.0.3
     */

    private static function rule_matches($rule, $product, $product_id)
    {
        switch ($rule) {
            case 'sale':
                return $product->is_on_sale();

            case 'new_arrival':
                $published = get_post_time('U', true, $product_id);

                return $published && (time() - $published) <= 30 * DAY_IN_SECONDS;

            case 'featured':
                return $product->is_featured();

            case 'best_seller':
                $total_sales = (float) $product->get_total_sales();

                return $total_sales > 0 && $total_sales > self::get_average_total_sales();

            case 'low_stock':
                if (!$product->managing_stock() || !$product->is_in_stock()) {
                    return false;
                }

                $quantity = $product->get_stock_quantity();

                return $quantity !== null && $quantity <= wc_get_low_stock_amount($product);

            case 'out_of_stock':
                return $product->get_stock_status() === 'outofstock';

            case 'limited_stock':
                if (!$product->managing_stock() || !$product->is_in_stock()) {
                    return false;
                }

                $quantity = $product->get_stock_quantity();
                $threshold = (int) apply_filters('esfw_badge_limited_stock_threshold', 10);

                return $quantity !== null && $quantity > 0 && $quantity <= $threshold;

            case 'trending':
                return in_array($product_id, self::get_trending_product_ids(), true);

            case 'recently_added':
                return in_array($product_id, self::get_recently_added_product_ids(), true);

            case 'popular':
                return in_array($product_id, self::get_top_selling_product_ids(), true);
        }

        return false;
    }

    /**
     * Get the display priority for a badge (lower number = shown first).
     *
     * @param string $rule 'manual' or one of the automatic rule keys.
     * @return int
     * @since 1.0.3
     */

    private static function get_priority($rule)
    {
        if ($rule === 'manual') {
            return (int) get_option('esfw_badge_priority', 1);
        }

        $position = array_search($rule, array_keys(self::AUTOMATIC_RULES), true);

        return $position === false ? 20 : $position + 2;
    }

    /**
     * Get the manual badge entry for a product, if one is assigned and enabled.
     *
     * @param WC_Product $product
     * @return array|null Entry with 'rule', 'text' and 'meaning' keys, or null.
     * @since 1.0.3
     */

    private static function get_manual_badge_entry($product)
    {
        if (get_option('esfw_badge_enable_manual') !== 'yes') {
            return null;
        }

        $variation_id = $product->is_type('variation') ? $product->get_id() : null;
        $parent_id = $variation_id ? $product->get_parent_id() : $product->get_id();
        $manual = self::get_manual_badge($parent_id, $variation_id);

        if (!$manual || $manual['badge_type'] === 'none') {
            return null;
        }

        if ($manual['badge_type'] === 'custom') {
            if (get_option('esfw_badge_enable_custom_text') !== 'yes' || empty($manual['custom_text'])) {
                return null;
            }

            return [
                'rule'    => 'manual',
                'text'    => $manual['custom_text'],
                // Custom text is free-form, so treat each distinct text as its own meaning.
                'meaning' => 'custom_' . md5($manual['custom_text']),
            ];
        }

        $labels = [
            'sale'       => get_option('esfw_badge_text', 'Sale'),
            'new'        => __('New', 'elevatestore-for-woocommerce'),
            'featured'   => __('Featured', 'elevatestore-for-woocommerce'),
            'bestseller' => __('Bestseller', 'elevatestore-for-woocommerce'),
            'low_stock'  => __('Low Stock', 'elevatestore-for-woocommerce'),
        ];

        return [
            'rule'    => 'manual',
            'text'    => isset($labels[$manual['badge_type']]) ? $labels[$manual['badge_type']] : $manual['badge_type'],
            'meaning' => isset(self::MEANING_GROUPS[$manual['badge_type']]) ? self::MEANING_GROUPS[$manual['badge_type']] : $manual['badge_type'],
        ];
    }

    /**
     * Remove badges that communicate the same meaning as one already kept,
     * keeping the first (i.e. highest priority, assuming a sorted list) entry
     * per meaning group.
     *
     * @param array $badges
     * @return array
     * @since 1.0.3
     */

    private static function dedupe_by_meaning($badges)
    {
        $seen = [];
        $deduped = [];

        foreach ($badges as $badge) {
            if (in_array($badge['meaning'], $seen, true)) {
                continue;
            }

            $seen[] = $badge['meaning'];
            $deduped[] = $badge;
        }

        return $deduped;
    }

    /**
     * Parse a stored "Y-m-d\TH:i" schedule value into a Unix timestamp.
     *
     * The value is deliberately parsed as UTC (not the server's default PHP
     * timezone) so it lines up with current_time('U'), which returns the
     * site's configured local time expressed as if it were UTC. This is the
     * standard WordPress trick for comparing wall-clock local times without
     * fighting PHP's own default timezone.
     *
     * @param string $value "Y-m-d\TH:i" string, or '' for "not set".
     * @return int|null Timestamp, or null if not set/invalid.
     * @since 1.0.3
     */

    private static function schedule_timestamp($value)
    {
        if ($value === '') {
            return null;
        }

        $date = DateTime::createFromFormat('Y-m-d\TH:i', $value, new DateTimeZone('UTC'));

        return $date ? $date->getTimestamp() : null;
    }

    /**
     * Whether the current moment (in the site's configured timezone) falls
     * within the configured Badge Scheduling window. Always true when
     * scheduling is disabled, when no dates are set, or once a bound is
     * reached with the other bound left blank (open-ended start/end).
     * @return bool
     * @since 1.0.3
     */

    private static function is_within_schedule()
    {
        if (get_option('esfw_badge_schedule_enabled') !== 'yes') {
            return true;
        }

        $now = (int) current_time('U');
        $start = self::schedule_timestamp(get_option('esfw_badge_schedule_start', ''));
        $end = self::schedule_timestamp(get_option('esfw_badge_schedule_end', ''));

        if ($start !== null && $now < $start) {
            return false;
        }

        if ($end !== null && $now > $end) {
            return false;
        }

        return true;
    }

    /**
     * Get the current Badge Scheduling status, for the admin "Live Status" indicator.
     *
     * @return string 'active', 'scheduled' (start date not reached yet), or 'expired'.
     * @since 1.0.3
     */

    public static function get_schedule_status()
    {
        if (get_option('esfw_badge_schedule_enabled') !== 'yes') {
            return 'active';
        }

        $now = (int) current_time('U');
        $start = self::schedule_timestamp(get_option('esfw_badge_schedule_start', ''));
        $end = self::schedule_timestamp(get_option('esfw_badge_schedule_end', ''));

        if ($start !== null && $now < $start) {
            return 'scheduled';
        }

        if ($end !== null && $now > $end) {
            return 'expired';
        }

        return 'active';
    }

    /**
     * Resolve the final list of badges to display for a product.
     *
     * Rendering rules (see module docs):
     * 1. A manual badge always takes priority over automatic badges, unless
     *    "Show Multiple Badges" is enabled, in which case both may appear.
     * 2. With no manual badge, only the highest priority automatic badge is
     *    shown, unless "Show Multiple Badges" is enabled.
     * 3. When multiple badges are shown, they are sorted by priority and
     *    badges with duplicate meanings (e.g. "New" and "New Arrival") are
     *    collapsed to a single badge.
     *
     * @param WC_Product $product
     * @return array List of ['rule' => key, 'text' => label, 'meaning' => group] entries.
     * @since 1.0.3
     */

    public static function get_badges_for_product($product)
    {
        if (!$product instanceof WC_Product || get_option('esfw_product_badge') !== 'yes') {
            return [];
        }

        if (!self::is_within_schedule()) {
            return [];
        }

        if (get_option('esfw_badge_hide_out_of_stock') === 'yes' && $product->get_stock_status() === 'outofstock') {
            return [];
        }

        if (get_option('esfw_badge_hide_logged_out') === 'yes' && !is_user_logged_in()) {
            return [];
        }

        $manual_badge = self::get_manual_badge_entry($product);
        $show_multiple = get_option('esfw_badge_show_multiple') === 'yes';

        // Rule 1: a manual badge alone is shown unless multiple badges are allowed.
        if ($manual_badge && !$show_multiple) {
            return [$manual_badge];
        }

        $automatic_badges = self::get_automatic_badges($product);

        // Rule 2: no manual badge, only the highest priority automatic badge is shown.
        if (!$manual_badge && !$show_multiple) {
            if (empty($automatic_badges)) {
                return [];
            }

            usort($automatic_badges, function ($a, $b) {
                return self::get_priority($a['rule']) <=> self::get_priority($b['rule']);
            });

            return [$automatic_badges[0]];
        }

        $badges = $manual_badge ? array_merge([$manual_badge], $automatic_badges) : $automatic_badges;

        if (empty($badges)) {
            return [];
        }

        usort($badges, function ($a, $b) {
            return self::get_priority($a['rule']) <=> self::get_priority($b['rule']);
        });

        return self::dedupe_by_meaning($badges);
    }

    /**
     * Circle/Diamond/Hexagon are fixed small silhouettes, so they only read
     * cleanly with a short, single-word label; anything longer falls back to
     * Pill, which handles arbitrary-length single-line text gracefully. This
     * keeps those shapes from ever producing broken/wrapped badge text.
     *
     * @param string $shape Configured shape option.
     * @param string $text Badge text that will be rendered.
     * @return string Shape to actually use for this badge.
     * @since 1.0.3
     */

    private static function resolve_shape_for_text($shape, $text)
    {
        if (!in_array($shape, self::COMPACT_SHAPES, true)) {
            return $shape;
        }

        $text = trim($text);

        return (strlen($text) > 8 || strpos($text, ' ') !== false) ? 'pill' : $shape;
    }

    /**
     * Build the badge HTML for a product.
     *
     * @param WC_Product $product
     * @param string $context 'overlay' (product page/loop thumbnails) or 'inline' (cart/checkout).
     * @return string
     * @since 1.0.3
     */

    public static function render_badges($product, $context = 'overlay')
    {
        $badges = self::get_badges_for_product($product);

        if (empty($badges)) {
            return '';
        }

        if (get_option('esfw_badge_type', 'text') === 'image') {
            return self::render_image_badges($badges, $context);
        }

        $shape = get_option('esfw_badge_shape', 'rounded-rectangle');
        $animation = get_option('esfw_badge_animation', 'none');
        $shadow = get_option('esfw_badge_shadow') === 'yes';
        $hide_mobile = get_option('esfw_badge_hide_mobile') === 'yes';

        $spans = '';

        foreach ($badges as $badge) {
            $classes = ['esfw-product-badge'];
            $classes[] = 'esfw-badge-shape-' . self::resolve_shape_for_text($shape, $badge['text']);

            if ($animation !== 'none') {
                $classes[] = 'esfw-badge-anim-' . $animation;
            }

            if ($shadow) {
                $classes[] = 'esfw-badge-shadow';
            }

            if ($hide_mobile) {
                $classes[] = 'esfw-badge-hide-mobile';
            }

            $spans .= '<span class="' . esc_attr(implode(' ', $classes)) . '">' . esc_html($badge['text']) . '</span>';
        }

        if ($context !== 'overlay') {
            return '<span class="esfw-product-badge-inline">' . $spans . '</span>';
        }

        $position = get_option('esfw_badge_position', 'top-left');

        return '<div class="esfw-badge-position-wrap esfw-badge-pos-' . esc_attr($position) . '">' . $spans . '</div>';
    }

    /**
     * Get the URL of the admin-uploaded custom badge image, if one is set and
     * still a valid attachment. Cached per-request (a single static value,
     * not keyed) since there is only ever one custom image for the whole
     * site, so every product in a loop can safely share the same lookup.
     * @return string
     * @since 1.0.3
     */

    private static function get_custom_image_url()
    {
        static $url = null;

        if ($url !== null) {
            return $url;
        }

        $attachment_id = absint(get_option('esfw_badge_custom_image_id', 0));
        $url = $attachment_id ? (string) wp_get_attachment_image_url($attachment_id, 'medium') : '';

        return $url;
    }

    /**
     * Scan assets/images/badges/ and return every image found there, keyed
     * by filename. This is what the admin gallery picker and the
     * filename-based option validation both use, so dropping a new file
     * (e.g. flash-sale.svg) into that folder makes it available everywhere
     * with no code change. Cached per-request (the filesystem is only ever
     * read once per request no matter how many products/badges use it).
     *
     * @return array Filename => display label.
     * @since 1.0.3
     */

    public static function get_builtin_images()
    {
        static $images = null;

        if ($images !== null) {
            return $images;
        }

        $images = [];
        $files = glob(ESFW_PATH . 'assets/images/badges/*');

        if (!$files) {
            return $images;
        }

        natsort($files);

        foreach ($files as $file) {
            if (!is_file($file)) {
                continue;
            }

            $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));

            if (!in_array($extension, self::BUILTIN_IMAGE_EXTENSIONS, true)) {
                continue;
            }

            $filename = basename($file);
            $images[$filename] = self::filename_to_label($filename);
        }

        return $images;
    }

    /**
     * Turn a badge image filename into a human-readable label for the
     * gallery picker, e.g. "best-seller.svg" -> "Best Seller".
     *
     * @param string $filename
     * @return string
     * @since 1.0.3
     */

    private static function filename_to_label($filename)
    {
        $name = pathinfo($filename, PATHINFO_FILENAME);
        $name = str_replace(['-', '_'], ' ', $name);

        return ucwords(trim($name));
    }

    /**
     * Get the URL of a built-in badge image. These are static files shipped
     * with the plugin, so beyond the cached directory listing above this is
     * a plain string build - safe to call for every badge on every product
     * in a loop.
     *
     * @param string $filename Filename from self::get_builtin_images().
     * @return string
     * @since 1.0.3
     */

    private static function get_builtin_image_url($filename)
    {
        if (!isset(self::get_builtin_images()[$filename])) {
            return '';
        }

        return ESFW_URL . 'assets/images/badges/' . $filename;
    }

    /**
     * Get the built-in image URL that matches a badge's meaning, falling back
     * to the admin's chosen default (from the built-in image gallery) for
     * meanings without a specific match (e.g. free-form "Custom" manual text).
     *
     * @param string $meaning One of the self::MEANING_GROUPS values.
     * @return string
     * @since 1.0.3
     */

    private static function get_builtin_image_url_for_meaning($meaning)
    {
        $filename = isset(self::IMAGE_MEANING_MAP[$meaning])
            ? self::IMAGE_MEANING_MAP[$meaning]
            : get_option('esfw_badge_builtin_image', 'sale.svg');

        return self::get_builtin_image_url($filename);
    }

    /**
     * Build the badge markup for Image Badge mode: one <img> per resolved
     * badge instead of a colored text span, but still wrapped in the same
     * position/inline containers so location, priority, multiple-badge
     * spacing, hide-on-mobile, etc. all keep working unchanged.
     *
     * @param array $badges Output of get_badges_for_product().
     * @param string $context 'overlay' or 'inline'.
     * @return string
     * @since 1.0.3
     */

    private static function render_image_badges($badges, $context)
    {
        $source = get_option('esfw_badge_image_source', 'builtin');
        $custom_url = $source === 'custom' ? self::get_custom_image_url() : '';

        if ($source === 'custom' && $custom_url === '') {
            return '';
        }

        $width_class = 'esfw-badge-image-' . get_option('esfw_badge_image_width', 'medium');
        $animation = get_option('esfw_badge_animation', 'none');
        $shadow = get_option('esfw_badge_shadow') === 'yes';
        $hide_mobile = get_option('esfw_badge_hide_mobile') === 'yes';

        $items = '';

        foreach ($badges as $badge) {
            $url = $source === 'custom' ? $custom_url : self::get_builtin_image_url_for_meaning($badge['meaning']);

            if ($url === '') {
                continue;
            }

            $classes = ['esfw-product-badge-image', $width_class];

            if ($animation !== 'none') {
                $classes[] = 'esfw-badge-anim-' . $animation;
            }

            if ($shadow) {
                $classes[] = 'esfw-badge-shadow';
            }

            if ($hide_mobile) {
                $classes[] = 'esfw-badge-hide-mobile';
            }

            $items .= '<img src="' . esc_url($url) . '" alt="' . esc_attr($badge['text']) . '" loading="lazy" class="' . esc_attr(implode(' ', $classes)) . '">';
        }

        if ($items === '') {
            return '';
        }

        if ($context !== 'overlay') {
            return '<span class="esfw-product-badge-inline">' . $items . '</span>';
        }

        $position = get_option('esfw_badge_position', 'top-left');

        return '<div class="esfw-badge-position-wrap esfw-badge-pos-' . esc_attr($position) . '">' . $items . '</div>';
    }

    /**
     * Render badges on the single product page.
     * @since 1.0.3
     */

    public function render_on_product_page()
    {
        global $product;

        if (!$product instanceof WC_Product) {
            return;
        }

        if ($product->is_type('variable')) {
            $parent_html = self::render_badges($product, 'overlay');

            echo '<div id="esfw-variation-badge"' . (empty($parent_html) ? ' style="display:none;"' : '') . '>' .
                wp_kses_post($parent_html) .
                '</div>';

            return;
        }

        echo wp_kses_post(self::render_badges($product, 'overlay'));
    }

    /**
     * Render badges in the shop/category/search/related/upsells/cross-sells product loop.
     * @since 1.0.3
     */

    public function render_on_loop()
    {
        global $product;

        if (!$product instanceof WC_Product) {
            return;
        }

        $loop_name = wc_get_loop_prop('name');
        $location_map = [
            'related'     => 'esfw_badge_location_related',
            'up-sells'    => 'esfw_badge_location_upsells',
            'cross-sells' => 'esfw_badge_location_cross_sells',
        ];

        if (isset($location_map[$loop_name])) {
            $option = $location_map[$loop_name];
        } elseif (is_search()) {
            $option = 'esfw_badge_location_search';
        } elseif (is_product_category() || is_product_tag()) {
            $option = 'esfw_badge_location_category';
        } else {
            $option = 'esfw_badge_location_shop';
        }

        if (get_option($option) !== 'yes') {
            return;
        }

        echo wp_kses_post(self::render_badges($product, 'overlay'));
    }

    /**
     * Darken a "#rrggbb" hex color by a percentage, used to derive the second
     * stop of the badge's background gradient from the single admin-picked
     * background color (so any color gets a matching subtle gradient instead
     * of rendering flat).
     *
     * @param string $hex Color in "#rrggbb" form.
     * @param float $percent 0-1, how much darker the result should be.
     * @return string Darkened color in "#rrggbb" form.
     * @since 1.0.3
     */

    private static function darken_hex_color($hex, $percent)
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) !== 6) {
            return '#' . $hex;
        }

        $rgb = str_split($hex, 2);

        foreach ($rgb as &$channel) {
            $channel = str_pad(dechex((int) round(hexdec($channel) * (1 - $percent))), 2, '0', STR_PAD_LEFT);
        }
        unset($channel);

        return '#' . implode('', $rgb);
    }

    /**
     * Output the appearance settings as CSS custom properties on the frontend.
     * @since 1.0.3
     */

    public function enqueue_styles()
    {
        if (!is_shop() && !is_product_category() && !is_product_tag() && !is_search() && !is_product() && !is_cart() && !is_checkout()) {
            return;
        }

        $size = get_option('esfw_badge_size', 'medium');
        $size_config = isset(self::BADGE_SIZES[$size]) ? self::BADGE_SIZES[$size] : self::BADGE_SIZES['medium'];
        $bg_color = sanitize_hex_color(get_option('esfw_badge_bg_color', '#7c3aed'));
        $bg_color = $bg_color ? $bg_color : '#7c3aed';

        $css = ':root{' .
            '--esfw-badge-bg:' . $bg_color . ';' .
            '--esfw-badge-bg-end:' . self::darken_hex_color($bg_color, 0.22) . ';' .
            '--esfw-badge-color:' . sanitize_hex_color(get_option('esfw_badge_text_color', '#ffffff')) . ';' .
            '--esfw-badge-radius:' . absint($size_config['rounded_radius']) . 'px;' .
            '--esfw-badge-pill-radius:' . absint($size_config['pill_radius']) . 'px;' .
            '--esfw-badge-rect-radius:' . absint($size_config['rect_radius']) . 'px;' .
            '--esfw-badge-font-size:' . absint($size_config['font_size']) . 'px;' .
            '--esfw-badge-pad-v:' . absint($size_config['pad_v']) . 'px;' .
            '--esfw-badge-pad-h:' . absint($size_config['pad_h']) . 'px;' .
            '--esfw-badge-min-height:' . absint($size_config['min_height']) . 'px;' .
            '}';

        wp_enqueue_style(
            'esfw-product-badge',
            ESFW_URL . 'assets/css/product-badge.css',
            [],
            ESFW_VERSION
        );
        wp_add_inline_style('esfw-product-badge', $css);

        if (is_shop() || is_product_category() || is_product_tag() || is_search() || is_product()) {
            wp_enqueue_script(
                'esfw-product-badge',
                ESFW_URL . 'assets/js/product-badge.js',
                [],
                ESFW_VERSION,
                true
            );
        }
    }
}
