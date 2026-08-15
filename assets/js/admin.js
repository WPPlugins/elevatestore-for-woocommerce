/*
 * This Function is used to handle the tab functionality in the admin settings page of the ElevateStore for WooCommerce plugin.
 * @since 1.0.0
 */

document.addEventListener("DOMContentLoaded", function () {
  const tabs = document.querySelectorAll(".esfw-tab");
  const contents = document.querySelectorAll(".esfw-tab-content");
  const activeTabInput = document.getElementById("esfw_active_tab");


  tabs.forEach((tab) => {
    tab.addEventListener("click", function () {
      const target = this.getAttribute("data-tab");

      tabs.forEach((t) => t.classList.remove("active"));
      contents.forEach((c) => c.classList.remove("active"));

      this.classList.add("active");
      document.getElementById(target).classList.add("active");

      if (activeTabInput) {
        activeTabInput.value = target;
      }
    });
  });
});

/*
 * This Function is used to handle switching between module cards (Advanced
 * Product Code, Order Duplicator, ...) via the sidebar menu in the admin
 * settings page of the ElevateStore for WooCommerce plugin.
 * @since 1.0.1
 */

document.addEventListener("DOMContentLoaded", function () {
  const menuItems = document.querySelectorAll(
    ".esfw-sidebar-menu [data-target]",
  );
  const cards = document.querySelectorAll(".esfw-feature-card");
  const activeCardInput = document.getElementById("esfw_active_card");

  const previewSidebar = document.querySelector(".esfw-badge-preview-sidebar");
  const PreviewBarcod = document.querySelector(".esfw-barcode-preview-card");

  const barcodeImagePreview = document.getElementById("esfw-barcode-preview-image");

  const productBadgeToggle = document.querySelector('input[name="product_badge"]');
  const Barcodetoggle = document.querySelector('input[name="product_barcode"]');

  function getActiveTarget() {
    const activeItem = document.querySelector(".esfw-sidebar-menu .active");
    return activeItem ? activeItem.getAttribute("data-target") : null;
  }
  //update-Status 
  function updateStatusCard() {
    const statusEl = document.querySelector(".esfw-status");
    if (!statusEl) return;

    const target = getActiveTarget();

    const toggles = {
      "product-code-card": document.querySelector('input[name="product_code"]'),
      "order-duplicator-card": document.querySelector('input[name="order_duplicator"]'),
      "product-barcode-card": document.querySelector('input[name="product_barcode"]'),
      "product-badge-card": document.querySelector('input[name="product_badge"]'),
    };

    const toggle = toggles[target];
    const isEnabled = toggle ? toggle.checked : false;

    statusEl.classList.toggle("enabled", isEnabled);
    statusEl.classList.toggle("disabled", !isEnabled);
    statusEl.textContent = isEnabled ? "Enabled" : "Disabled";
  }

  function updatePreviewSidebar() {
    if (!previewSidebar) return;

    const activeTarget = getActiveTarget();
    const badgeEnabled = productBadgeToggle ? productBadgeToggle.checked : false;

    previewSidebar.style.display =
      activeTarget === "product-badge-card" && badgeEnabled ? "" : "none";
  }

  function updatePreviewBarcode() {
    if (!PreviewBarcod) return;

    const activeTarget = getActiveTarget();
    const barcodeEnabled = Barcodetoggle ? Barcodetoggle.checked : false;
    const shouldShow = activeTarget === "product-barcode-card" && barcodeEnabled;

    PreviewBarcod.style.display = shouldShow ? "" : "none";

    if (barcodeImagePreview) {
      barcodeImagePreview.style.display = shouldShow ? "" : "none";
    }
  }

  menuItems.forEach((item) => {
    item.addEventListener("click", function () {
      const target = this.getAttribute("data-target");
      const targetCard = document.getElementById(target);

      if (!targetCard) {
        return;
      }

      menuItems.forEach((i) => i.classList.remove("active"));
      cards.forEach((c) => c.classList.remove("active"));

      this.classList.add("active");
      targetCard.classList.add("active");

      if (activeCardInput) {
        activeCardInput.value = target;
      }
      updatePreviewSidebar();
      updatePreviewBarcode();
      updateStatusCard();
    });
  });

  if (productBadgeToggle) {
    productBadgeToggle.addEventListener("change", updatePreviewSidebar);
    updatePreviewSidebar();
    updateStatusCard();
  }

  if (Barcodetoggle) {
    Barcodetoggle.addEventListener("change", updatePreviewBarcode); 
    updatePreviewBarcode();
    updateStatusCard();
  }
  updatePreviewBarcode();
  updatePreviewSidebar();
});

