<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Compact, dependency-free QR Code matrix encoder (ISO/IEC 18004), written
 * for this plugin. No Composer package, no JS library, no external binary.
 *
 * Scope, by design, to keep every table below independently verifiable
 * rather than transcribed wholesale from a spec document:
 * - Byte mode only (works for any input, including URLs - slightly less
 *   space-efficient than numeric/alphanumeric mode for pure-digit/upper-case
 *   data, which is an acceptable trade-off for "any barcode value").
 * - Versions 1-6 at error-correction level L only, which keeps every version
 *   single-block (no codeword interleaving tables needed) and keeps the
 *   Reed-Solomon generator polynomial computed algorithmically from GF(256)
 *   arithmetic rather than a memorized per-version table.
 * - No version-information block (only required for version 7+, out of
 *   range here).
 * - Mask penalty scoring uses rules 1 (run length) and 2 (2x2 blocks) only;
 *   rules 3/4 are skipped. Any of the 8 standard masks still produces a
 *   spec-valid, scannable code - the penalty rules only pick the best one
 *   for scan reliability, not for validity.
 *
 * Byte capacity per version (mode indicator + 8-bit count header included):
 * version 1 = 17 bytes, version 2 = 32 bytes, version 3 = 53 bytes,
 * version 4 = 78 bytes, version 5 = 106 bytes, version 6 = 134 bytes.
 */

class ESFW_QR_Encoder
{

    const VERSIONS = [
        1 => ['size' => 21, 'total_codewords' => 26, 'ec_codewords' => 7, 'capacity_bytes' => 17, 'remainder_bits' => 0, 'alignment_centers' => []],
        2 => ['size' => 25, 'total_codewords' => 44, 'ec_codewords' => 10, 'capacity_bytes' => 32, 'remainder_bits' => 7, 'alignment_centers' => [6, 18]],
        3 => ['size' => 29, 'total_codewords' => 70, 'ec_codewords' => 15, 'capacity_bytes' => 53, 'remainder_bits' => 7, 'alignment_centers' => [6, 22]],
        4 => ['size' => 33, 'total_codewords' => 100, 'ec_codewords' => 20, 'capacity_bytes' => 78, 'remainder_bits' => 7, 'alignment_centers' => [6, 26]],
        5 => ['size' => 37, 'total_codewords' => 134, 'ec_codewords' => 26, 'capacity_bytes' => 106, 'remainder_bits' => 7, 'alignment_centers' => [6, 30]],
        6 => ['size' => 41, 'total_codewords' => 172, 'ec_codewords' => 36, 'capacity_bytes' => 134, 'remainder_bits' => 7, 'alignment_centers' => [6, 34]],
    ];

    /**
     * @var array|null GF(256) exp table, index -> value, built lazily.
     */

    private static $gf_exp = null;

    /**
     * @var array|null GF(256) log table, value -> index, built lazily.
     */

    private static $gf_log = null;

    /**
     * Build the GF(256) exponent/log tables using the QR/AES-family
     * primitive polynomial x^8+x^4+x^3+x^2+1 (0x11D) and generator 2.
     * @since 1.0.3
     */

    private static function init_gf()
    {
        if (self::$gf_exp !== null) {
            return;
        }

        $exp = array_fill(0, 512, 0);
        $log = array_fill(0, 256, 0);
        $x = 1;

        for ($i = 0; $i < 255; $i++) {
            $exp[$i] = $x;
            $log[$x] = $i;
            $x <<= 1;

            if ($x & 0x100) {
                $x ^= 0x11D;
            }
        }

        for ($i = 255; $i < 512; $i++) {
            $exp[$i] = $exp[$i - 255];
        }

        self::$gf_exp = $exp;
        self::$gf_log = $log;
    }

    /**
     * @param int $a
     * @param int $b
     * @return int
     * @since 1.0.3
     */

    private static function gf_mul($a, $b)
    {
        if ($a === 0 || $b === 0) {
            return 0;
        }

        return self::$gf_exp[self::$gf_log[$a] + self::$gf_log[$b]];
    }

    /**
     * Reed-Solomon generator polynomial of the given degree, as an array of
     * GF(256) coefficients (highest degree first, monic).
     *
     * @param int $degree
     * @return array
     * @since 1.0.3
     */

