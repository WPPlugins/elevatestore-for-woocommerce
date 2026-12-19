/*
* This Function is used to handle the tab functionality in the admin settings page of the ElevateStore for WooCommerce plugin.
* @since 1.0.0
*/
document.addEventListener("DOMContentLoaded", function () {
  const tabs = document.querySelectorAll(".esfw-tab");
  const cards = document.querySelectorAll(".esfw-feature-card");
  const activeTabInput = document.getElementById("esfw_active_tab");
  const activeCardInput = document.getElementById("esfw_active_card");

  const cardDefaults = {
    "product-code-card": "code-labels",
    "order-duplicator-card": "",
    "product-barcode-card": "barcode-general-settings",
    "product-badge-card": "badge-general-settings",
    "delivery-date-time": "delivery-date-time-settings",
    "whatsapp-card": "whatsapp-general-settings",
    "invoice-delivery-note": "invoice",

  };

  function cardForTab(tab) {
    return tab ? tab.closest(".esfw-feature-card") : null;
  }

  function tabInCard(card, tabId) {
    if (!card || !tabId) return null;
    return Array.from(card.querySelectorAll(".esfw-tab")).find(
      (tab) => tab.getAttribute("data-tab") === tabId,
    ) || null;
  }

  function activateCardTab(card, tab) {
    if (!card) return;

    cards.forEach((c) => c.classList.toggle("active", c === card));
    const masterToggle = card.querySelector(
      ".esfw-feature-header .esfw-switch input[type='checkbox']",
    );
    const moduleEnabled = masterToggle ? masterToggle.checked : true;

    card.querySelectorAll(".esfw-tab").forEach((t) => t.classList.toggle("active", t === tab));
    card.querySelectorAll(".esfw-tab-content").forEach((content) => {
      content.classList.toggle(
        "active",
        moduleEnabled && !!tab && content.id === tab.getAttribute("data-tab"),
      );
    });

    if (activeCardInput) activeCardInput.value = card.id;
    if (activeTabInput) activeTabInput.value = tab ? tab.getAttribute("data-tab") : "";

    // Update Invoice / Delivery Note small live preview.
    if (card.id === "invoice-delivery-note" && tab) {
      const selectedTab = tab.getAttribute("data-tab");

      const invoicePreview = document.getElementById(
        "esfw-invoice-small-preview"
      );

      const deliveryNotePreview = document.getElementById(
        "esfw-delivery-note-small-preview"
      );

      if (selectedTab === "invoice") {
        if (invoicePreview) {
          invoicePreview.style.display = "";
        }

        if (deliveryNotePreview) {
          deliveryNotePreview.style.display = "none";
        }
      } else if (selectedTab === "delivery_note") {
        if (invoicePreview) {
          invoicePreview.style.display = "none";
        }

        if (deliveryNotePreview) {
          deliveryNotePreview.style.display = "";
        }
      }
    }

  }

  function persistTabState(cardId, tabId) {
    if (cardId) {
      window.localStorage.setItem("esfw_tab_" + cardId, tabId || "");
    }
    if (!window.history || !window.history.replaceState || !cardId) return;

    const url = new URL(window.location.href);
    url.searchParams.set("esfw_card", cardId);
    if (tabId) url.searchParams.set("esfw_tab", tabId);
    else url.searchParams.delete("esfw_tab");
    window.history.replaceState({}, document.title, url.toString());
  }

  // Restore the card first, then resolve the tab ONLY inside that card.
  // This is critical: a Badge tab must never be applied to the Barcode card.
  const params = new URLSearchParams(window.location.search);
  const requestedCard = params.get("esfw_card") || (activeCardInput && activeCardInput.value) || "product-code-card";
  const card = document.getElementById(requestedCard) || document.getElementById("product-code-card");
  const requestedTab = params.get("esfw_tab") || (activeTabInput && activeTabInput.value) || "";
  const localTab = card ? window.localStorage.getItem("esfw_tab_" + card.id) : "";
  const tabId = requestedTab && tabInCard(card, requestedTab)
    ? requestedTab
    : (localTab && tabInCard(card, localTab) ? localTab : (cardDefaults[card ? card.id : ""] || ""));
  const targetTab = tabInCard(card, tabId) || (card ? card.querySelector(".esfw-tab") : null);

  activateCardTab(card, targetTab);

  tabs.forEach((tab) => {
    tab.addEventListener("click", function () {
      const targetCard = cardForTab(this);
      if (!targetCard) return;

      activateCardTab(targetCard, this);
      persistTabState(targetCard.id, this.getAttribute("data-tab"));
    });
  });
});

/*
* This Function is used to handle switching between module cards via the
* sidebar menu in the admin settings page of the ElevateStore for WooCommerce plugin.
* settings page of the ElevateStore for WooCommerce plugin.
* @since 1.0.1
*/

