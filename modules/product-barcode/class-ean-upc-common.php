<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Shared digit-pattern tables and SVG rendering used by the EAN-13, EAN-8
 * and UPC-A generators, which all share the same guard/digit-group
 * structure and differ only in digit count and parity table.
 */

class ESFW_EAN_UPC_Common
{

    /**
     * L-code (odd parity) 7-module bar/space patterns for digits 0-9, '1' = bar, '0' = space.
     * @since 1.0.3
     */

    private static $l_code = [
        '0001101',
        '0011001',
        '0010011',
        '0111101',
        '0100011',
        '0110001',
        '0101111',
        '0111011',
        '0110111',
        '0001011',
    ];

    /**
     * EAN-13 left-hand parity table: for a leading (implied) digit 0-9, which
     * pattern (L or G) each of the following 6 left-hand digits should use.
     * @since 1.0.3
     */

    const PARITY_TABLE = [
        '0' => 'LLLLLL',
        '1' => 'LLGLGG',
        '2' => 'LLGGLG',
        '3' => 'LLGGGL',
        '4' => 'LGLLGG',
        '5' => 'LGGLLG',
        '6' => 'LGGGLL',
        '7' => 'LGLGLG',
        '8' => 'LGLGGL',
        '9' => 'LGGLGL',
    ];

    /**
     * @param string $digit
     * @return string 7-character bar pattern.
     * @since 1.0.3
     */

    public static function get_l_pattern($digit)
    {
        return self::$l_code[(int) $digit];
    }

    /**
     * R-code is the bitwise complement of the L-code pattern.
     * @param string $digit
     * @return string
     * @since 1.0.3
     */

    public static function get_r_pattern($digit)
    {
        return strtr(self::get_l_pattern($digit), ['0' => '1', '1' => '0']);
    }

    /**
     * G-code is the R-code pattern read in reverse.
     * @param string $digit
     * @return string
     * @since 1.0.3
     */

    public static function get_g_pattern($digit)
    {
        return strrev(self::get_r_pattern($digit));
    }

    /**
     * Compute a standard EAN/UPC check digit for a run of data digits (alternating
     * weights of 3 and 1, starting with weight 3 on the rightmost data digit).
     *
     * @param string $data_digits Numeric string, data digits only (no check digit).
     * @return int
     * @since 1.0.3
     */

    public static function checksum($data_digits)
    {
        $sum = 0;
        $length = strlen($data_digits);

        for ($i = 0; $i < $length; $i++) {
            $digit = (int) $data_digits[$length - 1 - $i];
            $sum += $digit * (($i % 2 === 0) ? 3 : 1);
        }

        return (10 - ($sum % 10)) % 10;
    }

    /**
     * Render the shared EAN-13/EAN-8/UPC-A structure as inline SVG: quiet zone,
     * start guard, left-hand digit group, center guard, right-hand digit group,
     * end guard, quiet zone, and an optional centered human-readable text line.
     *
     * @param string $left_digits Left-hand digits, in order.
     * @param string $left_parities Same length as $left_digits, each character 'L' or 'G'.
     * @param string $right_digits Right-hand digits, in order (always R-code).
     * @param string $full_text Full human-readable string to print under the barcode.
     * @param array $args 'bar_width', 'height', 'show_text', 'foreground', 'background', 'quiet_zone'.
     * @return string SVG markup.
     * @since 1.0.3
     */

    public static function render($left_digits, $left_parities, $right_digits, $full_text, $args = [])
    {
        $args = wp_parse_args($args, [
            'bar_width'  => 2,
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

        $pattern = '101'; // Start guard.

        foreach (str_split($left_digits) as $index => $digit) {
            $parity = isset($left_parities[$index]) ? $left_parities[$index] : 'L';
            $pattern .= ($parity === 'G') ? self::get_g_pattern($digit) : self::get_l_pattern($digit);
        }

        $pattern .= '01010'; // Center guard.

        foreach (str_split($right_digits) as $digit) {
            $pattern .= self::get_r_pattern($digit);
        }

        $pattern .= '101'; // End guard.

        $x = $quiet_zone * $bar_width;
        $rects = '';

        foreach (str_split($pattern) as $module) {
            if ($module === '1') {
                $rects .= sprintf(
                    '<rect x="%d" y="0" width="%d" height="%d" fill="%s"/>',
                    $x,
                    $bar_width,
                    $height,
                    esc_attr($foreground)
                );
            }

            $x += $bar_width;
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
                esc_html($full_text)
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