/*
 * This Function is used to handle the variation product code (and, on the
 * frontend product page, the matching barcode and badge) functionality when a
 * variation is selected/reset. The barcode and badge reuse these same
 * found_variation/reset_data handlers instead of a separate JS block.
 * @since 1.0.0
 */

jQuery(function ($) {
  const $variationCode = $("#esfw-variation-product-code");
  const $variationBarcode = $("#esfw-variation-barcode");
  const $variationBadge = $("#esfw-variation-badge");

  const parentCode = $variationCode.html();
  const fieldTitle = $variationCode.data("label");
  const parentBarcode = $variationBarcode.html();
  const parentBarcodeHasContent = $.trim(parentBarcode || "").length > 0;
  const parentBadge = $variationBadge.html();
  const parentBadgeHasContent = $.trim(parentBadge || "").length > 0;

  $("form.variations_form").on("found_variation", function (event, variation) {
    if (variation.esfw_product_code) {
      $variationCode.html(
        "<strong>" + fieldTitle + ":</strong> " + variation.esfw_product_code,
      );
    }

    if ($variationBarcode.length) {
      if (variation.esfw_barcode_svg) {
        $variationBarcode
          .html(
            '<span class="esfw-barcode-preview-image">' +
            variation.esfw_barcode_svg +
            "</span>",
          )
          .show();
      } else {
        $variationBarcode.hide();
      }
    }

    if ($variationBadge.length) {
      if (variation.esfw_badge_html) {
        $variationBadge.html(variation.esfw_badge_html).show();
      } else {
        $variationBadge.hide();
      }
    }
  });

  $("form.variations_form").on("reset_data", function () {
    $variationCode.html(parentCode);

    if ($variationBarcode.length) {
      if (parentBarcodeHasContent) {
        $variationBarcode.html(parentBarcode).show();
      } else {
        $variationBarcode.hide();
      }
    }

    if ($variationBadge.length) {
      if (parentBadgeHasContent) {
        $variationBadge.html(parentBadge).show();
      } else {
        $variationBadge.hide();
      }
    }
  });
});

/*
 * This Function is used to handle the product code and auto product code toggle functionality in the admin settings page of the ElevateStore for WooCommerce plugin.
 * @since 1.0.0
 */

jQuery(function ($) {
  const productToggle = $('input[name="product_code"]');
  const autoToggle = $('input[name="auto_product_code"]');

  function toggleMainSections(resetTab) {
    if (productToggle.is(":checked")) {
      $("#product-code-card .esfw-tabs").show();

      if (resetTab) {
        $("#product-code-card .esfw-tab-content").removeClass("active");
        $("#product-code-card .esfw-tab-content:first").addClass("active");
        $("#product-code-card .esfw-tab").removeClass("active");
        $("#product-code-card .esfw-tab:first").addClass("active");

        const activeTabInput = document.getElementById("esfw_active_tab");
        if (activeTabInput) {
          activeTabInput.value = $(
            "#product-code-card .esfw-tab-content:first",
          ).attr("id");
        }
      }
    } else {
      $("#product-code-card .esfw-tabs").hide();
      $("#product-code-card .esfw-tab-content").removeClass("active");
    }
  }

  function togglePrefixFields() {
    $(".esfw-prefix-fields").toggle(autoToggle.is(":checked"));
  }

  productToggle.on("change", function () {
    toggleMainSections(true);
  });
  autoToggle.on("change", togglePrefixFields);

  toggleMainSections(false);
  togglePrefixFields();
});