document.addEventListener("DOMContentLoaded", function () {
  const menuItems = document.querySelectorAll(
    ".esfw-sidebar-menu [data-target]",
  );
  const cards = document.querySelectorAll(".esfw-feature-card");
  const activeCardInput = document.getElementById("esfw_active_card");
  const activeTabInput = document.getElementById("esfw_active_tab");

  const previewSidebar = document.querySelector(".esfw-badge-preview-sidebar");
  const PreviewBarcod = document.querySelector(".esfw-barcode-preview-card");
  const PreviewWhatsapp = document.querySelector(".esfw-whatsapp-preview-card");
  const PreviewInvoice = document.getElementById("esfw-invoice-delivery-preview-card");

  const barcodeImagePreview = document.getElementById("esfw-barcode-preview-image");

  const productBadgeToggle = document.querySelector('input[name="product_badge"]');
  const Barcodetoggle = document.querySelector('input[name="product_barcode"]');
  const WhatsappToggle = document.querySelector('input[name="whatsapp"]');
  const Invoicetoggle = document.querySelector('input[name="esfw_invoice_enabled"]');

  function getActiveTarget() {
    const activeItem = document.querySelector(".esfw-sidebar-menu .active");
    return activeItem ? activeItem.getAttribute("data-target") : null;
  }

  function updateStatusCard() {
    const statusEl = document.querySelector(".esfw-status");
    if (!statusEl) return;

    const target = getActiveTarget();

    const toggles = {
      "product-code-card": document.querySelector('input[name="product_code"]'),
      "order-duplicator-card": document.querySelector('input[name="order_duplicator"]'),
      "product-barcode-card": document.querySelector('input[name="product_barcode"]'),
      "product-badge-card": document.querySelector('input[name="product_badge"]'),
      "delivery-date-time": document.querySelector('input[name="esfw_delivery_pickup_scheduling"]'),
      "whatsapp-card": document.querySelector('input[name="whatsapp"]'),
      "invoice-delivery-note": document.querySelector('input[name="esfw_invoice_enabled"]'),
      "cost-price-card": document.querySelector('input[name="esfw_product_cost_price"]'),
      "bulk-product-editor-card": document.querySelector('input[name="esfw_bulk_product_editor"]')

    };

    const toggle = toggles[target];
    const isEnabled = toggle ? toggle.checked : false;

    statusEl.classList.toggle("enabled", isEnabled);
    statusEl.classList.toggle("disabled", !isEnabled);
    statusEl.textContent = isEnabled ? "Enabled" : "Disabled";
  }

  function syncModulePreview() {

    const activeTarget = getActiveTarget() || (activeCardInput ? activeCardInput.value : null);
    const badgeEnabled = productBadgeToggle ? productBadgeToggle.checked : false;
    const barcodeEnabled = Barcodetoggle ? Barcodetoggle.checked : false;
    const whatsappEnabled = WhatsappToggle ? WhatsappToggle.checked : false;
    const showBadge = activeTarget === "product-badge-card" && badgeEnabled;
    const showBarcode = activeTarget === "product-barcode-card" && barcodeEnabled;
    const showWhatsapp = activeTarget === "whatsapp-card" && whatsappEnabled;
    const invoiceEnabled = Invoicetoggle ? Invoicetoggle.checked : false;
    const showInvoice = activeTarget === "invoice-delivery-note" && invoiceEnabled;

    if (PreviewInvoice) {
      PreviewInvoice.style.setProperty("display", showInvoice ? "" : "none", "important");
    }

    if (previewSidebar) {
      previewSidebar.style.setProperty("display", showBadge ? "" : "none", "important");
    }

    if (PreviewBarcod) {
      PreviewBarcod.style.setProperty("display", showBarcode ? "" : "none", "important");
    }
    if (PreviewWhatsapp) {

      // WhatsApp preview card should only be visible
      // when WhatsApp card is active and enabled.
      PreviewWhatsapp.style.setProperty(
        "display",
        showWhatsapp ? "" : "none",
        "important"
      );

      const activeWhatsappTab = activeTabInput
        ? activeTabInput.value
        : "";

      const previewBoxes = PreviewWhatsapp.querySelectorAll(
        ".esfw-whatsapp-preview-box"
      );

      const previewSettings = PreviewWhatsapp.querySelector(
        ".esfw-whatsapp-preview-settings"
      );

      // If WhatsApp card is not active, hide all WhatsApp preview parts.
      if (!showWhatsapp || !activeWhatsappTab) {

        previewBoxes.forEach(function (box) {
          box.style.setProperty(
            "display",
            "none",
            "important"
          );
        });

        if (previewSettings) {
          previewSettings.style.setProperty(
            "display",
            "none",
            "important"
          );
        }

      } else {

        const showWhatsappGeneral =
          activeWhatsappTab === "whatsapp-general-settings" ||
          activeWhatsappTab === "whatsapp-visibility";

        const showWhatsappChat =
          activeWhatsappTab === "whatsapp-chat-window";

        if (previewBoxes[0]) {
          previewBoxes[0].style.setProperty(
            "display",
            showWhatsappGeneral ? "" : "none",
            "important"
          );
        }

        if (previewBoxes[1]) {
          previewBoxes[1].style.setProperty(
            "display",
            showWhatsappChat ? "" : "none",
            "important"
          );
        }

        if (previewSettings) {
          previewSettings.style.setProperty(
            "display",
            showWhatsappGeneral ? "" : "none",
            "important"
          );
        }
      }
    }
    const whatsappPreviewText = document.getElementById(
      "esfw-whatsapp-preview-text"
    );

    const whatsappPreviewFloating = document.getElementById(
      "esfw-whatsapp-preview-floating"
    );

    if (whatsappPreviewText && whatsappPreviewFloating) {
      const text = whatsappPreviewText.textContent.trim();

      whatsappPreviewFloating.classList.toggle(
        "esfw-whatsapp-preview-icon-only",
        text === ""
      );
    }

    if (barcodeImagePreview) {
      barcodeImagePreview.style.display = showBarcode ? "" : "none";
    }
    
  }

  // Keep the old function names available for the existing toggle handlers,
  // but route both through the single active-card preview controller.
  function updatePreviewSidebar() {
    syncModulePreview();
  }

  function updatePreviewBarcode() {
    syncModulePreview();
  }
  const whatsappTabs = document.querySelectorAll(
    '[data-tab="whatsapp-general-settings"], [data-tab="whatsapp-chat-window"], [data-tab="whatsapp-visibility"]'
  );

  whatsappTabs.forEach((tab) => {
    tab.addEventListener("click", function () {
      window.setTimeout(syncModulePreview, 0);
    });
  });

  menuItems.forEach((item) => {
    item.addEventListener("click", function () {
      const target = this.getAttribute("data-target");
      const targetCard = document.getElementById(target);
      if (!targetCard) return;

      menuItems.forEach((i) => i.classList.remove("active"));
      cards.forEach((c) => c.classList.remove("active"));
      this.classList.add("active");
      targetCard.classList.add("active");

      const savedTab = window.localStorage.getItem("esfw_tab_" + target);
      const savedTabEl = savedTab
        ? Array.from(targetCard.querySelectorAll(".esfw-tab")).find((t) => t.getAttribute("data-tab") === savedTab)
        : null;
      const activeTab = savedTabEl || targetCard.querySelector(".esfw-tab.active") || targetCard.querySelector(".esfw-tab");

      targetCard.querySelectorAll(".esfw-tab").forEach((t) => t.classList.toggle("active", t === activeTab));
      targetCard.querySelectorAll(".esfw-tab-content").forEach((c) => c.classList.toggle("active", !!activeTab && c.id === activeTab.getAttribute("data-tab")));

      const tab = activeTab ? activeTab.getAttribute("data-tab") : "";
      
      if (activeCardInput) activeCardInput.value = target;
      if (activeTabInput) activeTabInput.value = tab;
      window.localStorage.setItem("esfw_tab_" + target, tab || "");
      const url = new URL(window.location.href);
      url.searchParams.set("esfw_card", target);
      if (tab) url.searchParams.set("esfw_tab", tab); else url.searchParams.delete("esfw_tab");
      window.history.replaceState({}, document.title, url.toString());

      syncModulePreview();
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
  if (WhatsappToggle) {
    WhatsappToggle.addEventListener("change", syncModulePreview);
  }

  if (Invoicetoggle) {
    Invoicetoggle.addEventListener("change", syncModulePreview);
  }
// product-cost-price enabel and disable toggel 
const costPriceToggle = document.querySelector(
  '#cost-price-card input[name="esfw_product_cost_price"]'
);

if (costPriceToggle) {
  costPriceToggle.addEventListener("change", function () {
    updateStatusCard();
    syncModulePreview();
  });
}
  

  // Final initial sync: PHP/URL/localStorage may have restored a card before
  // this script runs. The visible preview must match that restored card.
  syncModulePreview();
  window.setTimeout(syncModulePreview, 0);
  updateStatusCard();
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
  const autoMasterToggle = $('input[name="esfw_enable_auto_product_code"]');
  const autoToggle = $('input[name="esfw_auto_product_code"]');
  const variationToggle = $('input[name="esfw_auto_variation_product_code"]');
  const groupedToggle = $('input[name="esfw_auto_grouped_product_code"]');
  const externalToggle = $('input[name="esfw_auto_external_product_code"]');
  const bulkEditToggle = $('input[name="esfw_bulk_edit_product_code"]');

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
    $("#esfw-auto-settings").toggle(autoMasterToggle.is(":checked"));
    $("#esfw-simple-prefix").toggle(autoToggle.is(":checked"));
    $("#variable-prefix-field").toggle(variationToggle.is(":checked"));
    $("#grouped-prefix-field").toggle(groupedToggle.is(":checked"));
    $("#external-prefix-field").toggle(externalToggle.is(":checked"));
    $("#esfw-bulk-code-case-field").toggle(bulkEditToggle.is(":checked"));
  }

  productToggle.on("change", function () {
    // Do not reset the user's selected Product Code tab.
    toggleMainSections(false);
  });
  autoMasterToggle.on("change", togglePrefixFields);
  autoToggle.on("change", togglePrefixFields);
  variationToggle.on("change", togglePrefixFields);
  groupedToggle.on("change", togglePrefixFields);
  externalToggle.on("change", togglePrefixFields);
  bulkEditToggle.on("change", togglePrefixFields);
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

    const $body = $card.find(".esfw-module-body");
    $body.toggle(isEnabled);

    if (isEnabled && $body.find(".esfw-tab").length && !$body.find(".esfw-tab.active").length) {
      $body.find(".esfw-tab-content").removeClass("active");
      $body.find(".esfw-tab-content:first").addClass("active");
      $body.find(".esfw-tab").removeClass("active");
      $body.find(".esfw-tab:first").addClass("active");
    }
  }

  $(".esfw-feature-card").each(function () {
    toggleModuleBody(this);
  });

  $(".esfw-feature-card").on(
    "change",
    ".esfw-feature-header .esfw-switch input[type='checkbox']",
    function () {
      const $card = $(this).closest(".esfw-feature-card");
      const wasEnabled = !$card.find("> .esfw-module-body").is(":hidden");
      toggleModuleBody($card);

      if ($(this).is(":checked") && !wasEnabled) {
        const firstTab = $card.find(".esfw-tab").first();
        const target = firstTab.attr("data-tab");
        $card.find(".esfw-tab, .esfw-tab-content").removeClass("active");
        firstTab.addClass("active");
        if (target) {
          $card.find("#" + CSS.escape(target)).addClass("active");
        }
        const activeTabInput = document.getElementById("esfw_active_tab");
        if (activeTabInput && target) {
          activeTabInput.value = target;
        }
      }
    },
  );
});

jQuery(function ($) {
  function customTextField($select) {
    return $select.closest(".form-field, .form-row").nextAll(".esfw-custom-badge-text-field").first();
  }

  function customDesignField($select) {
    return $select.closest(".form-field, .form-row").nextAll(".esfw-custom-badge-design-field").first();
  }

  function toggleCustomBadgeFields($select) {
    const isCustom = $select.val() === "custom";
    customTextField($select).toggle(isCustom);
    customDesignField($select).toggle(isCustom);
  }

  function updateCustomBadgeDesignGallery($field, $textInput) {
    const $customField = $field && $field.length
      ? $field
      : $(".esfw-custom-badge-design-field").first();

    if (!$customField.length) {
      return;
    }

    // The text input is outside the gallery; resolve it explicitly for live preview.
    let $input = $textInput && $textInput.length ? $textInput : $();
    if (!$input.length) {
      const $select = $customField.prevAll(".esfw-custom-badge-text-field").first();
      $input = $select.find("input[id$='_product_badge_custom_text']").first();
    }
    if (!$input.length) {
      $input = $("#_esfw_product_badge_custom_text, input[id^='_esfw_variation_product_badge_custom_text']").first();
    }

    const text = (($input.val() || "").trim()) || "Sale";

    // Product Edit uses a dedicated HTML text layer over each SVG. Update it
    // immediately so the badge always shows exactly what is in the input.
    $customField.find(".esfw-custom-badge-design-text").text(text);

    $customField.find(".badge-style").each(function () {
      const $svg = $(this).find(".esfw-badge-design-preview > svg").first();
      if (!$svg.length) {
        return;
      }

      const $textNode = $svg.find(".esfw-design-svg-text").first();
      if (!$textNode.length) {
        return;
      }

      const $firstTspan = $textNode.find(".esfw-design-svg-tspan").first();
      if (!$firstTspan.length) {
        return;
      }

      const originalX = parseFloat($firstTspan.attr("x")) || 50;
      const originalY = parseFloat($firstTspan.attr("y")) || 50;
      const baseFontSize = parseFloat($textNode.attr("data-esfw-base-font-size"))
        || parseFloat($textNode.attr("font-size"))
        || 12;
      $textNode.attr("data-esfw-base-font-size", baseFontSize);

      // Remove every previous line before adding the current input value.
      // This is the important part that prevents "Custom" + entered text
      // (or stale wrapped lines) from appearing together.
      $textNode.find(".esfw-design-svg-tspan").remove();
      $textNode.attr("font-size", baseFontSize);

      const $measureTspan = $("<tspan>", {
        class: "esfw-design-svg-tspan",
        x: originalX,
        y: originalY,
        text: text,
      }).appendTo($textNode);

      const viewBox = ($svg.attr("viewBox") || "0 0 100 100")
        .trim().split(/\s+/).map(Number);
      const viewBoxWidth = Number.isFinite(viewBox[2]) ? viewBox[2] : 100;
      const maxWidth = viewBoxWidth * 0.78;
      const minFontSize = 4;
      let fontSize = baseFontSize;

      const measure = () => {
        try {
          return $measureTspan[0].getComputedTextLength();
        } catch (e) {
          return text.length * fontSize * 0.6;
        }
      };

      while (fontSize > minFontSize && measure() > maxWidth) {
        fontSize = Math.max(minFontSize, fontSize - 0.25);
        $textNode.attr("font-size", fontSize);
      }

      const words = text.split(/\s+/).filter(Boolean);
      let lines = [text];

      if (words.length > 1 && measure() > maxWidth) {
        lines = [];
        let line = "";
        words.forEach(function (word) {
          const candidate = line ? line + " " + word : word;
          $measureTspan.text(candidate);
          if (line && $measureTspan[0].getComputedTextLength() > maxWidth) {
            lines.push(line);
            line = word;
          } else {
            line = candidate;
          }
        });
        if (line) {
          lines.push(line);
        }
      }

      // Rebuild exactly one/two/three current lines. Never append the old
      // sample text or a previous input value.
      $textNode.find(".esfw-design-svg-tspan").remove();
      const lineHeight = fontSize * 1.15;
      const firstY = originalY - ((lines.length - 1) * lineHeight) / 2;

      lines.slice(0, 3).forEach(function (lineText, index) {
        $("<tspan>", {
          class: "esfw-design-svg-tspan",
          x: originalX,
          y: firstY + index * lineHeight,
          text: lineText,
        }).appendTo($textNode);
      });

      $textNode.attr("text-anchor", "middle");
    });
  }



  $(document)
    .on("change", "#_esfw_product_badge_type, select[id^='_esfw_variation_product_badge_type']", function () {
      toggleCustomBadgeFields($(this));
      updateCustomBadgeDesignGallery(customDesignField($(this)), $(this).closest(".esfw-custom-badge-text-field").find("input[id$='_product_badge_custom_text']").first());
    })
    .on("input change", "#_esfw_product_badge_custom_text, input[id^='_esfw_variation_product_badge_custom_text']", function () {
      updateCustomBadgeDesignGallery($(this).closest(".esfw-custom-badge-text-field").nextAll(".esfw-custom-badge-design-field").first(), $(this));
    })
    .on("woocommerce_variations_loaded woocommerce_variations_added", function () {
      $("select[id^='_esfw_variation_product_badge_type']").each(function () {
        toggleCustomBadgeFields($(this));
      });
      $(".esfw-custom-badge-design-field").each(function () {
        updateCustomBadgeDesignGallery($(this), $(this).prevAll(".esfw-custom-badge-text-field").first().find("input[id$='_product_badge_custom_text']").first());
      });
    });

  toggleCustomBadgeFields($("#_esfw_product_badge_type"));
  $(".esfw-custom-badge-design-field").each(function () {
    updateCustomBadgeDesignGallery($(this));
  });
});



/*
 * whene user click automatic badse role show and hide
 * */
jQuery(function ($) {
  function toggleAutomaticBadgeRules($checkbox) {
    $('#esgfw-automatic-badge-role').toggle($checkbox.is(':checked'));
  }

  $(document).on('change', '.esfw-automatic-badse-showhide', function () {
    toggleAutomaticBadgeRules($(this));
  });
  toggleAutomaticBadgeRules($('.esfw-automatic-badse-showhide'));
});

/**
 * Automatic Badge and Badge Content are mutually exclusive global sources.
 * Turning one ON immediately turns the other OFF in the UI, so what the
 * admin sees always matches what save_settings() will actually persist -
 * no separate "Save" round trip needed to discover the conflict.
 * @since 1.0.4
 */
jQuery(function ($) {
  const $sourceToggles = $('.esfw-global-source-toggle');

  if (!$sourceToggles.length) {
    return;
  }

  $(document).on('change', '.esfw-global-source-toggle', function () {
    if (!this.checked) {
      return;
    }

    $sourceToggles.not(this).filter(':checked').prop('checked', false).trigger('change');
  });
});
/*
 * Product Badge live preview and presets for the Badge Appearance tab.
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
      fontSize: "10px",
      padV: "4px",
      padH: "8px",
      minHeight: "22px",
      pillRadius: "11px",
      roundedRadius: "5px",
      rectRadius: "2px",
      imageWidth: "40px",
    },

    medium: {
      fontSize: "11px",
      padV: "5px",
      padH: "9px",
      minHeight: "24px",
      pillRadius: "12px",
      roundedRadius: "6px",
      rectRadius: "2px",
      imageWidth: "45px",
    },

    large: {
      fontSize: "12px",
      padV: "6px",
      padH: "10px",
      minHeight: "25px",
      pillRadius: "13px",
      roundedRadius: "6px",
      rectRadius: "3px",
      imageWidth: "50px",
    },
  };

  const POSITIONS = ["top-left", "top-right", "bottom-left", "bottom-right"];
  const ANIMATIONS = ["fade", "bounce", "pulse"];
  // Shared shape values used by the existing badge preview renderer.
  const SHAPES = ["pill", "rounded", "rect"];
  const $shape = $("#esfw_badge_shape");

  const $text = $("#esfw_badge_text");

  // Use "Sale" as the preview fallback when Badge Text is empty.
  if ($text.length && !$text.val().trim()) {
    $text.val("Sale");
  }
  const $bg = $("#esfw_badge_bg_color");
  const $color = $("#esfw_badge_text_color");
  const $size = $("#esfw_badge_size");
  const $position = $("#esfw_badge_position");
  const $animation = $("#esfw_badge_animation");
  const $shadow = $("#esfw_badge_shadow");
  const $badgeType = $('input[name="esfw_badge_type"]');
  const $imageSource = $('input[name="esfw_badge_image_source"]');
  const $customImageId = $("#esfw_badge_custom_image_id");

  const AUTO_IMAGE_MAP = (window.esfwAdminL10n && esfwAdminL10n.badgeAutomaticImageMap) || {};
  const AUTO_IMAGE_PRIORITY = (window.esfwAdminL10n && esfwAdminL10n.badgeAutomaticPriority) || [];

  const $automaticRuleInputs = $('#esgfw-automatic-badge-role input[type="checkbox"]');

  const $ruleCheckboxes = $(".esfw-automatic-rule-checkbox");
  let $error = $("#esfw-auto-rule-error");

  if (!$error.length) {
    $("#esgfw-automatic-badge-role").prepend(
      '<div id="esfw-auto-rule-error" class="notice notice-error inline" style="display:none;margin-bottom:15px;"><p>You can select only one Automatic Badge Rule.</p></div>'
    );

    $error = $("#esfw-auto-rule-error");
  }

  $(document).on('change', '.esfw-automatic-rule-checkbox', function () {

    const checked = $ruleCheckboxes.filter(':checked');

    if (checked.length > 1) {

      $(this).prop('checked', false);

      $error.stop(true, true).fadeIn(200);

      setTimeout(function () {
        $error.fadeOut();
      }, 3000);

      return;
    }


    updatePreview();

    toggleAutomaticMode();
  });
  $(document).on('change', '.esfw-automatic-badse-showhide', function () {
    toggleAutomaticMode();
  });

  function toggleAutomaticMode() {

    // Automatic Badge and Badge Content are mutually exclusive (see
    // ESFW_Product_Badge::get_active_global_source()). Badge Content's
    // config (Text/Image type, text, colors, shape, custom image, ...) is
    // locked out purely based on the Automatic toggle itself - not on
    // whether a rule happens to be checked - so the admin UI never implies
    // Badge Content is still "live" when Automatic is the active source.
    const automaticEnabled = $('#esfw_badge_enable_automatic').is(':checked');

    // When Automatic Badges are active, keep the main "Enable Badge Content"
    // source toggle visible in General Settings, but hide the Badge Content
    // configuration itself in Badge Appearance. Do not grey it out: these
    // controls are irrelevant while Automatic is the active source.
    $("#esfw-badge-content-wrapper").toggle(!automaticEnabled);
    $("#esfw-badge-apply-field").toggle(!automaticEnabled);

    // Keep the existing field-level disabled state for non-automatic
    // Badge Content, but never use it as the automatic-mode UI.
    $("#esfw-automatic-locked-notice").hide();
    $("#esfw-custom-image-locked-notice").hide();

    // Badge text/color/shape controls are only relevant to Badge Content.
    $("#esfw-badge-text-row").toggleClass("esfw-disabled", automaticEnabled);
    $("#esfw-badge-bg-row").toggleClass("esfw-disabled", automaticEnabled);
    $("#esfw-badge-color-row").toggleClass("esfw-disabled", automaticEnabled);
    $("#esfw-badge-shape-row").toggleClass("esfw-disabled", automaticEnabled);
    $("#esfw-badge-shadow").toggleClass("esfw-disabled", automaticEnabled);

    if (automaticEnabled) {
      $('input[name="esfw_badge_type"]').filter('[value="image"]')
        .prop("checked", true);
      $('input[name="esfw_badge_type"]').filter('[value="text"]')
        .prop("disabled", true);
    } else {
      $('input[name="esfw_badge_type"]').filter('[value="text"]')
        .prop("disabled", false);
    }

    if (!automaticEnabled) {
      $("#esfw-badge-content-wrapper").show();
      $("#esfw-badge-apply-field").show();
      $("#esfw-badge-text-row").removeClass("esfw-disabled");
      $("#esfw-badge-bg-row").removeClass("esfw-disabled");
      $("#esfw-badge-color-row").removeClass("esfw-disabled");
      $("#esfw-badge-shape-row").removeClass("esfw-disabled");
      $("#esfw-badge-shadow").removeClass("esfw-disabled");

      $('input[name="esfw_badge_type"]')
        .prop("disabled", false);
    }

    toggleBadgeContentDisabledMode();
  }

  /**
   * Separately from the Automatic lock above: if Badge Content itself is
   * turned off (and Automatic is also off, so there is no global source at
   * all), grey out its configuration too, so it's clear it won't render.
   * @since 1.0.4
   */
  function toggleBadgeContentDisabledMode() {
    const automaticEnabled = $('#esfw_badge_enable_automatic').is(':checked');
    const contentEnabled = $('#esfw_badge_enable_content').is(':checked');
    const contentLocked = !automaticEnabled && !contentEnabled;


    $("#esfw-badge-content-wrapper").toggle(!automaticEnabled);
    $("#esfw-badge-apply-field").toggle(!automaticEnabled);

    const contentDisabled = !automaticEnabled && contentLocked;
    $("#esfw-badge-content-wrapper").toggleClass("esfw-disabled", contentDisabled);
    $("#esfw-badge-text-row").toggleClass("esfw-disabled", contentDisabled);
    $("#esfw-badge-bg-row").toggleClass("esfw-disabled", contentDisabled);
    $("#esfw-badge-color-row").toggleClass("esfw-disabled", contentDisabled);
    $("#esfw-badge-shape-row").toggleClass("esfw-disabled", contentDisabled);
    $("#esfw-badge-shadow").toggleClass("esfw-disabled", contentDisabled);
    $("#esfw-content-disabled-notice").toggle(contentDisabled);
  }

  $(document).on('change', '#esfw_badge_enable_content', toggleAutomaticMode);

  toggleAutomaticMode();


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
    for (let i = 0; i < AUTO_IMAGE_PRIORITY.length; i++) {
      const ruleName = AUTO_IMAGE_PRIORITY[i];
      const $input = $('input[name="' + ruleName + '"]');

      if ($input.length && $input.is(":checked") && AUTO_IMAGE_MAP[ruleName]) {
        return AUTO_IMAGE_MAP[ruleName];
      }
    }

    return AUTO_IMAGE_MAP["esfw_badge_rule_sale"] || "";
  }


  function createDesignBadge($svg, designKey, text, extraClass) {
    const $wrapper = $("<span>", {
      class: "esfw-product-badge-design esfw-badge-design-" + designKey + (extraClass ? " " + extraClass : ""),
      role: "img",
      "aria-label": String(text || "Sale"),
    });

    const $shape = $svg.clone();
    $shape
      .removeClass("esfw-design-svg-text")
      .addClass("esfw-product-badge-design-shape")
      .find(".esfw-design-svg-text")
      .remove();

    $wrapper.append($shape);

    $("<span>", {
      class: "esfw-product-badge-design-text",
      text: String(text || "Sale"),
    }).appendTo($wrapper);

    return $wrapper;
  }

  function updatePreview() {
    const isImage = $badgeType.filter(":checked").val() === "image";
    let showsDesignSvg = false;

    if (isImage) {
      const automaticPreviewActive =
        $('.esfw-automatic-badse-showhide').is(':checked') &&
        $('.esfw-automatic-rule-checkbox:checked').length > 0;

      const useCustom = !automaticPreviewActive && Boolean($customImageId.val());
      const customUrl = $("#esfw-badge-custom-preview img").attr("src") || "";
      const url = useCustom ? customUrl : currentBuiltinImageUrl();

      $preview.html(
        url
          ? '<img src="' + url + '" alt="" class="esfw-badge-preview-img">'
          : "",
      );
    } else {
      const $selectedBadge = $('input[name="esfw_badge_style"]:checked');
      const designKey = $selectedBadge.val();
      const $svg = $selectedBadge.siblings(".esfw-badge-design-preview").find("svg").first();

      $preview
        .removeClass(function (index, className) {
          return (className.match(/esfw-badge-design-\d+/g) || []).join(" ");
        })
        .empty();

      showsDesignSvg = $svg.length > 0;

      if (showsDesignSvg) {
        const $svgClone = $svg.clone();

        $svgClone
          .find(".esfw-design-svg-bg")
          .attr("fill", $bg.val());

        $preview.append(
          createDesignBadge($svgClone, designKey, $text.val().trim() || "Sale", "esfw-badge-image-" + $size.val())
        );
      }
    }

    $preview.toggleClass("esfw-badge-preview-image-mode", isImage || showsDesignSvg);

    const sizeConfig = SIZES[$size.val()] || SIZES.medium;

    if ($stage.length) {
      $stage.css("--esfw-badge-bg", $bg.val());
      $stage.css("--esfw-badge-bg-end", darkenHexColor($bg.val(), 0.22));
      $stage.css("--esfw-badge-color", $color.val());
      $stage.css("--esfw-badge-font-size", sizeConfig.fontSize);
      $stage.css("--esfw-badge-radius", sizeConfig.roundedRadius);
      $stage.css("--esfw-badge-pill-radius", sizeConfig.pillRadius);
      $stage.css("--esfw-badge-rect-radius", sizeConfig.rectRadius);
      $stage.css("--esfw-badge-pad-v", sizeConfig.padV);
      $stage.css("--esfw-badge-pad-h", sizeConfig.padH);
      $stage.css("--esfw-badge-min-height", sizeConfig.minHeight);
    }

    const $previewImage = $preview.find(".esfw-badge-preview-img");

    if ($previewImage.length) {
      $previewImage.css({
        width: sizeConfig.imageWidth,
        maxWidth: sizeConfig.imageWidth,
        height: "auto",
        maxHeight: "100%",
        objectFit: "contain",
      });
    }

    SHAPES.forEach((shape) =>
      $preview.removeClass("esfw-badge-shape-" + shape),
    );
    if ($shape.length && $shape.val()) {
      $preview.addClass("esfw-badge-shape-" + $shape.val());
    }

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

  function updateDesignGalleryPreview() {
    const text = $text.val().trim() || "Sale";
    const textColor = $color.val() || "#FFFFFF";

    /*
     * Badge Text is the single source of truth for the complete design gallery.
     * Keep SVG text synchronized and use an HTML overlay for complex designs.
     */
    $("#badge-appearance .badge-style").each(function () {
      const $card = $(this);
      const $svg = $card.find(".esfw-badge-design-preview > svg").first();

      // Update the visible fallback/overlay text on every design.
      let $liveText = $card.find(".esfw-badge-design-live-text").first();
      if (!$liveText.length) {
        $liveText = $('<span class="esfw-badge-design-live-text" aria-hidden="true"></span>');
        $card.find(".esfw-badge-design-preview").first().append($liveText);
      }
      $liveText.text(text).css("color", textColor);

      // Keep the SVG text in sync with the visible preview.
      if (!$svg.length) {
        return;
      }

      const $textNode = $svg.find(".esfw-design-svg-text").first();
      if (!$textNode.length) {
        return;
      }

      $textNode.attr("fill", textColor);
      $textNode.attr("text-anchor", "middle");

      const $existingTspan = $textNode.find(".esfw-design-svg-tspan").first();
      const originalX = $existingTspan.length
        ? (parseFloat($existingTspan.attr("x")) || 50)
        : 50;
      const originalY = $existingTspan.length
        ? (parseFloat($existingTspan.attr("y")) || 50)
        : 50;

      const baseFontSize =
        parseFloat($textNode.attr("data-esfw-base-font-size")) ||
        parseFloat($textNode.attr("font-size")) ||
        12;

      $textNode.attr("data-esfw-base-font-size", baseFontSize);

      const viewBox = ($svg.attr("viewBox") || "0 0 100 100")
        .trim()
        .split(/\s+/)
        .map(Number);
      const viewBoxWidth = Number.isFinite(viewBox[2]) ? viewBox[2] : 100;
      const maxWidth = viewBoxWidth * 0.78;
      const minFontSize = 4;

      let fontSize = baseFontSize;
      const words = text.split(/\s+/).filter(Boolean);
      let lines = [text];

      const $measureTspan = $("<tspan>", {
        class: "esfw-design-svg-tspan esfw-design-svg-measure",
        x: originalX,
        y: originalY,
        text: text,
      }).appendTo($textNode);

      const measure = () => {
        try {
          return $measureTspan[0].getComputedTextLength();
        } catch (e) {
          return text.length * fontSize * 0.6;
        }
      };

      while (fontSize > minFontSize && measure() > maxWidth) {
        fontSize = Math.max(minFontSize, fontSize - 0.25);
        $textNode.attr("font-size", fontSize);
      }

      if (words.length > 1 && measure() > maxWidth) {
        lines = [];
        let line = "";

        words.forEach(function (word) {
          const candidate = line ? line + " " + word : word;
          $measureTspan.text(candidate);

          if (line && $measureTspan[0].getComputedTextLength() > maxWidth) {
            lines.push(line);
            line = word;
          } else {
            line = candidate;
          }
        });

        if (line) {
          lines.push(line);
        }
      }

      $textNode.find(".esfw-design-svg-tspan").remove();

      const lineHeight = fontSize * 1.15;
      const firstY =
        originalY - ((Math.min(lines.length, 3) - 1) * lineHeight) / 2;

      lines.slice(0, 3).forEach(function (lineText, index) {
        $("<tspan>", {
          class: "esfw-design-svg-tspan",
          x: originalX,
          y: firstY + index * lineHeight,
          text: lineText,
        }).appendTo($textNode);
      });
    });
  }

  /*
   * Apply the selected design's default colors when the design changes.
   * @since 1.0.3
   */
  // Badge Text is the live source for all design previews.
  $text.off("input.esfwBadgeTextSync change.esfwBadgeTextSync paste.esfwBadgeTextSync").on(
    "input.esfwBadgeTextSync change.esfwBadgeTextSync paste.esfwBadgeTextSync",
    function () {
      updatePreview();
      updateDesignGalleryPreview();
    }
  );

  $bg
    .add($color)
    .add($size)
    .add($position)
    .add($animation)
    .add($shadow)
    .add($badgeType)
    .add($imageSource)
    .add($automaticRuleInputs)
    .on("input change", updatePreview);

  $bg.on("input change", function () {
    syncColorHexLabel($bg);
  });
  $color.on("input change", function () {
    syncColorHexLabel($color);
  });

  updateDesignGalleryPreview();

  $('input[name="esfw_badge_style"]').on("change", function () {
    const defaultBg = $(this).data("default-bg");
    const defaultColor = $(this).data("default-color");

    if (defaultBg) {
      $bg.val(defaultBg).trigger("input");
    }

    if (defaultColor) {
      $color.val(defaultColor).trigger("input");
    }

    updateDesignGalleryPreview();
    updatePreview();
  });
  /*
  * The custom image ID field is updated by the wp.media uploader flow, so
  * listen for its change event to refresh the preview when a new image is
  * uploaded or removed.
  * @since 1.0.3
  */

  $customImageId.on("change", updatePreview);
  $(document).on("esfw:badge-preview-refresh", updatePreview);

  updatePreview();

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
  const $textSettings = $("#esfw-badge-text-setting");

  if (!$imageSettings.length) {
    return;
  }

  const $imageSource = $('input[name="esfw_badge_image_source"]');

  const $builtinNote = $("#esfw-badge-builtin-note");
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
    $textSettings.toggle($badgeType.filter(":checked").val() === "text");
    $customUpload.show();

  }

  $badgeType.on("change", toggleImageSections);
  $imageSource.on("change", toggleImageSections);
  toggleImageSections();

  function showUploadError(message) {
    $uploadError.text(message).show();
  }

  function clearUploadError() {
    $uploadError.text("").hide();
  }

  function setCustomImage(attachment) {
    clearUploadError();

    // Update the upload area first, then notify the existing live-preview
    // renderer. This keeps the attachment field and preview synchronized in
    // the same event cycle and avoids the preview briefly reading the old
    // image URL.
    $customPreview
      .removeClass("esfw-is-empty")
      .html($("<img>").attr("src", attachment.url).attr("alt", ""));
    $uploadBtn.hide();
    $replaceBtn.show();
    $removeBtn.show();
    $customImageId.val(attachment.id).trigger("change");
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

    // Clear the visible upload state before firing the existing preview
    // refresh event, so no stale thumbnail/source can be read by the live
    // preview during the change event.
    $customPreview.addClass("esfw-is-empty").empty();
    $uploadBtn.show();
    $replaceBtn.hide();
    $removeBtn.hide();
    $customImageId.val("").trigger("change");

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

  // datetime-local values represent the WordPress site's wall-clock time,
  // not the browser's local timezone. Convert the entered value using the
  // site's timezone so the admin status matches the server-side scheduler.
  function parseSiteDateTime(value) {
    if (!value) {
      return null;
    }

    const match = /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})$/.exec(value);

    if (!match) {
      return null;
    }

    const parts = {
      year: Number(match[1]),
      month: Number(match[2]),
      day: Number(match[3]),
      hour: Number(match[4]),
      minute: Number(match[5]),
    };

    const guess = Date.UTC(
      parts.year,
      parts.month - 1,
      parts.day,
      parts.hour,
      parts.minute
    );

    const timeZone =
      (typeof esfwAdminL10n !== "undefined" && esfwAdminL10n.siteTimezone) ||
      Intl.DateTimeFormat().resolvedOptions().timeZone;

    // WordPress may return a fixed numeric offset (for example +05:30)
    // instead of an IANA timezone name. Handle that directly because
    // Intl.DateTimeFormat only accepts named timezones.
    if (/^[+-]\d{2}:\d{2}$/.test(timeZone)) {
      const sign = timeZone.charAt(0) === "-" ? -1 : 1;
      const offsetParts = timeZone.slice(1).split(":");
      const offsetMinutes =
        sign * (Number(offsetParts[0]) * 60 + Number(offsetParts[1]));

      return new Date(guess - offsetMinutes * 60 * 1000);
    }

    try {
      const formatter = new Intl.DateTimeFormat("en-US", {
        timeZone: timeZone,
        year: "numeric",
        month: "2-digit",
        day: "2-digit",
        hour: "2-digit",
        minute: "2-digit",
        second: "2-digit",
        hourCycle: "h23",
      });

      const formatted = formatter.formatToParts(new Date(guess));
      const values = {};
      formatted.forEach(function (part) {
        if (part.type !== "literal") {
          values[part.type] = Number(part.value);
        }
      });

      const asSiteUtc = Date.UTC(
        values.year,
        values.month - 1,
        values.day,
        values.hour,
        values.minute,
        values.second || 0
      );

      return new Date(guess - (asSiteUtc - guess));
    } catch (e) {
      return new Date(value);
    }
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
    const start = parseSiteDateTime($start.val());
    const end = parseSiteDateTime($end.val());

    let status = "active";

    if (start && now < start) {
      status = "scheduled";
    } else if (end && now >= end) {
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
  updateStatus();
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
* Settings tab) and the AJAX-backed live preview for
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
    previewTimer = window.setTimeout(requestPreview, 100);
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
jQuery(document).on(
  "change",
  ".esfw-product-code-toggle, .esfw-product-badge-toggle, .esfw-product-barcode-toggle, .esfw-product-duplicate-toggle, .esfw-delivery-pickup-scheduling-toggle,.esfw-whatsapp-toggle,.esfw-invoice-toggle",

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
/**
 * Product Cost Price master toggle.
 *
 * Saves the ON/OFF switch at once with AJAX, so the admin does not
 * have to press "Save changes". When the switch is OFF, the Cost Price
 * field is hidden on the product edit page.
 */
jQuery(document).on("change", ".esfw-product-cost-price-toggle", function () {
  const $toggle = jQuery(this);

  // "yes" when the switch is ON, "no" when it is OFF.
  const status = $toggle.is(":checked") ? "yes" : "no";

  // Stop if the admin script data (ajax url, nonce) is not loaded.
  if (typeof esfwAdminL10n === "undefined" || !esfwAdminL10n.ajaxUrl) {
    return;
  }

  // Lock the switch while the request is running (no double click).
  $toggle.prop("disabled", true);

  jQuery.ajax({
    url: esfwAdminL10n.ajaxUrl,
    type: "POST",
    data: {
      // PHP handler: ajax_update_cost_status() in class-product-cost-price.php.
      action: "esfw_update_cost_status",
      status: status,
      // Security nonce, checked in PHP with check_ajax_referer().
      nonce: esfwAdminL10n.moduleToggleNonce,
    },
    success: function (response) {
      // Server refused to save: put the switch back to its old position.
      if (!response.success) {
        $toggle.prop("checked", status !== "yes");
      }
    },
    error: function () {
      // Request failed (network or server error): put the switch back.
      $toggle.prop("checked", status !== "yes");
    },
    complete: function () {
      // Unlock the switch after success or error.
      $toggle.prop("disabled", false);
    },
  });
});
function esfwResetCardToFirstTab(cardEl) {
  if (!cardEl) {
    return;
  }

  const tabs = cardEl.querySelectorAll(".esfw-tab");
  const tabContents = cardEl.querySelectorAll(".esfw-tab-content");

  if (!tabs.length || !tabContents.length) {
    return;
  }

  // Remove the active state from all tabs and contents
  tabs.forEach(function (tab) {
    tab.classList.remove("active");
  });

  tabContents.forEach(function (content) {
    content.classList.remove("active");
  });

  // Always activate the first available tab/content
  const firstTab = tabs[0];
  const firstTabTarget = firstTab.getAttribute("data-tab");
  const firstContent = firstTabTarget
    ? cardEl.querySelector("#" + CSS.escape(firstTabTarget))
    : tabContents[0];

  firstTab.classList.add("active");

  if (firstContent) {
    firstContent.classList.add("active");
  } else {
    tabContents[0].classList.add("active");
  }
}
function esfwBindMasterToggle(toggleSelector, cardSelector, saveWrapSelector) {
  const toggleEl = document.querySelector(toggleSelector);
  const cardEl = document.querySelector(cardSelector);
  const saveWrapEl = saveWrapSelector
    ? document.querySelector(saveWrapSelector)
    : null;

  if (!toggleEl || !cardEl) {
    return;
  }

  /*
   * Preserve the tab restored by PHP/URL/localStorage. Never reset it on
   * initial page load; doing so was the reason Badge/Barcode tabs jumped
   * back to the first tab after refresh/save.
   */
  if (toggleEl.checked && saveWrapEl) {
    saveWrapEl.classList.add("active");
  }

  /*
   * Existing master toggle handler.
   */
  toggleEl.addEventListener("change", function () {
    if (this.checked) {
      if (saveWrapEl) {
        saveWrapEl.classList.add("active");
      }

      // ON => keep the currently selected/restored setting tab.
      const activeTab = cardEl.querySelector(".esfw-tab.active");
      const activeContent = cardEl.querySelector(".esfw-tab-content.active");
      if (!activeTab || !activeContent) {
        const firstTab = cardEl.querySelector(".esfw-tab");
        if (firstTab) firstTab.click();
      }
    } else {
      if (saveWrapEl) {
        saveWrapEl.classList.remove("active");
      }
    }
  });
}

document.addEventListener("DOMContentLoaded", function () {
  esfwBindMasterToggle('.esfw-product-code-toggle', '#product-code-card', '.esfw-save-wrap');
  esfwBindMasterToggle('input[name="product_barcode"]', '#product-barcode-card', null);
  esfwBindMasterToggle('input[name="product_badge"]', '#product-badge-card', null);
});

/*
* Product Badge: Text Badge sub-tabs (Badge Designs / Badge Text).
* @since 1.0.4
*/
jQuery(function ($) {
  const $tabField = $("#esfw_text_content_tab");
  const $subtabs = $("#esfw-text-content-subtabs .esfw-subtab");
  const $panels = $("#esfw-text-design-panel, #esfw-text-fields-panel");

  if (!$tabField.length) {
    return;
  }

  function activateTextTab(target) {
    $subtabs.removeClass("active");
    $subtabs.filter('[data-subtab-target="' + target + '"]').addClass("active");

    $panels.removeClass("active");
    $("#" + target).addClass("active");

    $tabField
      .val(target === "esfw-text-fields-panel" ? "text" : "design")
      .trigger("change");
  }

  $subtabs.on("click", function () {
    activateTextTab($(this).data("subtab-target"));
  });

  activateTextTab("esfw-text-design-panel");
});


/*
 * Badge Appearance: switch Text Badge/Image Badge immediately.
 * Use delegated events as the controls can be redrawn by the admin UI.
 * The active panel is updated in the same click/change event; Save/Update is
 * never involved.
 */
jQuery(function ($) {
  function syncBadgeContentType() {
    const value = $('input[name="esfw_badge_type"]:checked').val();
    const isImage = value === "image";

    $("#esfw-badge-image-settings").stop(true, true).toggle(isImage);
    $("#esfw-badge-text-setting").stop(true, true).toggle(!isImage);
  }

  $(document).on("change", 'input[name="esfw_badge_type"]', syncBadgeContentType);
  $(document).on("click", '#esfw_badge_type_text, #esfw_badge_type_image, label[for="esfw_badge_type_text"], label[for="esfw_badge_type_image"]', function () {
    window.setTimeout(syncBadgeContentType, 0);
  });

  syncBadgeContentType();
});


/*
 * Product Edit → Inventory → Badge: reuse the existing Automatic Badge image
 * mapping for the predefined manual badge selector. This only updates the
 * existing product-edit preview; save/load continues to use the existing
 * manual badge field mechanism.
 * @since 1.0.4
 */
jQuery(function ($) {
  const automaticImageMap =
    (window.esfwAdminL10n && esfwAdminL10n.badgeAutomaticImageMap) || {};

  const automaticRuleByManualType = {
    sale: "sale",
    new: "new_arrival",
    featured: "featured",
    bestseller: "best_seller",
    low_stock: "low_stock",
    trending: "trending",
    recently_added: "recently_added",
    out_of_stock: "out_of_stock",
  };

  function updateManualBadgeImagePreview($select) {
    if (!$select.length) {
      return;
    }

    const $preview = $select
      .closest(".form-field, .form-row")
      .next(".esfw-manual-badge-image-preview");

    if (!$preview.length) {
      return;
    }

    const type = $select.val();
    const rule = automaticRuleByManualType[type];
    const url = rule ? automaticImageMap["esfw_badge_rule_" + rule] || "" : "";

    if (url) {
      let $image = $preview.find("img.esfw-badge-preview-img");
      if (!$image.length) {
        $image = $("<img>", {
          class: "esfw-badge-preview-img",
          alt: "",
          css: {
            width: "100px",
            height: "auto",
            maxHeight: "120px",
            objectFit: "contain",
          },
        }).appendTo($preview);
      }
      $image.attr("src", url).show();
    } else {
      $preview.find("img.esfw-badge-preview-img").hide();
    }
  }

  $(document).on(
    "change",
    "#_esfw_product_badge_type, select[id^='_esfw_variation_product_badge_type']",
    function () {
      updateManualBadgeImagePreview($(this));
    }
  );

  updateManualBadgeImagePreview($("#_esfw_product_badge_type"));
  $("select[id^='_esfw_variation_product_badge_type']").each(function () {
    updateManualBadgeImagePreview($(this));
  });

  $(document).on(
    "woocommerce_variations_loaded woocommerce_variations_added",
    function () {
      $("select[id^='_esfw_variation_product_badge_type']").each(function () {
        updateManualBadgeImagePreview($(this));
      });
    }
  );
});

/*
 * Whatsapp Live Preview
 * General whatsapp preview
 */
jQuery(function ($) {

  function updateWhatsappGeneralPreview() {

    const tooltipText =
      $('input[name="esfw_whatsapp_tooltip_text"]').val() || '';

    const buttonText =
      $('input[name="esfw_whatsapp_button_text"]').val() || '';

    const position =
      $('input[name="esfw_whatsapp_button_position"]:checked').val();

    // Tooltip Text
    $('#esfw-whatsapp-preview-tooltip').text(tooltipText);

    // Floating Button Text
    $('#esfw-whatsapp-preview-text').text(buttonText);

    // Floating Button Position
    const previewFloating =
      $('#esfw-whatsapp-preview-floating');

    if (previewFloating.length) {

      previewFloating.removeClass(
        'esfw-whatsapp-preview-position-left ' +
        'esfw-whatsapp-preview-position-right'
      );

      if (position === 'left') {
        previewFloating.addClass(
          'esfw-whatsapp-preview-position-left'
        );
      }

      if (position === 'right') {
        previewFloating.addClass(
          'esfw-whatsapp-preview-position-right'
        );
      }
    }
  }

  $(document).on(
    'input change',
    'input[name="esfw_whatsapp_tooltip_text"], ' +
    'input[name="esfw_whatsapp_button_text"], ' +
    'input[name="esfw_whatsapp_button_position"]',
    updateWhatsappGeneralPreview
  );

  updateWhatsappGeneralPreview();

});
/*
 * Chat Message Live Preview
 */
jQuery(function ($) {

  function updateWhatsappChatMessagePreview() {

    const chatMessage =
      $('#esfw-whatsapp-chat-message').val() || '';

    $('#esfw-whatsapp-preview-chat-message')
      .text(chatMessage);
  }

  $(document).on(
    'input',
    '#esfw-whatsapp-chat-message',
    updateWhatsappChatMessagePreview
  );

  updateWhatsappChatMessagePreview();
});

/*
 * Chat Button Text Live Preview
 */
jQuery(function ($) {

  function updateWhatsappChatButtonTextPreview() {
    const buttonText =
      $('input[name="esfw_whatsapp_chat_button_text"]').val() || '';

    $('#esfw-whatsapp-preview-chat-button')
      .find('.esfw-whatsapp-preview-chat-button-text')
      .text(buttonText);
  }

  $(document).on(
    'input',
    'input[name="esfw_whatsapp_chat_button_text"]',
    updateWhatsappChatButtonTextPreview
  );

  updateWhatsappChatButtonTextPreview();
});
/*
 * Opt-in Text Live Preview
 */
jQuery(function ($) {

  function updateWhatsappOptinPreview() {

    const optinText =
      $('textarea[name="esfw_whatsapp_optin_text"]').val() || '';

    $('#esfw-whatsapp-preview-optin-text')
      .text(optinText);
  }

  $(document).on(
    'input',
    'textarea[name="esfw_whatsapp_optin_text"]',
    updateWhatsappOptinPreview
  );

  updateWhatsappOptinPreview();
});
/*
 * Auto Open and Notification Bubble
 * Mutually exclusive settings
 */
jQuery(function ($) {

  const autoOpenToggle =
    $('input[name="esfw_whatsapp_auto_open"]');

  const notificationBubbleToggle =
    $('input[name="esfw_whatsapp_notification_bubble"]');

  autoOpenToggle.on('change', function () {

    if ($(this).is(':checked')) {

      notificationBubbleToggle
        .prop('checked', false)
        .trigger('change');

    }

  });

  notificationBubbleToggle.on('change', function () {

    if ($(this).is(':checked')) {

      autoOpenToggle
        .prop('checked', false)
        .trigger('change');

    }

  });

});

/* ESFW: Unsaved Settings Reminder */

document.addEventListener("DOMContentLoaded", function () {
    const form = document.querySelector(".esfw-layout")?.closest("form");

    if (!form) return;

    const saveButtons = () =>
        Array.from(
            form.querySelectorAll(
                'input[name="esfw_save"], button[name="esfw_save"]'
            )
        );

    const getVisibleSaveButton = () =>
        saveButtons().find(button => button.getClientRects().length > 0);

    let isDirty = false;
    let reminderDismissed = false;

    const style = document.createElement("style");

    // Keep your existing reminder CSS here.
    style.textContent = `...`;

    document.head.appendChild(style);

    const reminder = document.createElement("div");
    reminder.className = "esfw-save-reminder";
    reminder.hidden = true;

    reminder.innerHTML = `
        <button type="button"
            class="esfw-save-reminder-close"
            aria-label="Close reminder"
            title="Dismiss reminder">&times;</button>

        <strong>You have unsaved changes!</strong>

        <div>Please save your settings before leaving this page.</div>

        <button type="button" class="esfw-save-go-to-save">
            Go to Save Changes
        </button>
    `;

    document.body.appendChild(reminder);

    function showReminder() {
        if (!isDirty || reminderDismissed) return;

        reminder.hidden = false;

        saveButtons().forEach(button => {
            button.classList.add("esfw-save-bouncing");
        });
    }

    function hideReminder() {
        reminder.hidden = true;

        saveButtons().forEach(button => {
            button.classList.remove("esfw-save-bouncing");
        });
    }

    // Close reminder and do not show it again on this page.
    reminder
        .querySelector(".esfw-save-reminder-close")
        .addEventListener("click", function () {
            reminderDismissed = true;
            hideReminder();
        });

    // Scroll to Save Changes button.
    reminder
        .querySelector(".esfw-save-go-to-save")
        .addEventListener("click", function () {
            const saveButton = getVisibleSaveButton();

            if (!saveButton) {
                alert("Please open the settings section and locate Save Changes.");
                return;
            }

            saveButton.scrollIntoView({
                behavior: "smooth",
                block: "center"
            });

            saveButton.focus();
        });

    // Show reminder only when a setting changes.
    function handleSettingsChange(event) {
        if (
            event.target.matches(
                'input[type="hidden"], input[type="submit"], button'
            )
        ) {
            return;
        }

        isDirty = true;
        showReminder();
    }

    form.addEventListener("input", handleSettingsChange);
    form.addEventListener("change", handleSettingsChange);

    // Tab and sidebar clicks must not reopen a dismissed reminder.
    document.querySelectorAll(
        ".esfw-tab, .esfw-sidebar-menu [data-target]"
    ).forEach(function (item) {
        item.addEventListener("click", function () {
            if (isDirty) showReminder();
        });
    });

    // Warn before leaving with unsaved changes.
    window.addEventListener("beforeunload", function (event) {
        if (!isDirty) return;

        event.preventDefault();
        event.returnValue = "";
    });

    // Reset reminder when the form is submitted.
    form.addEventListener("submit", function () {
        isDirty = false;
        reminderDismissed = false;
        hideReminder();
    });
});


/*
 * Product Code: Bulk Edit panel (Products list).
 * A table with one row per selected product:
 *   Product + current code | New Prefix | New Code Number | Preview
 * - Rows start with the current prefix and number, so nothing changes
 *   unless the user edits a row.
 * - Custom numbers only. A row left as it is (or empty) is not changed.
 * - A variable product row edits the code of the variable product itself.
 *   "Show" opens its variations as sub-rows (loaded by AJAX). The first
 *   sub-row, "Fill all variations from", is only a helper (it is not saved):
 *   a prefix / first number there fills every variation in sequence
 *   (1001, 1002, 1003 ...). Each variation row can still be edited by hand.
 */
jQuery(function ($) {
  var $wrap = $(".esfw-bulk-code");

  if (!$wrap.length) {
    return;
  }

  var $tbody = $wrap.find("tbody");
  var titles = document.getElementById("bulk-titles");
  var state = {};   // key ("p123" / "v456") -> { prefix, number }
  var open = {};    // product id -> variations visible?
  var varData = {}; // product id -> [ {id,label,code} ] | "loading" | "failed"
  var lastKey = null;
  var items = [];
  var entries = [];
  var byKey = {};

  function text(name) {
    return String($wrap.data("text-" + name) || "");
  }

  function selectedItems() {
    var list = [];

    // WordPress lists every selected product as <div><a id="_123" class="ntdelbutton">Title</div>.
    $("#bulk-titles .ntdelbutton").each(function () {
      var id = String(this.id || "").replace(/^_/, "");

      if (!/^\d+$/.test(id)) {
        return;
      }

      var rowTitle = $("#post-" + id + " .row-title").first().text();
      var name = $.trim(rowTitle || $(this).parent().text());

      list.push({ id: id, name: name });
    });

    return list;
  }

  function productCodeFromList(id) {
    var main = document.querySelector("#post-" + id + " td.column-product_code .esfw-parent-code");

    if (main) {
      return $.trim(main.textContent);
    }

    var cell = document.querySelector("#post-" + id + " td.column-product_code");

    return cell ? $.trim(cell.textContent) : "";
  }

  function productType(id) {
    // WooCommerce prints the real product type in a hidden div of every product row.
    var inline = document.querySelector("#woocommerce_inline_" + id + " .product_type");

    if (inline && $.trim(inline.textContent) !== "") {
      return $.trim(inline.textContent);
    }

    var row = document.getElementById("post-" + id);
    var match = row ? row.className.match(/product_type-([a-z0-9_-]+)/) : null;

    return match ? match[1] : "simple";
  }

  function currentCode(entry) {
    return entry.kind === "variation" ? entry.current : productCodeFromList(entry.id);
  }

  function applyCase(code) {
    var mode = $wrap.data("case");

    if (mode === "upper") {
      return code.toUpperCase();
    }

    if (mode === "lower") {
      return code.toLowerCase();
    }

    return code;
  }

  // Start every row with the current prefix and number of the product.
  function initialValues(entry) {
    if (entry.kind === "fill") {
      return { prefix: "", number: "" };
    }

    var match = currentCode(entry).match(/^(.*?)(\d+)$/);

    if (!match || match[1] === "") {
      return { prefix: "", number: "" };
    }

    return { prefix: match[1], number: match[2] };
  }

  // number + i, keeping leading zeros (001 -> 002).
  function addToNumber(number, i) {
    if (!i) {
      return number;
    }

    var next;

    try {
      next = (BigInt(number) + BigInt(i)).toString();
    } catch (e) {
      next = String(parseInt(number, 10) + i);
    }

    while (next.length < number.length) {
      next = "0" + next;
    }

    return next;
  }

  // Flat list of table rows: product rows, each followed by its variation rows.
  function buildEntries() {
    entries = [];
    byKey = {};

    $.each(items, function (i, item) {
      var type = productType(item.id);
      var product = { key: "p" + item.id, kind: "product", id: item.id, name: item.name, type: type, kids: [] };

      entries.push(product);
      byKey[product.key] = product;

      if (type === "variable" && $.isArray(varData[item.id]) && varData[item.id].length) {
        // Helper row: fills all variations, never saved.
        var fill = { key: "f" + item.id, kind: "fill", id: item.id, parentId: item.id, name: text("fill-label"), type: "fill" };

        entries.push(fill);
        byKey[fill.key] = fill;

        $.each(varData[item.id], function (j, v) {
          var kid = {
            key: "v" + v.id,
            kind: "variation",
            id: String(v.id),
            parentId: item.id,
            name: v.label,
            current: v.code || "",
            type: "variation"
          };

          product.kids.push(kid);
          entries.push(kid);
          byKey[kid.key] = kid;
        });
      }
    });
  }

  // Returns { type: "nochange" | "helper" | "invalid" | "needsnumber" | "code", code }.
  function compute(entry) {
    if (entry.kind === "fill") {
      return { type: "helper" };
    }

    var values = state[entry.key];
    var prefix = $.trim(values.prefix);
    var number = $.trim(values.number);

    if (prefix === "" && number === "") {
      return { type: "nochange" };
    }

    if (prefix !== "" && !/^[A-Za-z0-9\-]+$/.test(prefix)) {
      return { type: "invalid" };
    }

    if (number === "") {
      return { type: "needsnumber" };
    }

    if (prefix === "") {
      prefix = $wrap.data("prefix-" + (entry.type === "variation" ? "variable" : entry.type)) || "PRD-";
    }

    var code = applyCase(prefix + number);

    if (code.toLowerCase() === currentCode(entry).toLowerCase()) {
      return { type: "nochange" };
    }

    return { type: "code", code: code };
  }

  function renderPreviews() {
    var results = {};
    var seen = {};

    $.each(entries, function (i, entry) {
      var res = compute(entry);

      results[entry.key] = res;

      if (res.type === "code") {
        var key = res.code.toLowerCase();
        seen[key] = (seen[key] || 0) + 1;
      }
    });

    $tbody.find("tr[data-key]").each(function () {
      var entry = byKey[$(this).attr("data-key")];
      var res = entry ? results[entry.key] : null;
      var $cell = $(this).find(".esfw-bulk-code-preview");
      var $out = $("<span>");

      if (!res) {
        return;
      }

      if (res.type === "code") {
        $out.addClass("esfw-bulk-code-new").text(res.code);

        if (seen[res.code.toLowerCase()] > 1) {
          $out = $("<span>")
            .append($("<span>").addClass("esfw-bulk-code-new").text(res.code))
            .append($("<span>").addClass("esfw-bulk-code-error").css("display", "block").text(text("duplicate")));
        }
      } else if (res.type === "invalid") {
        $out.addClass("esfw-bulk-code-error").text(text("invalid"));
      } else if (res.type === "needsnumber") {
        $out.addClass("esfw-bulk-code-error").text(text("needs-number"));
      } else if (res.type === "helper") {
        var changed = 0;

        $.each(byKey["p" + entry.id].kids, function (i, kid) {
          if (results[kid.key].type === "code") {
            changed++;
          }
        });

        if (changed) {
          $out.addClass("esfw-bulk-code-new").text(text("will-change").replace("%d", changed));
        } else {
          $out.addClass("esfw-bulk-code-muted").text(text("variable"));
        }
      } else {
        $out.addClass("esfw-bulk-code-muted").text(text("nochange"));
      }

      $cell.empty().append($out);
    });
  }

  function toggleLabel(entry) {
    var data = varData[entry.id];

    if (data === "loading") {
      return text("loading");
    }

    if (data === "failed") {
      return text("load-failed");
    }

    if (!entry.kids.length) {
      return text("no-variations");
    }

    return text("variations").replace("%d", entry.kids.length);
  }

  function buildRows() {
    $tbody.empty();
    buildEntries();

    if (!entries.length) {
      $tbody.append(
        $("<tr>").append($("<td colspan='4'>").addClass("esfw-bulk-code-muted").text(text("empty")))
      );
      return;
    }

    $.each(entries, function (i, entry) {
      if (!state[entry.key]) {
        state[entry.key] = initialValues(entry);
      }

      var isVariable = entry.type === "variable";
      var isFill = entry.kind === "fill";
      var isVariation = entry.kind === "variation";
      var values = state[entry.key];

      var $name = $("<td>").append(
        $("<span>").addClass("esfw-bulk-code-name").attr("title", entry.name).text(entry.name)
      );

      if (isFill) {
        $name.find(".esfw-bulk-code-name").addClass("esfw-bulk-code-fill-label");
      } else {
        $name.append($("<span>").addClass("esfw-bulk-code-current").text(currentCode(entry) || text("nocode")));
      }

      if (isVariable) {
        var $toggle = $("<a href='#'>")
          .addClass("esfw-bulk-code-toggle")
          .attr("data-id", entry.id)
          .text(toggleLabel(entry));

        if (entry.kids.length) {
          $toggle.append(document.createTextNode(" · " + (open[entry.id] ? text("hide") : text("show"))));
        }

        $name.append($("<span>").addClass("esfw-bulk-code-current").append($toggle));
      }

      var $prefix = $("<input type='text' autocomplete='off'>")
        .attr("data-key", entry.key)
        .attr("data-field", "prefix")
        .val(values.prefix);

      var $number = $("<input type='text' inputmode='numeric' autocomplete='off'>")
        .attr("data-key", entry.key)
        .attr("data-field", "number")
        .val(values.number);

      if (isFill) {
        // Helper inputs have no name, so they are never submitted.
        $prefix.attr("placeholder", $wrap.data("prefix-variable") || "VAR-");
        $number.attr("placeholder", "1001");
      } else {
        var base = "esfw_bulk_code[" + (isVariation ? entry.parentId + "][variations][" + entry.id : entry.id) + "]";

        $prefix.attr("name", base + "[prefix]");
        $number.attr("name", base + "[number]");
      }

      var $tr = $("<tr>")
        .attr("data-key", entry.key)
        .append($name)
        .append($("<td>").append($prefix))
        .append($("<td>").append($number))
        .append($("<td>").addClass("esfw-bulk-code-preview"));

      if (isVariation || isFill) {
        $tr.addClass("esfw-bulk-code-var").attr("data-parent", entry.parentId);

        if (isFill) {
          $tr.addClass("esfw-bulk-code-fill");
        }

        if (!open[entry.parentId]) {
          $tr.hide();
        }
      }

      $tbody.append($tr);
    });
  }

  // Load the variations of the selected variable products that are not loaded yet.
  function loadVariations() {
    var ids = [];

    $.each(items, function (i, item) {
      if (productType(item.id) === "variable" && !varData[item.id]) {
        varData[item.id] = "loading";
        ids.push(item.id);
      }
    });

    if (!ids.length) {
      return;
    }

    $.post($wrap.data("ajax-url"), {
      action: "esfw_bulk_get_variations",
      esfw_bulk_code_nonce: $wrap.find("input[name='esfw_bulk_code_nonce']").val(),
      product_ids: ids
    })
      .done(function (response) {
        var data = response && response.success && response.data ? response.data : null;

        $.each(ids, function (i, id) {
          varData[id] = data && $.isArray(data[id]) ? data[id] : "failed";
        });
      })
      .fail(function () {
        $.each(ids, function (i, id) {
          varData[id] = "failed";
        });
      })
      .always(function () {
        lastKey = null;
        refresh();
      });
  }

  function dataSignature() {
    return $.map(items, function (item) {
      var data = varData[item.id];

      return item.id + ($.isArray(data) ? ":" + data.length : data ? ":" + data : "");
    }).join(",");
  }

  function refresh() {
    items = selectedItems();
    loadVariations();

    var key = dataSignature();

    if (key !== lastKey) {
      lastKey = key;
      buildRows();
    }

    renderPreviews();
  }

  // Fill every variation of a variable product from its first number: n, n+1, n+2 ...
  function autofill(fill) {
    var parent = byKey["p" + fill.id];
    var values = state[fill.key];
    var number = $.trim(values.number);

    if (!parent || number === "") {
      return;
    }

    $.each(parent.kids, function (i, kid) {
      state[kid.key] = { prefix: values.prefix, number: addToNumber(number, i) };

      $tbody.find("input[data-key='" + kid.key + "'][data-field='prefix']").val(state[kid.key].prefix);
      $tbody.find("input[data-key='" + kid.key + "'][data-field='number']").val(state[kid.key].number);
    });
  }

  $tbody.on("input", "input", function () {
    var key = $(this).attr("data-key");
    var field = $(this).attr("data-field");
    var entry = byKey[key];

    if (!entry || !state[key]) {
      return;
    }

    if (field === "number") {
      this.value = this.value.replace(/\D/g, "");
    }
    // Prefix: no new digits allowed (old digits already in a prefix are kept).
    if (field === "prefix") {
      var oldDigits = (state[key].prefix.match(/\d/g) || []).length;
      var newDigits = (this.value.match(/\d/g) || []).length;

      if (newDigits > oldDigits) {
        this.value = state[key].prefix;
      }
    }

    state[key][field] = this.value;

    if (entry.kind === "fill") {
      autofill(entry);
    }

    renderPreviews();
  });

  $tbody.on("click", ".esfw-bulk-code-toggle", function (event) {
    var id = String($(this).attr("data-id"));

    event.preventDefault();

    if (!$.isArray(varData[id]) || !varData[id].length) {
      return;
    }

    open[id] = !open[id];
    lastKey = null;
    refresh();
  });

  if (titles && window.MutationObserver) {
    new MutationObserver(refresh).observe(titles, { childList: true, subtree: true });
  }

  // Start fresh when Bulk Edit is cancelled, re-check when it opens.
  $(document).on("click", "#bulk-edit .cancel", function () {
    state = {};
    open = {};
    lastKey = null;
  });

  $(document).on("click", "#doaction, #doaction2, #bulk_edit", function () {
    setTimeout(refresh, 0);
    setTimeout(refresh, 300);
  });

  refresh();
});
jQuery(function ($) {
  var $toggle = $("#esfw-cost-general-toggle");
  var $fields = $("#esfw-cost-general-fields");

  function syncCostGeneral() {
    $fields.toggle($toggle.is(":checked"));
  }

  $toggle.on("change", syncCostGeneral);
  syncCostGeneral();
});
jQuery(function ($) {
  function syncCostGroup() {
    $(this)
      .closest(".esfw-settings-box")
      .find(".esfw-cost-setting-row")
      .toggle($(this).is(":checked"));
  }

  $(".esfw-cost-group-toggle").each(syncCostGroup).on("change", syncCostGroup);
});
