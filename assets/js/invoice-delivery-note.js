//Invoice Delivery Note Preview Modal
/*
 * Invoice + Delivery Note preview scaling
 */
(function () {
    'use strict';


    var PAPER_SIZES = { a4: 794, a5: 559, letter: 816 };

    function getPaperSize() {
        var checked = document.querySelector('input[name="esfw_invoice_paper_size"]:checked');
        var size = checked ? checked.value.toLowerCase() : 'a4';
        return PAPER_SIZES[size] ? size : 'a4';
    }

    function getPaperWidth() {
        return PAPER_SIZES[getPaperSize()];
    }

    /* Class on both small and full preview sheets + the badge text */
    function applyPaperClass() {
        var size = getPaperSize();

        document.querySelectorAll('.esfw-invoice-mini-a4, .esfw-invoice-preview-a4').forEach(function (el) {
            el.classList.remove('esfw-paper-a4', 'esfw-paper-a5', 'esfw-paper-letter');
            el.classList.add('esfw-paper-' + size);
        });

        var badge = document.getElementById('esfw-paper-badge');

        if (badge) {
            badge.textContent = size.toUpperCase();
        }
    }
    var MINI_MAX_WIDTH = 350;
    var ZOOM_SCALE = 0.9;
    var frameId = null;

    /*
     * Mini preview transform.
     * Normal : whole A4 page fits inside the viewport.
     * Hover  : page is zoomed and follows the mouse, so every part can be read.
     */
    function setPaperTransform(viewport, paper) {
        var fitScale = parseFloat(viewport.dataset.fitScale) || 1;
        var pointer = viewport._esfwPointer;

        if (!pointer) {
            paper.style.transform = 'scale(' + fitScale + ')';
            return;
        }

        var zoomWidth = getPaperWidth() * ZOOM_SCALE;
        var zoomHeight = paper.offsetHeight * ZOOM_SCALE;

        var moveX = -Math.max(0, zoomWidth - viewport.clientWidth) * pointer.x;
        var moveY = -Math.max(0, zoomHeight - viewport.clientHeight) * pointer.y;

        paper.style.transform =
            'translate(' + moveX + 'px,' + moveY + 'px) scale(' + ZOOM_SCALE + ')';
    }

    function bindMiniZoom(viewport) {
        var paper = viewport.querySelector('.esfw-invoice-mini-a4');

        if (!paper) {
            return;
        }

        function move(event) {
            // Touch screens keep the normal scroll, use Open Full Preview there.
            if (event.pointerType === 'touch') {
                return;
            }

            var box = viewport.getBoundingClientRect();

            viewport._esfwPointer = {
                x: Math.min(1, Math.max(0, (event.clientX - box.left) / box.width)),
                y: Math.min(1, Math.max(0, (event.clientY - box.top) / box.height))
            };

            viewport.classList.add('is-zoomed');
            setPaperTransform(viewport, paper);
        }

        function leave() {
            viewport._esfwPointer = null;
            viewport.classList.remove('is-zoomed');
            setPaperTransform(viewport, paper);
        }

        viewport.addEventListener('pointerenter', move);
        viewport.addEventListener('pointermove', move);
        viewport.addEventListener('pointerleave', leave);
    }

    function fitMiniPreviews() {
        var viewports = document.querySelectorAll('.esfw-invoice-mini-viewport');

        viewports.forEach(function (viewport) {
            var paper = viewport.querySelector('.esfw-invoice-mini-a4');

            if (!paper) {
                return;
            }

            // Hidden tab (display:none) has no width, it is fitted again when shown.
            var availableWidth = Math.min(viewport.clientWidth, MINI_MAX_WIDTH);

            if (!availableWidth) {
                return;
            }

            var scale = availableWidth / getPaperWidth();
            var borderSize = viewport.offsetHeight - viewport.clientHeight;
            var scaledHeight = Math.ceil(paper.offsetHeight * scale);

            paper.style.width = getPaperWidth() + 'px';
            paper.style.transformOrigin = 'top left';
            viewport.dataset.fitScale = scale;
            setPaperTransform(viewport, paper);

            // Inline !important is needed because responsive.css sets a fixed height.
            viewport.style.setProperty('height', (scaledHeight + borderSize) + 'px', 'important');
            viewport.style.setProperty('min-height', '0', 'important');
            viewport.style.setProperty('overflow', 'hidden', 'important');
        });
    }

    function fitFullPreviews() {
        var body = document.querySelector('.esfw-invoice-preview-modal-body');

        if (!body) {
            return;
        }

        var bodyStyle = window.getComputedStyle(body);
        var availableWidth = body.clientWidth -
            parseFloat(bodyStyle.paddingLeft) -
            parseFloat(bodyStyle.paddingRight);

        // Modal is closed.
        if (availableWidth <= 0) {
            return;
        }

        var scale = Math.min(1, availableWidth / getPaperWidth());

        body.querySelectorAll('.esfw-invoice-preview-a4').forEach(function (sheet) {
            var documentEl = sheet.firstElementChild;

            // Hidden document (other tab).
            if (!documentEl || !sheet.offsetWidth) {
                return;
            }

            if (scale >= 1) {
                sheet.style.width = '';
                sheet.style.height = '';
                sheet.style.overflow = '';
                documentEl.style.transform = '';
                documentEl.style.transformOrigin = '';
                return;
            }

            sheet.style.width = Math.floor(getPaperWidth() * scale) + 'px';
            sheet.style.height = Math.ceil(documentEl.offsetHeight * scale) + 'px';
            sheet.style.overflow = 'hidden';
            documentEl.style.transformOrigin = 'top left';
            documentEl.style.transform = 'scale(' + scale + ')';
        });
    }

    function fitAll() {
        frameId = null;
        applyPaperClass();
        fitMiniPreviews();
        fitFullPreviews();
    }

    function scheduleFit() {
        if (frameId !== null) {
            return;
        }

        frameId = window.requestAnimationFrame(fitAll);
    }

    // Other scripts can call this after the preview HTML is updated.
    window.ESFWDocumentPreview = {
        refresh: scheduleFit
    };

    function init() {
        document.querySelectorAll('.esfw-invoice-mini-viewport').forEach(bindMiniZoom);
        scheduleFit();


        /* Window resize */
        window.addEventListener('resize', scheduleFit);
        window.addEventListener('load', scheduleFit);

        /* Paper size radio changed: update class, badge and refit */
        document.addEventListener('change', function (event) {
            if (event.target && event.target.name === 'esfw_invoice_paper_size') {
                scheduleFit();
            }
        });

        /* Fonts / images change the page height */
        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(scheduleFit);
        }

        /* Tab switch / modal open / content height change */
        if (window.ResizeObserver) {
            var observer = new ResizeObserver(scheduleFit);

            document.querySelectorAll(
                '.esfw-invoice-mini-viewport, .esfw-invoice-mini-a4, .esfw-invoice-preview-modal-body'
            ).forEach(function (element) {
                observer.observe(element);
            });
        }

        /* Preview HTML replaced / updated */
        if (window.MutationObserver) {
            var mutationObserver = new MutationObserver(scheduleFit);

            document.querySelectorAll(
                '.esfw-invoice-mini-a4, .esfw-invoice-preview-a4'
            ).forEach(function (element) {
                mutationObserver.observe(element, {
                    childList: true,
                    subtree: true,
                    characterData: true
                });
            });
        }

        /* Images inside the preview (logo, product image) */
        document.querySelectorAll(
            '.esfw-invoice-mini-a4 img, .esfw-invoice-preview-a4 img'
        ).forEach(function (image) {
            if (!image.complete) {
                image.addEventListener('load', scheduleFit);
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    /* Refit when switching tabs */
    document.addEventListener('click', function (event) {
        if (
            event.target.closest(
                '.esfw-tab, [data-tab], .nav-tab'
            )
        ) {
            window.setTimeout(scheduleFit, 100);
        }
    });
})();


document.addEventListener("DOMContentLoaded", function () {

    const openPreview = document.getElementById(
        "esfw-invoice-open-preview"
    );

    const fullPreview = document.getElementById(
        "esfw-invoice-full-preview"
    );

    const closePreview = document.getElementById(
        "esfw-invoice-preview-modal-close"
    );

    if (!openPreview || !fullPreview) {
        return;
    }

    /*
     * Overlay
     */
    const overlay = fullPreview.querySelector(
        ".esfw-invoice-preview-overlay"
    );

    /*
     * Open Full Preview
     */
    const previewType = (window.ESFWPreviewDocument && window.ESFWPreviewDocument()) || "invoice";

    fullPreview.querySelectorAll("[data-full-preview-type]").forEach(
        function (preview) {
            preview.style.display =
                preview.dataset.fullPreviewType === previewType
                    ? ""
                    : "none";
        }
    );

    /*
     * Open Full Preview
     */
    openPreview.addEventListener(
        "click",
        function () {

            const previewCard = document.getElementById("esfw-invoice-delivery-preview-card");
            if (previewCard && previewCard.classList.contains("esfw-preview-off")) {
                return;
            }

            // Show whichever document is currently enabled / active.
            const previewType = (window.ESFWPreviewDocument && window.ESFWPreviewDocument()) || "invoice";
            // Show the correct full preview.
            fullPreview.querySelectorAll(
                "[data-full-preview-type]"
            ).forEach(function (preview) {
                preview.style.display =
                    preview.dataset.fullPreviewType === previewType
                        ? ""
                        : "none";
            });

            fullPreview.classList.add("is-open");

            fullPreview.setAttribute(
                "aria-hidden",
                "false"
            );

            document.body.style.overflow = "hidden";

            // Calculate the full preview scale after it becomes visible.
            if (window.ESFWDocumentPreview) {
                window.ESFWDocumentPreview.refresh();
            }
        }
    );

    /*
     * Close Preview
     */
    function closeInvoicePreview() {

        fullPreview.classList.remove(
            "is-open"
        );

        fullPreview.setAttribute(
            "aria-hidden",
            "true"
        );

        document.body.style.overflow = "";

    }

    /*
     * Close Button
     */
    if (closePreview) {

        closePreview.addEventListener(
            "click",
            function () {

                closeInvoicePreview();

            }
        );

    }

    /*
     * Close by clicking overlay
     */
    if (overlay) {

        overlay.addEventListener(
            "click",
            function () {

                closeInvoicePreview();

            }
        );

    }

    /*
     * Close with ESC
     */
    document.addEventListener(
        "keydown",
        function (event) {

            if (
                event.key === "Escape" &&
                fullPreview.classList.contains(
                    "is-open"
                )
            ) {

                closeInvoicePreview();

            }

        }
    );
});

(function () {
    'use strict';

    function initPreviewDocumentActions() {
        const printButton = document.getElementById('esfw-preview-print');
        const downloadButton = document.getElementById(
            'esfw-preview-download-pdf'
        );

        const fullPreview = document.getElementById(
            'esfw-invoice-full-preview'
        );

        if (!printButton || !downloadButton || !fullPreview) {
            return;
        }

        function openDocument(action) {
            const activePreview = fullPreview.querySelector(
                '[data-full-preview-type]:not([style*="display: none"])'
            );

            if (!activePreview) {
                alert('Please open the invoice or delivery note preview first.');
                return;
            }

            const documentType = activePreview.dataset.fullPreviewType;

            if (!['invoice', 'delivery_note'].includes(documentType)) {
                alert('Invalid document type.');
                return;
            }

            const ajaxUrl =
                window.esfwInvoicePreview &&
                window.esfwInvoicePreview.ajaxUrl;

            const nonce =
                window.esfwInvoicePreview &&
                window.esfwInvoicePreview.document_action_nonce;

            if (!ajaxUrl || !nonce) {
                alert('Document action settings are not available.');
                return;
            }

            const body = new URLSearchParams({
                action: 'esfw_preview_document_action',
                nonce: nonce,
                document_type: documentType
            });

            fetch(ajaxUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type':
                        'application/x-www-form-urlencoded; charset=UTF-8'
                },
                body: body.toString()
            })
                .then(function (response) {
                    return response.text();
                })
                .then(function (raw) {
                    var start = raw.indexOf('{"success"');
                    var json = start > -1 ? raw.slice(start) : raw;

                    try {
                        return JSON.parse(json);
                    } catch (e) {
                        throw new Error(
                            'Unexpected server response. Please check the PHP error log.'
                        );
                    }
                })
                .then(function (response) {
                    if (!response.success) {
                        throw new Error(
                            response.data && response.data.message
                                ? response.data.message
                                : 'Unable to open the document.'
                        );
                    }

                    const url = action === 'download'
                        ? response.data.pdf_url
                        : response.data.print_url;

                    window.location.href = url;
                })
                .catch(function (error) {
                    alert(error.message);
                });
        }

        printButton.addEventListener('click', function () {
            openDocument('print');
        });

        downloadButton.addEventListener('click', function () {
            openDocument('download');
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener(
            'DOMContentLoaded',
            initPreviewDocumentActions
        );
    } else {
        initPreviewDocumentActions();
    }
})();

// Invoice & Delivery Note - Logo Upload
jQuery(function ($) {

    $(document).on('click', '.esfw-logo-upload-btn', function (e) {
        e.preventDefault();

        if (typeof wp === "undefined" || !wp.media) {
            alert("Wordpress Media Library could not be loaded");
            return;
        }

        var button = $(this);
        var container = button.closest('.esfw-logo-upload');
        var input = container.find(
            'input[name="esfw_invoice_display_logo"]'
        );
        var logobox = container.find('.esfw-logo-box');


        var details = wp.media({
            title: "choose Store Logo",
            button: {
                text: "Use This Logo"
            },
            library: {
                type: "image"
            },
            multiple: false
        });


        details.on('select', function () {
            var attachment = details
                .state()
                .get('selection')
                .first()
                .toJSON();

            if (!attachment.url) {
                return;
            }

            input.val(attachment.url).trigger('change');

            logobox.empty().append(
                $('<img>', {
                    src: attachment.url,
                    alt: 'Store Logo'
                })
            );
        });

        details.open();
    });
});

/*
 * Invoice / Delivery Note - Enable / Disable
 */

(function () {
    'use strict';

    var PREVIEW_CARD_ID = 'esfw-invoice-delivery-preview-card';

    function getToggle(doc) {
        return document.querySelector('[data-esfw-doc-toggle="' + doc + '"]');
    }

    function isEnabled(doc) {
        var toggle = getToggle(doc);
        return !toggle || toggle.checked;
    }

    function tabValue() {
        var field = document.getElementById('esfw_active_tab');
        return field ? field.value : '';
    }

    var lastDoc = (function () {
        var card = document.getElementById(PREVIEW_CARD_ID);
        var saved = card ? card.getAttribute('data-last-doc') : '';
        return saved === 'delivery_note' ? 'delivery_note' : 'invoice';
    })();

    function previewDocument() {
        var mainToggle = document.getElementById('esfw_invoice_enabled');


        if (!mainToggle || !mainToggle.checked) {
            return '';
        }

        var invoiceOn = isEnabled('invoice');
        var deliveryOn = isEnabled('delivery_note');
        var activeTab = tabValue();

        if (activeTab === 'invoice' && invoiceOn) {
            lastDoc = 'invoice';
            return 'invoice';
        }

        if (activeTab === 'delivery_note' && deliveryOn) {
            lastDoc = 'delivery_note';
            return 'delivery_note';
        }

        if (activeTab === 'delivery-note-display-setting') {
            if (lastDoc === 'delivery_note' && deliveryOn) {
                return 'delivery_note';
            }

            if (lastDoc === 'invoice' && invoiceOn) {
                return 'invoice';
            }
        }


        if (lastDoc === 'delivery_note' && deliveryOn) {
            return 'delivery_note';
        }

        if (invoiceOn) {
            lastDoc = 'invoice';
            return 'invoice';
        }

        if (deliveryOn) {
            lastDoc = 'delivery_note';
            return 'delivery_note';
        }

        return '';
    }

    window.ESFWPreviewDocument = previewDocument;

    function lockPane(doc) {
        var pane = document.getElementById(doc);
        if (!pane) return;

        var enabled = isEnabled(doc);
        pane.classList.toggle('esfw-doc-locked', !enabled);

        pane.querySelectorAll('input, textarea, select, button').forEach(function (field) {
            if (field.hasAttribute('data-esfw-doc-toggle')) return;

            if (field.type === 'checkbox' || field.type === 'radio' ||
                field.tagName === 'SELECT' || field.tagName === 'BUTTON') {
                field.disabled = !enabled;
            } else {
                field.readOnly = !enabled;
            }
        });
    }

    function syncPreview() {
        var card = document.getElementById(PREVIEW_CARD_ID);
        if (!card) return;

        var doc = previewDocument();

        card.classList.toggle('esfw-preview-off', doc === '');

        var invoiceStage = document.getElementById('esfw-invoice-small-preview');
        var deliveryStage = document.getElementById('esfw-delivery-note-small-preview');

        if (invoiceStage) {
            invoiceStage.style.display = doc === 'invoice' ? '' : 'none';
        }

        if (deliveryStage) {
            deliveryStage.style.display = doc === 'delivery_note' ? '' : 'none';
        }

        if (window.ESFWDocumentPreview &&
            typeof window.ESFWDocumentPreview.refresh === 'function') {
            window.ESFWDocumentPreview.refresh();
        }
    }

    window.ESFWSyncPreview = syncPreview;

    function syncAll() {
        lockPane('invoice');
        lockPane('delivery_note');
        syncPreview();
    }

    document.addEventListener('change', function (event) {
        var target = event.target;

        if (
            !target ||
            (
                target.id !== 'esfw_invoice_enabled' &&
                !(
                    target.hasAttribute &&
                    target.hasAttribute('data-esfw-doc-toggle')
                )
            )
        ) {
            return;
        }

        syncAll();

        if (window.ESFWInvoicePreviewRefresh) {
            window.ESFWInvoicePreviewRefresh();
        }
    });


document.addEventListener('click', function (event) {
    var tab = event.target.closest('.esfw-tab');

    if (!tab) {
        return;
    }

    window.setTimeout(function () {
        if (typeof window.ESFWSyncPreview === 'function') {
            window.ESFWSyncPreview();
        }

        if (
            window.ESFWDocumentPreview &&
            typeof window.ESFWDocumentPreview.refresh === 'function'
        ) {
            window.ESFWDocumentPreview.refresh();
        }
    }, 50);
});


    window.addEventListener('load', function () {
        syncPreview();
        window.setTimeout(syncPreview, 50);
    });
    function initialize() {
        syncAll();
        window.setTimeout(syncPreview, 0);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialize);
    } else {
        initialize();
    }
})();


/* Invoice & Delivery Note AJAX Live Preview */
(function ($) {
    'use strict';

    if (typeof esfwInvoicePreview === 'undefined') {
        return;
    }

    var timer = null;
    var request = null;

       function refreshInvoicePreview() {
        var activeCard = document.getElementById('esfw_active_card');
        var activeTab = document.getElementById('esfw_active_tab');

        if (
            !activeCard ||
            activeCard.value !== 'invoice-delivery-note' ||
            !activeTab
        ) {
            return;
        }

        var tab = activeTab.value;

        if (
            ['invoice', 'delivery_note', 'delivery-note-display-setting']
                .indexOf(tab) === -1
        ) {
            return;
        }

        var form = document.querySelector('form');

        if (!form) {
            return;
        }

        var previewDoc = window.ESFWPreviewDocument ? window.ESFWPreviewDocument() : '';

        if (!previewDoc) {
            return;
        }

        var formData = {};
        var checkboxNames = [];

        $(form).find(':input[name^="esfw_"]').each(function () {
            var field = this;

            if (field.type === 'checkbox') {
                checkboxNames.push(field.name);

                if (field.checked) {
                    formData[field.name] = 'yes';
                }
            } else if (field.type === 'radio') {
                if (field.checked) {
                    formData[field.name] = field.value;
                }
            } else if (field.name) {
                formData[field.name] = $(field).val();
            }
        });

        if (request && request.readyState !== 4) {
            request.abort();
        }

        request = $.ajax({
            url: esfwInvoicePreview.ajaxUrl,
            type: 'POST',
            dataType: 'text', 
            data: {
                action: 'esfw_invoice_delivery_preview',
                nonce: esfwInvoicePreview.nonce,
                active_tab: tab,
                preview_document: previewDoc,
                form_data: JSON.stringify(formData),
                checkbox_names: JSON.stringify(checkboxNames)
            }
        });

        request.done(function (raw) {
            var response;

            try {
                var start = String(raw).indexOf('{"success"');
                response = JSON.parse(start > -1 ? String(raw).slice(start) : raw);
            } catch (e) {
                return;
            }

            if (!response || !response.success || !response.data) {
                return;
            }

            var isDelivery = response.data.document === 'delivery_note';

            if (tab === 'delivery-note-display-setting') {
                var invoiceStage = document.getElementById(
                    'esfw-invoice-small-preview'
                );

                var deliveryStage = document.getElementById(
                    'esfw-delivery-note-small-preview'
                );

                if (invoiceStage) {
                    invoiceStage.style.display = isDelivery ? 'none' : '';
                }

                if (deliveryStage) {
                    deliveryStage.style.display = isDelivery ? '' : 'none';
                }
            }

            var stageId = isDelivery
                ? 'esfw-delivery-note-small-preview'
                : 'esfw-invoice-small-preview';

            var stage = document.getElementById(stageId);

            if (!stage) {
                return;
            }

            var miniPaper = stage.querySelector('.esfw-invoice-mini-a4');

            if (miniPaper) {
                miniPaper.innerHTML = response.data.html;
            }

            var fullSelector = isDelivery
                ? '[data-full-preview-type="delivery_note"]'
                : '[data-full-preview-type="invoice"]';

            var fullPaper = document.querySelector(
                '#esfw-invoice-full-preview ' + fullSelector
            );

            if (fullPaper) {
                fullPaper.innerHTML = response.data.html;
            }

            if (window.ESFWDocumentPreview) {
                window.ESFWDocumentPreview.refresh();
            }
        });
    }

    function schedulePreview() {
        window.clearTimeout(timer);

        timer = window.setTimeout(refreshInvoicePreview, 100);
    }
   window.ESFWInvoicePreviewRefresh = schedulePreview;
    $(document).on(
        'input change',
        '#esfw-invoice-delivery-preview-card input, ' +
        '#esfw-invoice-delivery-preview-card select, ' +
        '#esfw-invoice-delivery-preview-card textarea, ' +
        'input[name^="esfw_invoice_"], ' +
        'input[name^="esfw_delivery_note_"], ' +
        'select[name^="esfw_invoice_"], ' +
        'select[name^="esfw_delivery_note_"], ' +
        'textarea[name^="esfw_invoice_"], ' +
        'textarea[name^="esfw_delivery_note_"]',
        schedulePreview
    );

    $(function () {
        schedulePreview();
    });

    $(document).on('click', '[data-tab], .esfw-tab, .nav-tab', function () {
        window.setTimeout(schedulePreview, 150);
    });

})(jQuery);


//color Picker
$(document).on('input change', 'input[name="esfw_invoice_primary_color"]', function () {
    $(this).closest('div').find('input[type="text"]').val(this.value);
});

$(document).on('input', '.esfw-color-field input[type="text"]', function () {
    var picker = $(this).closest('div').find('input[name="esfw_invoice_primary_color"]');
    var val = this.value.trim();

    if (picker.length && /^#[0-9a-fA-F]{6}$/.test(val)) {
        picker.val(val).trigger('input');
    }
});