    private static function generator_poly($degree)
    {
        $poly = [1];

        for ($i = 0; $i < $degree; $i++) {
            $next = array_fill(0, count($poly) + 1, 0);

            foreach ($poly as $p_index => $p_coef) {
                $next[$p_index] ^= $p_coef;
                $next[$p_index + 1] ^= self::gf_mul($p_coef, self::$gf_exp[$i]);
            }

            $poly = $next;
        }

        return $poly;
    }

    /**
     * Systematic Reed-Solomon encode: returns the error-correction codewords
     * for a block of data codewords.
     *
     * @param array $data_codewords
     * @param int $ec_count
     * @return array
     * @since 1.0.3
     */

    private static function rs_encode($data_codewords, $ec_count)
    {
        $generator = self::generator_poly($ec_count);
        $remainder = array_merge($data_codewords, array_fill(0, $ec_count, 0));
        $data_count = count($data_codewords);

        for ($i = 0; $i < $data_count; $i++) {
            $coef = $remainder[$i];

            if ($coef === 0) {
                continue;
            }

            foreach ($generator as $g_index => $g_coef) {
                $remainder[$i + $g_index] ^= self::gf_mul($g_coef, $coef);
            }
        }

        return array_slice($remainder, $data_count);
    }

    /**
     * Pick the smallest supported version that fits the given byte length.
     *
     * @param int $byte_length
     * @return int|null
     * @since 1.0.3
     */

    private static function pick_version($byte_length)
    {
        foreach (self::VERSIONS as $version => $info) {
            if ($byte_length <= $info['capacity_bytes']) {
                return $version;
            }
        }

        return null;
    }

    /**
     * Build the full data-codeword sequence (header + data + terminator +
     * padding) for a version, then append its Reed-Solomon codewords.
     *
     * @param string $bytes Raw byte string to encode.
     * @param int $version
     * @return array Final codeword sequence (data followed by EC codewords).
     * @since 1.0.3
     */

    private static function build_codewords($bytes, $version)
    {
        $info = self::VERSIONS[$version];
        $data_codeword_count = $info['total_codewords'] - $info['ec_codewords'];
        $length = strlen($bytes);

        $bits = '0100' . str_pad(decbin($length), 8, '0', STR_PAD_LEFT);

        for ($i = 0; $i < $length; $i++) {
            $bits .= str_pad(decbin(ord($bytes[$i])), 8, '0', STR_PAD_LEFT);
        }

        $capacity_bits = $data_codeword_count * 8;
        $bits .= str_repeat('0', min(4, max(0, $capacity_bits - strlen($bits))));

        if (strlen($bits) % 8 !== 0) {
            $bits .= str_repeat('0', 8 - (strlen($bits) % 8));
        }

        $data_codewords = [];

        foreach (str_split($bits, 8) as $byte) {
            $data_codewords[] = bindec($byte);
        }

        $pad_bytes = [0xEC, 0x11];
        $pad_index = 0;

        while (count($data_codewords) < $data_codeword_count) {
            $data_codewords[] = $pad_bytes[$pad_index % 2];
            $pad_index++;
        }

        $ec_codewords = self::rs_encode($data_codewords, $info['ec_codewords']);

        return array_merge($data_codewords, $ec_codewords);
    }

    /**
     * @param int $mask
     * @param int $row
     * @param int $col
     * @return bool True if this module should be inverted for the given mask.
     * @since 1.0.3
     */

    private static function mask_bit($mask, $row, $col)
    {
        switch ($mask) {
            case 0:
                return ($row + $col) % 2 === 0;
            case 1:
                return $row % 2 === 0;
            case 2:
                return $col % 3 === 0;
            case 3:
                return ($row + $col) % 3 === 0;
            case 4:
                return (intdiv($row, 2) + intdiv($col, 3)) % 2 === 0;
            case 5:
                return (($row * $col) % 2) + (($row * $col) % 3) === 0;
            case 6:
                return ((($row * $col) % 2) + (($row * $col) % 3)) % 2 === 0;
            default:
                return ((($row + $col) % 2) + (($row * $col) % 3)) % 2 === 0;
        }
    }

    /**
     * Simplified mask penalty score (rules 1 and 2 only - consecutive runs
     * and 2x2 same-color blocks).
     *
     * @param array $matrix Size x size boolean grid.
     * @param int $size
     * @return int
     * @since 1.0.3
     */

