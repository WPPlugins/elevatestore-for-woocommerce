<?php

if (!defined('ABSPATH')) {
    exit;
}

class ESFW_Product_Badge
{

    /**
     * Manual badge types selectable on the product/variation edit screen.
     * @since 1.0.3
     */

    const MANUAL_TYPES = ['none', 'sale', 'new', 'featured', 'bestseller', 'low_stock', 'trending', 'recently_added', 'out_of_stock', 'custom'];

    /**
     * Automatic badge rules in priority order (first = highest priority).
     * The option suffix, default label and whether the rule depends on
     * computed/aggregated data ("dynamic") are listed together.
     * @since 1.0.3
     */

    const AUTOMATIC_RULES = [
        'sale'           => ['label' => 'Sale'],
        'new_arrival'    => ['label' => 'New Arrival'],
        'featured'       => ['label' => 'Featured'],
        'best_seller'    => ['label' => 'Best Seller'],
        'low_stock'      => ['label' => 'Low Stock'],
        'out_of_stock'   => ['label' => 'Out of Stock'],
        'trending'       => ['label' => 'Trending'],
        'recently_added' => ['label' => 'Recently Added'],
        'popular'        => ['label' => 'Popular'],
    ];

    /**
     * Groups badges that communicate the same meaning so only one per group
     * is ever shown at once (e.g. "New" and "New Arrival"). Keyed by
     * automatic rule / manual badge type, valued by a shared group name.
     * @since 1.0.3
     */

    const MEANING_GROUPS = [
        // 'sale', 'featured' and 'low_stock' are shared keys: the manual
        // badge type and the automatic rule use the same string for these.
        'sale'           => 'sale',
        'featured'       => 'featured',
        'low_stock'      => 'low_stock',
        // Manual-only vs. automatic-only keys that mean the same thing.
        'new'            => 'new',
        'new_arrival'    => 'new',
        'bestseller'     => 'bestseller',
        'best_seller'    => 'bestseller',
        // Remaining automatic-only rules.
        'out_of_stock'   => 'out_of_stock',
        'trending'       => 'trending',
        'recently_added' => 'recently_added',
        'popular'        => 'popular',
    ];

    /**
     * Supported badge positions for the appearance settings.
     * @since 1.0.3
     */

    const BADGE_POSITIONS = ['top-left', 'top-right', 'bottom-left', 'bottom-right'];

    /**
     * Supported badge animations for the appearance settings.
     * @since 1.0.3
     */

    const BADGE_ANIMATIONS = ['none', 'fade', 'bounce', 'pulse'];

    /**
     * Badge size presets. Replaces the old raw Border Radius/Font Size/Padding
     * sliders: the user picks a size, the plugin derives sensible values so a
     * badge can't be misconfigured into looking broken.
     *
     * Values target a premium, clearly-visible badge rather than a thin label:
     * ~36-48px tall, 14-16px bold text, generous padding. Each shape's radius
     * is tuned separately (`pill_radius` grows with size like a real pill;
     * `rounded_radius`/`rect_radius` stay closer to fixed, modern-but-subtle
     * corner values) since a single radius doesn't suit every shape.
     * @since 1.0.3
     */
    const BADGE_SIZES = [
        'small'  => [
            'font_size'      => 14,
            'pad_v'          => 10,
            'pad_h'          => 18,
            'min_height'     => 36,
            'pill_radius'    => 18,
            'rounded_radius' => 10,
            'rect_radius'    => 3,
        ],
        'medium' => [
            'font_size'      => 15,
            'pad_v'          => 12,
            'pad_h'          => 22,
            'min_height'     => 42,
            'pill_radius'    => 22,
            'rounded_radius' => 12,
            'rect_radius'    => 4,
        ],
        'large'  => [
            'font_size'      => 16,
            'pad_v'          => 14,
            'pad_h'          => 28,
            'min_height'     => 48,
            'pill_radius'    => 26,
            'rounded_radius' => 14,
            'rect_radius'    => 5,
        ],
    ];

    /**
     * Supported badge content types: a colored text label, or an image.
     * @since 1.0.3
     */

    const BADGE_TYPES = ['text', 'image'];

    /**
     * Where the image comes from when Badge Type is "image".
     * @since 1.0.3
     */

    const IMAGE_SOURCES = ['builtin', 'custom'];

    /**
     * Display width presets for image badges.
     * @since 1.0.3
     */

    const IMAGE_WIDTHS = ['small', 'medium', 'large', 'auto'];

    /**
     * File extensions recognised when scanning assets/images/badges/ for the
     * built-in image library.
     * @since 1.0.3
     */

    const BUILTIN_IMAGE_EXTENSIONS = ['svg', 'png', 'webp', 'jpg', 'jpeg'];

    /**
     * Maps a badge's meaning (see MEANING_GROUPS) to the built-in image
     * filename that matches it semantically, so Image Badge mode
     * automatically shows the right picture per badge instead of repeating a
     * single generic image across every badge shown at once (which would
     * defeat the point of "respect multiple badge logic" once more than one
     * badge is visible).
     *
     * Meanings not listed here (e.g. free-form "Custom" manual text) fall
     * back to whichever image the admin picked in the built-in gallery
     * (`esfw_badge_builtin_image`). If one of these files is ever removed
     * from assets/images/badges/, get_builtin_image_url() simply returns ''
     * for it rather than erroring.
     * @since 1.0.3
     */

