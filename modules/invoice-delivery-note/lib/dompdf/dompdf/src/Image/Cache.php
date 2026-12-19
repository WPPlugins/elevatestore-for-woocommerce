<?php

/**
 * @package dompdf
 * @link    https://github.com/dompdf/dompdf
 * @license http://www.gnu.org/copyleft/lesser.html GNU Lesser General Public License
 */

namespace Dompdf\Image;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Dompdf\Options;
use Dompdf\Helpers;
use Dompdf\Exception\ImageException;

/**
 * Resolves image URLs and downloads and caches remote images.
 *
 * @package dompdf
 */
class Cache
{
    /**
     * Cached downloaded images.
     *
     * @var array
     */
    protected static $_cache = [];

    /**
     * Temporary image files.
     *
     * @var array
     */
    protected static $tempImages = [];

    /**
     * SVG image references used to detect circular references.
     *
     * @var array
     */
    protected static $svgRefs = [];

    /**
     * Broken-image placeholder.
     *
     * @var string
     */
    public static $esfw_broken_image = "data:image/svg+xml;charset=utf8,%3C?xml version='1.0'?%3E%3Csvg width='64' height='64' xmlns='http://www.w3.org/2000/svg'%3E%3Cg%3E%3Crect stroke='%23666666' id='svg_1' height='60.499994' width='60.166667' y='1.666669' x='1.999998' stroke-width='1.5' fill='none'/%3E%3Cline stroke-linecap='null' stroke-linejoin='null' id='svg_3' y2='59.333253' x2='59.749916' y1='4.333415' x1='4.250079' stroke-width='1.5' stroke='%23999999' fill='none'/%3E%3Cline stroke-linecap='null' stroke-linejoin='null' id='svg_4' y2='59.999665' x2='4.062838' y1='3.750342' x1='60.062164' stroke-width='1.5' stroke='%23999999' fill='none'/%3E%3C/g%3E%3C/svg%3E";

    /**
     * Generic image error message.
     *
     * @var string
     */
    public static $error_message = "Image not found or type unknown";