    private static function penalty_score($matrix, $size)
    {
        $score = 0;

        for ($row = 0; $row < $size; $row++) {
            $run = 1;

            for ($col = 1; $col < $size; $col++) {
                if ($matrix[$row][$col] === $matrix[$row][$col - 1]) {
                    $run++;
                } else {
                    if ($run >= 5) {
                        $score += 3 + ($run - 5);
                    }
                    $run = 1;
                }
            }

            if ($run >= 5) {
                $score += 3 + ($run - 5);
            }
        }

        for ($col = 0; $col < $size; $col++) {
            $run = 1;

            for ($row = 1; $row < $size; $row++) {
                if ($matrix[$row][$col] === $matrix[$row - 1][$col]) {
                    $run++;
                } else {
                    if ($run >= 5) {
                        $score += 3 + ($run - 5);
                    }
                    $run = 1;
                }
            }

            if ($run >= 5) {
                $score += 3 + ($run - 5);
            }
        }

        for ($row = 0; $row < $size - 1; $row++) {
            for ($col = 0; $col < $size - 1; $col++) {
                $value = $matrix[$row][$col];

                if (
                    $matrix[$row][$col + 1] === $value &&
                    $matrix[$row + 1][$col] === $value &&
                    $matrix[$row + 1][$col + 1] === $value
                ) {
                    $score += 3;
                }
            }
        }

        return $score;
    }

    /**
     * Place a 15-bit format-info value (already masked) into its two
     * standard locations around the finder patterns.
     *
     * @param array $matrix
     * @param array $reserved
     * @param int $size
     * @param string $bits 15-character '0'/'1' string.
     * @since 1.0.3
     */

    private static function place_format_info(&$matrix, $size, $bits)
    {
        $value = bindec($bits);

        // Match the QR specification's least-significant-bit placement used
        // by standard QR implementations.
        for ($i = 0; $i < 15; $i++) {
            $mod = (($value >> $i) & 1) === 1;

            if ($i < 6) {
                $matrix[$i][8] = $mod;
            } elseif ($i < 8) {
                $matrix[$i + 1][8] = $mod;
            } else {
                $matrix[$size - 15 + $i][8] = $mod;
            }
        }

        for ($i = 0; $i < 15; $i++) {
            $mod = (($value >> $i) & 1) === 1;

            if ($i < 8) {
                $matrix[8][$size - $i - 1] = $mod;
            } elseif ($i < 9) {
                $matrix[8][15 - $i - 1 + 1] = $mod;
            } else {
                $matrix[8][15 - $i - 1] = $mod;
            }
        }

        // Fixed dark module.
        $matrix[$size - 8][8] = true;
    }

    /**
     * Compute the 15-bit masked format-info string for ECC level L and the
     * given mask pattern (0-7), using the standard BCH(15,5) generator
     * polynomial 0x537 and the fixed XOR mask 0x5412.
     *
     * @param int $mask
     * @return string 15-character '0'/'1' string.
     * @since 1.0.3
     */

    private static function format_info_bits($mask)
    {
        $ecc_bits = 0b01; // ECC level L.
        $data = ($ecc_bits << 3) | $mask; // 5 bits.
        $value = $data << 10;

        // Standard BCH division by generator 0x537 over the 15-bit field.
        $g = 0x537;
        $remainder = $value;

        for ($i = 14; $i >= 10; $i--) {
            if ($remainder & (1 << $i)) {
                $remainder ^= $g << ($i - 10);
            }
        }

        $final = ($value | $remainder) ^ 0x5412;

        return str_pad(decbin($final), 15, '0', STR_PAD_LEFT);
    }

    /**
     * Encode text (as raw bytes) into a QR module matrix.
     *
     * @param string $text
     * @return array|null Size x size array of booleans (true = dark), or null if too long.
     * @since 1.0.3
     */

    public static function get_modules($text)
    {
        self::init_gf();

        $bytes = (string) $text;
        $version = self::pick_version(strlen($bytes));

        if ($version === null) {
            return null;
        }

        $info = self::VERSIONS[$version];
        $size = $info['size'];
        $codewords = self::build_codewords($bytes, $version);

        $matrix = array_fill(0, $size, array_fill(0, $size, false));
        $reserved = array_fill(0, $size, array_fill(0, $size, false));

        $place_finder = function (&$matrix, &$reserved, $top, $left) use ($size) {
            for ($r = -1; $r <= 7; $r++) {
                for ($c = -1; $c <= 7; $c++) {
                    $row = $top + $r;
                    $col = $left + $c;

                    if ($row < 0 || $row >= $size || $col < 0 || $col >= $size) {
                        continue;
                    }

                    $reserved[$row][$col] = true;

                    $is_border = ($r === -1 || $r === 7 || $c === -1 || $c === 7);
                    $is_ring = ($r >= 0 && $r <= 6 && $c >= 0 && $c <= 6) && ($r === 0 || $r === 6 || $c === 0 || $c === 6);
                    $is_core = ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4);

                    $matrix[$row][$col] = (!$is_border) && ($is_ring || $is_core);
                }
            }
        };

