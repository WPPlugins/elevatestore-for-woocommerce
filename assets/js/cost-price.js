jQuery(document).ready(function ($) {
    'use strict';

    /**
     * Enable or disable Cost Price settings.
     */
    function esfwToggleCostPriceSettings() {
        var $toggle = $('.esfw-product-cost-price-toggle');
        var isEnabled = $toggle.is(':checked');

        var $moduleBody = $toggle
            .closest('.esfw-feature-card')
            .find('.esfw-module-body');

        if (isEnabled) {
            $moduleBody.removeClass('esfw-module-disabled');
        } else {
            $moduleBody.addClass('esfw-module-disabled');
        }
    }

    // Update settings when the page loads.
    esfwToggleCostPriceSettings();

    // Update settings when the master toggle changes.
    $(document).on(
        'change',
        '.esfw-product-cost-price-toggle',
        function () {
            esfwToggleCostPriceSettings();
        }
    );
        /**
     * Responsive tooltip (right side).
     *
     * Before the tooltip opens, measure the free space on the right of the
     * icon inside its settings box. Width = free space, but never more than
     * 250px and never less than 140px. Big screen = full width, small screen
     * = narrower, so the tooltip is not cut.
     */
    $(document).on(
        'mouseenter focusin',
        '.esfw-admin-wrap .tooltip[data-tooltip-pos="right"]',
        function () {
            var $limit = $(this).closest('.esfw-settings-box, .esfw-module-body');
            var iconRight = this.getBoundingClientRect().right;
            var boxRight = $limit.length
                ? $limit[0].getBoundingClientRect().right
                : window.innerWidth;
            var edge = Math.min(boxRight, window.innerWidth);
             // 50 = tooltip padding (28) + border (2) + gap to the icon (11) + safe margin.
            var space = edge - iconRight - 50;
            var width = Math.max(120, Math.min(250, space));
            this.style.setProperty('--esfw-tip-width', width + 'px');
        }
    );

    /**
     * Profit Template Placeholders.
     *
     * Show placeholders on focus and insert each one only once.
     * No AJAX request or page reload is required.
     */
    var templateSelector = '#esfw-profit-html-template';
    var placeholderSelector = '.esfw-profit-placeholder';
    var placeholderAreaSelector = '.esfw-profit-placeholder-area';

    // Do not allow saving without at least 1 placeholder in the template.
    var templateError = 'Please use at least 1 placeholder.';

    function templateIsValid(value) {
        return (
            value.indexOf('%profit%') !== -1 ||
            value.indexOf('%profit_margin%') !== -1 ||
            value.indexOf('%markup%') !== -1
        );
    }

    function showTemplateError(field) {
        var $field = $(field);
        var $row = $field.closest('.esfw-profit-template-row');

        $field.addClass('esfw-field-invalid');

        if (!$row.find('.esfw-field-error').length) {
            $('<p class="esfw-field-error" role="alert"></p>')
                .text(templateError)
                .insertAfter($field);
        }
    }

    function clearTemplateError(field) {
        var $field = $(field);

        $field.removeClass('esfw-field-invalid');
        $field.closest('.esfw-profit-template-row').find('.esfw-field-error').remove();
    }

    // Remove the error as soon as the user fixes the field.
    $(document).on('input', templateSelector, function () {
        if (templateIsValid(this.value || '')) {
            clearTemplateError(this);
        }
    });

    $(document).on('submit', 'form', function (event) {
        var field = this.querySelector(templateSelector);

        if (!field || templateIsValid(field.value || '')) {
            return;
        }

        event.preventDefault();

        // Open the General tab if another tab is showing.
        var $content = $(field).closest('.esfw-tab-content');

        if ($content.length && !$content.hasClass('active')) {
            $('.esfw-tab[data-tab="' + $content.attr('id') + '"]').trigger('click');
        }

        showTemplateError(field);

        field.scrollIntoView({ behavior: 'smooth', block: 'center' });

        window.setTimeout(function () {
            field.focus({ preventScroll: true });
        }, 300);
    });

    // Show placeholders when the template field receives focus.
    $(document).on('focusin', templateSelector, function () {
        $(this)
            .closest('.esfw-profit-template-row')
            .find(placeholderAreaSelector)
            .stop(true, true)
            .show();
    });

    // Hide placeholders when focus leaves the template area.
    $(document).on('focusout', templateSelector, function () {
        var field = this;

        window.setTimeout(function () {
            var $row = $(field).closest('.esfw-profit-template-row');

            if (!$row.find(':focus').length) {
                $row.find(placeholderAreaSelector).stop(true, true).hide();
            }
        }, 0);
    });

    // Insert a placeholder at the cursor position.
    $(document).on('mousedown', placeholderSelector, function (event) {
        // Keep focus on the input while clicking the placeholder.
        event.preventDefault();
    });

    $(document).on('click', placeholderSelector, function (event) {
        event.preventDefault();

        var field = document.querySelector(templateSelector);
        var parameter = this.getAttribute('data-parameter');

        if (!field || !parameter) {
            return;
        }

        var currentValue = field.value;
        var start = field.selectionStart;
        var end = field.selectionEnd;

        // Remove the selected text from the duplicate check,
        // because inserting will replace that selection.
        var remainingValue =
            currentValue.substring(0, start) +
            currentValue.substring(end);

        // Do not allow this placeholder to be added more than once.
        if (remainingValue.includes(parameter)) {
            field.focus();
            field.setSelectionRange(start, start);
            return;
        }

        // Insert at the cursor or replace the selected text.
        field.value =
            currentValue.substring(0, start) +
            parameter +
            currentValue.substring(end);

        field.focus();

        var cursorPosition = start + parameter.length;

        field.setSelectionRange(
            cursorPosition,
            cursorPosition
        );

        // Notify other scripts about the updated value.
        $(field).trigger('input').trigger('change');

        // Keep the placeholder area visible while editing.
        $(field)
            .closest('.esfw-profit-template-row')
            .find(placeholderAreaSelector)
            .show();
    });
  

/**
 * Live Profit Preview on the WooCommerce product edit page.
 *
 * Selling price is converted with the "Get Price Method" setting
 * (including / excluding tax) through the AJAX handler in PHP.
 */
/**
 * Tax multiplier for the product currently being edited (0.10 = 10% tax).
 * Rates are printed by PHP in data-tax-rates, so no AJAX call is needed.
 */
function esfwGetTaxRate($preview) {
    var rates = $preview.data('tax-rates');

    if (!rates || typeof rates !== 'object') {
        return 0;
    }

    // Tax status "none" / "shipping only" means this product has no tax.
    if ($('#_tax_status').length && $('#_tax_status').val() !== 'taxable') {
        return 0;
    }

    var taxClass = $('#_tax_class').val() || '';

    return parseFloat(rates[taxClass]) || 0;
}

function esfwUpdateProfitPreview() {
    var $costField = $('#_esfw_cost_price');
    var $preview = $('#esfw-profit-live-preview');

    if (!$costField.length || !$preview.length) {
        return;
    }

    var costValue = $.trim($costField.val());
    $preview.toggle(costValue !== '');

    if (costValue === '') {
        return;
    }

    var cost = parseFloat(costValue) || 0;
    var regularPrice = parseFloat($('#_regular_price').val()) || 0;
    var salePrice = parseFloat($('#_sale_price').val()) || 0;

    // Use sale price when entered; otherwise use regular price.
    var price = salePrice > 0 ? salePrice : regularPrice;

    var method = $preview.attr('data-price-method') || 'excluding_tax';
    var pricesEnteredWithTax = $preview.attr('data-prices-include-tax') === 'yes';
    var rate = esfwGetTaxRate($preview);

    // Selling price with and without tax.
    var priceIncl = pricesEnteredWithTax ? price : price * (1 + rate);
    var priceExcl = pricesEnteredWithTax ? price / (1 + rate) : price;

    // Cost is always entered excluding tax.
    var costIncl = cost * (1 + rate);

    if (method === 'including_tax') {
        esfwRenderProfit(priceIncl, costIncl);
    } else {
        esfwRenderProfit(priceExcl, cost);
    }
}

/**
 * Calculate and print profit, margin and markup for a selling price.
 */
function esfwRenderProfit(sellingPrice, costOverride) {
    var $preview = $('#esfw-profit-live-preview');
    var cost = parseFloat($.trim($('#_esfw_cost_price').val())) || 0;

    // Cost converted with the same tax method as the selling price.
    if (typeof costOverride === 'number' && !isNaN(costOverride)) {
        cost = costOverride;
    }

    var decimals = parseInt($preview.attr('data-decimals'), 10);

    if (isNaN(decimals)) {
        decimals = 2;
    }

    var profit = sellingPrice - cost;
    var markup = cost > 0 ? (profit / cost) * 100 : 0;
    var profitMargin = sellingPrice > 0 ? (profit / sellingPrice) * 100 : 0;
    var currency = $preview.attr('data-currency') || '';

    var $heading = $preview.find('.esfw-profit-preview-heading strong');
    var $headingIcon = $preview.find('.esfw-profit-preview-heading > .dashicons');
    var $profitLabel = $preview.find('.esfw-profit-preview-profit .esfw-profit-preview-label');
    var $marginLabel = $preview.find('.esfw-profit-preview-margin .esfw-profit-preview-label');
    var $markupLabel = $preview.find('.esfw-profit-preview-markup .esfw-profit-preview-label');

    if (profit > 0) {
        $heading.text('Profitability Overview');
        $headingIcon
            .removeClass('dashicons-arrow-down-alt dashicons-chart-pie')
            .addClass('dashicons-chart-bar');
        $profitLabel.text('Profit');
        $marginLabel.text('Profit Margin');
        $markupLabel.text('Markup');
    } else if (profit < 0) {
        $heading.text('Loss Overview');
        $headingIcon
            .removeClass('dashicons-chart-bar dashicons-chart-pie')
            .addClass('dashicons-arrow-down-alt');
        $profitLabel.text('Loss');
        $marginLabel.text('Loss Margin');
        $markupLabel.text('Loss Markup');
    } else {
        $heading.text('Break-even Overview');
        $headingIcon
            .removeClass('dashicons-chart-bar dashicons-arrow-down-alt')
            .addClass('dashicons-chart-pie');
        $profitLabel.text('Break-even Result');
        $marginLabel.text('Margin');
        $markupLabel.text('Markup');
    }

    $('#esfw-profit-live-value').text(currency + Math.abs(profit).toFixed(decimals));
    $('#esfw-profit-margin-value').text(profitMargin.toFixed(2) + '%');
    $('#esfw-profit-markup-value').text(markup.toFixed(2) + '%');
    $preview.find('.esfw-profit-preview-value').css('color', '#18181b');
}

    // Recalculate whenever cost or selling prices change.
    $(document).on(
        'input change',
        '#_esfw_cost_price, #_regular_price, #_sale_price, #_tax_status, #_tax_class',
        esfwUpdateProfitPreview
    );

    // Show the initial preview when the product edit page loads.
    esfwUpdateProfitPreview();
    // Format the cost price field using the Cost Decimals setting.
    $(document).on('blur', '#_esfw_cost_price', function () {
        var $preview = $('#esfw-profit-live-preview');
        var decimals = parseInt($preview.attr('data-decimals'), 10);
        var value = parseFloat($(this).val());

        if (isNaN(decimals) || isNaN(value)) {
            return;
        }

        $(this).val(value.toFixed(decimals));
    });
    /* ------------------------------------------------------------------
     * Variation Profit Preview
     * One box under the cost field of every variation.
     * ------------------------------------------------------------------ */

    function esfwVarTaxRate($box, $item) {
        var rates = $box.data('tax-rates');

        if (!rates || typeof rates !== 'object') {
            return 0;
        }

        // Tax status is a setting of the parent product.
        if ($('#_tax_status').length && $('#_tax_status').val() !== 'taxable') {
            return 0;
        }

        // "Same as parent" uses the parent product's tax class.
        var taxClass = $item.find('select.variable_tax_class').val();

        if (!taxClass || taxClass === 'parent') {
            taxClass = $('#_tax_class').val() || '';
        }

        return parseFloat(rates[taxClass]) || 0;
    }

    function esfwUpdateVariationPreview($item) {
        var $box = $item.find('.esfw-variation-profit-preview');

        if (!$box.length) {
            return;
        }

        var costValue = $.trim($item.find('input[name^="esfw_variation_cost_price["]').val());

        $box.toggle(costValue !== '');

        if (costValue === '') {
            return;
        }

        var cost = parseFloat(costValue) || 0;
        var regularPrice = parseFloat($item.find('input[name^="variable_regular_price["]').val()) || 0;
        var salePrice = parseFloat($item.find('input[name^="variable_sale_price["]').val()) || 0;
        var price = salePrice > 0 ? salePrice : regularPrice;

        var method = $box.attr('data-price-method') || 'excluding_tax';
        var enteredWithTax = $box.attr('data-prices-include-tax') === 'yes';
        var rate = esfwVarTaxRate($box, $item);

        var priceIncl = enteredWithTax ? price : price * (1 + rate);
        var priceExcl = enteredWithTax ? price / (1 + rate) : price;

        var sellingPrice = price;
        var usedCost = cost;

        if (method === 'including_tax') {
            sellingPrice = priceIncl;
            usedCost = cost * (1 + rate);
        } else {
            sellingPrice = priceExcl;
        }

        var decimals = parseInt($box.attr('data-decimals'), 10);

        if (isNaN(decimals)) {
            decimals = 2;
        }

        var profit = sellingPrice - usedCost;
        var markup = usedCost > 0 ? (profit / usedCost) * 100 : 0;
        var margin = sellingPrice > 0 ? (profit / sellingPrice) * 100 : 0;
        var currency = $box.attr('data-currency') || '';

        var $heading = $box.find('.esfw-profit-preview-heading strong');
        var $icon = $box.find('.esfw-profit-preview-heading > .dashicons');
        var $profitLabel = $box.find('.esfw-profit-preview-profit .esfw-profit-preview-label');
        var $marginLabel = $box.find('.esfw-profit-preview-margin .esfw-profit-preview-label');
        var $markupLabel = $box.find('.esfw-profit-preview-markup .esfw-profit-preview-label');

        if (profit > 0) {
            $heading.text('Profitability Overview');
            $icon.removeClass('dashicons-arrow-down-alt dashicons-chart-pie').addClass('dashicons-chart-bar');
            $profitLabel.text('Profit');
            $marginLabel.text('Profit Margin');
            $markupLabel.text('Markup');
        } else if (profit < 0) {
            $heading.text('Loss Overview');
            $icon.removeClass('dashicons-chart-bar dashicons-chart-pie').addClass('dashicons-arrow-down-alt');
            $profitLabel.text('Loss');
            $marginLabel.text('Loss Margin');
            $markupLabel.text('Loss Markup');
        } else {
            $heading.text('Break-even Overview');
            $icon.removeClass('dashicons-chart-bar dashicons-arrow-down-alt').addClass('dashicons-chart-pie');
            $profitLabel.text('Break-even Result');
            $marginLabel.text('Margin');
            $markupLabel.text('Markup');
        }

        $box.find('.esfw-v-profit').text(currency + Math.abs(profit).toFixed(decimals));
        $box.find('.esfw-v-margin').text(margin.toFixed(2) + '%');
        $box.find('.esfw-v-markup').text(markup.toFixed(2) + '%');
    }

    function esfwUpdateAllVariationPreviews() {
        $('.woocommerce_variation').each(function () {
            esfwUpdateVariationPreview($(this));
        });
    }

    // Typing in a variation's cost, price, sale price or tax class.
    $(document).on(
        'input change',
        '.woocommerce_variation input[name^="esfw_variation_cost_price["], ' +
        '.woocommerce_variation input[name^="variable_regular_price["], ' +
        '.woocommerce_variation input[name^="variable_sale_price["], ' +
        '.woocommerce_variation select.variable_tax_class',
        function () {
            esfwUpdateVariationPreview($(this).closest('.woocommerce_variation'));
        }
    );

    // Parent tax settings affect every variation.
    $(document).on('change', '#_tax_status, #_tax_class', esfwUpdateAllVariationPreviews);

    // Variations are loaded with AJAX, so fill the boxes when they arrive.
    $(document).on(
        'woocommerce_variations_loaded woocommerce_variations_added',
        esfwUpdateAllVariationPreviews
    );

    esfwUpdateAllVariationPreviews();
});
/**
 * Stock Management settings.
 *
 * Works like the Profit HTML Template placeholders:
 *  - the options show only while "Add Stock" is on,
 *  - the placeholders show when the expression field has the cursor,
 *  - a click inserts the placeholder at the cursor, only once.
 */