/*
 * This Function is used to handle the master toggle show/hide behavior for
 * module cards that wrap their settings in a `.esfw-module-body` container
 * (Order Duplicator, Product Barcode Generator, Product Badge, ...) in the
 * admin settings page of the ElevateStore for WooCommerce plugin.
 * @since 1.0.1
 */

jQuery(function ($) {
  function toggleModuleBody(card) {
    const $card = $(card);
    const isEnabled = $card
      .find(".esfw-feature-header .esfw-switch input[type='checkbox']")
      .first()
      .is(":checked");

    $card.find("> .esfw-module-body").toggle(isEnabled);
  }

  $(".esfw-feature-card").each(function () {
    toggleModuleBody(this);
  });

  $(".esfw-feature-card").on(
    "change",
    ".esfw-feature-header .esfw-switch input[type='checkbox']",
    function () {
      toggleModuleBody($(this).closest(".esfw-feature-card"));
    },
  );
});

/*
 * This Function is used to show/hide the "Custom Badge Text" field on the
 * product and variation edit screens based on the selected Product Badge
 * type, for the Product Badge module of the ElevateStore for WooCommerce plugin.
 * @since 1.0.3
 */

jQuery(function ($) {
  function toggleCustomBadgeTextField($select) {
    $select
      .closest(".form-field")
      .nextAll(".esfw-custom-badge-text-field")
      .first()
      .toggle($select.val() === "custom");
  }

  $(document)
    .on(
      "change",
      "#_esfw_product_badge_type, select[id^='_esfw_variation_product_badge_type']",
      function () {
        toggleCustomBadgeTextField($(this));
      },
    )
    .on(
      "woocommerce_variations_loaded woocommerce_variations_added",
      function () {
        $("select[id^='_esfw_variation_product_badge_type']").each(function () {
          toggleCustomBadgeTextField($(this));
        });
      },
    );

  toggleCustomBadgeTextField($("#_esfw_product_badge_type"));
});

/*
 * Product Badge: live preview + one-click presets on the Badge Appearance
 * tab of the admin settings page. The preview reuses the exact same classes
 * and CSS custom properties as the frontend (see product-badge.css), so it
 * updates instantly as any control changes, without needing to save first.
 * @since 1.0.3
 */

