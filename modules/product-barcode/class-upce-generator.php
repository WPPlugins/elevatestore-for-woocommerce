<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Encodes an 8-digit UPC-E value (system digit + 6 compressed digits + check
 * digit) and renders it as inline SVG. UPC-E's compressed digit group uses
 * its own check-digit/system-dependent parity table (distinct from EAN-13's),
 * and a different end guard than EAN-13/UPC-A (no center guard), so it does
 * not reuse ESFW_EAN_UPC_Common::render() - only its L/G digit patterns and
 * checksum() helper.
 *
 * No automatic UPC-A -> UPC-E zero-suppression is performed (ambiguous given
 * arbitrary stored product codes); only an already-8-digit UPC-E value is
 * accepted, validated by expanding it to its UPC-A equivalent.
 */

class ESFW_UPCE_Generator
{

    /**
     * Parity pattern ('O' = odd/L-code, 'E' = even/G-code) for the 6 compressed
     * digits, keyed by [system_digit][check_digit].
     * @since 1.0.3
     */

    private static $parity_table = [
        '0' => [
            '0' => 'EEEOOO',
            '1' => 'EEOEOO',
            '2' => 'EEOOEO',
            '3' => 'EEOOOE',
            '4' => 'EOEEOO',
            '5' => 'EOOEEO',
            '6' => 'EOOOEE',
            '7' => 'EOEOEO',
            '8' => 'EOEOOE',
            '9' => 'EOOEOE',
        ],
        '1' => [
            '0' => 'OOOEEE',
            '1' => 'OOEOEE',
            '2' => 'OOEEOE',
            '3' => 'OOEEEO',
            '4' => 'OEOOEE',
            '5' => 'OEEOOE',
            '6' => 'OEEEOO',
            '7' => 'OEOEOE',
            '8' => 'OEOEEO',
            '9' => 'OEEOEO',
        ],
    ];

    /**
     * Expand an 8-digit UPC-E value to its 11-digit UPC-A data (without check
     * digit), per the standard zero-suppression expansion rules.
     *
     * @param string $system
     * @param string $digits 6 compressed digits.
     * @return string 11-digit UPC-A data string.
     * @since 1.0.3
     */

    private static function expand_to_upca_data($system, $digits)
    {
        $d = str_split($digits);
        $last = $d[5];

        if (in_array($last, ['0', '1', '2'], true)) {
            return $system . $d[0] . $d[1] . $last . '0000' . $d[2] . $d[3] . $d[4];
        }

        if ($last === '3') {
            return $system . $d[0] . $d[1] . $d[2] . '00000' . $d[3] . $d[4];
        }

        if ($last === '4') {
            return $system . $d[0] . $d[1] . $d[2] . $d[3] . '00000' . $d[4];
        }

        return $system . $d[0] . $d[1] . $d[2] . $d[3] . $d[4] . '0000' . $last;
    }

    /**
     * @param string $value
     * @return bool
     * @since 1.0.3
     */

    private static function is_valid($value)
    {
        $value = (string) $value;

        if (!preg_match('/^\d{8}$/', $value)) {
            return false;
        }

        $system = $value[0];

        if (!in_array($system, ['0', '1'], true)) {
            return false;
        }

        $digits = substr($value, 1, 6);
        $check_digit = (int) $value[7];
        $upca_data = self::expand_to_upca_data($system, $digits);

        return ESFW_EAN_UPC_Common::checksum($upca_data) === $check_digit;
    }

    /**
     * @param string $value
     * @return true|string
     * @since 1.0.3
     */

    public static function validate($value)
    {
        if (self::is_valid($value)) {
            return true;
        }

        return __('UPC-E requires an 8-digit numeric code (system digit + 6 data digits + check digit).', 'elevatestore-for-woocommerce');
    }

    /**
     * @param string $value
     * @param array $args
     * @return string
     * @since 1.0.3
     */

    public static function generate_svg($value, $args = [])
    {
        $value = (string) $value;

        if (!self::is_valid($value)) {
            return '';
        }

        $args = wp_parse_args($args, [
            'bar_width'  => 2,
            'height'     => 60,
            'show_text'  => true,
            'foreground' => '#000000',
            'background' => '',
            'quiet_zone' => 10,
        ]);

        $bar_width = max(1, (int) $args['bar_width']);
        $height = max(1, (int) $args['height']);
        $quiet_zone = max(0, (int) $args['quiet_zone']);
        $foreground = $args['foreground'] ? $args['foreground'] : '#000000';

        $system = $value[0];
        $digits = str_split(substr($value, 1, 6));
        $check_digit = $value[7];
        $parities = str_split(self::$parity_table[$system][$check_digit]);

        $pattern = '101'; // Start guard.

        foreach ($digits as $index => $digit) {
            $pattern .= ($parities[$index] === 'E')
                ? ESFW_EAN_UPC_Common::get_g_pattern($digit)
                : ESFW_EAN_UPC_Common::get_l_pattern($digit);
        }

        $pattern .= '010101'; // End guard (no center guard in UPC-E).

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
}