    const IMAGE_MEANING_MAP = [
        'sale'           => 'sale.svg',
        'new'            => 'new-arrival.svg',
        'bestseller'     => 'best-seller.svg',
        'trending'       => 'trending.svg',
        'low_stock'      => 'limited.svg',
        'featured'       => 'featured.svg',
        'popular'        => 'popular.svg',
        'out_of_stock'   => 'out-of-stock.svg',
        'recently_added' => 'new.svg',
    ];
    /**
     * Preset badge designs as inline SVG templates.
     * {{BG}}, {{TEXT_COLOR}}, and {{TEXT}} are replaced at render time.
     * Shared SVG classes keep all designs compatible with the admin preview.
     * @since 1.0.4
     */
    const BADGE_DESIGN_SVG = [
        '01' => '<svg width="60" height="30" viewBox="0 0 60 30" fill="none" xmlns="http://www.w3.org/2000/svg" class="esfw-design-svg" preserveAspectRatio="xMidYMid meet"> <rect x="1" y="1" width="58" height="28" rx="14" fill="{{BG}}" stroke="white" stroke-width="2" class="esfw-design-svg-bg" /> <text fill="{{TEXT_COLOR}}" font-family="Poppins" font-size="12" font-weight="600" text-anchor="middle" class="esfw-design-svg-text"> <tspan x="30" y="19" class="esfw-design-svg-tspan">{{TEXT}}</tspan> </text> </svg>',

        '02' => '<svg width="60" height="30" viewBox="0 0 60 30" fill="none" xmlns="http://www.w3.org/2000/svg" class="esfw-design-svg" preserveAspectRatio="xMidYMid meet"> <rect x="1" y="1" width="58" height="28" fill="{{BG}}" stroke="white" stroke-width="2" class="esfw-design-svg-bg" /> <text fill="{{TEXT_COLOR}}" font-family="Poppins" font-size="12" font-weight="600" text-anchor="middle" class="esfw-design-svg-text"> <tspan x="30" y="19" class="esfw-design-svg-tspan">{{TEXT}}</tspan> </text> </svg>',

        '03' => '<svg width="49" height="50" viewBox="0 0 49 50" fill="none" xmlns="http://www.w3.org/2000/svg" class="esfw-design-svg" preserveAspectRatio="xMidYMid meet"> <path d="M21 42.5L7.5 36.0048V48.9952L21 42.5Z" fill="{{BG}}" class="esfw-design-svg-bg" /> <ellipse cx="24.5" cy="24" rx="24.5" ry="24" fill="{{BG}}" class="esfw-design-svg-bg" /> <text fill="{{TEXT_COLOR}}" font-family="Inter, sans-serif" font-size="11" font-weight="600" text-anchor="middle" class="esfw-design-svg-text"> <tspan x="24.5" y="28" class="esfw-design-svg-tspan">{{TEXT}}</tspan> </text> </svg>',

        '04' => '<svg width="53" height="52" viewBox="0 0 53 52" fill="none" xmlns="http://www.w3.org/2000/svg" class="esfw-design-svg" preserveAspectRatio="xMidYMid meet"> <mask id="path-1-inside-1_49_30" fill="white"> <path d="M51.9754 26.5C49.7152 40 39.2378 51.5 22.8442 51.5C6.45054 51.5 -2.76217 42.5 0.737819 24C2.59673 14.1743 12.2967 0 24.351 0C38.4979 0 54.2356 13 51.9754 26.5Z" class="esfw-design-svg-bg" /> </mask> <path d="M51.9754 26.5C49.7152 40 39.2378 51.5 22.8442 51.5C6.45054 51.5 -2.76217 42.5 0.737819 24C2.59673 14.1743 12.2967 0 24.351 0C38.4979 0 54.2356 13 51.9754 26.5Z" fill="{{BG}}" stroke="#4A8800" stroke-width="2" mask="url(#path-1-inside-1_49_30)" class="esfw-design-svg-bg" /> <text fill="{{TEXT_COLOR}}" style="white-space: pre" xml:space="preserve" font-family="Inter" font-size="12" letter-spacing="0em" class="esfw-design-svg-text"> <tspan x="15.541" y="31.8636" class="esfw-design-svg-tspan">{{TEXT}}</tspan> </text> </svg>',

        '05' => '<svg width="48" height="48" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg" class="esfw-design-svg" preserveAspectRatio="xMidYMid meet"> <rect x="1" y="1" width="46" height="46" fill="{{BG}}" stroke="white" stroke-width="2" class="esfw-design-svg-bg" /> <text fill="{{TEXT_COLOR}}" font-family="Inter" font-size="12" text-anchor="middle" class="esfw-design-svg-text"> <tspan x="24" y="28.8636" class="esfw-design-svg-tspan">{{TEXT}}</tspan> </text> </svg>',

        '06' => '<svg width="60" height="60" viewBox="0 0 60 60" fill="none" xmlns="http://www.w3.org/2000/svg" class="esfw-design-svg" preserveAspectRatio="xMidYMid meet"> <defs> <filter id="esfw-shape09-shadow-admin" x="0" y="0" width="60" height="60" filterUnits="userSpaceOnUse" color-interpolation-filters="sRGB"> <feFlood flood-opacity="0" result="BackgroundImageFix" /> <feColorMatrix in="SourceAlpha" type="matrix" values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 127 0" result="hardAlpha" /> <feOffset dx="2" dy="4" /> <feGaussianBlur stdDeviation="2" /> <feComposite in2="hardAlpha" operator="out" /> <feColorMatrix type="matrix" values="0 0 0 0 0.839216 0 0 0 0 0.839216 0 0 0 0 0.839216 0 0 0 1 0" /> <feBlend mode="normal" in2="BackgroundImageFix" result="esfw-shape09-shadow-admin-blend" /> <feBlend mode="normal" in="SourceGraphic" in2="esfw-shape09-shadow-admin-blend" result="shape" /> </filter> </defs> <g filter="url(#esfw-shape09-shadow-admin)"> <path d="M54 20.4018C54 34.8887 42.5 43.7181 30.75 50.033C14 55.3763 2 40.7178 2 26.2309C2 11.744 14.8718 0 30.75 0C46.6282 0 54 3.5 54 20.4018Z" fill="{{BG}}" stroke="white" stroke-width="2" class="esfw-design-svg-bg" /> </g> <text fill="{{TEXT_COLOR}}" font-family="Inter" font-size="12" text-anchor="middle" class="esfw-design-svg-text"> <tspan x="27" y="29.8636" class="esfw-design-svg-tspan">{{TEXT}}</tspan> </text> </svg>',

        '07' => '<svg width="61" height="60" viewBox="0 0 61 60" fill="none" xmlns="http://www.w3.org/2000/svg" class="esfw-design-svg" preserveAspectRatio="xMidYMid meet"> <defs> <filter id="esfw-shape10-shadow-admin" x="0" y="0" width="61" height="60" filterUnits="userSpaceOnUse" color-interpolation-filters="sRGB"> <feFlood flood-opacity="0" result="BackgroundImageFix" /> <feColorMatrix in="SourceAlpha" type="matrix" values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 127 0" result="hardAlpha" /> <feOffset dy="3" /> <feGaussianBlur stdDeviation="2" /> <feComposite in2="hardAlpha" operator="out" /> <feColorMatrix type="matrix" values="0 0 0 0 0.576923 0 0 0 0 0.557507 0 0 0 0 0.557507 0 0 0 0.51 0" /> <feBlend mode="normal" in2="BackgroundImageFix" result="esfw-shape10-shadow-admin-blend" /> <feBlend mode="normal" in="SourceGraphic" in2="esfw-shape10-shadow-admin-blend" result="shape" /> </filter> </defs> <g filter="url(#esfw-shape10-shadow-admin)"> <path d="M57 23.4959C57 39.5323 42.296 52.5 26.7818 52.5C11.2676 52.5 4 39.5323 4 23.4959C4 7.4595 15.2676 1 30.7818 1C46.296 1 57 7.4595 57 23.4959Z" fill="{{BG}}" stroke="white" stroke-width="2" class="esfw-design-svg-bg" /> </g> <text fill="{{TEXT_COLOR}}" font-family="Inter" font-size="12" text-anchor="middle" class="esfw-design-svg-text"> <tspan x="28" y="31.8636" class="esfw-design-svg-tspan">{{TEXT}}</tspan> </text> </svg>',

        '11' => '<svg width="62" height="62" viewBox="0 0 62 62" fill="none" xmlns="http://www.w3.org/2000/svg" class="esfw-design-svg" preserveAspectRatio="xMidYMid meet"> <defs> <filter id="esfw-shape11-shadow-admin" x="0" y="0" width="61.5712" height="61.2228" filterUnits="userSpaceOnUse" color-interpolation-filters="sRGB"> <feFlood flood-opacity="0" result="BackgroundImageFix" /> <feColorMatrix in="SourceAlpha" type="matrix" values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 127 0" result="hardAlpha" /> <feOffset dy="4" /> <feGaussianBlur stdDeviation="2" /> <feComposite in2="hardAlpha" operator="out" /> <feColorMatrix type="matrix" values="0 0 0 0 0.839216 0 0 0 0 0.839216 0 0 0 0 0.839216 0 0 0 1 0" /> <feBlend mode="normal" in2="BackgroundImageFix" result="esfw-shape11-shadow-admin-blend" /> <feBlend mode="normal" in="SourceGraphic" in2="esfw-shape11-shadow-admin-blend" result="shape" /> </filter> </defs> <g filter="url(#esfw-shape11-shadow-admin)"> <path d="M57.3794 21.3454C55.5659 36.2306 54.1527 55.8202 34.8794 52.9379C21.8794 50.9937 7.87941 38.3567 4.37941 23.7756C1.65599 12.4298 13.8794 5.92979 31.8794 0.929789C45.3794 -2.82021 59.3794 4.9298 57.3794 21.3454Z" fill="{{BG}}" stroke="white" stroke-width="2" class="esfw-design-svg-bg" /> </g> <text fill="{{TEXT_COLOR}}" font-family="Inter" font-size="12" text-anchor="middle" class="esfw-design-svg-text"> <tspan x="29" y="29.3632" class="esfw-design-svg-tspan">{{TEXT}}</tspan> </text> </svg>',

        '12' => '<svg width="60" height="59" viewBox="0 0 60 59" fill="none" xmlns="http://www.w3.org/2000/svg" class="esfw-design-svg" preserveAspectRatio="xMidYMid meet"> <defs> <filter id="esfw-shape12-shadow-admin" x="7.62939e-06" y="0" width="59.5766" height="58.9999" filterUnits="userSpaceOnUse" color-interpolation-filters="sRGB"> <feFlood flood-opacity="0" result="BackgroundImageFix" /> <feColorMatrix in="SourceAlpha" type="matrix" values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 127 0" result="hardAlpha" /> <feOffset dx="5" dy="4" /> <feGaussianBlur stdDeviation="1" /> <feComposite in2="hardAlpha" operator="out" /> <feColorMatrix type="matrix" values="0 0 0 0 0.839216 0 0 0 0 0.839216 0 0 0 0 0.839216 0 0 0 1 0" /> <feBlend mode="normal" in2="BackgroundImageFix" result="esfw-shape12-shadow-admin-blend" /> <feBlend mode="normal" in="SourceGraphic" in2="esfw-shape12-shadow-admin-blend" result="shape" /> </filter> </defs> <g filter="url(#esfw-shape12-shadow-admin)"> <path d="M52.5 20.4999C53.749 31.4288 39.7095 50.4969 11.5255 52.9841C5.25882 53.5371 -2.85955 39.5265 1.00102 24.4205C3.87133 13.1893 22.7869 -3.78366 40.1879 0.753433C43 1.48666 50.5 2.99991 52.5 20.4999Z" fill="{{BG}}" stroke="white" stroke-width="2" class="esfw-design-svg-bg" /> </g> <text fill="{{TEXT_COLOR}}" font-family="Inter" font-size="12" text-anchor="middle" class="esfw-design-svg-text"> <tspan x="26" y="30.5898" class="esfw-design-svg-tspan">{{TEXT}}</tspan> </text> </svg>',

        '13' => '<svg width="57" height="59" viewBox="0 0 57 59" fill="none" xmlns="http://www.w3.org/2000/svg" class="esfw-design-svg" preserveAspectRatio="xMidYMid meet"> <defs> <filter id="esfw-shape13-shadow-admin" x="0" y="0" width="56.3283" height="58.5" filterUnits="userSpaceOnUse" color-interpolation-filters="sRGB"> <feFlood flood-opacity="0" result="BackgroundImageFix" /> <feColorMatrix in="SourceAlpha" type="matrix" values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 127 0" result="hardAlpha" /> <feOffset dy="5" /> <feGaussianBlur stdDeviation="1" /> <feComposite in2="hardAlpha" operator="out" /> <feColorMatrix type="matrix" values="0 0 0 0 0.847059 0 0 0 0 0.847059 0 0 0 0 0.847059 0 0 0 1 0" /> <feBlend mode="normal" in2="BackgroundImageFix" result="esfw-shape13-shadow-admin-blend" /> <feBlend mode="normal" in="SourceGraphic" in2="esfw-shape13-shadow-admin-blend" result="shape" /> </filter> </defs> <g filter="url(#esfw-shape13-shadow-admin)"> <path d="M52.8346 25.75C59.8802 47 40.5096 51.5 25.8802 51.5C10.3802 48 7.73046 40.5 2.33459 25.75C-0.119784 9.5 11.2508 0 25.8802 0C40.5096 0 49.3802 12 52.8346 25.75Z" fill="{{BG}}" stroke="white" stroke-width="2" class="esfw-design-svg-bg" /> </g> <text fill="{{TEXT_COLOR}}" font-family="Inter" font-size="12" text-anchor="middle" class="esfw-design-svg-text"> <tspan x="27" y="30.3636" class="esfw-design-svg-tspan">{{TEXT}}</tspan> </text> </svg>',

        '14' => '<svg width="52" height="52" viewBox="0 0 52 52" fill="none" xmlns="http://www.w3.org/2000/svg" class="esfw-design-svg" preserveAspectRatio="xMidYMid meet"> <defs> <filter id="esfw-shape14-shadow-admin" x="0" y="0" width="52" height="52" filterUnits="userSpaceOnUse" color-interpolation-filters="sRGB"> <feFlood flood-opacity="0" result="BackgroundImageFix" /> <feColorMatrix in="SourceAlpha" type="matrix" values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 127 0" result="hardAlpha" /> <feOffset dy="4" /> <feGaussianBlur stdDeviation="2" /> <feComposite in2="hardAlpha" operator="out" /> <feColorMatrix type="matrix" values="0 0 0 0 0.843137 0 0 0 0 0.843137 0 0 0 0 0.843137 0 0 0 1 0" /> <feBlend mode="normal" in2="BackgroundImageFix" result="esfw-shape14-shadow-admin-blend" /> <feBlend mode="normal" in="SourceGraphic" in2="esfw-shape14-shadow-admin-blend" result="shape" /> </filter> </defs> <g filter="url(#esfw-shape14-shadow-admin)"> <circle cx="26" cy="22" r="22" fill="{{BG}}" class="esfw-design-svg-bg" /> <circle cx="26" cy="22" r="21" stroke="#FFFFFF" stroke-width="2" fill="none" /> </g> <text fill="{{TEXT_COLOR}}" font-family="Inter" font-size="12" text-anchor="middle" class="esfw-design-svg-text"> <tspan x="26" y="25.8636" class="esfw-design-svg-tspan">{{TEXT}}</tspan> </text> </svg>',

        '15' => '<svg width="58" height="58" viewBox="0 0 58 58" fill="none" xmlns="http://www.w3.org/2000/svg" class="esfw-design-svg" preserveAspectRatio="xMidYMid meet"> <defs> <filter id="esfw-shape15-blur-admin" x="0" y="0" width="58" height="58" filterUnits="userSpaceOnUse" color-interpolation-filters="sRGB"> <feFlood flood-opacity="0" result="BackgroundImageFix" /> <feBlend mode="normal" in="SourceGraphic" in2="BackgroundImageFix" result="shape" /> <feGaussianBlur stdDeviation="2" result="esfw-shape15-blur-admin-out" /> </filter> </defs> <g opacity="0.5" filter="url(#esfw-shape15-blur-admin)"> <circle cx="29" cy="29" r="25" fill="#259AB4" /> </g> <rect x="10.8182" y="10.8182" width="36.3636" height="35.2273" rx="11" fill="{{BG}}" class="esfw-design-svg-bg" /> <text fill="{{TEXT_COLOR}}" font-family="Inter" font-size="12" text-anchor="middle" class="esfw-design-svg-text"> <tspan x="29" y="33.3409" class="esfw-design-svg-tspan">{{TEXT}}</tspan> </text> </svg>',

        '16' => '<svg width="58" height="58" viewBox="0 0 58 58" fill="none" xmlns="http://www.w3.org/2000/svg" class="esfw-design-svg" preserveAspectRatio="xMidYMid meet"> <g opacity="0.5" filter="url(#filter0_f_50_57)"> <circle cx="29" cy="29" r="25" fill="#CA3486" /> <circle cx="29" cy="29" r="24.5" stroke="#DFE522" /> </g> <rect x="10.8182" y="10.8182" width="36.3636" height="35.2273" rx="11" fill="{{BG}}" class="esfw-design-svg-bg" /> <rect x="10.8182" y="10.8182" width="36.3636" height="35.2273" rx="11" fill="{{BG}}" class="esfw-design-svg-bg" /> <text fill="{{TEXT_COLOR}}" style="white-space: pre" xml:space="preserve" font-family="Inter" font-size="12" letter-spacing="0em" class="esfw-design-svg-text"> <tspan x="18.6092" y="30.8636" class="esfw-design-svg-tspan">{{TEXT}}</tspan> </text> <defs> <filter id="filter0_f_50_57" x="0" y="0" width="58" height="58" filterUnits="userSpaceOnUse" color-interpolation-filters="sRGB"> <feFlood flood-opacity="0" result="BackgroundImageFix" /> <feBlend mode="normal" in="SourceGraphic" in2="BackgroundImageFix" result="shape" /> <feGaussianBlur stdDeviation="2" result="effect1_foregroundBlur_50_57" /> </filter> </defs> </svg>',

        '17' => '<svg width="58" height="58" viewBox="0 0 58 58" fill="none" xmlns="http://www.w3.org/2000/svg" class="esfw-design-svg" preserveAspectRatio="xMidYMid meet"> <g opacity="0.5" filter="url(#filter0_f_50_82)"> <circle cx="29" cy="29" r="25" fill="#AFB425" /> <circle cx="29" cy="29" r="24.5" stroke="#AFB425" /> </g> <rect x="10.8182" y="10.8182" width="36.3636" height="35.2273" rx="11" fill="{{BG}}" class="esfw-design-svg-bg" /> <rect x="10.8182" y="10.8182" width="36.3636" height="35.2273" rx="11" fill="{{BG}}" class="esfw-design-svg-bg" /> <text fill="{{TEXT_COLOR}}" style="white-space: pre" xml:space="preserve" font-family="Inter" font-size="12" letter-spacing="0em" class="esfw-design-svg-text"> <tspan x="18.6092" y="31.3409" class="esfw-design-svg-tspan">{{TEXT}}</tspan> </text> <defs> <filter id="filter0_f_50_82" x="0" y="0" width="58" height="58" filterUnits="userSpaceOnUse" color-interpolation-filters="sRGB"> <feFlood flood-opacity="0" result="BackgroundImageFix" /> <feBlend mode="normal" in="SourceGraphic" in2="BackgroundImageFix" result="shape" /> <feGaussianBlur stdDeviation="2" result="effect1_foregroundBlur_50_82" /> </filter> </defs> </svg>',

        '18' => '<svg width="58" height="58" viewBox="0 0 58 58" fill="none" xmlns="http://www.w3.org/2000/svg" class="esfw-design-svg" preserveAspectRatio="xMidYMid meet"> <g opacity="0.5" filter="url(#filter0_f_50_76)"> <circle cx="29" cy="29" r="25" fill="#6874F5" /> <circle cx="29" cy="29" r="24.5" stroke="#AFB425" /> </g> <rect x="10.8182" y="10.8182" width="36.3636" height="35.2273" rx="11" fill="{{BG}}" class="esfw-design-svg-bg" /> <rect x="10.8182" y="10.8182" width="36.3636" height="35.2273" rx="11" fill="{{BG}}" class="esfw-design-svg-bg" /> <text fill="{{TEXT_COLOR}}" style="white-space: pre" xml:space="preserve" font-family="Inter" font-size="12" letter-spacing="0em" class="esfw-design-svg-text"> <tspan x="18.6092" y="33.3409" class="esfw-design-svg-tspan">{{TEXT}}</tspan> </text> <defs> <filter id="filter0_f_50_76" x="0" y="0" width="58" height="58" filterUnits="userSpaceOnUse" color-interpolation-filters="sRGB"> <feFlood flood-opacity="0" result="BackgroundImageFix" /> <feBlend mode="normal" in="SourceGraphic" in2="BackgroundImageFix" result="shape" /> <feGaussianBlur stdDeviation="2" result="effect1_foregroundBlur_50_76" /> </filter> </defs> </svg>',

        '19' => '<svg width="59" height="55" viewBox="0 0 59 55" fill="none" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" class="esfw-design-svg" preserveAspectRatio="xMidYMid meet"> <path d="M29.5 0.5C45.5499 0.5 58.5 12.6208 58.5 27.5C58.5 42.3792 45.5499 54.5 29.5 54.5C13.4501 54.5 0.5 42.3792 0.5 27.5C0.5 12.6208 13.4501 0.5 29.5 0.5Z" fill="url(#pattern0_50_102)" stroke="black" /> <mask id="path-2-inside-1_50_102" fill="white"> <path d="M56.3455 28.15C56.3455 42.4266 45.4843 54 30.0131 54C14.5419 54 2 42.4266 2 28.15C2 13.8734 14.5419 2.3 30.0131 2.3C45.4843 2.3 56.3455 13.8734 56.3455 28.15Z" /> </mask> <path d="M56.3455 28.15C56.3455 42.4266 45.4843 54 30.0131 54C14.5419 54 2 42.4266 2 28.15C2 13.8734 14.5419 2.3 30.0131 2.3C45.4843 2.3 56.3455 13.8734 56.3455 28.15Z" fill="url(#pattern1_50_102)" stroke="black" stroke-width="2" mask="url(#path-2-inside-1_50_102)" /> <text fill="{{TEXT_COLOR}}" style="white-space: pre" xml:space="preserve" font-family="Inter" font-size="12" letter-spacing="0em" class="esfw-design-svg-text"> <tspan x="20.4047" y="31.0636" class="esfw-design-svg-tspan">{{TEXT}}</tspan> </text> <defs> <pattern id="pattern0_50_102" patternContentUnits="objectBoundingBox" width="1" height="1"> <use xlink:href="#image0_50_102" transform="matrix(0.00390625 0 0 0.00419034 0 -0.0363636)" /> </pattern> <pattern id="pattern1_50_102" patternContentUnits="objectBoundingBox" width="1" height="1"> <use xlink:href="#image0_50_102" transform="matrix(0.00390625 0 0 0.00410613 0 -0.0255847)" /> </pattern> <image id="image0_50_102" width="256" height="256" preserveAspectRatio="none" xlink:href="data:image/png;base64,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" /> </defs> </svg>',

        '20' => '<svg width="58" height="60" viewBox="0 0 58 60" fill="none" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" class="esfw-design-svg" preserveAspectRatio="xMidYMid meet"> <mask id="path-1-inside-1_52_308" fill="white"> <path d="M31.9646 0.0534289C36.492 0.621677 39.1425 4.1393 41.432 7.32711C42.7108 9.1077 44.6678 10.0618 46.8571 9.94861C49.4679 9.81362 52.4757 10.2894 55.3473 16.0534C58.2268 21.8334 57.1903 26.2261 55.048 29.2317C53.298 31.6871 51.7915 34.3859 51.3876 37.3739C51.0493 39.876 50.1223 42.0131 47.5819 44.5534C44.7412 47.3942 38.0584 47.2087 34.4236 46.8626C32.8064 46.7087 31.1702 46.87 29.6156 47.3413C26.2544 48.3603 20.0919 49.8084 16.5819 48.0534C13.9212 46.7231 12.5348 42.9857 11.8199 39.7798C11.1099 36.5958 9.17653 33.7474 6.6883 31.6378C5.17072 30.3511 3.79366 28.7471 3.58195 27.0534C3.22897 24.2296 4.06508 23.0058 5.15516 21.5766C6.13829 20.2877 6.49759 18.6799 6.83445 17.0942C7.32384 14.7905 8.62611 12.359 11.5924 11.218C14.0044 10.2903 16.5671 9.44636 18.1827 7.42933C19.0331 6.36765 19.8382 5.33305 20.4513 4.53661C21.2025 3.56063 22.1292 2.73249 23.2427 2.20613C25.3724 1.19938 29.1288 -0.302511 31.9646 0.0534289Z" /> </mask> <path d="M31.9646 0.0534289C36.492 0.621677 39.1425 4.1393 41.432 7.32711C42.7108 9.1077 44.6678 10.0618 46.8571 9.94861C49.4679 9.81362 52.4757 10.2894 55.3473 16.0534C58.2268 21.8334 57.1903 26.2261 55.048 29.2317C53.298 31.6871 51.7915 34.3859 51.3876 37.3739C51.0493 39.876 50.1223 42.0131 47.5819 44.5534C44.7412 47.3942 38.0584 47.2087 34.4236 46.8626C32.8064 46.7087 31.1702 46.87 29.6156 47.3413C26.2544 48.3603 20.0919 49.8084 16.5819 48.0534C13.9212 46.7231 12.5348 42.9857 11.8199 39.7798C11.1099 36.5958 9.17653 33.7474 6.6883 31.6378C5.17072 30.3511 3.79366 28.7471 3.58195 27.0534C3.22897 24.2296 4.06508 23.0058 5.15516 21.5766C6.13829 20.2877 6.49759 18.6799 6.83445 17.0942C7.32384 14.7905 8.62611 12.359 11.5924 11.218C14.0044 10.2903 16.5671 9.44636 18.1827 7.42933C19.0331 6.36765 19.8382 5.33305 20.4513 4.53661C21.2025 3.56063 22.1292 2.73249 23.2427 2.20613C25.3724 1.19938 29.1288 -0.302511 31.9646 0.0534289Z" fill="url(#pattern0_52_308)" stroke="black" stroke-width="2" mask="url(#path-1-inside-1_52_308)" /> <text fill="{{TEXT_COLOR}}" style="white-space: pre" xml:space="preserve" font-family="Inter" font-size="12" letter-spacing="0em" class="esfw-design-svg-text"> <tspan x="20.541" y="28.9171" class="esfw-design-svg-tspan">{{TEXT}}</tspan> </text> <line x1="48.7774" y1="7.63741" x2="54.7774" y2="11.6374" stroke="black" /> <line x1="10.5" y1="4.55344" x2="16.5" y2="4.55344" stroke="black" /> <path d="M2.94164 12.0534C1.01406 9.32404 0.196661 6.81995 0.600783 5.72045C0.70081 5.44831 1.10555 5.25225 1.56305 5.13256C2.02055 5.01287 2.62444 5.01287 3.08651 5.24521C4.93638 6.17536 4.06098 7.66951 4.21043 7.8291C4.9794 8.65022 5.98857 6.18865 6.64736 5.7979C6.97365 5.60436 7.40681 5.56204 7.76518 5.56086C8.12355 5.55969 8.4255 5.63714 8.73202 5.7932C9.03854 5.94927 9.34049 6.18161 9.44572 6.49491C9.67351 7.17317 9.14529 7.82675 8.58867 8.29495C7.13172 9.52045 5.18642 10.0164 3.86121 10.4482C3.55469 10.5655 3.25274 10.7204 3.14751 10.9164C3.04229 11.1123 3.14294 11.3447 3.24664 11.8188" stroke="#1A1A1A" stroke-linecap="round" stroke-linejoin="round" /> <path d="M27.5 58.4581L28.3093 58.0534" stroke="#0D0D0D" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /> <path d="M28.5 49.5534C29.8112 49.5534 31 50.8215 31 52.5534C31 54.2854 29.8112 55.5534 28.5 55.5534C27.1888 55.5534 26 54.2854 26 52.5534C26 50.8215 27.1888 49.5534 28.5 49.5534Z" stroke="black" /> <path d="M7.51251 4.91248H9.88625" stroke="#0D0D0D" stroke-linecap="round" stroke-linejoin="round" stroke-dasharray="2 2" /> <defs> <pattern id="pattern0_52_308" patternContentUnits="objectBoundingBox" width="1" height="1"> <use xlink:href="#image0_52_308" transform="matrix(0.00390625 0 0 0.00428492 0 -0.0484695)" /> </pattern> <image id="image0_52_308" width="256" height="256" preserveAspectRatio="none" xlink:href="data:image/png;base64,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" /> </defs> </svg>',
    ];