jQuery(function ($) {
  const $preview = $("#esfw-badge-preview-badge");
  const $previewWrap = $("#esfw-badge-preview-wrap");

  if (!$preview.length || !$previewWrap.length) {
    return;
  }

  const $stage = $previewWrap.closest(".esfw-badge-preview-stage");

  const SIZES = {
    small: {
      fontSize: "14px",
      padV: "10px",
      padH: "18px",
      minHeight: "36px",
      pillRadius: "18px",
      roundedRadius: "10px",
      rectRadius: "3px",
    },
    medium: {
      fontSize: "15px",
      padV: "12px",
      padH: "22px",
      minHeight: "42px",
      pillRadius: "22px",
      roundedRadius: "12px",
      rectRadius: "4px",
    },
    large: {
      fontSize: "16px",
      padV: "14px",
      padH: "28px",
      minHeight: "48px",
      pillRadius: "26px",
      roundedRadius: "14px",
      rectRadius: "5px",
    },
  };

  const SHAPES = [
    "rectangle",
    "rounded-rectangle",
    "pill",
    "circle",
    "ribbon",
    "corner-ribbon",
    "tag",
    "flag",
    "diamond",
    "hexagon",
    "outline",
    "glass",
  ];
  const POSITIONS = ["top-left", "top-right", "bottom-left", "bottom-right"];
  const ANIMATIONS = ["fade", "bounce", "pulse"];

  const $text = $("#esfw_badge_text");
  const $bg = $("#esfw_badge_bg_color");
  const $color = $("#esfw_badge_text_color");
  const $shape = $("#esfw_badge_shape");
  const $size = $("#esfw_badge_size");
  const $position = $("#esfw_badge_position");
  const $animation = $("#esfw_badge_animation");
  const $shadow = $("#esfw_badge_shadow");
  const $badgeType = $('input[name="esfw_badge_type"]');
  const $imageSource = $('input[name="esfw_badge_image_source"]');
  const $builtinImage = $('input[name="esfw_badge_builtin_image"]');
  const $customImageId = $("#esfw_badge_custom_image_id");

  // Mirrors ESFW_Product_Badge::darken_hex_color() (class-product-badge.php) so the preview's gradient end stop matches the real frontend badge.

  function darkenHexColor(hex, percent) {
    const match = /^#?([0-9a-f]{6})$/i.exec(hex || "");

    if (!match) {
      return hex;
    }

    const num = parseInt(match[1], 16);
    const channels = [(num >> 16) & 255, (num >> 8) & 255, num & 255].map(
      (channel) =>
        Math.round(channel * (1 - percent))
          .toString(16)
          .padStart(2, "0"),
    );

    return "#" + channels.join("");
  }

  function currentBuiltinImageUrl() {
    const $card = $builtinImage
      .filter(":checked")
      .closest(".esfw-badge-image-card");

    return $card.length ? $card.find("img").attr("src") : "";
  }

  function updatePreview() {
    const isImage = $badgeType.filter(":checked").val() === "image";

    $preview.toggleClass("esfw-badge-preview-image-mode", isImage);

    if (isImage) {
      const useCustom = $imageSource.filter(":checked").val() === "custom";
      const customUrl = $("#esfw-badge-custom-preview img").attr("src") || "";
      const url = useCustom ? customUrl : currentBuiltinImageUrl();

      $preview.html(
        url
          ? '<img src="' + url + '" alt="" class="esfw-badge-preview-img">'
          : "",
      );
    } else {
      $preview.text($text.val().trim() || "Sale");
    }

    if ($stage.length) {
      $stage.css("--esfw-badge-bg", $bg.val());
      $stage.css("--esfw-badge-bg-end", darkenHexColor($bg.val(), 0.22));
      $stage.css("--esfw-badge-color", $color.val());

      const sizeConfig = SIZES[$size.val()] || SIZES.medium;
      $stage.css("--esfw-badge-font-size", sizeConfig.fontSize);
      $stage.css("--esfw-badge-radius", sizeConfig.roundedRadius);
      $stage.css("--esfw-badge-pill-radius", sizeConfig.pillRadius);
      $stage.css("--esfw-badge-rect-radius", sizeConfig.rectRadius);
      $stage.css("--esfw-badge-pad-v", sizeConfig.padV);
      $stage.css("--esfw-badge-pad-h", sizeConfig.padH);
      $stage.css("--esfw-badge-min-height", sizeConfig.minHeight);
    }

    SHAPES.forEach((shape) =>
      $preview.removeClass("esfw-badge-shape-" + shape),
    );
    $preview.addClass("esfw-badge-shape-" + $shape.val());

    ANIMATIONS.forEach((anim) =>
      $preview.removeClass("esfw-badge-anim-" + anim),
    );
    if ($animation.val() !== "none") {
      $preview.addClass("esfw-badge-anim-" + $animation.val());
    }

    $preview.toggleClass("esfw-badge-shadow", $shadow.is(":checked"));

    POSITIONS.forEach((pos) =>
      $previewWrap.removeClass("esfw-badge-pos-" + pos),
    );
    $previewWrap.addClass("esfw-badge-pos-" + $position.val());
  }

  $text
    .add($bg)
    .add($color)
    .add($shape)
    .add($size)
    .add($position)
    .add($animation)
    .add($shadow)
    .add($badgeType)
    .add($imageSource)
    .add($builtinImage)
    .on("input change", updatePreview);

  /*
   * The custom image ID field is updated by the wp.media uploader flow, so
   * listen for its change event to refresh the preview when a new image is
   * uploaded or removed.
   * @since 1.0.3
   */

  $customImageId.on("change", updatePreview);
  $(document).on("esfw:badge-preview-refresh", updatePreview);

  updatePreview();

  const PRESETS = {
    classic: {
      bg: "#7c3aed",
      color: "#ffffff",
      shape: "rounded-rectangle",
      size: "medium",
      shadow: true,
      animation: "none",
    },
    modern: {
      bg: "#2563eb",
      color: "#ffffff",
      shape: "pill",
      size: "medium",
      shadow: true,
      animation: "fade",
    },
    minimal: {
      bg: "#111827",
      color: "#ffffff",
      shape: "rectangle",
      size: "small",
      shadow: false,
      animation: "none",
    },
    luxury: {
      bg: "#b8860b",
      color: "#1a1a1a",
      shape: "ribbon",
      size: "medium",
      shadow: true,
      animation: "none",
    },
    bold: {
      bg: "#dc2626",
      color: "#ffffff",
      shape: "tag",
      size: "large",
      shadow: true,
      animation: "pulse",
    },
    glass: {
      bg: "#ffffff",
      color: "#ffffff",
      shape: "glass",
      size: "medium",
      shadow: true,
      animation: "none",
    },
    gradient: {
      bg: "#d946ef",
      color: "#ffffff",
      shape: "pill",
      size: "medium",
      shadow: true,
      animation: "none",
    },
    dark: {
      bg: "#1f2937",
      color: "#f9fafb",
      shape: "rounded-rectangle",
      size: "medium",
      shadow: true,
      animation: "none",
    },
    outline: {
      bg: "#111827",
      color: "#111827",
      shape: "outline",
      size: "medium",
      shadow: false,
      animation: "none",
    },
  };

  /*
   * One-click presets for the badge appearance controls, to give users a
   * starting point for their own customizations.
   * @since 1.0.3
   */

  $(document).on("click", ".esfw-badge-preset-btn", function () {
    const preset = PRESETS[$(this).data("preset")];

    if (!preset) {
      return;
    }

    $bg.val(preset.bg);
    $color.val(preset.color);
    $shape.val(preset.shape);
    $size.val(preset.size);
    $shadow.prop("checked", preset.shadow);
    $animation.val(preset.animation);

    updatePreview();
  });
});