jQuery(function ($) {
    'use strict';

    var stockExpressionSelector = '#esfw-stock-cost-expression';
    var stockPlaceholderSelector = '.esfw-stock-placeholder';
    var stockPlaceholderAreaSelector = '.esfw-stock-placeholders';

    // Add Stock on / off: show or hide the options below it.
    function toggleStockOptions() {
        $('.esfw-stock-options').toggle($('#esfw-enable-stock-management').is(':checked'));
    }

    $(document).on('change', '#esfw-enable-stock-management', toggleStockOptions);
    toggleStockOptions();

    // Show placeholders when the expression field receives focus.
    $(document).on('focusin', stockExpressionSelector, function () {
        $(this)
            .closest('.esfw-cost-setting-row')
            .find(stockPlaceholderAreaSelector)
            .stop(true, true)
            .css('display', 'flex');
    });

    // Hide placeholders when focus leaves the expression area.
    $(document).on('focusout', stockExpressionSelector, function () {
        var field = this;

        window.setTimeout(function () {
            var $row = $(field).closest('.esfw-cost-setting-row');

            if (!$row.find(':focus').length) {
                $row.find(stockPlaceholderAreaSelector).stop(true, true).hide();
            }
        }, 0);
    });

    // Keep focus on the input while clicking a placeholder.
    $(document).on('mousedown', stockPlaceholderSelector, function (event) {
        event.preventDefault();
    });

    // Insert a placeholder at the cursor position.
    $(document).on('click', stockPlaceholderSelector, function (event) {
        event.preventDefault();

        var field = document.querySelector(stockExpressionSelector);
        var parameter = this.getAttribute('data-parameter');

        if (!field || !parameter) {
            return;
        }

        var currentValue = field.value;
        var start = field.selectionStart;
        var end = field.selectionEnd;

        // Remove the selected text from the duplicate check,
        // because inserting will replace that selection.
        var remainingValue =
            currentValue.substring(0, start) +
            currentValue.substring(end);

        // Do not allow this placeholder to be added more than once.
        if (remainingValue.includes(parameter)) {
            field.focus();
            field.setSelectionRange(start, start);
            return;
        }

        // Insert at the cursor or replace the selected text.
        field.value =
            currentValue.substring(0, start) +
            parameter +
            currentValue.substring(end);

        field.focus();

        var cursorPosition = start + parameter.length;

        field.setSelectionRange(cursorPosition, cursorPosition);

        // Notify other scripts about the updated value.
        $(field).trigger('input').trigger('change');

        // Keep the placeholder area visible while editing.
        $(field)
            .closest('.esfw-cost-setting-row')
            .find(stockPlaceholderAreaSelector)
            .css('display', 'flex');
    });
});