        $place_finder($matrix, $reserved, 0, 0);
        $place_finder($matrix, $reserved, 0, $size - 7);
        $place_finder($matrix, $reserved, $size - 7, 0);

        // Timing patterns.
        for ($i = 8; $i < $size - 8; $i++) {
            $reserved[6][$i] = true;
            $matrix[6][$i] = ($i % 2 === 0);
            $reserved[$i][6] = true;
            $matrix[$i][6] = ($i % 2 === 0);
        }

        // Alignment patterns. For versions 2-6 the center coordinates are
        // defined by the QR specification. Skip positions that overlap a
        // finder pattern (6,6), (6,last) and (last,6).
        if (!empty($info['alignment_centers'])) {
            $centers = $info['alignment_centers'];

            foreach ($centers as $center_row) {
                foreach ($centers as $center_col) {
                    if (
                        ($center_row === 6 && $center_col === 6)
                        || ($center_row === 6 && $center_col === $size - 7)
                        || ($center_row === $size - 7 && $center_col === 6)
                    ) {
                        continue;
                    }

                    for ($r = -2; $r <= 2; $r++) {
                        for ($c = -2; $c <= 2; $c++) {
                            $row = $center_row + $r;
                            $col = $center_col + $c;
                            $reserved[$row][$col] = true;
                            $is_border = (abs($r) === 2 || abs($c) === 2);
                            $is_core = ($r === 0 && $c === 0);
                            $matrix[$row][$col] = $is_border || $is_core;
                        }
                    }
                }
            }
        }

        // Dark module (always black).
        $dark_row = 4 * $version + 9;
        $reserved[$dark_row][8] = true;
        $matrix[$dark_row][8] = true;

        // Reserve format-info areas (bits written after mask selection).
        for ($i = 0; $i <= 8; $i++) {
            $reserved[8][$i] = true;
            $reserved[$i][8] = true;
        }
        for ($i = 0; $i < 8; $i++) {
            $reserved[$size - 1 - $i][8] = true;
        }
        for ($i = 0; $i < 8; $i++) {
            $reserved[8][$size - 8 + $i] = true;
        }

        // Build the full codeword bit stream (plus version remainder bits).
        $bit_stream = '';
        foreach ($codewords as $codeword) {
            $bit_stream .= str_pad(decbin($codeword), 8, '0', STR_PAD_LEFT);
        }
        $bit_stream .= str_repeat('0', $info['remainder_bits']);

        $bit_index = 0;
        $bit_length = strlen($bit_stream);
        $direction_up = true;
        $col = $size - 1;

        while ($col > 0) {
            if ($col === 6) {
                $col--;
            }

            for ($count = 0; $count < $size; $count++) {
                $row = $direction_up ? ($size - 1 - $count) : $count;

                foreach ([$col, $col - 1] as $c) {
                    if (!$reserved[$row][$c]) {
                        $bit = $bit_index < $bit_length ? $bit_stream[$bit_index] : '0';
                        $matrix[$row][$c] = ($bit === '1');
                        $bit_index++;
                    }
                }
            }

            $direction_up = !$direction_up;
            $col -= 2;
        }

        // Try all 8 masks on non-reserved modules, pick the lowest penalty.
        $best_mask = 0;
        $best_score = null;
        $best_matrix = null;

        for ($mask = 0; $mask < 8; $mask++) {
            $candidate = $matrix;

            for ($row = 0; $row < $size; $row++) {
                for ($col2 = 0; $col2 < $size; $col2++) {
                    if (!$reserved[$row][$col2] && self::mask_bit($mask, $row, $col2)) {
                        $candidate[$row][$col2] = !$candidate[$row][$col2];
                    }
                }
            }

            $score = self::penalty_score($candidate, $size);

            if ($best_score === null || $score < $best_score) {
                $best_score = $score;
                $best_mask = $mask;
                $best_matrix = $candidate;
            }
        }

        self::place_format_info($best_matrix, $size, self::format_info_bits($best_mask));

        return $best_matrix;
    }
}