/*
 * Product Badge: Image Badge / Custom Upload controls on the Badge
 * Appearance tab - showing/hiding the relevant sub-sections, selecting a
 * built-in image card, and the wp.media Upload/Replace/Remove flow for a
 * custom badge image. No custom uploader is built here; wp.media is the
 * WordPress Media Library itself.
 * @since 1.0.3
 */

jQuery(function ($) {
  const $badgeType = $('input[name="esfw_badge_type"]');
  const $imageSettings = $("#esfw-badge-image-settings");

  if (!$imageSettings.length) {
    return;
  }

  const $imageSource = $('input[name="esfw_badge_image_source"]');
  const $gallery = $("#esfw-badge-builtin-gallery");
  const $customUpload = $("#esfw-badge-custom-upload");
  const $customImageId = $("#esfw_badge_custom_image_id");
  const $customPreview = $("#esfw-badge-custom-preview");
  const $uploadBtn = $("#esfw-badge-upload-btn");
  const $replaceBtn = $("#esfw-badge-replace-btn");
  const $removeBtn = $("#esfw-badge-remove-btn");
  const $uploadError = $("#esfw-badge-upload-error");

  const ALLOWED_MIME_TYPES = [
    "image/svg+xml",
    "image/png",
    "image/webp",
    "image/jpeg",
  ];

  function toggleImageSections() {
    $imageSettings.toggle($badgeType.filter(":checked").val() === "image");

    const useCustom = $imageSource.filter(":checked").val() === "custom";
    $gallery.toggle(!useCustom);
    $customUpload.toggle(useCustom);
  }

  $badgeType.on("change", toggleImageSections);
  $imageSource.on("change", toggleImageSections);
  toggleImageSections();

  $(document).on("click", ".esfw-badge-image-card", function () {
    $(".esfw-badge-image-card").removeClass("selected");
    $(this).addClass("selected");
  });

  function showUploadError(message) {
    $uploadError.text(message).show();
  }

  function clearUploadError() {
    $uploadError.text("").hide();
  }

  function setCustomImage(attachment) {
    clearUploadError();
    $customImageId.val(attachment.id).trigger("change");
    $customPreview
      .removeClass("esfw-is-empty")
      .html($("<img>").attr("src", attachment.url).attr("alt", ""));
    $uploadBtn.hide();
    $replaceBtn.show();
    $removeBtn.show();
    $(document).trigger("esfw:badge-preview-refresh");
  }

  let mediaFrame = null;

  function openMediaFrame() {
    if (typeof wp === "undefined" || !wp.media) {
      showUploadError(
        esfwAdminL10n && esfwAdminL10n.mediaUnavailable
          ? esfwAdminL10n.mediaUnavailable
          : "The WordPress media library could not be loaded.",
      );

      return;
    }

    if (mediaFrame) {
      mediaFrame.open();

      return;
    }

    mediaFrame = wp.media({
      title:
        (esfwAdminL10n && esfwAdminL10n.selectBadgeImage) ||
        "Select Badge Image",
      button: {
        text: (esfwAdminL10n && esfwAdminL10n.useThisImage) || "Use this image",
      },
      library: { type: ALLOWED_MIME_TYPES },
      multiple: false,
    });

    mediaFrame.on("select", function () {
      const attachment = mediaFrame.state().get("selection").first().toJSON();

      if (ALLOWED_MIME_TYPES.indexOf(attachment.mime) === -1) {
        showUploadError(
          (esfwAdminL10n && esfwAdminL10n.unsupportedFileType) ||
          "Unsupported file type. Please choose an SVG, PNG, WebP or JPEG image.",
        );

        return;
      }

      const url =
        attachment.sizes && attachment.sizes.thumbnail
          ? attachment.sizes.thumbnail.url
          : attachment.url;

      setCustomImage({ id: attachment.id, url: url });
    });

    mediaFrame.open();
  }

  $uploadBtn.add($replaceBtn).on("click", function (event) {
    event.preventDefault();
    openMediaFrame();
  });

  $removeBtn.on("click", function (event) {
    event.preventDefault();
    clearUploadError();
    $customImageId.val("").trigger("change");
    $customPreview.addClass("esfw-is-empty").empty();
    $uploadBtn.show();
    $replaceBtn.hide();
    $removeBtn.hide();
    $(document).trigger("esfw:badge-preview-refresh");
  });
});