    /**
     * Resolve and fetch an image.
     *
     * @param string  $url       Image URL.
     * @param string  $protocol  Default protocol.
     * @param string  $host      Default host.
     * @param string  $base_path Default path.
     * @param Options $options   Dompdf options.
     *
     * @return array
     */
    public static function resolve_url($url, $protocol, $host, $base_path, Options $options)
    {
        $full_url = null;
        $tempfile = null;
        $resolved_url = null;
        $type = null;
        $message = null;

        try {
            $full_url = Helpers::build_url(
                $protocol,
                $host,
                $base_path,
                $url,
                $options->getChroot()
            );

            if ($full_url === null) {
                throw new ImageException(
                    "Unable to parse image URL.",
                    2
                );
            }

            $parsed_url = Helpers::explode_url($full_url);
            $protocol = strtolower($parsed_url["protocol"]);
            $is_data_uri = strpos($protocol, "data:") === 0;
            $allowed_protocols = $options->getAllowedProtocols();

            if (!array_key_exists($protocol, $allowed_protocols)) {
                throw new ImageException(
                    "The image communication protocol is not supported.",
                    2
                );
            }

            foreach ($allowed_protocols[$protocol]["rules"] as $rule) {
                [$result, $message] = $rule($full_url);

                if (!$result) {
                    throw new ImageException(
                        "The image URL failed its protocol validation.",
                        2
                    );
                }
            }

            if ($protocol === "file://") {
                $resolved_url = $full_url;
            } elseif (isset(self::$_cache[$full_url])) {
                $resolved_url = self::$_cache[$full_url];
            } else {
                $tmp_dir = $options->getTempDir();

                $resolved_url = @tempnam($tmp_dir, "ca_dompdf_img_");

                if ($resolved_url === false) {
                    $resolved_url = null;

                    throw new ImageException(
                        "Unable to create a temporary image file.",
                        2
                    );
                }

                $tempfile = $resolved_url;
                $image = null;

                if ($is_data_uri) {
                    $parsed_data_uri = Helpers::parse_data_uri($url);

                    if ($parsed_data_uri !== false) {
                        $image = $parsed_data_uri["data"];
                    }
                } else {
                    list($image, $http_response_header) = Helpers::getFileContent(
                        $full_url,
                        $options->getHttpContext()
                    );
                }

                if ($image === null) {
                    $msg = $is_data_uri
                        ? "Data URI could not be parsed."
                        : "Image could not be found.";

                    throw new ImageException($msg, 2);
                }

                if (@file_put_contents($resolved_url, $image) === false) {
                    throw new ImageException(
                        "Unable to write the temporary image file.",
                        2
                    );
                }

                self::$_cache[$full_url] = $resolved_url;
            }

            if (
                !is_readable($resolved_url) ||
                !filesize($resolved_url)
            ) {
                throw new ImageException(
                    "Image is not readable or is empty.",
                    2
                );
            }

            list(
                $width,
                $height,
                $type,
                ,
                ,
                ,
                ,
                $imageBytes
            ) = Helpers::dompdf_getimagesize(
                $resolved_url,
                $options->getHttpContext()
            );

            $supported_types = [
                "gif",
                "png",
                "jpeg",
                "bmp",
                "svg",
                "webp",
            ];

            if (
                !$width ||
                !$height ||
                !in_array($type, $supported_types, true)
            ) {
                throw new ImageException(
                    "Image type is not supported.",
                    2
                );
            }

            $maxImageBytes = $options->getImageByteSizeLimit();

            if (
                $width <= 0 ||
                $height <= 0 ||
                (
                    $maxImageBytes > 0 &&
                    (
                        $imageBytes === null ||
                        $imageBytes > $maxImageBytes
                    )
                )
            ) {
                throw new ImageException(
                    "Image dimensions or size exceed the configured limit.",
                    2
                );
            }

            if ($type === "svg") {
                $parser = xml_parser_create("utf-8");

                xml_parser_set_option(
                    $parser,
                    XML_OPTION_CASE_FOLDING,
                    false
                );

                xml_set_element_handler(
                    $parser,
                    function ($parser, $name, $attributes) use (
                        $options,
                        $parsed_url,
                        $full_url
                    ) {
                        if (strtolower($name) !== "image") {
                            return;
                        }

                        if (!array_key_exists($full_url, self::$svgRefs)) {
                            self::$svgRefs[$full_url] = [];
                        }

                        $attributes = array_change_key_case(
                            $attributes,
                            CASE_LOWER
                        );

                        $urls = [
                            $attributes["xlink:href"] ?? "",
                            $attributes["href"] ?? "",
                        ];

                        foreach ($urls as $url) {
                            if (empty($url)) {
                                continue;
                            }

                            $inner_full_url = Helpers::build_url(
                                $parsed_url["protocol"],
                                $parsed_url["host"],
                                $parsed_url["path"],
                                $url,
                                $options->getChroot()
                            );

                            if (empty($inner_full_url)) {
                                throw new ImageException(
                                    "An SVG image references an unresolved resource.",
                                    2
                                );
                            }

                            self::detectCircularRef(
                                $full_url,
                                $inner_full_url
                            );

                            self::$svgRefs[$full_url][] = $inner_full_url;

                            list(
                                $inner_resolved_url,
                                $inner_type,
                                $message
                            ) = self::resolve_url(
                                $url,
                                $parsed_url["protocol"],
                                $parsed_url["host"],
                                $parsed_url["path"],
                                $options
                            );

                            if (!empty($message)) {
                                throw new ImageException(
                                    "An SVG image references a restricted resource.",
                                    2
                                );
                            }
                        }
                    },
                    null
                );

                $fp = fopen($resolved_url, "r");

                if ($fp !== false) {
                    try {
                        while (($line = fread($fp, 8192)) !== false && $line !== "") {
                            if (xml_parse($parser, $line, false) === 0) {
                                throw new ImageException(
                                    "The SVG image could not be parsed.",
                                    2
                                );
                            }
                        }

                        if (xml_parse($parser, "", true) === 0) {
                            throw new ImageException(
                                "The SVG image could not be parsed.",
                                2
                            );
                        }
                    } finally {
                        fclose($fp);
                    }
                }

                if (PHP_MAJOR_VERSION < 8) {
                    xml_parser_free($parser);
                }
            }
        } catch (ImageException $e) {
            if ($tempfile !== null && file_exists($tempfile)) {
                unlink($tempfile);
            }

            $resolved_url = self::$esfw_broken_image;

            list($width, $height, $type) = Helpers::dompdf_getimagesize(
                $resolved_url,
                $options->getHttpContext()
            );

            $message = self::$error_message;

            Helpers::record_warnings(
                $e->getCode(),
                $e->getMessage() . "\n" . (string) $url,
                $e->getFile(),
                $e->getLine()
            );

            if ($full_url !== null) {
                self::$_cache[$full_url] = $resolved_url;
            }
        }

        return [$resolved_url, $type, $message];
    }

