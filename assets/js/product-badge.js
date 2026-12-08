/**
 * ESFW Product Badge - theme-independent product image positioning.
 *
 * The shop-loop badge is rendered by WooCommerce's
 * woocommerce_before_shop_loop_item_title hook. Different themes place that
 * hook output differently around the product image, so we move the badge into
 * a dedicated wrapper around the actual product image. This makes Top Left,
 * Top Right, Bottom Left and Bottom Right relative to the image itself rather
 * than to the whole product card.
 */
(function () {
    "use strict";

    var processedImages = new WeakSet();

    function isProductScope(element) {
        return !!element && element.nodeType === 1;
    }

    function getProductScope(badge) {
        return badge.closest(
            "li.product, li.wc-block-product, .wp-block-group.product, .product"
        );
    }

    function findProductImage(scope) {
        if (!isProductScope(scope)) {
            return null;
        }

        var selectors = [
            ".woocommerce-product-gallery__image img.wp-post-image",
            ".woocommerce-product-gallery__image img",
            ".woocommerce-product-gallery img.wp-post-image",
            ".woocommerce-product-gallery img",
            ".wc-block-components-product-image img",
            ".wp-block-woocommerce-product-image-gallery img",
            "img.wp-post-image",
            "img.attachment-woocommerce_thumbnail",
            "img.woocommerce-placeholder"
        ];

        for (var i = 0; i < selectors.length; i++) {
            var image = scope.querySelector(selectors[i]);

            if (image) {
                return image;
            }
        }

        return null;
    }

    function getOrCreateImageAnchor(image) {
        if (!image || !image.parentElement) {
            return null;
        }

        var existing = image.closest(".esfw-product-image-badge-anchor");

        if (existing) {
            return existing;
        }

        var parent = image.parentElement;

        /*
         * If a theme already provides one of WooCommerce's image containers,
         * use it directly. Do not create another wrapper around it.
         */
        var nativeContainer = image.closest(
            ".woocommerce-product-gallery__image, .woocommerce-product-gallery, .wc-block-components-product-image, .wp-block-woocommerce-product-image-gallery"
        );

        if (nativeContainer) {
            nativeContainer.classList.add("esfw-product-image-badge-anchor");
            return nativeContainer;
        }

        /*
         * Classic themes commonly render:
         *
         * <a class="woocommerce-LoopProduct-link ...">
         *     <img ...>
         * </a>
         *
         * Wrap only the image, not the title/price/add-to-cart area.
         */
        var wrapper = document.createElement("span");
        wrapper.className = "esfw-product-image-badge-anchor";

        wrapper.style.position = "relative";
        wrapper.style.display = "block";
        wrapper.style.width = "100%";
        wrapper.style.boxSizing = "border-box";

        parent.insertBefore(wrapper, image);
        wrapper.appendChild(image);

        return wrapper;
    }

    function moveBadgeToImage(badge) {
        if (!badge || badge.nodeType !== 1) {
            return;
        }

        // Variation badge on the single-product page is handled separately.
        if (badge.id === "esfw-variation-badge" || badge.closest("#esfw-variation-badge")) {
            return;
        }

        var scope = getProductScope(badge);

        if (!scope) {
            return;
        }

        var image = findProductImage(scope);

        if (!image) {
            return;
        }

        var anchor = getOrCreateImageAnchor(image);

        if (!anchor) {
            return;
        }

        anchor.classList.add("esfw-product-image-badge-anchor");

        if (badge.parentElement !== anchor) {
            anchor.appendChild(badge);
        }

        processedImages.add(image);
    }

    function relocateBadges() {
        var badges = document.querySelectorAll(
            ".esfw-badge-position-wrap"
        );

        badges.forEach(moveBadgeToImage);
    }

    function init() {
        relocateBadges();

        /*
         * Product grids, filters and AJAX pagination can insert products after
         * the initial page load. Re-run only when the DOM changes.
         */
        if (typeof MutationObserver !== "undefined") {
            var observer = new MutationObserver(function (mutations) {
                var shouldRelocate = false;

                mutations.forEach(function (mutation) {
                    if (mutation.addedNodes && mutation.addedNodes.length) {
                        shouldRelocate = true;
                    }
                });

                if (shouldRelocate) {
                    relocateBadges();
                }
            });

            observer.observe(document.body, {
                childList: true,
                subtree: true
            });
        }
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", init);
    } else {
        init();
    }
})();