/*
 * Product Badge: Badge Scheduling controls on the Scheduling tab - showing
 * the Start/End Date fields only once scheduling is enabled, and keeping the
 * "Current Status" indicator in sync as those fields change (a client-side
 * convenience; the server always re-checks with current_time() before a
 * badge is actually rendered).
 * @since 1.0.3
 */

jQuery(function ($) {
  const $enabled = $("#esfw_badge_schedule_enabled");
  const $fields = $("#esfw-badge-schedule-fields");
  const $start = $("#esfw_badge_schedule_start");
  const $end = $("#esfw_badge_schedule_end");
  const $status = $("#esfw-badge-schedule-status");

  if (!$enabled.length) {
    return;
  }

  const STATUS_LABELS = {
    active: "🟢 Active",
    scheduled: "🟡 Scheduled",
    expired: "🔴 Expired",
  };

  if (esfwAdminL10n && esfwAdminL10n.scheduleStatusLabels) {
    Object.assign(STATUS_LABELS, esfwAdminL10n.scheduleStatusLabels);
  }

  function toggleScheduleFields() {
    $fields.toggle($enabled.is(":checked"));
  }

  function updateStatus() {
    if (!$enabled.is(":checked")) {
      $status
        .attr(
          "class",
          "esfw-badge-schedule-status esfw-badge-schedule-status-active",
        )
        .text(STATUS_LABELS.active);

      return;
    }

    const now = new Date();
    const startVal = $start.val();
    const endVal = $end.val();
    const start = startVal ? new Date(startVal) : null;
    const end = endVal ? new Date(endVal) : null;

    let status = "active";

    if (start && now < start) {
      status = "scheduled";
    } else if (end && now > end) {
      status = "expired";
    }

    $status
      .attr(
        "class",
        "esfw-badge-schedule-status esfw-badge-schedule-status-" + status,
      )
      .text(STATUS_LABELS[status]);
  }

  $enabled.on("change", function () {
    toggleScheduleFields();
    updateStatus();
  });
  $start.add($end).on("input change", updateStatus);

  toggleScheduleFields();
});

