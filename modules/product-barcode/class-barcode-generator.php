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
                'viewBox'     => true,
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
