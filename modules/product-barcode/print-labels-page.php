<?php

if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;

$esfw_render_args = [
    'show_text'  => get_option('esfw_barcode_show_text', 'yes') === 'yes',
    
];

$esfw_show_name = get_option('esfw_barcode_show_name') === 'yes';

$esfw_labels = [];

foreach ($product_ids as $esfw_product_id) {
    $esfw_product = wc_get_product($esfw_product_id);

    if (!$esfw_product) {
        continue;
    }

    $esfw_code = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT product_code
            FROM {$wpdb->prefix}esfw_product_codes
            WHERE product_id = %d
            AND variation_id IS NULL
            AND status != %s",
            $esfw_product_id,
            'deleted'
        )
    );

    if (empty($esfw_code)) {
        continue;
    }

    $esfw_labels[] = [
        'name' => $esfw_product->get_name(),
        'code' => $esfw_code,
    ];
}

?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>

<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <title><?php esc_html_e('Print Barcode Labels', 'elevatestore-for-woocommerce'); ?> - <?php bloginfo('name'); ?></title>
    <?php

    // This is a standalone document (rendered via admin_action_esfw_print_barcode_labels, then exit) that never calls wp_head(), so the stylesheet must be enqueued and explicitly printed here rather than output as a raw <link> tag.
    wp_enqueue_style('esfw-admin-style', ESFW_URL . 'assets/css/admin.css', [], ESFW_VERSION);
    wp_print_styles('esfw-admin-style');
    ?>
</head>

<body class="esfw-print-page">

    <div class="esfw-print-bar">
        <button type="button" onclick="window.print()">
            <?php esc_html_e('Print', 'elevatestore-for-woocommerce'); ?>
        </button>
    </div>

    <?php if (empty($esfw_labels)) : ?>
        <p>
            <?php esc_html_e('No barcodes to print. Make sure the selected products have a Product Code assigned.', 'elevatestore-for-woocommerce'); ?>
        </p>
    <?php else : ?>
        <div class="esfw-labels">
            <?php foreach ($esfw_labels as $esfw_label) : ?>
                <div class="esfw-label">
                    <div class="esfw-label-name"><?php echo esc_html($esfw_label['name']); ?></div>
                    <?php
                    $esfw_validation = ESFW_Barcode_Generator::validate($esfw_label['code']);

                    if ($esfw_validation !== true) :
                    ?>
                        <p class="esfw-barcode-error"><?php echo esc_html($esfw_validation); ?></p>
                        <?php
                    else :
                        echo wp_kses(
                            ESFW_Barcode_Generator::generate_svg($esfw_label['code'], $esfw_render_args),
                            ESFW_Barcode_Generator::get_allowed_svg_tags()
                        );

                        if ($esfw_show_code) :
                        ?>
                            <div class="esfw-barcode-caption esfw-barcode-caption-code"><?php echo esc_html($esfw_label['code']); ?></div>
                        <?php
                        endif;

                        if ($esfw_show_name) :
                        ?>
                            <div class="esfw-barcode-caption esfw-barcode-caption-name"><?php echo esc_html($esfw_label['name']); ?></div>
                    <?php
                        endif;
                    endif;
                    ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</body>

</html> 