/**
 * Cost Price in Quick Edit and Bulk Edit (Products > All Products).
 */
jQuery(function ($) {
    'use strict';

    /* ---------- Quick Edit: fill the field when the panel opens ---------- */
    if (typeof window.inlineEditPost !== 'undefined') {
        var originalEdit = window.inlineEditPost.edit;

        window.inlineEditPost.edit = function (id) {
            // Run WordPress / WooCommerce first.
            originalEdit.apply(this, arguments);

            var postId = 0;

            if (typeof id === 'object') {
                postId = parseInt(this.getId(id), 10);
            } else {
                postId = parseInt(id, 10);
            }

            if (!postId) {
                return;
            }

            var $data  = $('#esfw_inline_' + postId);
            var $field = $('#edit-' + postId).find('.esfw-quick-cost');
            var $input = $field.find('input');

            if (!$field.length) {
                return;
            }

            // No data, or a variable product without "replace": hide the field and
            // disable it, so it is not sent and the cost stays untouched.
            if (
                !$data.length ||
                ('variable' === $data.attr('data-type') && 'yes' !== $data.attr('data-replace'))
            ) {
                $field.hide();
                $input.prop('disabled', true).val('');
                return;
            }

            $field.show();
            $input.prop('disabled', false).val($data.attr('data-cost') || '');
        };
    }

    /* ---------- Bulk Edit: show the value box only when an operation is chosen ---------- */
    $(document).on('change', '.esfw-bulk-cost-op', function () {
        var $group = $(this).closest('.esfw-bulk-cost');
        var $value = $group.find('.esfw-bulk-cost-value');

        if ('' === $(this).val()) {
            $value.hide().find('input').val('');
        } else {
            $value.show();
        }
    });
});


