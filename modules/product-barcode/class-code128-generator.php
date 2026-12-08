<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Encodes a string as a Code 128 (Subset B) barcode and renders it as inline SVG.
 * Subset B covers ASCII 32-126, which is sufficient for ESFW product codes
 * (letters, numbers and hyphens).
 */

class ESFW_Code128_Generator
{

    const START_B = 104;
    const STOP = 106;

    /**
     * Code 128 Subset B symbol widths, keyed by symbol value (0-105).
     * Each value is a 6-digit string of alternating bar/space module widths.
     * @since 1.0.1
     */

    private static $widths = [
        0 => '212222',
        1 => '222122',
        2 => '222221',
        3 => '121223',
        4 => '121322',
        5 => '131222',
        6 => '122213',
        7 => '122312',
        8 => '132212',
        9 => '221213',
        10 => '221312',
        11 => '231212',
        12 => '112232',
        13 => '122132',
        14 => '122231',
        15 => '113222',
        16 => '123122',
        17 => '123221',
        18 => '223211',
        19 => '221132',
        20 => '221231',
        21 => '213212',
        22 => '223112',
        23 => '312131',
        24 => '311222',
        25 => '321122',
        26 => '321221',
        27 => '312212',
        28 => '322112',
        29 => '322211',
        30 => '212123',
        31 => '212321',
        32 => '232121',
        33 => '111323',
        34 => '131123',
        35 => '131321',
        36 => '112313',
        37 => '132113',
        38 => '132311',
        39 => '211313',
        40 => '231113',
        41 => '231311',
        42 => '112133',
        43 => '112331',
        44 => '132131',
        45 => '113123',
        46 => '113321',
        47 => '133121',
        48 => '313121',
        49 => '211331',
        50 => '231131',
        51 => '213113',
        52 => '213311',
        53 => '213131',
        54 => '311123',
        55 => '311321',
        56 => '331121',
        57 => '312113',
        58 => '312311',
        59 => '332111',
        60 => '314111',
        61 => '221411',
        62 => '431111',
        63 => '111224',
        64 => '111422',
        65 => '121124',
        66 => '121421',
        67 => '141122',
        68 => '141221',
        69 => '112214',
        70 => '112412',
        71 => '122114',
        72 => '122411',
        73 => '142112',
        74 => '142211',
        75 => '241211',
        76 => '221114',
        77 => '413111',
        78 => '241112',
        79 => '134111',
        80 => '111242',
        81 => '121142',
        82 => '121241',
        83 => '114212',
        84 => '124112',
        85 => '124211',
        86 => '411212',
        87 => '421112',
        88 => '421211',
        89 => '212141',
        90 => '214121',
        91 => '412121',
        92 => '111143',
        93 => '111341',
        94 => '131141',
        95 => '114113',
        96 => '114311',
        97 => '411113',
        98 => '411311',
        99 => '113141',
        100 => '114131',
        101 => '311141',
        102 => '411131',
        103 => '211412',
        104 => '211214',
        105 => '211232',
    ];

    /**
     * The Stop symbol width pattern (7 digits / 13 modules, includes the
     * trailing bar that allows bidirectional scanning).
     * @since 1.0.1
     */

    private static $stop_widths = '2331112';

    /**
     * @param string $value
     * @return true|string True if the value can be encoded, otherwise a translated error message.
     * @since 1.0.1
     */

    public static function validate($value)
    {
        if (!empty(self::encode_values($value))) {
            return true;
        }

        return __('Value must be printable ASCII characters (32-126).', 'elevatestore-for-woocommerce');
    }

    /**
     * Generate an inline SVG Code 128 barcode for a value.
     *
     * @param string $value Value to encode (must be ASCII 32-126).
     * @param array $args Optional. 'bar_width', 'height', 'show_text', 'foreground', 'background', 'quiet_zone'.
     * @return string SVG markup, or an empty string if the value can't be encoded.
     * @since 1.0.1
     */

    public static function generate_svg($value, $args = [])
    {
        $symbol_values = self::encode_values($value);

        if (empty($symbol_values)) {
            return '';
        }

        $args = wp_parse_args($args, [
            'bar_width'  => 1,
            'height'     => 60,
            'show_text'  => true,
            'foreground' => '#000000',
            'background' => '',
            'quiet_zone' => 0,

        ]);

        $bar_width = 1;
        $height = 60;
        $quiet_zone = 10;
        $foreground = $args['foreground'] ? $args['foreground'] : '#000000';


        $x = $quiet_zone * $bar_width;
        $rects = '';

        foreach ($symbol_values as $symbol_value) {
            $widths = ($symbol_value === self::STOP)
                ? self::$stop_widths
                : self::$widths[$symbol_value];

            $is_bar = true;

            foreach (str_split($widths) as $module_width) {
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
                esc_html($value)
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

    /**
     * Encode a string into Code 128 Subset B symbol values: Start B, one
     * value per character, the checksum, and Stop.
     *
     * @param string $value
     * @return array Empty array if the value contains characters outside ASCII 32-126.
     * @since 1.0.1
     */

    private static function encode_values($value)
    {
        $data_values = [];

        foreach (str_split((string) $value) as $char) {
            $ascii = ord($char);

            if ($ascii < 32 || $ascii > 126) {
                return [];
            }

            $data_values[] = $ascii - 32;
        }

        if (empty($data_values)) {
            return [];
        }

        $checksum = self::START_B;

        foreach ($data_values as $position => $symbol_value) {
            $checksum += $symbol_value * ($position + 1);
        }

        $checksum %= 103;

        return array_merge([self::START_B], $data_values, [$checksum, self::STOP]);
    }
}