    /**
     * Per-design text-fitting geometry (viewBox units). Keep this in sync
     * with BADGE_DESIGN_GEOMETRY in assets/js/admin.js so the admin
     * preview and the real frontend badge fit long text identically.
     *
     * center_x/center_y: where the text should be centered.
     * max_font_size: the design's original, hand-tuned font-size — used
     * as-is for short text.
     * max_text_width: how wide (in viewBox units) the text is allowed to
     * get before the font-size starts shrinking to keep it on the badge.
     *
     * @since 1.0.4
     */
    const BADGE_DESIGN_GEOMETRY = [
        '01' => ['center_x' => 30, 'center_y' => 15, 'max_font_size' => 12, 'min_font_size' => 4, 'max_text_width' => 50, 'max_lines' => 2],
        '02' => ['center_x' => 30, 'center_y' => 15, 'max_font_size' => 12, 'min_font_size' => 4, 'max_text_width' => 50, 'max_lines' => 2],
        '03' => ['center_x' => 24.5, 'center_y' => 24,   'max_font_size' => 11, 'min_font_size' => 4, 'max_text_width' => 34, 'max_lines' => 3],
        '04' => ['center_x' => 26.5, 'center_y' => 27.7, 'max_font_size' => 12, 'min_font_size' => 4, 'max_text_width' => 38, 'max_lines' => 3],
        '05' => ['center_x' => 24,   'center_y' => 24.7, 'max_font_size' => 12, 'min_font_size' => 4, 'max_text_width' => 36, 'max_lines' => 3],
        '06' => ['center_x' => 30,   'center_y' => 25.7, 'max_font_size' => 12, 'min_font_size' => 4, 'max_text_width' => 44, 'max_lines' => 3],
        '07' => ['center_x' => 30.5, 'center_y' => 27.7, 'max_font_size' => 12, 'min_font_size' => 4, 'max_text_width' => 44, 'max_lines' => 3],
        '11' => ['center_x' => 29,   'center_y' => 25.2, 'max_font_size' => 12, 'min_font_size' => 4, 'max_text_width' => 44, 'max_lines' => 3],
        '12' => ['center_x' => 30,   'center_y' => 26.4, 'max_font_size' => 12, 'min_font_size' => 4, 'max_text_width' => 43, 'max_lines' => 3],
        '13' => ['center_x' => 28.5, 'center_y' => 26.2, 'max_font_size' => 12, 'min_font_size' => 4, 'max_text_width' => 41, 'max_lines' => 3],
        '14' => ['center_x' => 26,   'center_y' => 21.7, 'max_font_size' => 12, 'min_font_size' => 4, 'max_text_width' => 36, 'max_lines' => 3],
        '15' => ['center_x' => 29,   'center_y' => 29.1, 'max_font_size' => 12, 'min_font_size' => 4, 'max_text_width' => 36, 'max_lines' => 3],
        '16' => ['center_x' => 29,   'center_y' => 26.7, 'max_font_size' => 12, 'min_font_size' => 4, 'max_text_width' => 40, 'max_lines' => 3],
        '17' => ['center_x' => 29,   'center_y' => 27.1, 'max_font_size' => 12, 'min_font_size' => 4, 'max_text_width' => 40, 'max_lines' => 3],
        '18' => ['center_x' => 29,   'center_y' => 29.1, 'max_font_size' => 12, 'min_font_size' => 4, 'max_text_width' => 40, 'max_lines' => 3],
        '19' => ['center_x' => 29.5, 'center_y' => 26.9, 'max_font_size' => 12, 'min_font_size' => 4, 'max_text_width' => 40, 'max_lines' => 3],
        '20' => ['center_x' => 29,   'center_y' => 24.7, 'max_font_size' => 12, 'min_font_size' => 4, 'max_text_width' => 40, 'max_lines' => 3],
    ];

    const BADGE_DESIGN_KEYS = [
        '01',
        '02',
        '03',
        '04',
        '05',
        '06',
        '07',
        '11',
        '12',
        '13',
        '14',
        '15',
        '16',
        '17',
        '18',
    ];

    const BADGE_DESIGN_DEFAULTS = [
        '01' => ['bg' => '#CB8E31', 'text' => '#FFFFFF'],
        '02' => ['bg' => '#D83636', 'text' => '#FFFFFF'],
        '03' => ['bg' => '#0AA3C2', 'text' => '#FFFFFF'],
        '04' => ['bg' => '#77BB24', 'text' => '#FFFFFF'],
        '05' => ['bg' => '#78BB24', 'text' => '#FFFFFF'],
        '06' => ['bg' => '#FFAD00', 'text' => '#FFFFFF'],
        '07' => ['bg' => '#878d33', 'text' => '#FFFFFF'],
        '11' => ['bg' => '#B9466C', 'text' => '#FFFFFF'],
        '12' => ['bg' => '#00A0BC', 'text' => '#FFFFFF'],
        '13' => ['bg' => '#E84560', 'text' => '#FFFFFF'],
        '14' => ['bg' => '#00A1BC', 'text' => '#FFFFFF'],
        '15' => ['bg' => '#259AB4', 'text' => '#FFFFFF'],
        '16' => ['bg' => '#CA3486', 'text' => '#FFFFFF'],
        '17' => ['bg' => '#AFB425', 'text' => '#FFFFFF'],
        '18' => ['bg' => '#6874F5', 'text' => '#FFFFFF'],
    ];

    public static function get_badge_design_keys()
    {
        return self::BADGE_DESIGN_KEYS;
    }

    public static function get_badge_design_svg($design_key, $text = 'Sale', $bg_color = null, $text_color = null)
    {
        $design_key = self::normalize_badge_style_key($design_key);
        $defaults = self::BADGE_DESIGN_DEFAULTS[$design_key] ?? ['bg' => '#7c3aed', 'text' => '#ffffff'];
        return self::get_design_svg_markup($design_key, $text, $bg_color ?: $defaults['bg'], $text_color ?: $defaults['text']);
    }

    private static function is_badge_design_key($design_key)
    {
        return in_array(sanitize_key((string) $design_key), self::BADGE_DESIGN_KEYS, true);
    }

    const BADGE_TEXT_CHAR_WIDTH_FACTOR = 0.6;

    private static function normalize_badge_style_key($design_key)
    {
        $design_key = sanitize_key((string) $design_key);

        if ($design_key === '7') {
            $design_key = '07';
        }

        return isset(self::BADGE_DESIGN_SVG[$design_key]) ? $design_key : '01';
    }

    private static function wrap_svg_text($text, $font_size, $max_width)
    {
        $text = trim(preg_replace('/\s+/', ' ', $text));
        if ($text === '') {
            return [''];
        }

        $words = preg_split('/\s+/', $text);
        if (count($words) <= 1) {
            return [$text];
        }

        $max_chars = max(1, (int) floor($max_width / ($font_size * self::BADGE_TEXT_CHAR_WIDTH_FACTOR)));
        $lines = [];
        $line = '';

        foreach ($words as $word) {
            $candidate = $line === '' ? $word : $line . ' ' . $word;
            if ($line !== '' && strlen($candidate) > $max_chars) {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = $candidate;
            }
        }

        if ($line !== '') {
            $lines[] = $line;
        }

        return $lines;
    }

    private static function get_fitted_text_metrics($design_key, $text)
    {
        $default_geometry = self::BADGE_DESIGN_GEOMETRY['01'];
        $geometry = isset(self::BADGE_DESIGN_GEOMETRY[$design_key])
            ? self::BADGE_DESIGN_GEOMETRY[$design_key]
            : $default_geometry;

        $text = trim(preg_replace('/\s+/', ' ', $text));
        $text = $text !== '' ? $text : 'Sale';
        $font_size = (float) $geometry['max_font_size'];
        $min_font_size = (float) $geometry['min_font_size'];
        $lines = [$text];

        // Prefer word wrapping for long phrases. If wrapping would require too
        // many lines, gradually reduce the font until the phrase fits in the
        // design's allowed number of lines.
        for ($candidate = $font_size; $candidate >= $min_font_size; $candidate -= 0.25) {
            $candidate_lines = self::wrap_svg_text($text, $candidate, $geometry['max_text_width']);
            if (count($candidate_lines) <= $geometry['max_lines']) {
                $font_size = $candidate;
                $lines = $candidate_lines;
                break;
            }
            $lines = $candidate_lines;
            $font_size = $candidate;
        }

        // A single very long word cannot wrap at a word boundary. Shrink it
        // enough to fit rather than cutting the word or adding an ellipsis.
        $longest_word = 1;
        foreach (preg_split('/\s+/', $text) as $word) {
            $longest_word = max($longest_word, strlen($word));
        }
        $word_fit_size = $geometry['max_text_width'] / ($longest_word * self::BADGE_TEXT_CHAR_WIDTH_FACTOR);
        if ($word_fit_size < $font_size) {
            $font_size = max(1.5, min($font_size, $word_fit_size));
            $lines = self::wrap_svg_text($text, $font_size, $geometry['max_text_width']);
        }

        return [
            'font_size' => round($font_size, 2),
            'x' => $geometry['center_x'],
            'y' => $geometry['center_y'],
            'lines' => $lines,
        ];
    }

