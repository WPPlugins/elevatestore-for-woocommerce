<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dispatches barcode generation/validation to the generator class for the
 * currently selected (or a given) barcode type, and centralizes the wp_kses
 * allow-list used everywhere a generated SVG is echoed.
 */

class ESFW_Barcode_Generator
{

    /**
     * One entry per supported barcode type: display label, short description
     * for the type-selector card, generator class name, and a known-valid
     * sample value (used for type-card thumbnails and the live preview).
     * @since 1.0.3
     */

    const TYPES = [
        'code128' => [
            'label'       => 'Code 128',
            'description' => 'Recommended - any characters',
            'description-in-details' => 'Letters, numbers and symbols, up to 20 characters. Best default choice.',
            'class'       => 'ESFW_Code128_Generator',
            'sample'      => 'ABC-1234',
        ],
        'code39' => [
            'label'       => 'Code 39',
            'description' => 'Inventory / logistics',
            'description-in-details' => 'Letters (A-Z) and numbers only. Common for inventory and warehouse labels.',
            'class'       => 'ESFW_Code39_Generator',
            'sample'      => '021W10ES9093',
        ],
        'ean13' => [
            'label'       => 'EAN-13',
            'description' => 'Retail (12-13 digits)',
            'description-in-details' => '12-13 digit numbers only. Standard retail barcode used worldwide.',
            'class'       => 'ESFW_EAN13_Generator',
            'sample'      => '5901234123457',
        ],
        'ean8' => [
            'label'       => 'EAN-8',
            'description' => 'Small retail (7-8 digits)',
            'description-in-details' => '7-8 digit numbers only. For small packaging with limited space.',
            'class'       => 'ESFW_EAN8_Generator',
            'sample'      => '96385074',
        ],
        'upca' => [
            'label'       => 'UPC-A',
            'description' => 'US retail (11-12 digits)',
            'description-in-details' => '11-12 digit numbers only. Standard barcode for US retail.',
            'class'       => 'ESFW_UPCA_Generator',
            'sample'      => '036000291452',
        ],
        'upce' => [
            'label'       => 'UPC-E',
            'description' => 'Compact US retail (8 digits)',
            'description-in-details' => ' 8-digit numeric code (system digit + 6 data digits + check digit). Compact version of UPC-A for small products.',
            'class'       => 'ESFW_UPCE_Generator',
            'sample'      => '01234565',
        ],
        'qrcode' => [
            'label'       => 'QR Code',
            'description' => 'URLs / data',
            'description-in-details' => 'Any text, link or data. Scannable with a phone camera.',
            'class'       => 'ESFW_QRCode_Generator',
            'sample'      => 'https://example.com/p/123',
        ],
    ];

    /**
     * @return array
     * @since 1.0.3
     */

    public static function get_types()
    {
        return self::TYPES;
    }

    /**
     * The currently selected barcode type, whitelisted against TYPES and
     * defaulting to Code 128 (existing installs keep Code 128 automatically).
     *
     * @return string
     * @since 1.0.3
     */

    public static function get_current_type()
    {
        $type = get_option('esfw_barcode_type', 'code128');

        return array_key_exists($type, self::TYPES) ? $type : 'code128';
    }

    /**
     * @param string|null $type
     * @return string
     * @since 1.0.3
     */

    private static function resolve_type($type)
    {
        if ($type !== null && array_key_exists($type, self::TYPES)) {
            return $type;
        }

        return self::get_current_type();
    }

    /**
     * @param string $value
     * @param array $args
     * @param string|null $type Defaults to the currently selected type.
     * @return string SVG markup, or '' if the value can't be encoded.
     * @since 1.0.3
     */

    public static function generate_svg($value, $args = [], $type = null)
    {
        $type = self::resolve_type($type);
        $class = self::TYPES[$type]['class'];

        return $class::generate_svg($value, $args);
    }

    /**
     * @param string $value
     * @param string|null $type Defaults to the currently selected type.
     * @return true|string True if valid, otherwise a translated error message.
     * @since 1.0.3
     */

    public static function validate($value, $type = null)
    {
        $type = self::resolve_type($type);
        $class = self::TYPES[$type]['class'];

        return $class::validate($value);
    }