/*
 * Handle product code deletion confirmation for variable products
 * @since 1.0.0
 */

jQuery(function ($) {
  $(document).on("blur", "#_esfw_product_code", function () {
    const productType = $("#product-type").val();
    const hasVariationCodes = $("#esfw_has_variation_codes").val() === "yes";

    if (
      $(this).val().trim() === "" &&
      productType === "variable" &&
      hasVariationCodes
    ) {
      const confirmMessage =
        (typeof esfwAdminL10n !== "undefined" &&
          esfwAdminL10n.confirmDeleteVariationCodes) ||
        "Delete all variation product codes too?";
      const confirmDelete = confirm(confirmMessage);
      $("#esfw_delete_variations").val(confirmDelete ? "yes" : "no");

      // Auto-submit the product edit form (Update button)
      $("#publish").trigger("click");
    }
  });
});

/*
 * This function is used to handle the Barcode Type card selector (General
 * Settings tab) and the AJAX-backed live preview (Advanced Settings tab) for
 * the Product Barcode Generator module. The preview re-renders through the
 * same PHP generators used for real output (via wp_ajax_esfw_barcode_preview),
 * instead of duplicating any encoding logic in JavaScript.
 * @since 1.0.3
 */

jQuery(function ($) {
  const $card = $("#product-barcode-card");

  if (!$card.length) {
    return;
  }

  $(document).on("click", ".esfw-barcode-type-card", function () {
    $(".esfw-barcode-type-card").removeClass("selected");
    $(this).addClass("selected");

    const description = $(this).find('input[name="esfw_barcode_type"]').data("description");
    $("#esfw-barcode-preview-desc").text(description || "");
  });

  const $preview = $("#esfw-barcode-preview-image");
  const $previewWrap = $("#esfw-barcode-preview-wrap");


  function currentType() {
    return $card.find('input[name="esfw_barcode_type"]:checked').val();
  }

  function applyAlignment() {
    if (!$previewWrap.length) {
      return;
    }

  }

  let previewTimer = null;

  function requestPreview() {
    if (!$preview.length || typeof ajaxurl === "undefined") {
      return;
    }

    const nonce =
      typeof esfwAdminL10n !== "undefined"
        ? esfwAdminL10n.barcodePreviewNonce
        : "";

    $.post(ajaxurl, {
      action: "esfw_barcode_preview",
      nonce: nonce,
      type: currentType(),
      show_text: $card
        .find('input[name="esfw_barcode_show_text"]')
        .is(":checked")
        ? 1
        : 0,
    }).done(function (response) {
      if (response && response.success && response.data && response.data.svg) {
        $preview.html(response.data.svg);
      }
    });
  }

  function schedulePreview() {
    applyAlignment();
    window.clearTimeout(previewTimer);
    previewTimer = window.setTimeout(requestPreview, 200);
  }

  $card.on(
    "input change",
    '.esfw-barcode-type-card input[type="radio"], ' +
    "#barcode-advanced-settings input, " +
    "#barcode-advanced-settings select",
    schedulePreview,
  );

  applyAlignment();
});