    private static function apply_fitted_svg_text($svg, $metrics)
    {
        $lines = !empty($metrics['lines']) ? $metrics['lines'] : [''];
        $line_height = 1.15 * (float) $metrics['font_size'];
        $count = count($lines);
        $first_baseline = (float) $metrics['y'] - (($count - 1) * $line_height / 2) + ((float) $metrics['font_size'] * 0.35);

        $replacement = preg_replace_callback(
            '/<text\b([^>]*class="esfw-design-svg-text"[^>]*)>.*?<tspan\b([^>]*class="esfw-design-svg-tspan"[^>]*)>.*?<\/tspan>\s*<\/text>/s',
            function ($match) use ($lines, $metrics, $line_height, $first_baseline) {
                $attrs = $match[1];
                $attrs = preg_replace('/\sfont-size="[^"]*"/', '', $attrs);
                $attrs = preg_replace('/\stext-anchor="[^"]*"/', '', $attrs);
                $attrs .= ' font-size="' . esc_attr($metrics['font_size']) . '" text-anchor="middle"';

                $tspan_attrs = $match[2];
                $tspan_attrs = preg_replace('/\sx="[^"]*"/', '', $tspan_attrs);
                $tspan_attrs = preg_replace('/\sy="[^"]*"/', '', $tspan_attrs);

                $parts = [];
                foreach ($lines as $index => $line) {
                    $baseline = round($first_baseline + ($index * $line_height), 2);
                    $parts[] = '<tspan' . $tspan_attrs . ' x="' . esc_attr($metrics['x']) . '" y="' . esc_attr($baseline) . '">' . esc_html($line) . '</tspan>';
                }

                return '<text' . $attrs . '>' . implode('', $parts) . '</text>';
            },
            $svg,
            1
        );

        return $replacement ?: $svg;
    }

    /**
     * Build the final SVG markup for a Badge Design, with the admin's
     * background color, text color and actual badge text substituted into
     * the template.
     */
    private static function get_design_svg_markup($design_key, $text, $requested_bg_color, $requested_text_color)
    {
        $design_key = self::normalize_badge_style_key($design_key);
        $template = self::BADGE_DESIGN_SVG[$design_key];

        $bg_color = sanitize_hex_color($requested_bg_color);
        $bg_color = $bg_color ? $bg_color : '#7c3aed';

        $text_color = sanitize_hex_color($requested_text_color);
        $text_color = $text_color ? $text_color : 'black';

        $clean_text = trim(wp_strip_all_tags($text));
        $metrics = self::get_fitted_text_metrics($design_key, $clean_text);

        $svg = strtr($template, [
            '{{BG}}'         => $bg_color,
            '{{TEXT_COLOR}}' => $text_color,
            '{{TEXT}}'       => esc_html($clean_text !== '' ? $clean_text : 'Sale'),
        ]);

        // Designs may contain masks, filters or embedded image patterns with
        // internal IDs. Prefix every generated SVG instance so multiple
        // design cards on the same admin page never reference each other's IDs.
        static $svg_instance = 0;
        $svg_instance++;
        $prefix = 'esfw-badge-' . $design_key . '-' . $svg_instance . '-';
        $ids = [];
        $svg = preg_replace_callback('/\bid="([^"]+)"/', function ($match) use ($prefix, &$ids) {
            $new_id = $prefix . $match[1];
            $ids[$match[1]] = $new_id;
            return 'id="' . esc_attr($new_id) . '"';
        }, $svg);
        foreach ($ids as $old_id => $new_id) {
            $svg = str_replace(
                ['url(#' . $old_id . ')', 'href="#' . $old_id . '"', 'xlink:href="#' . $old_id . '"'],
                ['url(#' . $new_id . ')', 'href="#' . $new_id . '"', 'xlink:href="#' . $new_id . '"'],
                $svg
            );
        }

        return self::apply_fitted_svg_text($svg, $metrics);
    }

    private static function get_design_svg_data_uri($design_key, $text, $bg_color, $text_color)
    {
        static $cache = [];

        $design_key = self::normalize_badge_style_key($design_key);
        $cache_key = $design_key . '|' . (string) $text . '|' . (string) $bg_color . '|' . (string) $text_color;

        if (isset($cache[$cache_key])) {
            return $cache[$cache_key];
        }

        $svg = self::get_design_svg_markup($design_key, $text, $bg_color, $text_color);
        $cache[$cache_key] = 'data:image/svg+xml;base64,' . base64_encode($svg);

        return $cache[$cache_key];
    }

    /**
     * Constructor to initialize hooks and actions.
     * @since 1.0.3
     */

    public function __construct()
    {
        // Settings are saved from the shared ESFW settings page regardless of whether the module is currently enabled.
        add_action('admin_init', [$this, 'save_settings']);

        if (get_option('esfw_product_badge') !== 'yes') {
            return;
        }

        // Manual badge field on the product edit screen (Simple, Variable, Grouped, External).
        add_action('woocommerce_product_options_inventory_product_data', [$this, 'add_field'], 20);

        // Manual badge field on the variation edit screen.
        add_action('woocommerce_variation_options_pricing', [$this, 'add_variation_field'], 20, 3);

        // Save the manual badge field for the product edit screen.
        add_action('woocommerce_process_product_meta', [$this, 'save_field']);

        // Save the manual badge field for the variation edit screen.
        add_action('woocommerce_save_product_variation', [$this, 'save_variation_field'], 10, 2);

        // Add manual badge data to variation data for frontend display.
        add_filter('woocommerce_available_variation', [$this, 'add_variation_badge_data'], 10, 3);

        // Output the appearance CSS (colors, shape, position, animation, ...) as inline styles.
        add_action('wp_enqueue_scripts', [$this, 'enqueue_styles']);

        // Product page.
        if (get_option('esfw_badge_location_product') === 'yes') {
            add_action('woocommerce_before_single_product_summary', [$this, 'render_on_product_page'], 9);

            // Remove the default WooCommerce "Sale!" badge if the admin has chosen to show the Product Badge on the product page, since the ESFW badge replaces it.
            add_filter('woocommerce_sale_flash', '__return_false');
        }

        // Shop loop (archive, category, related products, etc.).
        add_action('woocommerce_before_shop_loop_item_title', [$this, 'render_on_loop'], 11);
        //add_action('woocommerce_before_shop_loop_item_title', [$this, 'render_on_loop'], 9);

        add_filter('upload_mimes', [$this, 'allow_svg_upload_mime']);

        // Normalize SVG upload type detection for WordPress fileinfo results.
        add_filter('wp_check_filetype_and_ext', [$this, 'fix_svg_filetype_check'], 10, 4);

        // Reject SVG uploads containing unsafe scripts, handlers, URIs, or foreignObject elements.
        add_filter('wp_handle_upload_prefilter', [$this, 'reject_unsafe_svg_upload']);

        // Allow "data:image/svg+xml" badge URLs because the SVG is safely generated and escaped before output.
        add_filter('kses_allowed_protocols', [$this, 'allow_data_uri_protocol']);
    }

    /**
     * @param string[] $protocols
     * @return string[]
     * @since 1.0.4
     */

    public function allow_data_uri_protocol($protocols)
    {
        if (!in_array('data', $protocols, true)) {
            $protocols[] = 'data';
        }

        return $protocols;
    }

    /**
     * Save Product Badge settings posted from the shared ESFW settings page.
     * @since 1.0.3
     */

    public function save_settings()
    {
        if (!isset($_POST['esfw_save'])) {
            return;
        }

        check_admin_referer('esfw_settings');

        if (!current_user_can('manage_woocommerce')) {
            return;
        }

        update_option('esfw_product_badge', isset($_POST['product_badge']) ? 'yes' : 'no');

        // Save Apply rule.
        $esfw_badge_apply = isset($_POST['esfw_badge_apply'])
            ? sanitize_key(wp_unslash($_POST['esfw_badge_apply']))
            : 'all';

        $allowed_apply_rules = [
            'all',
            'sale',
            'new_arrival',
            'featured',
            'best_seller',
            'low_stock',
            'out_of_stock',
            'trending',
            'recently_added',
            'popular',
        ];

        if (!in_array($esfw_badge_apply, $allowed_apply_rules, true)) {
            $esfw_badge_apply = 'all';
        }

        update_option(
            'esfw_badge_apply',
            $esfw_badge_apply
        );
        $esfw_toggle_fields = [
            'esfw_badge_enable_manual',
            'esfw_badge_rule_sale',
            'esfw_badge_rule_new_arrival',
            'esfw_badge_rule_featured',
            'esfw_badge_rule_best_seller',
            'esfw_badge_rule_low_stock',
            'esfw_badge_rule_out_of_stock',

            'esfw_badge_rule_trending',
            'esfw_badge_rule_recently_added',
            'esfw_badge_rule_popular',
            'esfw_badge_location_shop',
            'esfw_badge_location_category',
            'esfw_badge_location_product',
            'esfw_badge_location_related',
            'esfw_badge_shadow',
            'esfw_badge_hide_out_of_stock',

        ];

        foreach ($esfw_toggle_fields as $esfw_toggle_field) {
            update_option($esfw_toggle_field, isset($_POST[$esfw_toggle_field]) ? 'yes' : 'no');
        }

        // Automatic Badge and Badge Content are mutually exclusive global
        // sources (see get_active_global_source()). Enforce that here too,
        // at the point the options are written, so the two options can
        // never both be saved as "yes" - not just at render time. If the
        // submitted form somehow asks for both (e.g. a stale page, or a
        // direct POST), Automatic wins and Badge Content is forced off,
        // matching the priority already used when resolving legacy/
        // pre-existing data that has both flags set to "yes".
        $esfw_enable_automatic = isset($_POST['esfw_badge_enable_automatic']) ? 'yes' : 'no';
        $esfw_enable_content   = isset($_POST['esfw_badge_enable_content']) ? 'yes' : 'no';

        if ($esfw_enable_automatic === 'yes') {
            $esfw_enable_content = 'no';
        } elseif ($esfw_enable_content === 'yes') {
            $esfw_enable_automatic = 'no';
        }

        update_option('esfw_badge_enable_automatic', $esfw_enable_automatic);
        update_option('esfw_badge_enable_content', $esfw_enable_content);

        update_option(
            'esfw_badge_text',
            isset($_POST['esfw_badge_text'])
                ? sanitize_text_field(wp_unslash($_POST['esfw_badge_text']))
                : 'Sale'
        );

        $esfw_badge_style = isset($_POST['esfw_badge_style'])
            ? sanitize_key(wp_unslash($_POST['esfw_badge_style']))
            : '01';

        $esfw_badge_style = self::normalize_badge_style_key($esfw_badge_style);
        update_option('esfw_badge_style', $esfw_badge_style);

        $esfw_color_fields = [
            'esfw_badge_bg_color'   => '#7c3aed',
            'esfw_badge_text_color' => '#ffffff',
        ];

        foreach ($esfw_color_fields as $esfw_option_name => $esfw_default_value) {
            $esfw_color = isset($_POST[$esfw_option_name])
                ? sanitize_hex_color(wp_unslash($_POST[$esfw_option_name]))
                : $esfw_default_value;

            update_option($esfw_option_name, $esfw_color ? $esfw_color : $esfw_default_value);
        };

        $esfw_position = isset($_POST['esfw_badge_position'])
            ? sanitize_key(wp_unslash($_POST['esfw_badge_position']))
            : 'top-left';

        update_option(
            'esfw_badge_position',
            in_array($esfw_position, self::BADGE_POSITIONS, true) ? $esfw_position : 'top-left'
        );

        $esfw_animation = isset($_POST['esfw_badge_animation'])
            ? sanitize_key(wp_unslash($_POST['esfw_badge_animation']))
            : 'none';

        update_option(
            'esfw_badge_animation',
            in_array($esfw_animation, self::BADGE_ANIMATIONS, true) ? $esfw_animation : 'none'
        );

        $esfw_size = isset($_POST['esfw_badge_size'])
            ? sanitize_key(wp_unslash($_POST['esfw_badge_size']))
            : 'medium';

        update_option(
            'esfw_badge_size',
            array_key_exists($esfw_size, self::BADGE_SIZES) ? $esfw_size : 'medium'
        );



        update_option(
            'esfw_badge_priority',
            isset($_POST['esfw_badge_priority']) ? min(10, max(1, absint($_POST['esfw_badge_priority']))) : 1
        );

        $esfw_badge_type = isset($_POST['esfw_badge_type'])
            ? sanitize_key(wp_unslash($_POST['esfw_badge_type']))
            : 'text';

        update_option(
            'esfw_badge_type',
            in_array($esfw_badge_type, self::BADGE_TYPES, true) ? $esfw_badge_type : 'text'
        );

        $esfw_image_source = isset($_POST['esfw_badge_image_source'])
            ? sanitize_key(wp_unslash($_POST['esfw_badge_image_source']))
            : 'builtin';

        update_option(
            'esfw_badge_image_source',
            in_array($esfw_image_source, self::IMAGE_SOURCES, true) ? $esfw_image_source : 'builtin'
        );

        $esfw_builtin_image = isset($_POST['esfw_badge_builtin_image'])
            ? sanitize_file_name(wp_unslash($_POST['esfw_badge_builtin_image']))
            : 'sale.svg';

        update_option(
            'esfw_badge_builtin_image',
            array_key_exists($esfw_builtin_image, self::get_builtin_images()) ? $esfw_builtin_image : 'sale.svg'
        );

        $esfw_custom_image_id = isset($_POST['esfw_badge_custom_image_id'])
            ? absint($_POST['esfw_badge_custom_image_id'])
            : 0;

        update_option(
            'esfw_badge_custom_image_id',
            ($esfw_custom_image_id && wp_attachment_is_image($esfw_custom_image_id)) ? $esfw_custom_image_id : 0
        );


        update_option('esfw_badge_schedule_enabled', isset($_POST['esfw_badge_schedule_enabled']) ? 'yes' : 'no');

        $esfw_schedule_start = isset($_POST['esfw_badge_schedule_start'])
            ? sanitize_text_field(wp_unslash($_POST['esfw_badge_schedule_start']))
            : '';

        update_option(
            'esfw_badge_schedule_start',
            self::sanitize_schedule_datetime($esfw_schedule_start)
        );

        $esfw_schedule_end = isset($_POST['esfw_badge_schedule_end'])
            ? sanitize_text_field(wp_unslash($_POST['esfw_badge_schedule_end']))
            : '';

        update_option(
            'esfw_badge_schedule_end',
            self::sanitize_schedule_datetime($esfw_schedule_end)

        );
        self::clear_badge_caches();
    }