    /**
     * Return a barcode-compatible value without changing the stored Product Code.
     *
     * Alphanumeric Product Codes are kept as-is for Code 128 and QR Code. For
     * fixed numeric barcode formats, an internal deterministic numeric value is
     * generated from the product ID/code and the appropriate checksum is added.
     * The original Product Code remains the human-readable product identifier.
     *
     * @param string $value Product Code.
     * @param string|null $type Barcode type.
     * @param int|string $unique_key Product ID or another stable unique key.
     * @return array{value:string,automatic:bool,message:string}
     * @since 1.0.4
     */
    public static function get_compatible_value($value, $type = null, $unique_key = '')
    {
        $type = self::resolve_type($type);
        $value = (string) $value;

        if (self::validate($value, $type) === true) {
            return [
                'value'     => $value,
                'automatic' => false,
                'message'   => '',
            ];
        }

        /*
         * Code 128 and QR Code are designed for arbitrary Product Codes. If
         * either one rejects the value, do not silently alter the identifier.
         */
        if (in_array($type, ['code128', 'qrcode'], true)) {
            return [
                'value'     => '',
                'automatic' => false,
                'message'   => self::validate($value, $type),
            ];
        }

        /*
         * Build a deterministic numeric fingerprint. The stored Product Code
         * is never modified. The generated value is only the machine-readable
         * value used by the selected numeric barcode format.
         */
        $seed = (string) $unique_key . '|' . $value;
        $digits = preg_replace('/\D+/', '', $seed);
        $hash_digits = preg_replace('/\D+/', '', (string) hexdec(substr(hash('sha256', $seed), 0, 12)));
        $digits .= $hash_digits;

        if ($digits === '') {
            $digits = '0';
        }

        switch ($type) {
            case 'ean13':
                $data = str_pad(substr($digits, -12), 12, '0', STR_PAD_LEFT);
                $check = self::ean_upc_checksum($data);
                $compatible = $data . $check;
                break;

            case 'ean8':
                $data = str_pad(substr($digits, -7), 7, '0', STR_PAD_LEFT);
                $check = self::ean_upc_checksum($data);
                $compatible = $data . $check;
                break;

            case 'upca':
                $data = str_pad(substr($digits, -11), 11, '0', STR_PAD_LEFT);
                $check = self::ean_upc_checksum($data);
                $compatible = $data . $check;
                break;

            case 'upce':
                $compressed = str_pad(substr($digits, -6), 6, '0', STR_PAD_LEFT);
                $system = '0';
                $upca_data = self::expand_upce_data($system, $compressed);
                $check = self::ean_upc_checksum($upca_data);
                $compatible = $system . $compressed . $check;
                break;

            case 'code39':
                $safe = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $value));
                if ($safe !== '' && self::validate($safe, $type) === true) {
                    $compatible = $safe;
                } else {
                    $compatible = 'ESFW' . strtoupper(substr(base_convert((string) abs(crc32($seed)), 10, 36), 0, 10));
                }
                break;

            default:
                $compatible = $value;
                break;
        }

        return [

            'value'     => $compatible,

            'automatic' => true,

            'message'   => sprintf(

                /* translators: 1: original product code, 2: generated barcode value, 3: barcode type. */

                __('Your Product Code "%1$s" contains a character that %3$s does not support. We created a compatible barcode value "%2$s" automatically. Your Product Code remains unchanged.', 'elevatestore-for-woocommerce'),

                $value,

                $compatible,

                self::TYPES[$type]['label']

            ),

        ];
    }

    /**
     * Calculate EAN/UPC checksum for the data portion.
     *
     * @param string $digits Data digits.
     * @return int
     */
    private static function ean_upc_checksum($digits)
    {
        $digits = str_split((string) $digits);
        $sum = 0;
        $length = count($digits);

        foreach ($digits as $index => $digit) {
            $weight = (($length - $index) % 2 === 1) ? 3 : 1;
            $sum += ((int) $digit) * $weight;
        }

        return (10 - ($sum % 10)) % 10;
    }

    /**
     * Expand a 6-digit UPC-E payload to UPC-A data for checksum generation.
     *
     * @param string $system
     * @param string $digits
     * @return string
     */
    private static function expand_upce_data($system, $digits)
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
     * Centralized wp_kses allow-list for barcode SVG output (fixes a latent
     * bug where the previous per-file copies had no 'text' tag, so the
     * human-readable label under every barcode was always silently stripped).
     *
     * @return array
     * @since 1.0.3
     */

    public static function get_allowed_svg_tags()
    {
        return [
            'svg' => [
                'xmlns'       => true,
                'width'       => true,
                'height'      => true,
                'viewbox'     => true,
                'version'     => true,
                'fill'        => true,
                'stroke'      => true,
                'role'        => true,
                'aria-hidden' => true,
                'class'       => true,
            ],
            'g' => [
                'fill'      => true,
                'stroke'    => true,
                'transform' => true,
            ],
            'rect' => [
                'x'      => true,
                'y'      => true,
                'width'  => true,
                'height' => true,
                'fill'   => true,
            ],
            'path' => [
                'd'      => true,
                'fill'   => true,
                'stroke' => true,
            ],
            'text' => [
                'x'           => true,
                'y'           => true,
                'font-size'   => true,
                'font-family' => true,
                'text-anchor' => true,
                'fill'        => true,
            ],
        ];
    }
}