/**
 * WooCommerce > Analytics: Cost, Profit and Margin.
 *
 *  - Orders, Products, Categories and Revenue tables get 3 extra columns.
 *  - Revenue, Orders, Products and Categories reports get Cost and Profit
 *    summary cards (clicking a card shows its graph).
 *
 * Runs only on the WooCommerce Analytics screens (esfwAnalytics is set there).
 */
(function () {
    'use strict';

    if (
        typeof window.wp === 'undefined' ||
        !window.wp.hooks ||
        !window.wp.i18n ||
        typeof window.esfwAnalytics === 'undefined'
    ) {
        return;
    }

    var __ = window.wp.i18n.__;
    var settings = window.esfwAnalytics;
    var domain = 'elevatestore-for-woocommerce';

    // Currency symbols can arrive as HTML entities (e.g. &#8377;), so decode them.
    function decodeEntities(text) {
        var box = document.createElement('textarea');
        box.innerHTML = text;
        return box.value;
    }

    // Format money using the store currency settings from WooCommerce.
    function formatMoney(amount) {
        var c = (window.wcSettings && window.wcSettings.currency) || {};
        var precision = typeof c.precision === 'number' ? c.precision : 2;
        var decimal = c.decimalSeparator || '.';
        var thousand = c.thousandSeparator || ',';
        var symbol = decodeEntities(c.symbol || '');
        var position = c.symbolPosition || 'left';

        var negative = amount < 0;
        var parts = Math.abs(amount).toFixed(precision).split('.');
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, thousand);

        var number = parts.join(decimal);
        var text;

        if ('right' === position) {
            text = number + symbol;
        } else if ('right_space' === position) {
            text = number + ' ' + symbol;
        } else if ('left_space' === position) {
            text = symbol + ' ' + number;
        } else {
            text = symbol + number;
        }

        return (negative ? '-' : '') + text;
    }

    function formatPercent(value) {
        return value.toFixed(2) + '%';
    }

    /**
     * Add the Cost, Profit and Margin columns to one report table.
     *
     * @param {Object}   tableData Data from the woocommerce_admin_report_table filter.
     * @param {Function} getFigures Gets { sales, cost, profit } from one item of the report.
     */
       function addColumns(tableData, getFigures) {
        if (!Array.isArray(tableData.headers) || !Array.isArray(tableData.rows)) {
            return tableData;
        }

        // Do not add the columns twice.
        var alreadyAdded = tableData.headers.some(function (header) {
            return 'esfw_cost' === header.key;
        });

        if (alreadyAdded) {
            return tableData;
        }

        // IMPORTANT: the headers are added even while the table has no data yet
        // (loading). WooCommerce decides which columns are shown only once, when the
        // table is first drawn. If the headers came later, the columns would stay hidden.
        tableData.headers = tableData.headers.concat([
            { label: __('Cost', domain), key: 'esfw_cost', isNumeric: true },
            { label: __('Profit', domain), key: 'esfw_profit', isNumeric: true },
            { label: __('Margin', domain), key: 'esfw_margin', isNumeric: true }
        ]);

        var items = tableData.items && Array.isArray(tableData.items.data) ? tableData.items.data : [];

        tableData.rows = tableData.rows.map(function (row, index) {
            var f = getFigures(items[index] || {});
            var margin = 0 !== f.sales ? (f.profit / f.sales) * 100 : 0;

            return row.concat([
                { display: formatMoney(f.cost), value: f.cost },
                { display: formatMoney(f.profit), value: f.profit },
                { display: formatPercent(margin), value: margin }
            ]);
        });

        return tableData;
    }
        /**
     * Add Cost, Profit and Margin totals to the line under the table.
     * The totals come from the same request that gives the other footer numbers.
     */
    function addSummary(tableData) {
        var totals = tableData.totals || {};

        if (!Array.isArray(tableData.summary) || 'undefined' === typeof totals.esfw_cost) {
            return;
        }

        var alreadyAdded = tableData.summary.some(function (item) {
            return item && 'esfw_summary' === item.key;
        });

        if (alreadyAdded) {
            return;
        }

        var sales = parseFloat(totals.net_revenue) || 0;
        var cost = parseFloat(totals.esfw_cost) || 0;
        var profit = parseFloat(totals.esfw_profit) || 0;
        var margin = 0 !== sales ? (profit / sales) * 100 : 0;

        tableData.summary = tableData.summary.concat([
            { key: 'esfw_summary', label: __('Cost', domain), value: formatMoney(cost) },
            { key: 'esfw_summary', label: __('Profit', domain), value: formatMoney(profit) },
            { key: 'esfw_summary', label: __('Margin', domain), value: formatPercent(margin) }
        ]);
    }

    function num(value) {
        return parseFloat(value) || 0;
    }

    // Which table gets its figures from where.
    var tables = {
        // Order meta, sent by PHP with every order row.
        orders: {
            on: settings.ordersColumns,
            figures: function (item) {
                return { sales: num(item.net_total), cost: num(item.esfw_cost), profit: num(item.esfw_profit) };
            }
        },
        products: {
            on: settings.productsColumns,
            figures: function (item) {
                return { sales: num(item.net_revenue), cost: num(item.esfw_cost), profit: num(item.esfw_profit) };
            }
        },
        categories: {
            on: settings.categoriesColumns,
            figures: function (item) {
                return { sales: num(item.net_revenue), cost: num(item.esfw_cost), profit: num(item.esfw_profit) };
            }
        },
        // Revenue rows are time intervals (one row per day/week/month): the numbers are in "subtotals".
        revenue: {
            on: settings.revenueColumns,
            figures: function (item) {
                var s = item.subtotals || item;
                return { sales: num(s.net_revenue), cost: num(s.esfw_cost), profit: num(s.esfw_profit) };
            }
        }
    };

    window.wp.hooks.addFilter(
        'woocommerce_admin_report_table',
        'elevatestore-cost-price/tables',
        function (tableData) {
            if (!tableData || !tableData.endpoint || !tables[tableData.endpoint]) {
                return tableData;
            }

            var table = tables[tableData.endpoint];

            if (!table.on) {
                return tableData;
            }

            tableData = addColumns(tableData, table.figures);
            addSummary(tableData);

            return tableData;

        }
    );

    /**
     * Summary cards and graphs: add Cost and Profit to the "charts" of each report.
     * (In WooCommerce every summary card is also a graph.)
     */
    if (settings.cards) {
        var chartFilters = [
            'woocommerce_admin_revenue_report_charts',
            'woocommerce_admin_orders_report_charts',
            'woocommerce_admin_products_report_charts',
            'woocommerce_admin_categories_report_charts'
        ];

        chartFilters.forEach(function (filterName) {
            window.wp.hooks.addFilter(
                filterName,
                'elevatestore-cost-price/charts',
                function (charts) {
                    var exists = charts.some(function (chart) {
                        return 'esfw_cost' === chart.key;
                    });

                    if (exists) {
                        return charts;
                    }

                    return charts.concat([
                        {
                            key: 'esfw_cost',
                            label: __('Cost', domain),
                            type: 'currency',
                            isReverseTrend: true
                        },
                        {
                            key: 'esfw_profit',
                            label: __('Profit', domain),
                            type: 'currency',
                            isReverseTrend: false
                        }
                    ]);
                }
            );
        });
    }
})();
jQuery(function ($) {
    var $box = $('#esfw-add-stock');

    if (!$box.length) {
        return;
    }

    function toggleStockBox() {
        var isSimple = 'simple' === $('#product-type').val();
        var managing = $('#_manage_stock').is(':checked');

        $box.toggle(isSimple);
        $box.find('.esfw-add-stock-hint').toggle(!managing);
        $box.find('input').prop('disabled', !managing);
    }

    $('#product-type, #_manage_stock').on('change', toggleStockBox);
    toggleStockBox();
});
jQuery(function ($) {
    $(document).on('click', '.esfw-as-delete', function () {
        var $button = $(this);
        var $box = $button.closest('.esfw-as-history');

        if (!window.confirm('Delete this history line? The stock and cost will not change.')) {
            return;
        }

        $button.prop('disabled', true);

        $.post(window.ajaxurl, {
            action: 'esfw_stock_delete_history',
            nonce: $box.attr('data-nonce'),
            post_id: $box.attr('data-post'),
            key: $button.attr('data-key'),
            time: $button.attr('data-time')
        })
            .done(function (response) {
                if (response && response.success) {
                    $button.closest('tr').remove();
                } else {
                    $button.prop('disabled', false);
                    window.alert('Could not delete this line. Please refresh the page.');
                }
            })
            .fail(function () {
                $button.prop('disabled', false);
                window.alert('Could not delete this line. Please refresh the page.');
            });
    });
});
/**
 * Add stock: cost formula calculator.
 *  - Settings page: checks the formula while it is typed and stops a wrong one from being saved.
 *  - Product page: shows the new Cost Price while typing and explains it in the tooltip.
 */