jQuery(function ($) {
  const esfwMasterToggleNames = [
    "product_code",
    "product_barcode",
    "product_badge",
  ];

  esfwMasterToggleNames.forEach(function (name) {
    const $toggle = $('input[name="' + name + '"]');

    if (!$toggle.length) {
      return;
    }

    $toggle.on("click", function (e) {
      e.stopPropagation();
    });

    $toggle.closest("label.esfw-switch").on("click", function (e) {
      e.stopPropagation();
    });

    $toggle.closest(".esfw-feature-right-toggle").on("click", function (e) {
      e.stopPropagation();
    });
  });
});
//when click main toggle status will be change enable/desable
jQuery(document).on(
  "change",
  ".esfw-product-code-toggle, .esfw-product-badge-toggle, .esfw-product-barcode-toggle, .esfw-product-duplicate-toggle",
  function () {
    const $toggle = jQuery(this);
    const module = jQuery(this).data("module");
    const status = $toggle.is(":checked") ? "yes" : "no";

    if (typeof esfwAdminL10n === "undefined" || !esfwAdminL10n.ajaxUrl) {
      return;
    }


    $toggle.prop("disabled", true);

    jQuery.ajax({
      url: esfwAdminL10n.ajaxUrl,
      type: "POST",
      data: {
        action: "esfw_update_module_status",
        module: module,
        status: status,
        nonce: esfwAdminL10n.moduleToggleNonce,
      },
      success: function (response) {
        if (response.success) {

          const badge = jQuery(".esfw-right-sidebar .esfw-status");

          if (response.data.status === "yes") {
            badge.removeClass("disabled")
              .addClass("enabled")
              .text("Enabled");
          } else {
            badge.removeClass("enabled")
              .addClass("disabled")
              .text("Disabled");
          }

        } else {
          "error", $toggle.prop("checked", status !== "yes");
        }
      },
      error: function () {
        $toggle.prop("checked", status !== "yes");
      },
      complete: function () {
        $toggle.prop("disabled", false);
      },
    });
  });

//show hide save button and static one text when click main toggle
function esfwResetCardToFirstTab(cardEl) {
  if (!cardEl) return;
  const tabs = cardEl.querySelectorAll('.esfw-tab');
  const tabContents = cardEl.querySelectorAll('.esfw-tab-content');
  if (!tabs.length || !tabContents.length) return;
  tabs.forEach((t) => t.classList.remove('active'));
  tabContents.forEach((c) => c.classList.remove('active'));
  tabs[0].classList.add('active');
  tabContents[0].classList.add('active');
}

function esfwBindMasterToggle(toggleSelector, cardSelector, saveWrapSelector) {
  const toggleEl = document.querySelector(toggleSelector);
  const cardEl = document.querySelector(cardSelector);
  const saveWrapEl = saveWrapSelector ? document.querySelector(saveWrapSelector) : null;
  if (!toggleEl || !cardEl) return;

  if (toggleEl.checked) {
    if (saveWrapEl) saveWrapEl.classList.add('active');
    esfwResetCardToFirstTab(cardEl);
  }

  toggleEl.addEventListener('change', function () {
    if (this.checked) {
      if (saveWrapEl) saveWrapEl.classList.add('active');
      esfwResetCardToFirstTab(cardEl);
    } else {
      if (saveWrapEl) saveWrapEl.classList.remove('active');
    }
  });
}

document.addEventListener("DOMContentLoaded", function () {
  esfwBindMasterToggle('.esfw-product-code-toggle', '#product-code-card', '.esfw-save-wrap');
  esfwBindMasterToggle('input[name="product_barcode"]', '#product-barcode-card', null);
  esfwBindMasterToggle('input[name="product_badge"]', '#product-badge-card', null);
});