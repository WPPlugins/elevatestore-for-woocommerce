<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Encodes an 11 or 12 digit numeric value as a UPC-A barcode. UPC-A is
 * structurally an EAN-13 with an implied leading system digit of 0 (whose
 * parity row is all-L), so this reuses ESFW_EAN_UPC_Common::render() with
 * both digit groups L/R exactly like EAN-13's own leading-digit-0 case.
 */

class ESFW_UPCA_Generator
{

    /**
     * @param string $value
     * @return string Normalized 12-digit code, or '' if invalid.
     * @since 1.0.3
     */

    private static function normalize($value)
    {
        $value = (string) $value;

        if (!preg_match('/^\d{11,12}$/', $value)) {
            return '';
        }

        $data_digits = substr($value, 0, 11);
        $check_digit = ESFW_EAN_UPC_Common::checksum($data_digits);

        if (strlen($value) === 12 && (int) $value[11] !== $check_digit) {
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

        return __('UPC-A requires 11 or 12 numeric digits (the 12th must be a valid check digit).', 'elevatestore-for-woocommerce');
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

        $left_digits = substr($code, 0, 6);
        $right_digits = substr($code, 6, 6);
        $parities = str_repeat('L', 6);

        return ESFW_EAN_UPC_Common::render($left_digits, $parities, $right_digits, $code, $args);
    }
}