    /**
     * Validate a `<input type="datetime-local">` value ("Y-m-d\TH:i"), used
     * for the Badge Scheduling start/end fields. Anything that doesn't
     * round-trip through the expected format exactly is discarded rather
     * than guessed at.
     *
     * @param string $raw Raw, still-slashed POST value.
     * @return string Valid "Y-m-d\TH:i" string, or '' if empty/invalid.
     * @since 1.0.3
     */

    private static function sanitize_schedule_datetime($raw)
    {
        $raw = sanitize_text_field(wp_unslash($raw));

        if ($raw === '') {
            return '';
        }

        $date = DateTime::createFromFormat('Y-m-d\TH:i', $raw);

        return ($date && $date->format('Y-m-d\TH:i') === $raw) ? $raw : '';
    }

    /**
     * Add "svg" to the list of upload-able mime types, needed for the Custom
     * Upload badge image feature. WordPress excludes it by default because an
     * unsanitized SVG can carry an embedded <script>; reject_unsafe_svg_upload()
     * below is what actually keeps that safe, not this filter alone.
     *
     * @param array $mimes
     * @return array
     * @since 1.0.3
     */

    public function allow_svg_upload_mime($mimes)
    {
        $mimes['svg'] = 'image/svg+xml';

        return $mimes;
    }

    /**
     * WordPress's fileinfo-based mime sniffing frequently reports .svg files
     * as "text/xml" rather than "image/svg+xml", which then fails the exact
     * match wp_check_filetype_and_ext() normally requires and blocks the
     * upload even though the extension was just allowed above. This corrects
     * the detected type for .svg files specifically.
     *
     * @param array $data
     * @param string $file
     * @param string $filename
     * @param array $mimes
     * @return array
     * @since 1.0.3
     */

    public function fix_svg_filetype_check($data, $file, $filename, $mimes)
    {
        if (!empty($data['ext']) && !empty($data['type'])) {
            return $data;
        }

        $filetype = wp_check_filetype($filename, ['svg' => 'image/svg+xml']);

        if ($filetype['ext'] === 'svg') {
            $data['ext'] = 'svg';
            $data['type'] = 'image/svg+xml';
        }

        return $data;
    }

    /**
     * Basic SVG safety check: refuse to store any uploaded .svg file whose
     * contents contain a <script> tag, an inline event handler attribute, a
     * javascript: URI, or a <foreignObject> (all are ways to smuggle script
     * execution into an "image"). This is a blocklist, not a full sanitizer -
     * nothing is rewritten/stripped, matching files are simply rejected with
     * an error WordPress' uploader already knows how to display.
     *
     * At this early prefilter stage $file['type'] is still the client-supplied
     * mime type (unverified), so it's checked alongside the file's own
     * extension - relying on type alone would let a spoofed value skip the
     * scan for a file that is, in fact, an SVG.
     *
     * @param array $file Upload array as passed to wp_handle_upload_prefilter.
     * @return array
     * @since 1.0.3
     */

    public function reject_unsafe_svg_upload($file)
    {
        $looks_like_svg = $file['type'] === 'image/svg+xml'
            || strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) === 'svg';

        if (!$looks_like_svg) {
            return $file;
        }

        $contents = file_get_contents($file['tmp_name']);

        if ($contents === false) {
            $file['error'] = __('ElevateStore: could not read the uploaded file.', 'elevatestore-for-woocommerce');

            return $file;
        }

        if (preg_match('/<\s*script|on[a-z]+\s*=|javascript\s*:|<\s*foreignObject/i', $contents)) {
            $file['error'] = __('ElevateStore: this SVG file contains scripting and cannot be uploaded.', 'elevatestore-for-woocommerce');
        }

