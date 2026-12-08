<?php

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/lib/class-qr-encoder.php';

/**
 * Renders a QR Code as inline SVG using the vendored ESFW_QR_Encoder matrix
 * generator, the same way ESFW_Code128_Generator renders bars: one <rect>
 * per dark module, no raster image / GD / Imagick dependency.
 */

class ESFW_QRCode_Generator
{

    /**
     * @param string $value
     * @return true|string
     * @since 1.0.3
     */

    public static function validate($value)
    {
        $value = (string) $value;

        if ($value === '') {
            return __('Value cannot be empty.', 'elevatestore-for-woocommerce');
        }

        if (ESFW_QR_Encoder::get_modules($value) === null) {
            return __('Value is too long to encode as a QR code (max 134 bytes with this generator).', 'elevatestore-for-woocommerce');
        }

        return true;
    }

    /**
     * @param string $value
     * @param array $args 'bar_width' (module size), 'show_text', 'foreground', 'background'.
     * @return string SVG markup, or '' if the value can't be encoded.
     * @since 1.0.3
     */

    public static function generate_svg($value, $args = [])
    {
        $modules = ESFW_QR_Encoder::get_modules((string) $value);

        if ($modules === null) {
            return '';
        }

        $args = wp_parse_args($args, [
            'bar_width'  => 3,
            'show_text'  => false,
            'foreground' => '#000000',
             'background' => '',
        ]);

        $module_size = max(1, (int) $args['bar_width']);
        $quiet_zone = 4; // Standard QR quiet zone, in modules.
        $foreground = $args['foreground'] ? $args['foreground'] : '#000000';
        $size = count($modules);
        $dimension = ($size + $quiet_zone * 2) * $module_size;

        $rects = '';

        foreach ($modules as $row => $columns) {
            foreach ($columns as $col => $is_dark) {
                if (!$is_dark) {
                    continue;
                }

                $rects .= sprintf(
                    '<rect x="%1$d" y="%2$d" width="%3$d" height="%3$d" fill="%4$s"/>',
                    ($col + $quiet_zone) * $module_size,
                    ($row + $quiet_zone) * $module_size,
                    $module_size,
                    esc_attr($foreground)
                );
            }
        }

        $text = '';
        $text_height = 0;

        if (!empty($args['show_text'])) {
            $text_height = 18;
            $text = sprintf(
                '<text x="%d" y="%d" font-size="14" font-family="monospace" text-anchor="middle" fill="%s">%s</text>',
                (int) ($dimension / 2),
                $dimension + 14,
                esc_attr($foreground),
                esc_html((string) $value)
            );
        }

        $background_rect = $args['background']
            ? sprintf('<rect x="0" y="0" width="%1$d" height="%2$d" fill="%3$s"/>', $dimension, $dimension + $text_height, esc_attr($args['background']))
            : '';

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %1$d %2$d" width="%1$d" height="%2$d" class="esfw-barcode">%3$s%4$s%5$s</svg>',
            $dimension,
            $dimension + $text_height,
            $background_rect,
            $rects,
            $text
        );
    }
}
