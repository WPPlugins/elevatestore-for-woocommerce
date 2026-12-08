<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Encodes a 7 or 8 digit numeric value as an EAN-8 barcode and renders it
 * as inline SVG via ESFW_EAN_UPC_Common. EAN-8 has no left/right parity
 * variation - all left-hand digits use the L-code pattern.
 */

class ESFW_EAN8_Generator
{

    /**
     * @param string $value
     * @return string Normalized 8-digit code, or '' if invalid.
     * @since 1.0.3
     */

    private static function normalize($value)
    {
        $value = (string) $value;

        if (!preg_match('/^\d{7,8}$/', $value)) {
            return '';
        }

        $data_digits = substr($value, 0, 7);
        $check_digit = ESFW_EAN_UPC_Common::checksum($data_digits);

        if (strlen($value) === 8 && (int) $value[7] !== $check_digit) {
            return '';
        }

        return $data_digits . $check_digit;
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

        return __('EAN-8 requires 7 or 8 numeric digits (the 8th must be a valid check digit).', 'elevatestore-for-woocommerce');
    }

    /**
     * @param string $value
     * @param array $args
     * @return string
     * @since 1.0.3
     */

    public static function generate_svg($value, $args = [])
    {
        $code = self::normalize($value);

        if ($code === '') {
            return '';
        }

        $left_digits = substr($code, 0, 4);
        $right_digits = substr($code, 4, 4);
        $parities = str_repeat('L', 4);

        return ESFW_EAN_UPC_Common::render($left_digits, $parities, $right_digits, $code, $args);
    }
}