        return $file;
    }

    /**
     * Get the manual badge assigned to a product or variation.
     *
     * @param int $product_id
     * @param int|null $variation_id
     * @return array|null Array with badge type, custom text, and custom badge design, or null if none is assigned.
     * @since 1.0.3
     */

    private static function get_manual_badge($product_id, $variation_id = null)
    {
        static $cache = [];

        $cache_key = $variation_id ? 'v' . $variation_id : 'p' . $product_id;

        if (array_key_exists($cache_key, $cache)) {
            return $cache[$cache_key];
        }

        global $wpdb;

        if ($variation_id) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table, cached per request in a static variable.
            $row = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT badge_type, custom_text, badge_design
                    FROM {$wpdb->prefix}esfw_product_badges
                    WHERE variation_id = %d
                    AND status != %s",
                    $variation_id,
                    'deleted'
                ),
                ARRAY_A
            );
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table, cached per request in a static variable.
            $row = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT badge_type, custom_text, badge_design
                    FROM {$wpdb->prefix}esfw_product_badges
                    WHERE product_id = %d
                    AND variation_id IS NULL
                    AND status != %s",
                    $product_id,
                    'deleted'
                ),
                ARRAY_A
            );
        }

        $cache[$cache_key] = $row ? $row : null;

        return $cache[$cache_key];
    }

    /**
     * Save (upsert) the manual badge for a product or variation.
     *
     * @param int $product_id
     * @param int|null $variation_id
     * @param string $badge_type
     * @param string $custom_text
     * @param string $badge_design
     * @since 1.0.3
     */

    private function save_manual_badge($product_id, $variation_id, $badge_type, $custom_text, $badge_design = '01')
    {
        global $wpdb;
        $table = $wpdb->prefix . 'esfw_product_badges';

        if ($badge_type === 'none' || $badge_type === '') {
            $where = $variation_id
                ? ['variation_id' => $variation_id]
                : ['product_id' => $product_id, 'variation_id' => null];
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Update of the plugin's custom table.
            $wpdb->update($table, ['status' => 'deleted'], $where);

            return;
        }

        $existing_id = $variation_id
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Fresh lookup needed before saving.
            ? $wpdb->get_var(
                $wpdb->prepare("SELECT id FROM {$wpdb->prefix}esfw_product_badges WHERE variation_id = %d", $variation_id)
            )
            : $wpdb->get_var(
                $wpdb->prepare("SELECT id FROM {$wpdb->prefix}esfw_product_badges WHERE product_id = %d AND variation_id IS NULL", $product_id)
            );

        $badge_design = self::is_badge_design_key($badge_design) ? sanitize_key($badge_design) : '01';

        $data = [
            'badge_type'  => $badge_type,
            'custom_text' => $custom_text,
            'badge_design' => $badge_design,
            'status'      => 'active',
            'source'      => 'manual',
        ];

        if ($existing_id) {
            $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Update of the plugin's custom table.
                $table,
                $data,
                $variation_id ? ['variation_id' => $variation_id] : ['product_id' => $product_id, 'variation_id' => null]
            );
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Insert into the plugin's custom table.
            $wpdb->insert(
                $table,
                array_merge(
                    ['product_id' => $product_id, 'variation_id' => $variation_id],
                    $data,
                    ['created_by' => get_current_user_id()]
                )
            );
        }
    }

    /**
     * Add the manual badge field to the WooCommerce product edit screen.
     * Hooked to the Inventory tab (like the Product Code module) since it is
     * the only tab shown for every supported product type, including Grouped.
     * @since 1.0.3
     */

    public function add_field()
    {
        if (get_option('esfw_badge_enable_manual') !== 'yes') {
            return;
        }

        global $post;


        $badge = isset($post->ID) ? self::get_manual_badge($post->ID) : null;
        $type = $badge ? $badge['badge_type'] : 'none';
        $custom_text = $badge ? $badge['custom_text'] : '';
        $badge_design = ($badge && !empty($badge['badge_design']) && self::is_badge_design_key($badge['badge_design'])) ? $badge['badge_design'] : '01';

        woocommerce_wp_select([
            'id' => '_esfw_product_badge_type',
            'label' => __('Product Badge', 'elevatestore-for-woocommerce'),
            'value' => $type,
            'options' => $this->get_manual_type_labels(),
            'wrapper_class' => 'show_if_simple show_if_variable show_if_grouped show_if_external esfw-product-badge-type-select',
            'desc_tip' => true,
            'description' => __('Choose a badge to display for this product.', 'elevatestore-for-woocommerce'),
        ]);

        woocommerce_wp_text_input([
            'id' => '_esfw_product_badge_custom_text',
            'value' => $custom_text,
            'label' => __('Custom Badge Text', 'elevatestore-for-woocommerce'),
            'wrapper_class' => 'show_if_simple show_if_variable show_if_grouped show_if_external esfw-custom-badge-text-field',
            'desc_tip' => true,
            'description' => __('Shown only when "Custom" is selected above.', 'elevatestore-for-woocommerce'),
        ]);

        $this->render_custom_badge_design_field(
            '_esfw_product_badge_design',
            $badge_design,
            '',
            $custom_text,
            $type === 'custom'
        );
    }

    /**
     * Add the manual badge field to the WooCommerce variation edit screen.
     *
     * @param int $loop
     * @param array $variation_data
     * @param WP_Post $variation
     * @since 1.0.3
     */

    public function add_variation_field($loop, $variation_data, $variation)
    {

        if (get_option('esfw_badge_enable_manual') !== 'yes') {
            return;
        }

        $variation_id = $variation->ID;
        $badge = self::get_manual_badge($variation->post_parent, $variation_id);
        $type = $badge ? $badge['badge_type'] : 'none';
        $custom_text = $badge ? $badge['custom_text'] : '';
        $badge_design = ($badge && !empty($badge['badge_design']) && self::is_badge_design_key($badge['badge_design'])) ? $badge['badge_design'] : '01';

        woocommerce_wp_select([
            'id' => '_esfw_variation_product_badge_type[' . $variation_id . ']',
            'label' => __('Product Badge', 'elevatestore-for-woocommerce'),
            'value' => $type,
            'options' => $this->get_manual_type_labels(),
            'wrapper_class' => 'form-row form-row-full esfw-product-badge-type-select',
        ]);

        woocommerce_wp_text_input([
            'id' => '_esfw_variation_product_badge_custom_text[' . $variation_id . ']',
            'value' => $custom_text,
            'label' => __('Custom Badge Text', 'elevatestore-for-woocommerce'),
            'wrapper_class' => 'form-row form-row-full esfw-custom-badge-text-field',
        ]);

        $this->render_custom_badge_design_field(
            '_esfw_variation_product_badge_design[' . $variation_id . ']',
            $badge_design,
            'form-row form-row-full',
            $custom_text,
            $type === 'custom'
        );
    }

    /**
     * Get the translated labels for the manual badge type dropdown.
     * @return array
     * @since 1.0.3
     */

    private function get_manual_type_labels()
    {
        return [
            'none'       => __('None', 'elevatestore-for-woocommerce'),
            'sale'       => __('Sale', 'elevatestore-for-woocommerce'),
            'new'        => __('New', 'elevatestore-for-woocommerce'),
            'featured'   => __('Featured', 'elevatestore-for-woocommerce'),
            'bestseller'      => __('Bestseller', 'elevatestore-for-woocommerce'),
            'low_stock'       => __('Low Stock', 'elevatestore-for-woocommerce'),
            'trending'        => __('New Trending', 'elevatestore-for-woocommerce'),
            'recently_added'  => __('Recently Added', 'elevatestore-for-woocommerce'),
            'out_of_stock'    => __('Out of Stock', 'elevatestore-for-woocommerce'),
            'custom'          => __('Custom', 'elevatestore-for-woocommerce'),
        ];
    }

    private function render_custom_badge_design_field($field_id, $selected_design, $wrapper_class, $custom_text = '', $is_custom = false)
    {
        $preview_text = $custom_text !== '' ? $custom_text : __('Custom', 'elevatestore-for-woocommerce');
        $classes = trim('form-field esfw-custom-badge-design-field ' . $wrapper_class);
        $style = $is_custom ? '' : ' style="display:none;"';

        echo '<p class="' . esc_attr($classes) . '"' . esc_attr($style) . '>';
        echo '<label class="esfw-custom-badge-design-label">' . esc_html__('Badge Design', 'elevatestore-for-woocommerce') . '</label>';
        echo '<span class="badge-style-wrapper esfw-custom-badge-design-grid">';

        foreach (self::get_badge_design_keys() as $design_key) {
            $defaults = self::BADGE_DESIGN_DEFAULTS[$design_key];

            $svg = self::get_badge_design_svg(
                $design_key,
                $preview_text,
                $defaults['bg'],
                $defaults['text']
            );

            $selected = $selected_design === $design_key;

            echo '<label class="badge-style esfw-custom-badge-design-option' . ($selected ? ' is-selected' : '') . '">';

            echo '<input
        type="radio"
        name="' . esc_attr($field_id) . '"
        value="' . esc_attr($design_key) . '"
        ' . checked($selected, true, false) . '
     >';

            echo '<span class="esfw-badge-design-preview esfw-badge-design-' . esc_attr($design_key) . '">';
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG is generated from trusted plugin badge design data.
            echo $svg;
            // Keep the editable custom text as a separate HTML layer. This
            // guarantees the text remains visible in the product edit grid
            // even when a theme/WooCommerce rule affects SVG <text> nodes.
            echo '<span class="esfw-custom-badge-design-text">' . esc_html($preview_text) . '</span>';
            echo '</span>';

            echo '</label>';
        }

        echo '</span>';
        echo '</p>';
    }

    /**
     * Save the manual badge field on the WooCommerce product edit screen.
     *
     * @param int $product_id
     * @since 1.0.3
     */

    public function save_field($product_id)
    {
        if (
            !isset($_POST['woocommerce_meta_nonce']) ||
            !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['woocommerce_meta_nonce'])), 'woocommerce_save_data')
        ) {
            return;
        }

        if (!current_user_can('edit_post', $product_id)) {
            return;
        }

        $type = isset($_POST['_esfw_product_badge_type'])
            ? sanitize_key(wp_unslash($_POST['_esfw_product_badge_type']))
            : 'none';

        if (
            get_option('esfw_badge_enable_manual') !== 'yes' ||
            !in_array($type, self::MANUAL_TYPES, true)
        ) {
            $type = 'none';
        }

        $custom_text = isset($_POST['_esfw_product_badge_custom_text'])
            ? sanitize_text_field(wp_unslash($_POST['_esfw_product_badge_custom_text']))
            : '';

        $badge_design = isset($_POST['_esfw_product_badge_design']) ? sanitize_key(wp_unslash($_POST['_esfw_product_badge_design'])) : '01';

        $this->save_manual_badge(
            $product_id,
            null,
            $type,
            $type === 'custom' ? $custom_text : '',
            $type === 'custom' ? $badge_design : '01'
        );
    }

    /**
     * Save the manual badge field on the WooCommerce variation edit screen.
     *
     * @param int $variation_id
     * @param int $i
     * @since 1.0.3
     */

    public function save_variation_field($variation_id, $i)
    {
        if (
            !isset($_POST['security']) ||
            !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['security'])), 'save-variations')
        ) {
            return;
        }

        if (!current_user_can('edit_products')) {
            return;
        }

        $product = wc_get_product($variation_id);

        if (!$product) {
            return;
        }

        $type = isset($_POST['_esfw_variation_product_badge_type'][$variation_id])
            ? sanitize_key(wp_unslash($_POST['_esfw_variation_product_badge_type'][$variation_id]))
            : 'none';

        if (
            get_option('esfw_badge_enable_manual') !== 'yes' ||
            !in_array($type, self::MANUAL_TYPES, true)
        ) {
            $type = 'none';
        }

        $custom_text = isset($_POST['_esfw_variation_product_badge_custom_text'][$variation_id])
            ? sanitize_text_field(wp_unslash($_POST['_esfw_variation_product_badge_custom_text'][$variation_id]))
            : '';

        $badge_design = isset($_POST['_esfw_variation_product_badge_design'][$variation_id]) ? sanitize_key(wp_unslash($_POST['_esfw_variation_product_badge_design'][$variation_id])) : '01';

        $this->save_manual_badge(
            $product->get_parent_id(),
            $variation_id,
            $type,
            $type === 'custom' ? $custom_text : '',
            $type === 'custom' ? $badge_design : '01'
        );
    }

    /**
     * Add manual badge data to variation data so the frontend can swap the
     * badge in when a variation is selected.
     *
     * @param array $data
     * @param WC_Product $product
     * @param WC_Product_Variation $variation
     * @return array
     * @since 1.0.3
     */

    public function add_variation_badge_data($data, $product, $variation)
    {
        $data['esfw_badge_html'] = self::render_badges($variation, 'overlay');

        return $data;
    }

    /**
     * Get the average total sales across published products, used as the
     * "best seller" threshold. Cached in a transient to avoid an aggregate
     * query on every request.
     * @return float
     * @since 1.0.3
     */

    private static function get_average_total_sales()
    {
        $average = get_transient('esfw_badge_avg_total_sales');

        if ($average !== false) {
            return (float) $average;
        }

        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Result is cached in a transient.
        $average = (float) $wpdb->get_var(
            "SELECT AVG(meta_value + 0)
            FROM {$wpdb->postmeta} pm
            INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
            WHERE pm.meta_key = '_total_sales'
            AND p.post_type = 'product'
            AND p.post_status = 'publish'"
        );
        set_transient('esfw_badge_avg_total_sales', $average, 15 * MINUTE_IN_SECONDS);


        return $average;
    }

    /**
     * Get the IDs of the top-selling published products (by total sales),
     * used for both the "Popular" rule and, when no analytics data is
     * available, the "Trending" rule. Cached in a transient.
     * @return int[]
     * @since 1.0.3
     */

    private static function get_top_selling_product_ids()
    {
        $ids = get_transient('esfw_badge_top_selling_ids');

        if ($ids !== false) {
            return array_map('absint', (array) $ids);
        }

        global $wpdb;

        // Prefer WooCommerce's order-product lookup table when available.
        // It reflects real purchased quantities and works even when a
        // product's legacy _total_sales meta is missing/stale.
        $lookup_table = $wpdb->prefix . 'wc_order_product_lookup';
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Table check runs only when the transient is empty.
        $has_lookup_table = $wpdb->get_var(
            $wpdb->prepare('SHOW TABLES LIKE %s', $lookup_table)
        ) === $lookup_table;

        if ($has_lookup_table) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Result is cached in a transient.
            $ids = $wpdb->get_col(
                "SELECT opl.product_id
        FROM {$wpdb->prefix}wc_order_product_lookup opl
        INNER JOIN {$wpdb->posts} p ON p.ID = opl.product_id
        WHERE p.post_type IN ('product', 'product_variation')
        AND p.post_status = 'publish'
        GROUP BY opl.product_id
        HAVING SUM(opl.product_qty) > 0
        ORDER BY SUM(opl.product_qty) DESC
        LIMIT 10"
            );
        } else {
            // Legacy/fallback path for stores without the lookup table.
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Result is cached in a transient.
            $ids = $wpdb->get_col(
                "SELECT p.ID
                FROM {$wpdb->posts} p
                INNER JOIN {$wpdb->postmeta} pm
                    ON pm.post_id = p.ID
                    AND pm.meta_key = '_total_sales'
                WHERE p.post_type = 'product'
                AND p.post_status = 'publish'
                AND CAST(pm.meta_value AS UNSIGNED) > 0
                ORDER BY CAST(pm.meta_value AS UNSIGNED) DESC
                LIMIT 10"
            );
        }

        $ids = array_values(array_unique(array_filter(array_map('absint', (array) $ids))));

        set_transient('esfw_badge_top_selling_ids', $ids, 5 * MINUTE_IN_SECONDS);

        return $ids;
    }

    /**
     * Get the IDs of products with the most recent sales (last 30 days) using
     * WooCommerce Analytics' order product lookup table, when it exists.
     * Falls back to the total-sales based list otherwise. Cached in a transient.
     * @return int[]
     * @since 1.0.3
     */

    private static function get_trending_product_ids()
    {
        $ids = get_transient('esfw_badge_trending_ids');

        if ($ids !== false) {
            return $ids;
        }

        global $wpdb;

        $lookup_table = $wpdb->prefix . 'wc_order_product_lookup';
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Table check runs only when the transient is empty.
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $lookup_table)) !== $lookup_table) {
            $ids = self::get_top_selling_product_ids();
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Result is cached in a transient.
            $ids = $wpdb->get_col(
                $wpdb->prepare(
                    "SELECT product_id
                    FROM {$wpdb->prefix}wc_order_product_lookup
                    WHERE date_created >= %s
                    GROUP BY product_id
                    ORDER BY SUM(product_qty) DESC
                    LIMIT 10",
                    gmdate('Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS)
                )
            );

            $ids = array_map('absint', $ids);
        }
        set_transient('esfw_badge_trending_ids', $ids, 15 * MINUTE_IN_SECONDS);


        return $ids;
    }

    /**
     * Get the IDs of the most recently published products. Cached in a transient.
     * @return int[]
     * @since 1.0.3
     */

    private static function get_recently_added_product_ids()
    {
        $ids = get_transient('esfw_badge_recent_ids');

        if ($ids !== false) {
            return $ids;
        }

        global $wpdb;

        $ids = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Result is cached in a transient.
            $wpdb->prepare(
                "SELECT ID
            FROM {$wpdb->posts}
            WHERE post_type = 'product'
            AND post_status = 'publish'
            AND post_date >= %s
            ORDER BY post_date DESC
            LIMIT 10",
                gmdate('Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS)
            )
        );

        $ids = array_map('absint', $ids);

        set_transient('esfw_badge_recent_ids', $ids, HOUR_IN_SECONDS);

        return $ids;
    }

    /**
     * Clear all cached (transient) badge data so changes reflect immediately
     * instead of waiting up to an hour for the cache to expire.
     * @since 1.0.4
     */
    public static function clear_badge_caches()
    {
        delete_transient('esfw_badge_avg_total_sales');
        delete_transient('esfw_badge_top_selling_ids');
        delete_transient('esfw_badge_trending_ids');
        delete_transient('esfw_badge_recent_ids');
    }

    /**
     * @return string 'automatic', 'content', or 'none'.
     * @since 1.0.4
     */

    public static function get_active_global_source($product = null)
    {
        if (get_option('esfw_badge_enable_automatic') === 'yes') {
            return 'automatic';
        }

        if (get_option('esfw_badge_enable_content', 'yes') === 'yes') {
            return 'content';
        }

        return 'none';
    }

    /**
     * Evaluate the automatic badge rules for a product. Returns nothing
     * unless Automatic is the currently active global source (see
     * get_active_global_source()) - Automatic and Badge Content must never
     * both contribute badges to the same request.
     *
     * @param WC_Product $product
     * @return array List of ['rule' => key, 'text' => label] entries.
     * @since 1.0.3
     */

    private static function get_automatic_badges($product)
    {
        if (self::get_active_global_source() !== 'automatic') {
            return [];
        }

        $product_id = $product->get_id();
        $badges = [];

        foreach (self::AUTOMATIC_RULES as $rule => $config) {

            if (get_option('esfw_badge_rule_' . $rule) !== 'yes') {
                continue;
            }

            if (!self::rule_matches($rule, $product, $product_id)) {
                continue;
            }

            $label = $config['label'];

            if ($rule === 'sale') {
                $label = get_option('esfw_badge_text', 'Sale');
            }

            $badges[] = ['rule' => $rule, 'text' => $label, 'meaning' => self::MEANING_GROUPS[$rule]];
        }

        return $badges;
    }
    /**
     * Check whether a single automatic badge rule matches a product.
     *
     * @param string $rule
     * @param WC_Product $product
     * @param int $product_id
     * @return bool
     * @since 1.0.3
     */

    private static function rule_matches($rule, $product, $product_id)
    {
        switch ($rule) {
            case 'sale':
                return $product->is_on_sale();

            case 'new_arrival':
                $published = get_post_time('U', true, $product_id);
                $days = max(1, (int) apply_filters('esfw_badge_new_arrival_days', 30));

                return $published && (time() - $published) <= $days * DAY_IN_SECONDS;

            case 'featured':
                return $product->is_featured();

            case 'best_seller':
                $best_seller_ids = self::get_top_selling_product_ids();

                if (in_array($product_id, $best_seller_ids, true)) {
                    return true;
                }

                if ($product->is_type('variable')) {
                    foreach ($product->get_children() as $child_id) {
                        if (in_array((int) $child_id, $best_seller_ids, true)) {
                            return true;
                        }
                    }
                }


                if ($product->is_type('variation')) {
                    return in_array(
                        (int) $product->get_parent_id(),
                        $best_seller_ids,
                        true
                    );
                }

                return false;
            case 'low_stock':
                if (!$product->managing_stock() || !$product->is_in_stock()) {
                    return false;
                }

                $quantity = $product->get_stock_quantity();

                return $quantity !== null && $quantity <= wc_get_low_stock_amount($product);

            case 'out_of_stock':
                if ($product->get_stock_status() === 'outofstock') {
                    return true;
                }

                if ($product->is_type('variation')) {
                    $parent = $product->get_parent_id() ? wc_get_product($product->get_parent_id()) : false;
                    return $parent instanceof WC_Product && $parent->get_stock_status() === 'outofstock';
                }

                return false;

            case 'trending':
                return in_array($product_id, self::get_trending_product_ids(), true);

            case 'recently_added':
                return in_array($product_id, self::get_recently_added_product_ids(), true);

            case 'popular':
                $popular_ids = self::get_top_selling_product_ids();

                if (in_array($product_id, $popular_ids, true)) {
                    return true;
                }

                // A variable product may have sales stored against its
                // variations. Treat the parent as popular when any of its
                // published variations is in the top-selling list.
                if ($product->is_type('variation')) {
                    return in_array($product->get_parent_id(), $popular_ids, true);
                }

                if ($product->is_type('variable')) {
                    foreach ($product->get_children() as $child_id) {
                        if (in_array((int) $child_id, $popular_ids, true)) {
                            return true;
                        }
                    }
                }

                return false;
        }

        return false;
    }

    /**
     * Get the display priority for a badge (lower number = shown first).
     *
     * @param string $rule 'manual' or one of the automatic rule keys.
     * @return int
     * @since 1.0.3
     */

    private static function get_priority($rule)
    {
        if ($rule === 'global') {
            // Badge Content always renders after Manual Badge when both are
            // present (Manual + Badge Content), regardless of the
            // admin-configured Manual priority (max 10) - see rule 3/Case B
            // in the Product Badge source spec.
            return 11;
        }

        if ($rule === 'manual') {
            return min(10, max(1, (int) get_option('esfw_badge_priority', 1)));
        }

        $position = array_search($rule, array_keys(self::AUTOMATIC_RULES), true);

        return $position === false ? 20 : $position + 2;
    }

    /**
     * Get the manual badge entry for a product, if one is assigned and enabled.
     *
     * @param WC_Product $product
     * @return array|null Entry with 'rule', 'text' and 'meaning' keys, or null.
     * @since 1.0.3
     */

    private static function get_manual_badge_entry($product)
    {
        $variation_id = $product->is_type('variation') ? $product->get_id() : null;
        $parent_id = $variation_id ? $product->get_parent_id() : $product->get_id();
        $manual = self::get_manual_badge($parent_id, $variation_id);

        if (
            get_option('esfw_badge_enable_manual') !== 'yes' ||
            !$manual ||
            $manual['badge_type'] === 'none'
        ) {
            return null;
        }

        if ($manual['badge_type'] === 'custom') {
            if (empty($manual['custom_text'])) {
                return null;
            }

            return [
                'rule'         => 'manual',
                'text'         => $manual['custom_text'],
                'badge_design' => self::is_badge_design_key($manual['badge_design'] ?? '') ? $manual['badge_design'] : '01',
                'meaning'     => 'custom_' . md5($manual['custom_text']),
                'force_image' => true,
            ];
        }

        $labels = [
            'sale'       => get_option('esfw_badge_text', 'Sale'),
            'new'        => __('New', 'elevatestore-for-woocommerce'),
            'featured'   => __('Featured', 'elevatestore-for-woocommerce'),
            'bestseller'      => __('Bestseller', 'elevatestore-for-woocommerce'),
            'low_stock'       => __('Low Stock', 'elevatestore-for-woocommerce'),
            'trending'       => __('New Trending', 'elevatestore-for-woocommerce'),
            'recently_added' => __('Recently Added', 'elevatestore-for-woocommerce'),
            'out_of_stock'   => __('Out of Stock', 'elevatestore-for-woocommerce'),
        ];

        $is_image_override = true;

        return [
            'rule'    => 'manual',
            'text'    => isset($labels[$manual['badge_type']]) ? $labels[$manual['badge_type']] : $manual['badge_type'],
            'meaning' => isset(self::MEANING_GROUPS[$manual['badge_type']]) ? self::MEANING_GROUPS[$manual['badge_type']] : $manual['badge_type'],
            // All predefined product-level badge selections use their existing
            // Automatic Badge image, regardless of the global Badge Content
            // type/shape selected in settings.
            'image_source' => $is_image_override ? $manual['badge_type'] : '',
            'force_image'  => $is_image_override,
        ];
    }

    /**
     * Remove badges that communicate the same meaning as one already kept,
     * keeping the first (i.e. highest priority, assuming a sorted list) entry
     * per meaning group.
     *
     * @param array $badges
     * @return array
     * @since 1.0.3
     */

    private static function dedupe_by_meaning($badges)
    {
        $seen = [];
        $deduped = [];

        foreach ($badges as $badge) {
            if (in_array($badge['meaning'], $seen, true)) {
                continue;
            }

            $seen[] = $badge['meaning'];
            $deduped[] = $badge;
        }

        return $deduped;
    }

    /**
     * @param string $value "Y-m-d\TH:i" string, or '' for "not set".
     * @return int|null Timestamp, or null if not set/invalid.
     * @since 1.0.3
     */

    private static function schedule_timestamp($value)
    {
        if ($value === '') {
            return null;
        }
        $timezone_string = get_option('timezone_string');

        if (empty($timezone_string)) {
            $timezone_string = 'UTC';
        }

        $timezone = new DateTimeZone($timezone_string);

        $date = DateTime::createFromFormat(
            '!Y-m-d\TH\:i',
            $value,
            $timezone
        );

        return $date ? $date->getTimestamp() : null;
    }

    /**
     * Whether the current moment (in the site's configured timezone) falls
     * within the configured Badge Scheduling window. Always true when
     * scheduling is disabled, when no dates are set, or once a bound is
     * reached with the other bound left blank (open-ended start/end).
     * @return bool
     * @since 1.0.3
     */

    private static function is_within_schedule()
    {
        if (get_option('esfw_badge_schedule_enabled') !== 'yes') {
            return true;
        }

        $now = current_time('timestamp');
        $start = self::schedule_timestamp(get_option('esfw_badge_schedule_start', ''));
        $end = self::schedule_timestamp(get_option('esfw_badge_schedule_end', ''));

        if ($start !== null && $now < $start) {
            return false;
        }

        // The configured end moment is exclusive: once the current time
        // reaches End Date + End Time, the badge is no longer active.
        if ($end !== null && $now >= $end) {
            return false;
        }

        return true;
    }

    /**
     * Get the current Badge Scheduling status, for the admin "Live Status" indicator.
     *
     * @return string 'active', 'scheduled' (start date not reached yet), or 'expired'.
     * @since 1.0.3
     */

    public static function get_schedule_status()
    {
        if (get_option('esfw_badge_schedule_enabled') !== 'yes') {
            return 'active';
        }

        $now = current_time('timestamp');
        $start = self::schedule_timestamp(get_option('esfw_badge_schedule_start', ''));
        $end = self::schedule_timestamp(get_option('esfw_badge_schedule_end', ''));

        if ($start !== null && $now < $start) {
            return 'scheduled';
        }

        if ($end !== null && $now >= $end) {
            return 'expired';
        }

        return 'active';
    }

    /**
     * Resolve all badge sources for a product.
     *
     * @param WC_Product $product
     * @return array
     */

    public static function get_badges_for_product($product)
    {
        if (!$product instanceof WC_Product || get_option('esfw_product_badge') !== 'yes') {
            return [];
        }

        if (!self::is_within_schedule()) {
            return [];
        }

        if (get_option('esfw_badge_hide_out_of_stock') === 'yes' && $product->get_stock_status() === 'outofstock') {
            return [];
        }


        $manual_badge = self::get_manual_badge_entry($product);

        $manual_is_override = $manual_badge && !empty($manual_badge['force_image']);

        $apply_rule = get_option('esfw_badge_apply', 'all');
        $automatic_enabled = get_option('esfw_badge_enable_automatic') === 'yes';

        if (
            !$automatic_enabled &&
            !$manual_is_override &&
            $apply_rule !== 'all' &&
            !self::rule_matches($apply_rule, $product, $product->get_id())
        ) {
            return [];
        }

        $active_source = self::get_active_global_source();


        $automatic_badges = ($active_source === 'automatic')
            ? self::get_automatic_badges($product)
            : [];

        // Badge Content (the global text/image badge) is only ever built
        // when it is the active global source - never alongside Automatic.
        $global_badge = null;
        if ($active_source === 'content') {
            if (get_option('esfw_badge_type', 'text') === 'text') {
                $global_badge = [
                    'rule'    => 'global',
                    'text'    => get_option('esfw_badge_text', 'Sale'),
                    'meaning' => 'global_text',
                ];
            } elseif (get_option('esfw_badge_type', 'text') === 'image') {
                $global_badge = [
                    'rule'    => 'global',
                    'text'    => 'Badge',
                    'meaning' => 'global_image',
                ];
            }
        }

        $badges = [];


        if ($manual_badge) {
            $badges[] = $manual_badge;
        }


        if ($global_badge) {
            $badges[] = $global_badge;
        }

        if (!empty($automatic_badges)) {
            $badges = array_merge($badges, $automatic_badges);
        }

        if (empty($badges)) {
            return [];
        }

        usort($badges, function ($a, $b) {
            return self::get_priority($a['rule']) <=> self::get_priority($b['rule']);
        });

        return self::dedupe_by_meaning($badges);
    }

    /**
     * Circle/Diamond/Hexagon are fixed small silhouettes, so they only read
     * cleanly with a short, single-word label; anything longer falls back to
     * Pill, which handles arbitrary-length single-line text gracefully. This
     * keeps those shapes from ever producing broken/wrapped badge text.
     *
     * @param string $shape Configured shape option.
     * @param string $text Badge text that will be rendered.
     * @return string Shape to actually use for this badge.
     * @since 1.0.3
     */

    private static function resolve_shape_for_text($shape, $text)
    {
        if (!in_array($shape, self::COMPACT_SHAPES, true)) {
            return $shape;
        }

        $text = trim($text);

        return (strlen($text) > 8 || strpos($text, ' ') !== false) ? 'pill' : $shape;
    }

    public static function render_badges($product, $context = 'overlay')
    {
        $badges = self::get_badges_for_product($product);

        if (empty($badges)) {
            return '';
        }


        $has_forced_image_badge = false;
        $has_text_badge = false;
        $has_image_badge = false;
        foreach ($badges as $badge) {
            $type = !empty($badge['force_image'])
                ? 'image'
                : get_option('esfw_badge_type', 'text');

            if ($type === 'image') {
                $has_image_badge = true;
            } else {
                $has_text_badge = true;
            }

            if (!empty($badge['force_image'])) {
                $has_forced_image_badge = true;
            }
        }

        if ($has_text_badge && $has_image_badge) {
            return self::render_mixed_badges($badges, $context);
        }

        /*
     * Text Badge:
     * Render the badge using CSS shape, background, padding,
     * font, animation, shadow, etc.
     */
        if (get_option('esfw_badge_type', 'text') !== 'image' && !$has_forced_image_badge) {

            $animation = get_option('esfw_badge_animation', 'none');
            $shadow = get_option('esfw_badge_shadow') === 'yes';
            $badge_size = get_option('esfw_badge_size', 'medium');
            $badge_style = self::normalize_badge_style_key(get_option('esfw_badge_style', '01'));
            $bg_color = get_option('esfw_badge_bg_color', '#7c3aed');
            $text_color = get_option('esfw_badge_text_color', '#ffffff');

            $has_design = isset(self::BADGE_DESIGN_SVG[$badge_style]);

            $spans = '';

            foreach ($badges as $badge) {

                if (isset($badge['rule'], $badge['badge_design']) && $badge['rule'] === 'manual' && !empty($badge['badge_design'])) {
                    $design_key = self::is_badge_design_key($badge['badge_design']) ? $badge['badge_design'] : '01';
                    $classes = ['esfw-product-badge-design', 'esfw-badge-design-' . $design_key, 'esfw-badge-custom-text'];
                    if (in_array($badge_size, self::IMAGE_WIDTHS, true)) $classes[] = 'esfw-badge-image-' . $badge_size;
                    if ($animation !== 'none') $classes[] = 'esfw-badge-anim-' . $animation;
                    if ($shadow) $classes[] = 'esfw-badge-shadow';



                    $design_defaults = self::BADGE_DESIGN_DEFAULTS[$design_key] ?? ['bg' => '#7c3aed', 'text' => '#ffffff'];
                    $data_uri = self::get_design_svg_data_uri(
                        $design_key,
                        $badge['text'],
                        $design_defaults['bg'],
                        $design_defaults['text']
                    );
                    $spans .= '<img src="' . esc_attr($data_uri) . '" alt="' . esc_attr($badge['text']) . '" loading="lazy" class="' . esc_attr(implode(' ', $classes)) . '">';
                    continue;
                }

                if ($has_design) {
                    $classes = ['esfw-product-badge-design'];

                    if (in_array($badge_size, self::IMAGE_WIDTHS, true)) {
                        $classes[] = 'esfw-badge-image-' . $badge_size;
                    }

                    if ($animation !== 'none') {
                        $classes[] = 'esfw-badge-anim-' . $animation;
                    }

                    if ($shadow) {
                        $classes[] = 'esfw-badge-shadow';
                    }


                    $data_uri = self::get_design_svg_data_uri(
                        $badge_style,
                        $badge['text'],
                        $bg_color,
                        $text_color
                    );


                    $spans .= '<img src="' . esc_attr($data_uri) . '"'
                        . ' alt="' . esc_attr($badge['text']) . '"'
                        . ' loading="lazy"'
                        . ' class="' . esc_attr(implode(' ', $classes)) . '">';

                    continue;
                }


                $classes = [
                    'esfw-product-badge',
                    'esfw-badge-shape-' .
                        self::resolve_shape_for_text($legacy_shape, $badge['text']),
                ];

                if ($animation !== 'none') {
                    $classes[] = 'esfw-badge-anim-' . $animation;
                }

                if ($shadow) {
                    $classes[] = 'esfw-badge-shadow';
                }



                $spans .= '<span class="' .
                    esc_attr(implode(' ', $classes)) .
                    '">' .
                    esc_html($badge['text']) .
                    '</span>';
            }

            if ($context !== 'overlay') {
                return '<span class="esfw-product-badge-inline">' .
                    $spans .
                    '</span>';
            }

            $position = get_option('esfw_badge_position', 'top-left');

            $multiple_class = count($badges) > 1 ? ' esfw-badge-has-multiple' : '';
            return '<div class="esfw-badge-position-wrap esfw-badge-pos-' . esc_attr($position) . $multiple_class . '">' . $spans . '</div>';
        }

        /*
     * Image Badge:
     * Use the configured custom/built-in badge image.
     */
        return self::render_image_badges($badges, $context);
    }
    /**
     * Render a mixed badge collection where some entries are images and others
     * are text. This is intentionally limited to the mixed case so the
     * existing text/image renderers and their styling remain unchanged.
     *
     * @param array $badges
     * @param string $context
     * @return string
     */
    private static function render_mixed_badges($badges, $context)
    {
        $animation = get_option('esfw_badge_animation', 'none');
        $shadow = get_option('esfw_badge_shadow') === 'yes';
        $badge_size = get_option('esfw_badge_size', 'medium');
        $badge_style = self::normalize_badge_style_key(get_option('esfw_badge_style', '01'));
        $bg_color = get_option('esfw_badge_bg_color', '#7c3aed');
        $text_color = get_option('esfw_badge_text_color', '#ffffff');
        $custom_url = self::get_custom_image_url();
        $items = '';

        foreach ($badges as $badge) {
            $is_image = !empty($badge['force_image'])
                || get_option('esfw_badge_type', 'text') === 'image';

            $classes = [];
            if ($animation !== 'none') {
                $classes[] = 'esfw-badge-anim-' . $animation;
            }
            if ($shadow) {
                $classes[] = 'esfw-badge-shadow';
            }

            if (in_array($badge_size, self::IMAGE_WIDTHS, true)) {
                $classes[] = 'esfw-badge-image-' . $badge_size;
            }

            if ($is_image) {
                $url = '';

                // Product-level Custom uses its selected Badge Design.
                if (
                    isset($badge['rule'], $badge['badge_design'])
                    && $badge['rule'] === 'manual'
                    && !empty($badge['badge_design'])
                ) {
                    $design_key = self::is_badge_design_key($badge['badge_design'])
                        ? $badge['badge_design']
                        : '01';
                    $design_defaults = self::BADGE_DESIGN_DEFAULTS[$design_key]
                        ?? ['bg' => '#7c3aed', 'text' => '#ffffff'];
                    $url = self::get_design_svg_data_uri(
                        $design_key,
                        $badge['text'],
                        $design_defaults['bg'],
                        $design_defaults['text']
                    );
                } elseif (
                    isset($badge['rule'], $badge['image_source'])
                    && $badge['rule'] === 'manual'
                    && isset(self::MEANING_GROUPS[$badge['image_source']])
                ) {

                    $meaning = self::MEANING_GROUPS[$badge['image_source']];
                    $url = self::get_builtin_image_url_for_meaning($meaning);
                } elseif (isset(self::IMAGE_MEANING_MAP[$badge['meaning']])) {
                    $url = self::get_builtin_image_url_for_meaning($badge['meaning']);
                } else {
                    $url = $custom_url !== ''
                        ? $custom_url
                        : self::get_design_svg_data_uri(
                            $badge_style,
                            $badge['text'],
                            $bg_color,
                            $text_color
                        );
                }

                if ($url === '') {
                    continue;
                }

                array_unshift($classes, 'esfw-product-badge-image');
                $items .= '<img src="' . esc_url($url) . '"'
                    . ' alt="' . esc_attr($badge['text']) . '"'
                    . ' loading="lazy"'
                    . ' class="' . esc_attr(implode(' ', $classes)) . '">';
                continue;
            }

            // Text entries use the same Badge Designs/global styling as the
            // existing text renderer. Product-level Custom is never sent here.
            if (
                isset($badge['rule'], $badge['badge_design'])
                && $badge['rule'] === 'manual'
                && !empty($badge['badge_design'])
            ) {
                $design_key = self::is_badge_design_key($badge['badge_design'])
                    ? $badge['badge_design']
                    : '01';
                $design_defaults = self::BADGE_DESIGN_DEFAULTS[$design_key]
                    ?? ['bg' => '#7c3aed', 'text' => '#ffffff'];
                $data_uri = self::get_design_svg_data_uri(
                    $design_key,
                    $badge['text'],
                    $design_defaults['bg'],
                    $design_defaults['text']
                );
                $classes[] = 'esfw-product-badge-design';
                $classes[] = 'esfw-badge-design-' . $design_key;
                $classes[] = 'esfw-badge-custom-text';
                $items .= '<img src="' . esc_attr($data_uri) . '"'
                    . ' alt="' . esc_attr($badge['text']) . '"'
                    . ' loading="lazy"'
                    . ' class="' . esc_attr(implode(' ', $classes)) . '">';
                continue;
            }

            $classes[] = 'esfw-product-badge-design';
            $data_uri = self::get_design_svg_data_uri(
                $badge_style,
                $badge['text'],
                $bg_color,
                $text_color
            );
            $items .= '<img src="' . esc_attr($data_uri) . '"'
                . ' alt="' . esc_attr($badge['text']) . '"'
                . ' loading="lazy"'
                . ' class="' . esc_attr(implode(' ', $classes)) . '">';
        }

        if ($items === '') {
            return '';
        }

        if ($context !== 'overlay') {
            return '<span class="esfw-product-badge-inline">' . $items . '</span>';
        }

        $position = get_option('esfw_badge_position', 'top-left');
        $multiple_class = count($badges) > 1 ? ' esfw-badge-has-multiple' : '';

        return '<div class="esfw-badge-position-wrap esfw-badge-pos-' . esc_attr($position) . $multiple_class . '">' . $items . '</div>';
    }

    /**
     * Get the URL of the admin-uploaded custom badge image, if one is set and
     * still a valid attachment. Cached per-request (a single static value,
     * not keyed) since there is only ever one custom image for the whole
     * site, so every product in a loop can safely share the same lookup.
     * @return string
     * @since 1.0.3
     */

    private static function get_custom_image_url()
    {
        static $url = null;

        if ($url !== null) {
            return $url;
        }

        $attachment_id = absint(get_option('esfw_badge_custom_image_id', 0));
        $url = $attachment_id ? (string) wp_get_attachment_image_url($attachment_id, 'medium') : '';

        return $url;
    }


    /**
     * Scan assets/images/badges/ and return every image found there, keyed
     * by filename. This is what the admin gallery picker and the
     * filename-based option validation both use, so dropping a new file
     * (e.g. flash-sale.svg) into that folder makes it available everywhere
     * with no code change. Cached per-request (the filesystem is only ever
     * read once per request no matter how many products/badges use it).
     *
     * @return array Filename => display label.
     * @since 1.0.3
     */

    public static function get_builtin_images()
    {
        static $images = null;

        if ($images !== null) {
            return $images;
        }

        $images = [];
        $files = glob(ESFW_PATH . 'assets/images/badges/*');

        if (!$files) {
            return $images;
        }

        natsort($files);

        foreach ($files as $file) {
            if (!is_file($file)) {
                continue;
            }

            $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));

            if (!in_array($extension, self::BUILTIN_IMAGE_EXTENSIONS, true)) {
                continue;
            }

            $filename = basename($file);
            $images[$filename] = self::filename_to_label($filename);
        }

        return $images;
    }

    /**
     * Turn a badge image filename into a human-readable label for the
     * gallery picker, e.g. "best-seller.svg" -> "Best Seller".
     *
     * @param string $filename
     * @return string
     * @since 1.0.3
     */

    private static function filename_to_label($filename)
    {
        $name = pathinfo($filename, PATHINFO_FILENAME);
        $name = str_replace(['-', '_'], ' ', $name);

        return ucwords(trim($name));
    }

    /**
     * Get the URL of a built-in badge image. These are static files shipped
     * with the plugin, so beyond the cached directory listing above this is
     * a plain string build - safe to call for every badge on every product
     * in a loop.
     *
     * @param string $filename Filename from self::get_builtin_images().
     * @return string
     * @since 1.0.3
     */

    private static function get_builtin_image_url($filename)
    {
        if (!isset(self::get_builtin_images()[$filename])) {
            return '';
        }

        return ESFW_URL . 'assets/images/badges/' . $filename;
    }

    /**
     * Get the built-in image URL that matches a badge's meaning, falling back
     * to the admin's chosen default (from the built-in image gallery) for
     * meanings without a specific match (e.g. free-form "Custom" manual text).
     *
     * @param string $meaning One of the self::MEANING_GROUPS values.
     * @return string
     * @since 1.0.3
     */

    private static function get_builtin_image_url_for_meaning($meaning)
    {
        $filename = isset(self::IMAGE_MEANING_MAP[$meaning])
            ? self::IMAGE_MEANING_MAP[$meaning]
            : get_option('esfw_badge_builtin_image', 'sale.svg');

        return self::get_builtin_image_url($filename);
    }

    /**
     * Build the badge markup for Image Badge mode: one <img> per resolved
     * badge instead of a colored text span, but still wrapped in the same
     * position/inline containers so location, priority, multiple-badge
     * spacing, hide-on-mobile, etc. all keep working unchanged.
     *
     * @param array $badges Output of get_badges_for_product().
     * @param string $context 'overlay' or 'inline'.
     * @return string
     * @since 1.0.3
     */


    private static function render_image_badges($badges, $context)
    {
        $custom_url = self::get_custom_image_url();

        $animation = get_option('esfw_badge_animation', 'none');
        $shadow = get_option('esfw_badge_shadow') === 'yes';
        $badge_style = self::normalize_badge_style_key(get_option('esfw_badge_style', '01'));

        $bg_color = get_option('esfw_badge_bg_color', '#7c3aed');
        $text_color = get_option('esfw_badge_text_color', '#ffffff');
        $manual_is_design_shape = ($custom_url === '');
        $manual_image_url = $custom_url;

        $items = '';

        foreach ($badges as $badge) {

            if (isset($badge['rule'], $badge['badge_design']) && $badge['rule'] === 'manual' && !empty($badge['badge_design'])) {
                $design_key = self::is_badge_design_key($badge['badge_design']) ? $badge['badge_design'] : '01';

                $design_defaults = self::BADGE_DESIGN_DEFAULTS[$design_key] ?? ['bg' => '#7c3aed', 'text' => '#ffffff'];
                $url = self::get_design_svg_data_uri(
                    $design_key,
                    $badge['text'],
                    $design_defaults['bg'],
                    $design_defaults['text']
                );
                $needs_text_overlay = false;
            } else {


                if (
                    isset($badge['rule'], $badge['image_source'])
                    && $badge['rule'] === 'manual'
                    && isset(self::MEANING_GROUPS[$badge['image_source']])
                ) {
                    $meaning = self::MEANING_GROUPS[$badge['image_source']];
                    $url = self::get_builtin_image_url_for_meaning($meaning);
                    $needs_text_overlay = false;
                } else {
                    $has_meaning_image = isset(self::IMAGE_MEANING_MAP[$badge['meaning']]);

                    if ($has_meaning_image) {
                        $url = self::get_builtin_image_url_for_meaning($badge['meaning']);
                        $needs_text_overlay = false;
                    } else {
                        $url = $manual_image_url !== ''
                            ? $manual_image_url
                            : self::get_design_svg_data_uri(
                                $badge_style,
                                $badge['text'],
                                $bg_color,
                                $text_color
                            );
                        $needs_text_overlay = false;
                    }
                }
            }
            if ($url === '') {
                continue;
            }

            $classes = ['esfw-product-badge-image'];
            $badge_size = get_option('esfw_badge_size', 'medium');

            if (in_array($badge_size, self::IMAGE_WIDTHS, true)) {
                $classes[] = 'esfw-badge-image-' . $badge_size;
            }

            if ($animation !== 'none') {
                $classes[] = 'esfw-badge-anim-' . $animation;
            }

            if ($shadow) {
                $classes[] = 'esfw-badge-shadow';
            }



            if ($needs_text_overlay) {
                // Shape image behind + the admin's own badge text on top,
                // so the design SVG can stay text-free and reusable.
                $items .= '<span class="esfw-product-badge-shape ' . esc_attr(implode(' ', $classes)) . '">'
                    . '<img src="' . esc_url($url) . '" alt="" loading="lazy" class="esfw-product-badge-shape-bg">'
                    . '<span class="esfw-product-badge-shape-text">' . esc_html($badge['text']) . '</span>'
                    . '</span>';
            } else {
                $items .= '<img src="' . esc_url($url) . '"
        alt="' . esc_attr($badge['text']) . '"
        loading="lazy"
        class="' . esc_attr(implode(' ', $classes)) . '">';
            }
        }

        if ($items === '') {
            return '';
        }

        if ($context !== 'overlay') {
            return '<span class="esfw-product-badge-inline">' . $items . '</span>';
        }

        $position = get_option('esfw_badge_position', 'top-left');

        return '<div class="esfw-badge-position-wrap esfw-badge-pos-' . esc_attr($position) . (count($badges) > 1 ? ' esfw-badge-has-multiple' : '') . '">' . $items . '</div>';
    }
    /**
     * Render badges on the single product page.
     * @since 1.0.3
     */

    public function render_on_product_page()
    {
        global $product;

        if (!$product instanceof WC_Product) {
            return;
        }

        if ($product->is_type('variable')) {
            $parent_html = self::render_badges($product, 'overlay');

            echo '<div id="esfw-variation-badge"' . (empty($parent_html) ? ' style="display:none;"' : '') . '>' .
                wp_kses_post($parent_html) .
                '</div>';

            return;
        }

        echo wp_kses_post(self::render_badges($product, 'overlay'));
    }

    /**
     * Render badges in the shop/category/related product loop.
     *
     * Search results, upsells, and cross-sells are intentionally not
     * supported display locations and are always skipped here.
     *
     * @since 1.0.3
     */

    public function render_on_loop()
    {
        global $product;

        if (!$product instanceof WC_Product) {
            return;
        }

        // Search results, upsells, and cross-sells are not supported
        // Display Locations - skip badge rendering in those loops.
        $loop_name = wc_get_loop_prop('name');

        if (is_search() || in_array($loop_name, ['up-sells', 'cross-sells'], true)) {
            return;
        }

        $location_map = [
            'related' => 'esfw_badge_location_related',
        ];

        if (isset($location_map[$loop_name])) {
            $option = $location_map[$loop_name];
        } elseif (is_product_category() || is_product_tag()) {
            $option = 'esfw_badge_location_category';
        } else {
            $option = 'esfw_badge_location_shop';
        }

        if (get_option($option) !== 'yes') {
            return;
        }

        echo wp_kses_post(self::render_badges($product, 'overlay'));
    }

    /**
     * Darken a "#rrggbb" hex color by a percentage, used to derive the second
     * stop of the badge's background gradient from the single admin-picked
     * background color (so any color gets a matching subtle gradient instead
     * of rendering flat).
     *
     * @param string $hex Color in "#rrggbb" form.
     * @param float $percent 0-1, how much darker the result should be.
     * @return string Darkened color in "#rrggbb" form.
     * @since 1.0.3
     */

    private static function darken_hex_color($hex, $percent)
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) !== 6) {
            return '#' . $hex;
        }

        $rgb = str_split($hex, 2);

        foreach ($rgb as &$channel) {
            $channel = str_pad(dechex((int) round(hexdec($channel) * (1 - $percent))), 2, '0', STR_PAD_LEFT);
        }
        unset($channel);

        return '#' . implode('', $rgb);
    }


    /**
     * Output the appearance settings as CSS custom properties on the frontend.
     * @since 1.0.3
     */

    public function enqueue_styles()
    {
        if (!is_shop() && !is_product_category() && !is_product_tag() && !is_search() && !is_product() && !is_cart() && !is_checkout()) {
            return;
        }

        $size = get_option('esfw_badge_size', 'medium');
        $size_config = isset(self::BADGE_SIZES[$size]) ? self::BADGE_SIZES[$size] : self::BADGE_SIZES['medium'];
        $bg_color = sanitize_hex_color(get_option('esfw_badge_bg_color', '#7c3aed'));
        $bg_color = $bg_color ? $bg_color : '#7c3aed';

        $css = ':root{' .
            '--esfw-badge-bg:' . $bg_color . ';' .
            '--esfw-badge-bg-end:' . self::darken_hex_color($bg_color, 0.22) . ';' .
            '--esfw-badge-color:' . sanitize_hex_color(get_option('esfw_badge_text_color', '#ffffff')) . ';' .
            '--esfw-badge-radius:' . absint($size_config['rounded_radius']) . 'px;' .
            '--esfw-badge-pill-radius:' . absint($size_config['pill_radius']) . 'px;' .
            '--esfw-badge-rect-radius:' . absint($size_config['rect_radius']) . 'px;' .
            '--esfw-badge-font-size:' . absint($size_config['font_size']) . 'px;' .
            '--esfw-badge-pad-v:' . absint($size_config['pad_v']) . 'px;' .
            '--esfw-badge-pad-h:' . absint($size_config['pad_h']) . 'px;' .
            '--esfw-badge-min-height:' . absint($size_config['min_height']) . 'px;' .
            '}';

        wp_enqueue_style(
            'esfw-product-badge',
            ESFW_URL . 'assets/css/product-badge.css',
            [],
            ESFW_VERSION
        );
        wp_add_inline_style('esfw-product-badge', $css);

        if (is_shop() || is_product_category() || is_product_tag() || is_search() || is_product()) {
            wp_enqueue_script(
                'esfw-product-badge',
                ESFW_URL . 'assets/js/product-badge.js',
                [],
                ESFW_VERSION,
                true
            );
        }
    }
}