    /**
     * Detect circular SVG references.
     *
     * @param string $src    Source URL.
     * @param string $target Target URL.
     *
     * @return void
     */
    public static function detectCircularRef(string $src, string $target)
    {
        if (!array_key_exists($target, self::$svgRefs)) {
            return;
        }

        foreach (self::$svgRefs[$target] as $ref) {
            if ($ref === $src) {
                throw new ImageException(
                    "Circular external SVG image reference detected.",
                    2
                );
            }

            self::detectCircularRef($src, $ref);
        }
    }

    /**
     * Register a temporary image.
     *
     * @param string $filePath Original image path.
     * @param string $tempPath Temporary image path.
     * @param string $key      Cache key.
     *
     * @return void
     */
    public static function addTempImage(
        string $filePath,
        string $tempPath,
        string $key = "default"
    ): void {
        if (!isset(self::$tempImages[$filePath])) {
            self::$tempImages[$filePath] = [];
        }

        self::$tempImages[$filePath][$key] = $tempPath;
    }

    /**
     * Get a registered temporary image.
     *
     * @param string $filePath Original image path.
     * @param string $key      Cache key.
     *
     * @return string|null
     */
    public static function getTempImage(
        string $filePath,
        string $key = "default"
    ): ?string {
        return self::$tempImages[$filePath][$key] ?? null;
    }

    /**
     * Clear cached temporary images.
     *
     * @param bool $debugPng Enable debug output.
     *
     * @return void
     */
    public static function clear(bool $debugPng = false)
    {
        foreach (self::$_cache as $file) {
            if ($file === self::$esfw_broken_image) {
                continue;
            }

            if ($debugPng) {
                printf(
                    '[clear unlink %s]',
                    esc_html((string) $file)
                );
            }

            if (file_exists($file)) {
                unlink($file);
            }
        }

        foreach (self::$tempImages as $versions) {
            foreach ($versions as $file) {
                if ($file === self::$esfw_broken_image) {
                    continue;
                }

                if ($debugPng) {
                    printf(
                        '[unlink temp image %s]',
                        esc_html((string) $file)
                    );
                }

                if (file_exists($file)) {
                    unlink($file);
                }
            }
        }

        self::$_cache = [];
        self::$tempImages = [];
        self::$svgRefs = [];
    }

    /**
     * Detect the image type.
     *
     * @param string $file    Image path.
     * @param mixed  $context Optional stream context.
     *
     * @return string|null
     */
    public static function detect_type($file, $context = null)
    {
        list(, , $type) = Helpers::dompdf_getimagesize(
            $file,
            $context
        );

        return $type;
    }

    /**
     * Check whether a URL is the broken-image placeholder.
     *
     * @param string $url Image URL.
     *
     * @return bool
     */
    public static function is_broken($url)
    {
        return $url === self::$esfw_broken_image;
    }
}

$esfw_broken_image_path = realpath(
    __DIR__ . "/../../lib/res/broken_image.svg"
);

if ($esfw_broken_image_path !== false && file_exists($esfw_broken_image_path)) {
    Cache::$esfw_broken_image = $esfw_broken_image_path;
}