jQuery(function ($) {
    'use strict';

    var sample = {
        '%stock_prev%': 10,
        '%cost_prev%': 100,
        '%stock%': 5,
        '%cost%': 120,
        '%stock_new%': 15
    };

    // Calculate the expression with a small reader. Nothing is executed.
    function evaluate(expression, values) {
        var text = expression;

        Object.keys(values).forEach(function (placeholder) {
            text = text.split(placeholder).join('(' + values[placeholder].toFixed(8) + ')');
        });

        text = text.replace(/\s+/g, '');

        if ('' === text || !/^[0-9.+\-*\/()]+$/.test(text)) {
            return null;
        }

        var pos = 0;

        function readFactor() {
            if (pos >= text.length) {
                return null;
            }

            var char = text.charAt(pos);

            if ('-' === char || '+' === char) {
                pos++;
                var signed = readFactor();

                if (null === signed) {
                    return null;
                }

                return '-' === char ? -signed : signed;
            }

            if ('(' === char) {
                pos++;
                var inner = readSum();

                if (null === inner || ')' !== text.charAt(pos)) {
                    return null;
                }

                pos++;

                return inner;
            }

            var match = /^(\d+(?:\.\d+)?|\.\d+)/.exec(text.slice(pos));

            if (!match) {
                return null;
            }

            pos += match[1].length;

            return parseFloat(match[1]);
        }

        function readProduct() {
            var left = readFactor();

            while (null !== left && pos < text.length && ('*' === text.charAt(pos) || '/' === text.charAt(pos))) {
                var sign = text.charAt(pos++);
                var right = readFactor();

                if (null === right || ('/' === sign && 0 === right)) {
                    return null;
                }

                left = '*' === sign ? left * right : left / right;
            }

            return left;
        }

        function readSum() {
            var left = readProduct();

            while (null !== left && pos < text.length && ('+' === text.charAt(pos) || '-' === text.charAt(pos))) {
                var sign = text.charAt(pos++);
                var right = readProduct();

                if (null === right) {
                    return null;
                }

                left = '+' === sign ? left + right : left - right;
            }

            return left;
        }

        var result = readSum();

        if (null === result || pos !== text.length || !isFinite(result)) {
            return null;
        }

        return result;
    }

    // 12.5 instead of 12.5000 (used when the numbers are shown in the tooltip).
    function plain(number) {
        return String(parseFloat(number.toFixed(4)));
    }

    // The formula with the real numbers written in it.
    function fill(expression, values) {
        var text = expression;

        Object.keys(values).forEach(function (placeholder) {
            text = text.split(placeholder).join(plain(values[placeholder]));
        });

        return $.trim(text.replace(/\s+/g, ' '));
    }

    /* ---------------------------------------------------------------
     * Settings page: check the formula.
     * ------------------------------------------------------------- */
    var $expression = $('#esfw-stock-cost-expression');

    if ($expression.length) {
        var $message = $('<p></p>').css({ margin: '8px 0 0', fontSize: '12px' });

        $expression.closest('.esfw-cost-setting-row').append($message);

        var checkExpression = function () {
            var value = $.trim($expression.val());

            if ('' === value) {
                $message.hide();
                return true;
            }

            var result = evaluate(value, sample);

            if (null === result || result < 0) {
                $message
                    .text('This formula is not valid. Check the brackets ( ), the placeholders and the + - * / signs. It will not be saved.')
                    .css('color', '#b32d2e')
                    .show();

                return false;
            }

            $message
                .text('Example: 10 in stock at 100, adding 5 at 120, gives a Cost Price of ' + result.toFixed(2) + '.')
                .css('color', '#50575e')
                .show();

            return true;
        };

        $expression.on('input change blur', checkExpression);
        checkExpression();

        $expression.closest('form').on('submit', function (event) {
            if ($expression.is(':visible') && !checkExpression()) {
                event.preventDefault();
                $expression.trigger('focus');
            }
        });
    }

    /* ---------------------------------------------------------------
     * Product page: show the new Cost Price while typing.
     * ------------------------------------------------------------- */
    var $config = $('#esfw-add-stock .esfw-as-config');
    var $costField = $('#_esfw_cost_price');

    if (!$config.length || !$costField.length) {
        return;
    }

    // Cost Price as it was saved when the page opened.
    var originalCost = $.trim($costField.val());
    var defaultTip = $config.attr('data-tip') || '';
    var lastAuto = null;

    // Change the text of the (?) help icon next to the Cost Price field.
    function setTip(text) {
        var $tip = $costField.closest('.form-field').find('.woocommerce-help-tip');

        if (!$tip.length || 'function' !== typeof $.fn.tipTip || '' === text) {
            return;
        }

        $tip.off('mouseenter mouseleave').tipTip({
            content: $('<div></div>').text(text).html(),
            fadeIn: 50,
            fadeOut: 50,
            delay: 200,
            keepAlive: true
        });
    }

    // Put the saved cost and the normal tooltip back.
    function restore() {
        if (null !== lastAuto) {
            if ($costField.val() === lastAuto) {
                $costField.val(originalCost).trigger('input');
            }

            setTip(defaultTip);
        }

        lastAuto = null;
    }

    function update() {
        var qty = parseFloat($('#_esfw_add_stock_qty').val());
        var buyRaw = $.trim($('#_esfw_add_stock_cost').val());
        var buyCost = parseFloat(buyRaw);

        if (!(qty > 0) || '' === buyRaw || isNaN(buyCost) || buyCost < 0) {
            restore();
            return;
        }

        var decimals = parseInt($config.attr('data-decimals'), 10);

        if (isNaN(decimals)) {
            decimals = 2;
        }

        var prevStock = Math.max(0, parseFloat($('#_stock').val()) || 0);
        var result;
        var tip;

        if (prevStock <= 0) {
            // Nothing in stock before: the new cost is the cost of the new units.
            result = buyCost;
            tip = 'There was no stock before, so the Cost Price is the cost of the new units: ' + plain(buyCost);
        } else {
            var prevCost = parseFloat(originalCost);

            if ('' === originalCost || isNaN(prevCost)) {
                if ('zero' !== $config.attr('data-empty')) {
                    restore();
                    return;
                }

                prevCost = 0;
            }

            var values = {
                '%stock_prev%': prevStock,
                '%cost_prev%': prevCost,
                '%stock%': qty,
                '%cost%': buyCost,
                '%stock_new%': prevStock + qty
            };

            var expression = $config.attr('data-expression') || '';

            result = evaluate(expression, values);

            if (null === result || result < 0) {
                restore();
                return;
            }

            tip = ($config.attr('data-label') || 'Formula') + ': ' + fill(expression, values) + ' = ' + plain(result);
        }

        lastAuto = result.toFixed(decimals);
        $costField.val(lastAuto).trigger('input');
        setTip(tip);
    }

    $(document).on('input change', '#_esfw_add_stock_qty, #_esfw_add_stock_cost, #_stock', update);
});
