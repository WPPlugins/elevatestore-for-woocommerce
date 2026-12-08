<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Encodes a string as a Code 39 barcode and renders it as inline SVG.
 *
 * Supported charset: 0-9 and A-Z (input is automatically uppercased first).
 * The full ISO/IEC 16388 Code 39 charset also defines space and six special
 * characters (- . $ / + %); those are intentionally not included here since
 * this plugin cannot reliably hand-verify their bar patterns, and every
 * product code already has a fully-supported fallback in Code 128. Values
 * containing unsupported characters should use Code 128 instead.
 *
 * Patterns are stored as 9-character strings of module widths ('1' = narrow,
 * '2' = wide) for the standard 5-bar/4-space character cell, exactly like
 * ESFW_Code128_Generator's $widths table stores its symbol widths.
 */

class ESFW_Code39_Generator
{

    /**
     * @since 1.0.3
     */

    private static $patterns = [
        '0' => '111221211',
        '1' => '211211112',
        '2' => '112211112',
        '3' => '212211111',
        '4' => '111221112',
        '5' => '211221111',
        '6' => '112221111',
        '7' => '111211212',
        '8' => '211211211',
        '9' => '112211211',
        'A' => '211112112',
        'B' => '112112112',
        'C' => '212112111',
        'D' => '111122112',
        'E' => '211122111',
        'F' => '112122111',
        'G' => '111112212',
        'H' => '211112211',
        'I' => '112112211',
        'J' => '111122211',
        'K' => '211111122',
        'L' => '112111122',
        'M' => '212111121',
        'N' => '111121122',
        'O' => '211121121',
        'P' => '112121121',
        'Q' => '111111222',
        'R' => '211111221',
        'S' => '112111221',
        'T' => '111121221',
        'U' => '221111112',
        'V' => '122111112',
        'W' => '222111111',
        'X' => '122111121',
        'Y' => '221111121',
        'Z' => '121111221',
    ];

    /**
     * Start/stop guard character pattern (the classic Code 39 asterisk),
     * never itself part of encodable data.
     * @since 1.0.3
     */

    const START_STOP = '121121211';

    /**
     * @param string $value
     * @return string Uppercased value, or '' if it contains unsupported characters.
     * @since 1.0.3
     */

    private static function normalize($value)
    {
        $value = strtoupper((string) $value);

        if ($value === '' || preg_match('/[^A-Z0-9]/', $value)) {
            return '';
        }

        return $value;
    }

    /**
     * @param string $value
     * @return true|string
     * @since 1.0.3
     */

    public static function validate($value)
    {
        if (self::normalize($value) !== '') {
            return true;
        }

        return __('Code 39 (in this plugin) supports only A-Z and 0-9 characters. Use Code 128 for codes with other characters.', 'elevatestore-for-woocommerce');
    }

    /**
     * @param string $value
     * @param array $args
     * @return string SVG markup, or '' if the value can't be encoded.
     * @since 1.0.3
     */

    public static function generate_svg($value, $args = [])
    {
        $normalized = self::normalize($value);

        if ($normalized === '') {
            return '';
        }

        $args = wp_parse_args($args, [
            'bar_width'  => 1,
            'height'     => 60,
            'show_text'  => true,
            'foreground' => '#000000',
            'background' => '',
            'quiet_zone' => 10,
        ]);
        $bar_width = 1;
        $height = 60;
        $quiet_zone = 10;
        $foreground = $args['foreground'] ? $args['foreground'] : '#000000';


        $cells = array_merge(
            [self::START_STOP],
            array_map(function ($char) {
                return self::$patterns[$char];
            }, str_split($normalized)),
            [self::START_STOP]
        );

        $x = $quiet_zone * $bar_width;
        $rects = '';

        foreach ($cells as $cell_index => $cell) {
            $is_bar = true;

            foreach (str_split($cell) as $module_width) {
                $width = ((int) $module_width) * $bar_width;

                if ($is_bar) {
                    $rects .= sprintf(
                        '<rect x="%d" y="0" width="%d" height="%d" fill="%s"/>',
                        $x,
                        $width,
                        $height,
                        esc_attr($foreground)
                    );
                }

                $x += $width;
                $is_bar = !$is_bar;
            }

            if ($cell_index < count($cells) - 1) {
                $x += $bar_width; // Narrow inter-character gap.
            }
        }

        $x += $quiet_zone * $bar_width;

        $barcode_width = $x;
        $text_height = $args['show_text'] ? 18 : 0;
        $svg_height = $height + $text_height;
        $text = '';

        if ($args['show_text']) {
            $text = sprintf(
                '<text x="%d" y="%d" font-size="14" font-family="monospace" text-anchor="middle" fill="%s">%s</text>',
                (int) ($barcode_width / 2),
                $height + 14,
                esc_attr($foreground),
                esc_html($normalized)
            );
        }

        $background_rect = $args['background']
            ? sprintf('<rect x="0" y="0" width="%1$d" height="%2$d" fill="%3$s"/>', $barcode_width, $svg_height, esc_attr($args['background']))
            : '';

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %1$d %2$d" width="%1$d" height="%2$d" class="esfw-barcode">%3$s%4$s%5$s</svg>',
            $barcode_width,
            $svg_height,
            $background_rect,
            $rects,
            $text
        );
    }
}
