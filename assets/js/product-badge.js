/**
 * Some block themes (e.g. Twenty Twenty-Five) render the Shop/Category loop and the
 * Single Product page with WooCommerce's blockified templates (Product Collection,
 * Product Image Gallery, etc.) instead of the classic content-product.php loop.
 * On those templates the badge markup can land as a sibling of the product image
 * block rather than inside it, so the CSS `position: relative` on the classic
 * `.product` wrapper never applies. This relocates any badge that isn't already
 * inside a recognized image container to the nearest one it can find.
 */

(function () {
  function relocateBadges() {
    var imageContainerSelector = [
      ".wp-block-woocommerce-product-image-gallery",
      ".woocommerce-product-gallery",
      ".wc-block-components-product-image",
    ].join(",");

    var movable = document.querySelectorAll(
      "#esfw-variation-badge, .esfw-badge-position-wrap",
    );

    movable.forEach(function (el) {
      if (
        el.classList.contains("esfw-badge-position-wrap") &&
        el.closest("#esfw-variation-badge")
      ) {
        return;
      }

      if (el.closest(imageContainerSelector)) {
        return;
      }

      var scope =
        el.closest(
          "li.product, li.wc-block-product, .wp-block-group.product, .product",
        ) || document;
      var target = scope.querySelector(imageContainerSelector);

      if (target) {
        target.appendChild(el);
      }
    });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", relocateBadges);
  } else {
    relocateBadges();
  }
})();
