<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Encodes a 12 or 13 digit numeric value as an EAN-13 barcode and renders it
 * as inline SVG via ESFW_EAN_UPC_Common.
 */

class ESFW_EAN13_Generator
{

    /**
     * Normalize a value to a valid 13-digit EAN-13 string (auto-computing the
     * check digit for a 12-digit input), or return '' if the value cannot be
     * used as an EAN-13 code.
     *
     * @param string $value
     * @return string
     * @since 1.0.3
     */

    private static function normalize($value)
    {
        $value = (string) $value;

        if (!preg_match('/^\d{12,13}$/', $value)) {
            return '';
        }

        $data_digits = substr($value, 0, 12);
        $check_digit = ESFW_EAN_UPC_Common::checksum($data_digits);

        if (strlen($value) === 13 && (int) $value[12] !== $check_digit) {
            return '';
        }

        return $data_digits . $check_digit;
    }

    /**
     * @param string $value
     * @return true|string True if valid, otherwise a translated error message.
     * @since 1.0.3
     */

    public static function validate($value)
    {
        if (self::normalize($value) !== '') {
            return true;
        }

        return __('EAN-13 requires 12 or 13 numeric digits (the 13th must be a valid check digit).', 'elevatestore-for-woocommerce');
    }

    /**
     * @param string $value
     * @param array $args
     * @return string SVG markup, or '' if the value can't be encoded.
     * @since 1.0.3
     */

    public static function generate_svg($value, $args = [])
    {
        $code = self::normalize($value);

        if ($code === '') {
            return '';
        }

        $leading_digit = $code[0];
        $left_digits = substr($code, 1, 6);
        $right_digits = substr($code, 7, 6);
        $parities = ESFW_EAN_UPC_Common::PARITY_TABLE[$leading_digit];

        return ESFW_EAN_UPC_Common::render($left_digits, $parities, $right_digits, $code, $args);
    }
}
