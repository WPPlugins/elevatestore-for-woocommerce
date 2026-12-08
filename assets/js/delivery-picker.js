 jQuery(function ($) {

    /*
     * Show / hide Delivery Date settings.
     * Master toggle itself always remains visible.
     */
    function esfwToggleDeliveryDateSettings() {

        var $deliveryToggle = $('#esfw-delivery-date-enabled');

        if (!$deliveryToggle.length) {
            return;
        }

        var enabled = $deliveryToggle.is(':checked');

        /*
         * These settings are inside the same card as
         * the Enable Delivery Date toggle.
         * Hide only these items, not the whole card.
         */
        var $dateFormat = $('.esfw-date-format-item');

        var $deliveryCalculation = $('.esfw-delivery-config')
            .first()
            .find('.esfw-delivery-calculation-row');

        var $deliveryWeekdays = $('.esfw-delivery-config')
            .first()
            .find('.esfw-disabled-weekdays-row');

        /*
         * Other Delivery Date cards.
         */
        var $dateChangeCard = $('.esfw-date-change-card');

        var $quickDeliveryCard = $('#esfw-quick-delivery')
            .closest('.esfw-display-card');

        var $deliveryTimeCard = $('#esfw-custom-delivery-time')
            .closest('.esfw-display-card');

        if (enabled) {

            $dateFormat.show();
            $deliveryCalculation.show();
            $deliveryWeekdays.show();

            $dateChangeCard.show();
            $quickDeliveryCard.show();
            $deliveryTimeCard.show();

        } else {

            $dateFormat.hide();
            $deliveryCalculation.hide();
            $deliveryWeekdays.hide();

            $dateChangeCard.hide();
            $quickDeliveryCard.hide();
            $deliveryTimeCard.hide();
        }
    }


    /*
     * Show / hide Pickup Date settings.
     * Pickup toggle itself always remains visible.
     */
    function esfwTogglePickupDateSettings() {

        var $pickupToggle = $('#esfw-pickup-enabled');

        if (!$pickupToggle.length) {
            return;
        }

        var enabled = $pickupToggle.is(':checked');

        /*
         * Pickup Date card.
         */
        var $pickupCard = $('.esfw-pickup-config').first();

        /*
         * Hide only settings inside the Pickup Date card.
         * Keep Enable Pickup Date & Time visible.
         */
        var $pickupLocation = $pickupCard
            .find('.esfw-pickup-location-item');

        var $pickupDateFormat = $pickupCard
            .find('.esfw-date-format-item');

        var $pickupCalculation = $pickupCard
            .find('.esfw-delivery-calculation-row');

        var $pickupWeekdays = $pickupCard
            .find('.esfw-disabled-weekdays-row');

        /*
         * Pickup Time card.
         */
        var $pickupTimeCard = $('#esfw-pickup-custom-time')
            .closest('.esfw-display-card');

        if (enabled) {

            $pickupLocation.show();
            $pickupDateFormat.show();
            $pickupCalculation.show();
            $pickupWeekdays.show();

            $pickupTimeCard.show();

        } else {

            $pickupLocation.hide();
            $pickupDateFormat.hide();
            $pickupCalculation.hide();
            $pickupWeekdays.hide();

            $pickupTimeCard.hide();
        }
    }


    /*
     * Delivery Date toggle.
     */
    $(document).on(
        'change.esfwDeliveryDateMaster',
        '#esfw-delivery-date-enabled',
        function () {
            esfwToggleDeliveryDateSettings();
        }
    );


    /*
     * Pickup Date toggle.
     */
    $(document).on(
        'change.esfwPickupDateMaster',
        '#esfw-pickup-enabled',
        function () {
            esfwTogglePickupDateSettings();
        }
    );


    /*
     * Run on page load.
     */
    esfwToggleDeliveryDateSettings();
    esfwTogglePickupDateSettings();

});


/*
 * Show or hide date change options.
 */
jQuery(function ($) {
    function esfwToggleDateChangeOptions() {
        if ($('#esfw-allow-delivery-date-change').is(':checked')) {
            $('.esfw-date-change-limits').show();
        } else {
            $('.esfw-date-change-limits').hide();
        }
    }

    $('#esfw-allow-delivery-date-change').on('change', esfwToggleDateChangeOptions);
    esfwToggleDateChangeOptions();
});

/*
 * Show or hide Delivery Time fields.
 */
jQuery(function ($) {

    function esfwToggleDeliveryTimeSettings() {

        var $toggle = $('#esfw-custom-delivery-time');
        var $timeRange = $('.esfw-custom-time-range');

        if (!$toggle.length || !$timeRange.length) {
            return;
        }

        var enabled = $toggle.is(':checked');

        if (enabled) {

            $timeRange[0].style.setProperty(
                'display',
                'flex',
                'important'
            );

            $timeRange.find(':input').prop('disabled', false);

        } else {

            $timeRange[0].style.setProperty(
                'display',
                'none',
                'important'
            );

            $timeRange.find(':input').prop('disabled', true);
        }
    }

    /* Run when Add Time toggle changes. */
    $(document).on(
        'change.esfwDeliveryTimeSettings',
        '#esfw-custom-delivery-time',
        function () {
            esfwToggleDeliveryTimeSettings();
        }
    );

    /* Set the correct state when the page loads. */
    esfwToggleDeliveryTimeSettings();

});

/*
 * Add Delivery/Pickup section near the Shipping Address.
 */
document.addEventListener('DOMContentLoaded', function () {
    function esfwFindShippingAddressTarget() {
        var headingSelectors = [
            'h2',
            'h3',
            '.wc-block-components-checkout-step__title',
            '.wc-block-components-checkout-step__heading'
        ].join(',');

        var headings = document.querySelectorAll(headingSelectors);
        var i, heading, text;

        for (i = 0; i < headings.length; i++) {
            heading = headings[i];
            text = heading.textContent.replace(/\s+/g, ' ').trim().toLowerCase();

            if (text === 'shipping address' && heading.offsetParent !== null) {
                return heading;
            }
        }

        for (i = 0; i < headings.length; i++) {
            heading = headings[i];
            text = heading.textContent.replace(/\s+/g, ' ').trim().toLowerCase();

            if (text.indexOf('shipping address') !== -1 && heading.offsetParent !== null) {
                return heading;
            }
        }

        var candidateSelectors = [
            '.wc-block-components-address-form',
            '.wc-block-components-shipping-address',
            '.wc-block-checkout__shipping-fields'
        ].join(',');

        var candidates = document.querySelectorAll(candidateSelectors);

        for (i = 0; i < candidates.length; i++) {
            var candidate = candidates[i];

            if (candidate.offsetParent === null) {
                continue;
            }

            if (candidate.closest(
                '.wc-block-checkout__contact-fields,' +
                '.wc-block-components-checkout-step--contact-information'
            )) {
                continue;
            }

            return candidate;
        }

        return document.getElementById('shipping') ||
            document.querySelector('.woocommerce-shipping-fields');
    }

    function esfwInsertDeliveryDateTime() {
        if (!document.body.classList.contains('woocommerce-checkout')) {
            return;
        }

        var template = document.getElementById(
            'esfw-checkout-delivery-datetime-template'
        );

        if (!template) {
            return;
        }

        var existingBlock = document.getElementById(
            'esfw-checkout-delivery-datetime'
        );

        if (existingBlock) {
            return;
        }

        var target = esfwFindShippingAddressTarget();

        if (!target || !target.parentNode) {
            return;
        }

        var block = template.cloneNode(true);

        block.id = 'esfw-checkout-delivery-datetime';
        block.classList.remove('esfw-checkout-datetime-template');
        block.removeAttribute('data-template');
        block.style.display = 'block';
        block.style.marginBottom = '20px';

        target.parentNode.insertBefore(block, target);
        jQuery(document).trigger('esfw_delivery_datetime_inserted');
    }

    esfwInsertDeliveryDateTime();

    if (typeof MutationObserver !== 'undefined') {
        var observer = new MutationObserver(function () {
            esfwInsertDeliveryDateTime();
        });

        observer.observe(document.body, {
            childList: true,
            subtree: true
        });
    }
});

/*
 * Handle the delivery and pickup date calendar.
 */
document.addEventListener('DOMContentLoaded', function () {
    var MONTH_NAMES = [
        'January', 'February', 'March', 'April', 'May', 'June',
        'July', 'August', 'September', 'October', 'November', 'December'
    ];

    function esfwParseYmd(str) {
        if (!str) {
            return null;
        }

        var parts = str.split('-');

        if (parts.length !== 3) {
            return null;
        }

        return new Date(
            parseInt(parts[0], 10),
            parseInt(parts[1], 10) - 1,
            parseInt(parts[2], 10)
        );
    }

    function esfwFormatYmd(date) {
        var year = date.getFullYear();
        var month = ('0' + (date.getMonth() + 1)).slice(-2);
        var day = ('0' + date.getDate()).slice(-2);

        return year + '-' + month + '-' + day;
    }

    function esfwOpenDeliveryDateCalendar(modal) {
        modal.style.display = 'flex';

        var oldError = modal.querySelector('.esfw-delivery-date-error');
        if (oldError) {
            oldError.style.display = 'none';
        }

        var minDate = esfwParseYmd(modal.dataset.minDate);
        var maxDate = esfwParseYmd(modal.dataset.maxDate);

        var disabledWeekdays = (modal.dataset.disabledWeekdays || '')
            .split(',')
            .map(function (day) {
                return parseInt(day, 10);
            })
            .filter(function (day) {
                return !isNaN(day);
            });

        var currentDate = modal.dataset.currentDate || '';
        var calculatedDate = modal.dataset.calculatedDate || '';
        var quickDeliveryPrices = {};

        try {
            quickDeliveryPrices = JSON.parse(
                modal.dataset.quickDeliveryPrices || '{}'
            );
        } catch (error) {
            quickDeliveryPrices = {};
        }

        /*
         * Keep Quick Delivery date separate from normal delivery date.
         */
        var quickChoiceYes = document.querySelector(
            '.esfw-quick-delivery-question input[name="esfw_quick_delivery_choice"][value="yes"]:checked'
        );

        var selected = currentDate || null;

        if (quickChoiceYes && calculatedDate && currentDate !== calculatedDate) {
            selected = calculatedDate;
        }

        function isDisabled(date) {
            /*
             * Disable dates outside the allowed range and disabled weekdays.
             */
            if (minDate && date < minDate) {
                return true;
            }

            if (maxDate && date > maxDate) {
                return true;
            }

            if (disabledWeekdays.indexOf(date.getDay()) !== -1) {
                return true;
            }

            return false;
        }

        /*
         * Find the first date that the customer can select.
         */
        function findFirstAvailableDate() {
            var start = minDate || esfwParseYmd(calculatedDate) || new Date();
            var end = maxDate || new Date(
                start.getFullYear(),
                start.getMonth(),
                start.getDate() + 366
            );

            if (start > end) {
                return null;
            }

            var cursor = new Date(
                start.getFullYear(),
                start.getMonth(),
                start.getDate()
            );

            while (cursor <= end) {
                if (!isDisabled(cursor)) {
                    return esfwFormatYmd(cursor);
                }

                cursor.setDate(cursor.getDate() + 1);
            }

            return null;
        }

        var selectedDateObject = selected ? esfwParseYmd(selected) : null;

        if (!selectedDateObject || isDisabled(selectedDateObject)) {
            selected = findFirstAvailableDate();
        }

        var viewDate = selected
            ? esfwParseYmd(selected)
            : minDate;

        if (!viewDate) {
            viewDate = new Date();
        }

        var viewMonth = viewDate.getMonth();
        var viewYear = viewDate.getFullYear();

        var monthLabel = modal.querySelector('.esfw-cal-month-label');
        var grid = modal.querySelector('.esfw-delivery-date-calendar-grid');
        var errorEl = modal.querySelector('.esfw-delivery-date-error');
        var applyBtn = modal.querySelector('.esfw-cal-apply-btn');
        var cancelBtn = modal.querySelector('.esfw-cal-cancel-btn');
        var prevBtn = modal.querySelector('.esfw-cal-prev');
        var nextBtn = modal.querySelector('.esfw-cal-next');

        if (!grid || !applyBtn || !cancelBtn || !prevBtn || !nextBtn) {
            return;
        }

        function renderGrid() {
            grid.innerHTML = '';

            if (errorEl) {
                errorEl.style.display = 'none';
            }

            monthLabel.textContent =
                MONTH_NAMES[viewMonth] + ' ' + viewYear;

            var firstOfMonth = new Date(viewYear, viewMonth, 1);
            var startOffset = firstOfMonth.getDay();
            var daysInMonth = new Date(
                viewYear,
                viewMonth + 1,
                0
            ).getDate();

            for (var i = 0; i < startOffset; i++) {
                var empty = document.createElement('div');
                empty.className = 'esfw-cal-day esfw-cal-day-empty';
                grid.appendChild(empty);
            }

            for (var day = 1; day <= daysInMonth; day++) {
                var date = new Date(viewYear, viewMonth, day);
                var ymd = esfwFormatYmd(date);

                var cell = document.createElement('div');
                cell.className = 'esfw-cal-day';
                cell.dataset.date = ymd;

                var dayNumber = document.createElement('span');
                dayNumber.className = 'esfw-cal-day-number';
                dayNumber.textContent = day;
                cell.appendChild(dayNumber);

                if (calculatedDate && ymd === calculatedDate) {
                    cell.classList.add('esfw-cal-day-calculated');
                    cell.title =
                        (typeof esfwFrontendL10n !== 'undefined' &&
                            esfwFrontendL10n.calculatedDateTooltip) ||
                        'Your estimated delivery date';
                }

                if (!selected && ymd === currentDate) {
                    selected = ymd;
                }

                if (isDisabled(date)) {
                    cell.classList.add('esfw-cal-day-disabled');
                } else {
                    cell.addEventListener('click', function () {
                        selected = this.dataset.date;

                        grid.querySelectorAll(
                            '.esfw-cal-day-selected'
                        ).forEach(function (element) {
                            element.classList.remove('esfw-cal-day-selected');
                        });

                        this.classList.add('esfw-cal-day-selected');
                        applyBtn.disabled = false;

                        if (errorEl) {
                            errorEl.style.display = 'none';
                        }
                    });
                }

                if (quickDeliveryPrices[ymd] && !isDisabled(date)) {
                    var price = document.createElement('span');
                    price.className = 'esfw-cal-day-price';
                    price.textContent = '+₹' + parseFloat(quickDeliveryPrices[ymd]).toFixed(2);
                    cell.appendChild(price);
                    cell.classList.add('esfw-cal-day-quick-delivery');
                }

                if (selected === ymd && !isDisabled(date)) {
                    cell.classList.add('esfw-cal-day-selected');
                    applyBtn.disabled = false;
                }

                grid.appendChild(cell);
            }

            prevBtn.disabled = false;
            nextBtn.disabled = false;
        }

        prevBtn.onclick = function () {
            viewMonth--;

            if (viewMonth < 0) {
                viewMonth = 11;
                viewYear--;
            }

            renderGrid();
        };

        nextBtn.onclick = function () {
            viewMonth++;

            if (viewMonth > 11) {
                viewMonth = 0;
                viewYear++;
            }

            renderGrid();
        };

        cancelBtn.onclick = function () {
            modal.style.display = 'none';
        };

        applyBtn.onclick = function () {
            if (!selected) {
                return;
            }

            if (
                typeof esfwFrontendL10n === 'undefined' ||
                !esfwFrontendL10n.ajaxUrl
            ) {
                return;
            }

            var selectedDateObject = esfwParseYmd(selected);

            if (!selectedDateObject) {
                return;
            }

            if (isDisabled(selectedDateObject)) {
                return;
            }

            applyBtn.disabled = true;

            if (errorEl) {
                errorEl.style.display = 'none';
            }

            // Show a small loading effect while the date is being saved.
            if (typeof window.esfwShowOrderSummaryLoading === 'function') {
                window.esfwShowOrderSummaryLoading();
            }

            var orderId = modal.dataset.orderId || '';

            var fulfillmentType =
                modal.dataset.fulfillmentType ||
                modal.dataset.type ||
                'delivery';

            var data = {
                date: selected
            };

            if (orderId) {
                data.action = 'esfw_change_order_delivery_date';
                data.nonce = esfwFrontendL10n.deliveryDateNonce;
                data.order_id = orderId;
            } else if (fulfillmentType === 'pickup') {
                data.action = 'esfw_set_pickup_date';
                data.nonce = esfwFrontendL10n.pickupDateNonce;
                data.fulfillment_type = 'pickup';
            } else {
                data.action = 'esfw_set_delivery_date';
                data.nonce = esfwFrontendL10n.deliveryDateNonce;
                data.fulfillment_type = 'delivery';
            }

            jQuery.ajax({
                type: 'POST',
                url: esfwFrontendL10n.ajaxUrl,
                data: data,

                success: function (response) {
                    if (response && response.success) {
                        var newDate =
                            response.data && response.data.date
                                ? response.data.date
                                : selected;

                        var displayDate =
                            response.data && response.data.display_date
                                ? response.data.display_date
                                : newDate;

                        if (typeof window.esfwUpdateQuickDeliveryMessage === 'function') {
                            window.esfwUpdateQuickDeliveryMessage(response.data || {});
                        }

                        window.esfwSelectedSummaryType =
                            fulfillmentType === 'pickup'
                                ? 'pickup'
                                : 'delivery';

                        window.esfwSelectedSummaryDate = displayDate;
                        modal.dataset.currentDate = newDate;

                        if (fulfillmentType !== 'pickup') {
                            document.querySelectorAll(
                                '.esfw-type-delivery .esfw-delivery-date span'
                            ).forEach(function (element) {
                                element.textContent = displayDate;
                            });

                            var finalDeliveryDate =
                                document.querySelector(
                                    '#esfw-final-delivery-date'
                                );

                            if (finalDeliveryDate) {
                                finalDeliveryDate.textContent = displayDate;
                            }
                        } else {
                            document.querySelectorAll(
                                '.esfw-type-pickup .esfw-pickup-date span'
                            ).forEach(function (element) {
                                element.textContent = displayDate;
                            });
                        }

                        modal.style.display = 'none';

                        if (orderId) {
                            window.location.reload();
                            return;
                        }

                        /*
                         * Refresh WooCommerce cart totals.
                         * This updates Quick Delivery fee in Order Summary.
                         */
                        if (
                            window.wp &&
                            wp.data &&
                            typeof wp.data.dispatch === 'function'
                        ) {
                            try {
                                wp.data
                                    .dispatch('wc/store/cart')
                                    .invalidateResolutionForStore();
                            } catch (error) {
                                $(document.body).trigger('update_checkout');
                            }
                        } else {
                            $(document.body).trigger('update_checkout');
                        }

                        // Keep the selected date and fee after Checkout updates.
                        setTimeout(function () {
                            if (fulfillmentType === 'pickup') {
                                document.querySelectorAll(
                                    '.esfw-type-pickup .esfw-pickup-date span'
                                ).forEach(function (element) {
                                    element.textContent = displayDate;
                                });
                            } else {
                                document.querySelectorAll(
                                    '.esfw-type-delivery .esfw-delivery-date span'
                                ).forEach(function (element) {
                                    element.textContent = displayDate;
                                });

                                var finalDate =
                                    document.querySelector(
                                        '#esfw-final-delivery-date'
                                    );

                                if (finalDate) {
                                    finalDate.textContent = displayDate;
                                }
                            }

                            if (typeof esfwSyncOrderSummaryDate === 'function') {
                                esfwSyncOrderSummaryDate();
                            }
                        }, 300);

                        setTimeout(function () {
                            if (typeof esfwSyncOrderSummaryDate === 'function') {
                                esfwSyncOrderSummaryDate();
                            }
                        }, 800);

                        setTimeout(function () {
                            if (typeof esfwSyncOrderSummaryDate === 'function') {
                                esfwSyncOrderSummaryDate();
                            }
                        }, 1500);

                        // Hide loading effect.
                        setTimeout(function () {
                            if (
                                typeof window.esfwHideOrderSummaryLoading ===
                                'function'
                            ) {
                                window.esfwHideOrderSummaryLoading();
                            }
                        }, 450);

                        return;
                    }

                    if (typeof window.esfwHideOrderSummaryLoading === 'function') {
                        window.esfwHideOrderSummaryLoading();
                    }

                    applyBtn.disabled = false;
                },

                error: function () {
                    if (errorEl) {
                        errorEl.textContent =
                            'Unable to save the date. Please try again.';
                        errorEl.style.display = 'block';
                    }

                    if (typeof window.esfwHideOrderSummaryLoading === 'function') {
                        window.esfwHideOrderSummaryLoading();
                    }

                    applyBtn.disabled = false;
                }
            });
        };

        renderGrid();
    }

    document.addEventListener('click', function (event) {
        var trigger = event.target.closest(
            '.esfw-change-delivery-date-link:not(.esfw-change-pickup-date-link)'
        );

        if (trigger) {
            var wrap = trigger.closest('.esfw-change-delivery-date-wrap');

            var modal = wrap &&
                wrap.querySelector(
                    '.esfw-delivery-date-calendar-modal'
                );

            if (modal) {
                esfwOpenDeliveryDateCalendar(modal);
            }

            return;
        }

        if (
            event.target.classList.contains(
                'esfw-delivery-date-calendar-modal'
            )
        ) {
            event.target.style.display = 'none';
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') {
            return;
        }

        document.querySelectorAll(
            '.esfw-delivery-date-calendar-modal'
        ).forEach(function (modal) {
            modal.style.display = 'none';
        });
    });
});

/*
 * Handle Quick Delivery admin options.
 */
jQuery(function ($) {
    var $list = $('#esfw-quick-delivery-options');
    var $addBtn = $('#esfw-add-quick-delivery');
    var $limitMsg = $('.esfw-quick-delivery-limit-msg');

    if (!$list.length || !$addBtn.length) {
        return;
    }

    var esfwQdMaxRows = parseInt($list.data('max-days'), 10);

    if (isNaN(esfwQdMaxRows) || esfwQdMaxRows < 0) {
        esfwQdMaxRows = 0;
    }

    var esfwQdDateOptions = {};

    try {
        esfwQdDateOptions = JSON.parse(
            $list.attr('data-date-options') || '{}'
        );
    } catch (error) {
        esfwQdDateOptions = {};
    }

    function esfwQdNextIndex() {
        var maxIndex = -1;

        $list.find('.esfw-quick-delivery-row').each(function () {
            var name = $(this)
                .find('select, input[type="hidden"]')
                .first()
                .attr('name');

            var match = name && name.match(/\[(\d+)\]/);

            if (match) {
                var index = parseInt(match[1], 10);

                if (index > maxIndex) {
                    maxIndex = index;
                }
            }
        });

        return maxIndex + 1;
    }

    function esfwQdUsedDays(excludeRow) {
        var used = [];

        $list.find('.esfw-quick-delivery-row').each(function () {
            if (excludeRow && this === excludeRow) {
                return;
            }

            var days = parseInt(
                $(this).find('.esfw-quick-delivery-days').val(),
                10
            );

            if (!isNaN(days)) {
                used.push(days);
            }
        });

        return used;
    }

    function esfwQdNextDay() {
        var used = esfwQdUsedDays(null);

        for (var day = 1; day <= esfwQdMaxRows; day++) {
            if (
                used.indexOf(day) === -1 &&
                esfwQdDateOptions[day] &&
                !esfwQdDateOptions[day].disabled
            ) {
                return day;
            }
        }

        return 0;
    }

    function esfwQdBuildOptions(selectedDay) {
        var html = '';

        var days = Object.keys(esfwQdDateOptions)
            .map(function (day) {
                return parseInt(day, 10);
            })
            .filter(function (day) {
                return !isNaN(day);
            })
            .sort(function (a, b) {
                return a - b;
            });

        days.forEach(function (day) {
            var option = esfwQdDateOptions[day];

            var selected =
                day === selectedDay ? ' selected' : '';

            var disabled =
                option.disabled ? ' disabled' : '';

            var label =
                option.label || ('Day ' + day);

            if (option.disabled) {
                label += ' (Unavailable)';
            }

            html +=
                '<option value="' + day + '"' +
                selected +
                disabled +
                '>' +
                $('<div>').text(label).html() +
                '</option>';
        });

        return html;
    }
    function esfwQdRefreshAddState() {
        var count = $list.find('.esfw-quick-delivery-row').length;
        var availableDates = Object.keys(esfwQdDateOptions).length;

        if (
            count >= esfwQdMaxRows ||
            count >= availableDates ||
            0 === esfwQdMaxRows
        ) {
            $addBtn.prop('disabled', true).addClass('disabled');

            if (esfwQdMaxRows > 0 && availableDates > 0) {
                $limitMsg.show();
            } else {
                $limitMsg.hide();
            }
        } else {
            $addBtn.prop('disabled', false).removeClass('disabled');
            $limitMsg.hide();
        }
    }

    function esfwQdAddRow(days) {
        if (
            $list.find('.esfw-quick-delivery-row').length >=
            esfwQdMaxRows
        ) {
            esfwQdRefreshAddState();
            return;
        }

        var selectedDay = parseInt(days, 10);

        if (
            isNaN(selectedDay) ||
            selectedDay < 0 ||
            !esfwQdDateOptions[selectedDay] ||
            esfwQdDateOptions[selectedDay].disabled ||
            esfwQdUsedDays(null).indexOf(selectedDay) !== -1
        ) {
            selectedDay = esfwQdNextDay();
        }

        if (selectedDay === null) {
            esfwQdRefreshAddState();
            return;
        }

        var index = esfwQdNextIndex();

        var $row = $(
            '<div class="esfw-display-item esfw-quick-delivery-row">' +
            '<select name="esfw_quick_delivery_options[' +
            index +
            '][days]" class="esfw-quick-delivery-days">' +
            esfwQdBuildOptions(selectedDay) +
            '</select>' +
            '<span class="esfw-quick-delivery-charge-wrap">' +
            '<span class="esfw-quick-delivery-currency">&#8377;</span>' +
            '<input type="number" name="esfw_quick_delivery_options[' +
            index +
            '][charge]" value="" min="0" step="0.01"' +
            ' placeholder="Price" class="esfw-quick-delivery-charge">' +
            '</span>' +
            '<button type="button" class="button esfw-remove-quick-delivery">Remove</button>' +
            '</div>'
        );

        $list.append($row);
        esfwQdRefreshAddState();
    }

    function esfwQdFixDuplicateDays($row) {
        var current = parseInt(
            $row.find('.esfw-quick-delivery-days').val(),
            10
        );

        var used = esfwQdUsedDays($row.get(0));

        if (used.indexOf(current) === -1) {
            return;
        }

        var next = esfwQdNextDay();

        if (next) {
            $row.find('.esfw-quick-delivery-days').val(next);
        }
    }

    function esfwToggleQuickDeliveryAdmin() {
        var wrapEl = document.querySelector(
            '.esfw-quick-delivery-options-wrap'
        );

        if (!wrapEl) {
            return;
        }

        var isChecked = $('#esfw-quick-delivery').prop('checked');

        wrapEl.style.setProperty(
            'display',
            isChecked ? 'block' : 'none',
            'important'
        );
    }

    esfwToggleQuickDeliveryAdmin();
    esfwQdRefreshAddState();

    $(document).on(
        'change',
        '#esfw-quick-delivery',
        function () {
            esfwToggleQuickDeliveryAdmin();
            esfwQdRefreshAddState();
        }
    );

    $(document).on(
        'change',
        '.esfw-quick-delivery-days',
        function () {
            esfwQdFixDuplicateDays($(this).closest('.esfw-quick-delivery-row'));
        }
    );

    $(document).on(
        'click',
        '#esfw-add-quick-delivery',
        function (e) {
            e.preventDefault();
            esfwQdAddRow();
        }
    );

    $(document).on(
        'click',
        '.esfw-remove-quick-delivery',
        function (e) {
            e.preventDefault();

            $(this)
                .closest('.esfw-quick-delivery-row')
                .remove();

            esfwQdRefreshAddState();
        }
    );
});

/*
 * Show the selected earlier-delivery fee on checkout.
 */
jQuery(function ($) {
    window.esfwUpdateQuickDeliveryMessage = function (data) {
        var $message = $('.esfw-quick-delivery-message');

        if (!$message.length) {
            return;
        }

        if (
            data &&
            data.quick_delivery &&
            typeof data.quick_delivery_charge !== 'undefined'
        ) {
            var charge = parseFloat(data.quick_delivery_charge);

            if (!isNaN(charge)) {
                $message
                    .html('Earlier Delivery Fee: &#8377;' + charge.toFixed(2))
                    .show();
                return;
            }
        }

        $message.hide().empty();
    };

    /*
     * Add a small loading effect to the Order Summary when the date changes.
     */
    function esfwInjectSummaryLoadingStyles() {
        if (document.getElementById('esfw-summary-loading-style')) {
            return;
        }

        var style = document.createElement('style');
        style.id = 'esfw-summary-loading-style';
        style.textContent =
            '.esfw-summary-refreshing{position:relative;pointer-events:none;}' +
            '.esfw-summary-refreshing > *{opacity:.35;filter:blur(1px);' +
            'transition:opacity .15s ease,filter .15s ease;}';

        document.head.appendChild(style);
    }

    function esfwShowOrderSummaryLoading() {
        esfwInjectSummaryLoadingStyles();

        var summary = document.querySelector(
            '.wc-block-components-order-summary'
        );

        if (summary) {
            summary.classList.add('esfw-summary-refreshing');
        }
    }

    function esfwHideOrderSummaryLoading() {
        document.querySelectorAll('.esfw-summary-refreshing').forEach(
            function (element) {
                element.classList.remove('esfw-summary-refreshing');
            }
        );
    }

    window.esfwShowOrderSummaryLoading = esfwShowOrderSummaryLoading;
    window.esfwHideOrderSummaryLoading = esfwHideOrderSummaryLoading;

    /*
     * Keep the selected Delivery/Pickup date for the Order Summary.
     */
    function esfwGetSelectedSummaryData() {
        if (
            window.esfwSelectedSummaryType &&
            window.esfwSelectedSummaryDate
        ) {
            return {
                type: window.esfwSelectedSummaryType,
                date: window.esfwSelectedSummaryDate
            };
        }

        if ($('.esfw-type-pickup:visible').length) {
            return {
                type: 'pickup',
                date: $.trim(
                    $('#esfw-final-pickup-date').first().text()
                )
            };
        }

        return {
            type: 'delivery',
            date: $.trim(
                $('#esfw-final-delivery-date').first().text()
            )
        };
    }

    /*
     * Update the Delivery/Pickup date shown in the Order Summary.
     */
    function esfwSyncOrderSummaryDate() {
        var selectedData = esfwGetSelectedSummaryData();
        var selectedDate = selectedData.date;

        if (!selectedDate) {
            return;
        }

        var summary = document.querySelector(
            '.wc-block-components-order-summary'
        );

        if (!summary) {
            return;
        }

        var label = 'pickup' === selectedData.type
            ? 'Pickup Date'
            : 'Delivery Date';

        // Date and label are in separate elements.
        var nameEls = summary.querySelectorAll(
            '.wc-block-components-product-details__name,' +
            '.wc-block-components-order-summary-item__name'
        );

        nameEls.forEach(function (el) {
            var text = (el.textContent || '')
                .replace(/\s+/g, ' ')
                .trim();

            if (text !== label && text !== label + ':') {
                return;
            }

            var valueEl =
                (el.parentNode &&
                    el.parentNode.querySelector(
                        '.wc-block-components-product-details__value,' +
                        '.wc-block-components-order-summary-item__value'
                    )) ||
                el.nextElementSibling;

            if (valueEl && valueEl.textContent.trim() !== selectedDate) {
                valueEl.textContent = selectedDate;
            }
        });

        // Date and label are in the same text.
        var escapedLabel = label.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        var regex = new RegExp(
            '(' + escapedLabel + '\\s*:\\s*)([^\\n\\r\\/]+)',
            'i'
        );

        var walker = document.createTreeWalker(
            summary,
            NodeFilter.SHOW_TEXT
        );

        var textNode;

        while ((textNode = walker.nextNode())) {
            var value = textNode.nodeValue;

            if (!value) {
                continue;
            }

            var updated = value.replace(regex, '$1' + selectedDate);

            if (updated !== value) {
                textNode.nodeValue = updated;
            }
        }
    }

    // Make the function available for the calendar script.
    window.esfwSyncOrderSummaryDate = esfwSyncOrderSummaryDate;

    /*
     * Watch only the Order Summary and update the date when it changes.
     */
    var esfwSummaryMo = null;
    var esfwSummaryMoTarget = null;

    function esfwGetSummaryObserveRoot() {
        return document.querySelector('.wc-block-checkout__sidebar') ||
            document.querySelector('.wp-block-woocommerce-checkout-order-summary-block') ||
            document.querySelector('.wc-block-components-order-summary');
    }

    function esfwEnsureSummaryObserver() {
        if (typeof MutationObserver === 'undefined') {
            return;
        }

        var root = esfwGetSummaryObserveRoot();

        if (!root || root === esfwSummaryMoTarget) {
            return;
        }

        if (esfwSummaryMo) {
            esfwSummaryMo.disconnect();
        }

        esfwSummaryMoTarget = root;

        esfwSummaryMo = new MutationObserver(function () {
            esfwSyncOrderSummaryDate();
        });

        esfwSummaryMo.observe(root, {
            childList: true,
            subtree: true,
            characterData: true
        });
    }

    function esfwTriggerOrderSummarySync() {
        esfwEnsureSummaryObserver();
        esfwSyncOrderSummaryDate();

        // Check once again after Checkout finishes updating.
        setTimeout(function () {
            esfwEnsureSummaryObserver();
            esfwSyncOrderSummaryDate();
        }, 300);
    }

    // Update the summary when the page loads.
    esfwTriggerOrderSummarySync();

    // Update the summary after Delivery or shipping changes.
    $(document).on(
        'change.esfwSummarySync click.esfwSummarySync',
        'input[name^="shipping_method"],' +
        'input[type="radio"][name*="shipping"],' +
        'input[type="radio"][name*="delivery"],' +
        '[role="radio"],' +
        'button[aria-pressed],' +
        'button[aria-selected]',
        function () {
            esfwTriggerOrderSummarySync();
        }
    );

    // Update the summary after WooCommerce refreshes Checkout.
    $(document.body).on('updated_checkout.esfwSummarySync', function () {
        esfwTriggerOrderSummarySync();
    });

    $(document).on(
        'click.esfwSummarySync',
        '.esfw-pickup-cal-apply',
        function () {
            esfwShowOrderSummaryLoading();

            var before = $.trim(
                $('#esfw-final-pickup-date').first().text()
            );

            var attempts = 0;

            var timer = setInterval(function () {
                var current = $.trim(
                    $('#esfw-final-pickup-date').first().text()
                );

                attempts++;

                if (current && current !== before) {
                    clearInterval(timer);

                    window.esfwSelectedSummaryType = 'pickup';
                    window.esfwSelectedSummaryDate = current;

                    esfwTriggerOrderSummarySync();

                    setTimeout(esfwHideOrderSummaryLoading, 450);

                    return;
                }

                if (attempts >= 20) {
                    clearInterval(timer);
                    esfwHideOrderSummaryLoading();
                }
            }, 100);
        }
    );
});

/*
 * Show or hide Pickup custom time fields.
 */
jQuery(function ($) {
    function esfwPickupToggleShowHide() {
        if ($('#esfw-pickup-custom-time').is(':checked')) {
            $('.esfw-time-range.esfw-pickup-custom-time-range').show();
        } else {
            $('.esfw-time-range.esfw-pickup-custom-time-range').hide();
        }
    }

    $('#esfw-pickup-custom-time').on(
        'change',
        esfwPickupToggleShowHide
    );

    esfwPickupToggleShowHide();
});
jQuery(function ($) {
    var ajaxUrl =
        typeof esfwFrontendL10n !== 'undefined' &&
            esfwFrontendL10n.ajaxUrl
            ? esfwFrontendL10n.ajaxUrl
            : '';

    var typeNonce =
        typeof esfwFrontendL10n !== 'undefined' &&
            esfwFrontendL10n.deliveryTypeNonce
            ? esfwFrontendL10n.deliveryTypeNonce
            : '';
    var block = $('#esfw-checkout-delivery-datetime');
    var lastType = '';
    var typeRequestRunning = false;
    var syncTimer = null;

    function getBlock() {
        block = $('#esfw-checkout-delivery-datetime');
        return block;
    }

    function isPickupText(value) {
        value = String(value || '').toLowerCase();
        return value.indexOf('pickup') !== -1 ||
            value.indexOf('local_pickup') !== -1 ||
            value.indexOf('local-pickup') !== -1;
    }

    function getNativeFulfillmentType() {
        var checked = $('input[type="radio"]:checked');

        checked.each(function () {
            var input = $(this);
            var text = [
                input.val(),
                input.attr('name'),
                input.attr('id'),
                input.attr('aria-label'),
                input.attr('data-value'),
                input.closest('label').text()
            ].join(' ');

            if (isPickupText(text)) {
                checked = input;
                return false;
            }
        });

        if (checked.length) {
            var value = [
                checked.val(),
                checked.attr('name'),
                checked.attr('id'),
                checked.attr('aria-label'),
                checked.attr('data-value'),
                checked.closest('label').text()
            ].join(' ');

            if (isPickupText(value)) {
                return 'pickup';
            }

            if (/shipping|delivery/i.test(value) || /(^|\s)ship(\s|$)/i.test(value)) {
                return 'delivery';
            }
        }

        var activeRadio = $('[role="radio"][aria-checked="true"]');

        if (activeRadio.length) {
            var radioText = [
                activeRadio.attr('aria-label'),
                activeRadio.attr('data-value'),
                activeRadio.attr('id'),
                activeRadio.text()
            ].join(' ');

            if (isPickupText(radioText)) {
                return 'pickup';
            }

            if (/shipping|delivery|ship/i.test(radioText)) {
                return 'delivery';
            }
        }

        var activeButton = $('button[aria-pressed="true"], button[aria-selected="true"]');

        if (activeButton.length) {
            for (var i = 0; i < activeButton.length; i++) {
                var button = $(activeButton[i]);
                var buttonText = button.text() + ' ' + button.attr('aria-label') + ' ' + button.attr('data-value');

                if (isPickupText(buttonText)) {
                    return 'pickup';
                }

                if (/shipping|delivery|ship/i.test(buttonText)) {
                    return 'delivery';
                }
            }
        }

        return '';
    }

    function findPickupLocations() {
        var result = $();

        $('h1,h2,h3,h4,h5,h6,p,div,span').each(function () {
            var text = $.trim($(this).text());

            if (/^pickup locations$/i.test(text)) {
                result = $(this);
                return false;
            }
        });

        return result;
    }

    function findShippingAddress() {
        var headingSelectors = [
            'h2',
            'h3',
            '.wc-block-components-checkout-step__title',
            '.wc-block-components-checkout-step__heading'
        ].join(',');

        var headings = $(headingSelectors);
        var i;

        // Pass 1: exact "Shipping address" heading text, visible only.
        for (i = 0; i < headings.length; i++) {
            var heading = headings.eq(i);
            var text = $.trim(heading.text()).toLowerCase();

            if (text === 'shipping address' && heading.is(':visible')) {
                return heading;
            }
        }

        // Pass 2: loose text match, visible only.
        for (i = 0; i < headings.length; i++) {
            var heading2 = headings.eq(i);
            var text2 = $.trim(heading2.text()).toLowerCase();

            if (text2.indexOf('shipping address') !== -1 && heading2.is(':visible')) {
                return heading2;
            }
        }

        // Pass 3: visible address-form/container not nested inside
        // the Contact information step (avoids hidden helper forms
        // used for tax/shipping estimation).
        var selectors = [
            '.wc-block-components-address-form',
            '.wc-block-components-shipping-address',
            '.wc-block-components-checkout-step--shipping-address'
        ];

        for (i = 0; i < selectors.length; i++) {
            var candidates = $(selectors[i]).filter(':visible').filter(function () {
                return !$(this).closest(
                    '.wc-block-checkout__contact-fields,' +
                    '.wc-block-components-checkout-step--contact-information'
                ).length;
            });

            if (candidates.length) {
                return candidates.first();
            }
        }

        // Last resort: classic (shortcode) checkout markup.
        var classic = $('#shipping, .woocommerce-shipping-fields').first();

        if (classic.length) {
            return classic;
        }

        return $();
    }

    function placeForType(type) {
        var currentBlock = getBlock();

        if (!currentBlock.length) {
            return;
        }

        var target = type === 'pickup' ?
            findPickupLocations() :
            findShippingAddress();

        if (!target.length) {
            return;
        }

        if (currentBlock.next().is(target) && currentBlock.parent().is(target.parent())) {
            return;
        }

        target.before(currentBlock);
    }

    function resetQuickDeliveryForDelivery() {
        var quickWidget = $('.esfw-quick-delivery').first();

        if (!quickWidget.length) {
            return;
        }

        var quickNo = quickWidget.find(
            'input[name="esfw_quick_delivery_choice"][value="no"]'
        );
        var quickYes = quickWidget.find(
            'input[name="esfw_quick_delivery_choice"][value="yes"]'
        );
        var quickOptions = quickWidget.find(
            '.esfw-quick-delivery-options'
        );
        var wasQuickYes = quickYes.is(':checked');

        quickNo.prop('checked', true);
        quickYes.prop('checked', false);
        quickOptions.hide();

        if (!wasQuickYes || quickWidget.data('esfw-delivery-quick-reset')) {
            return;
        }

        quickWidget.data('esfw-delivery-quick-reset', true);

        var nonce = quickWidget.attr('data-nonce');

        if (!nonce || !ajaxUrl) {
            return;
        }

        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: {
                action: 'esfw_set_quick_delivery',
                nonce: nonce,
                days: -1
            }
        });
    }

    function showType(type) {
        var currentBlock = getBlock();

        if (!currentBlock.length) {
            return;
        }

        if (type !== 'pickup' && type !== 'delivery') {
            type = currentBlock.attr('data-selected-type') || 'delivery';
        }

        currentBlock.attr('data-selected-type', type);
        currentBlock.show();
        currentBlock.find('.esfw-type-delivery').toggle(type === 'delivery');
        currentBlock.find('.esfw-type-pickup').toggle(type === 'pickup');

        placeForType(type);
    }
    $(document).on('click', '.esfw-change-delivery-date-link', function () {
        resetQuickDeliveryForDelivery();
    });
    // Keep the Checkout Order Summary date in sync after updates.
    function syncOrderSummaryDate() {
        var currentBlock = getBlock();
        if (!currentBlock.length) {
            return;
        }

        var type = currentBlock.attr('data-selected-type') || 'delivery';
        var dateSelector = type === 'pickup' ?
            '#esfw-final-pickup-date' :
            '#esfw-final-delivery-date';
        var selectedDate = $.trim(currentBlock.find(dateSelector).first().text());

        if (!selectedDate) {
            return;
        }

        var summary = $('.wc-block-components-order-summary').first();
        if (!summary.length) {
            return;
        }

        var label = type === 'pickup' ? 'Pickup Date' : 'Delivery Date';

        // WooCommerce Blocks normally renders item meta as separate
        // name/value elements. Update the value beside the label.
        summary.find('*').each(function () {
            var element = $(this);
            var text = $.trim(element.text()).replace(/\s+/g, ' ');

            if (text !== label && text !== label + ':') {
                return;
            }

            var next = element.next();
            if (next.length && next.text().trim()) {
                next.text(selectedDate);
                return;
            }

            var parent = element.parent();
            var value = parent.find(
                '.wc-block-components-product-details__value, .wc-block-components-order-summary-item__value'
            ).first();

            if (value.length) {
                value.text(selectedDate);
            }
        });

        // Fallback for markup where label and value are in one text node.
        var walker = document.createTreeWalker(
            summary.get(0),
            NodeFilter.SHOW_TEXT
        );
        var nodes = [];
        var node;

        while ((node = walker.nextNode())) {
            nodes.push(node);
        }

        nodes.forEach(function (textNode) {
            var value = textNode.nodeValue || '';
            var escapedLabel = label.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            var regex = new RegExp('(' + escapedLabel + '\\s*:\\s*)([^\\n\\r]+)', 'i');
            var updated = value.replace(regex, '$1' + selectedDate);

            if (updated !== value) {
                textNode.nodeValue = updated;
            }
        });
    }

    function scheduleOrderSummaryDateSync() {
        [50, 200, 500, 900, 1500, 2500].forEach(function (delay) {
            setTimeout(syncOrderSummaryDate, delay);
        });
    }

    function saveFulfillmentType(type) {
        if (!type || type === lastType || typeRequestRunning) {
            return;
        }

        lastType = type;
        typeRequestRunning = true;

        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: {
                action: 'esfw_set_delivery_type',
                nonce: typeNonce,
                type: type
            }
        }).done(function (response) {
            if (!response || !response.success) {
                lastType = '';
                return;
            }

            showType(type);

            // Refresh checkout so the Order Summary gets the new type and date.
            if (
                window.wp &&
                wp.data &&
                typeof wp.data.dispatch === 'function'
            ) {
                try {
                    wp.data
                        .dispatch('wc/store/cart')
                        .invalidateResolutionForStore();
                } catch (error) {
                    $(document.body).trigger('update_checkout');
                }
            } else {
                $(document.body).trigger('update_checkout');
            }

            setTimeout(function () {
                $(document.body).trigger('updated_checkout');
            }, 300);

            scheduleOrderSummaryDateSync();
        }).always(function () {
            typeRequestRunning = false;
        });
    }

    function syncFulfillmentType() {
        var currentBlock = getBlock();

        if (!currentBlock.length) {
            return;
        }

        var type = getNativeFulfillmentType();

        if (!type) {
            type = currentBlock.attr('data-selected-type') || 'delivery';
        }

        showType(type);

        if (getNativeFulfillmentType() && type !== lastType && !typeRequestRunning) {
            saveFulfillmentType(type);
        }
    }

    function scheduleSync() {
        if (syncTimer) {
            clearTimeout(syncTimer);
        }

        syncTimer = setTimeout(function () {
            syncTimer = null;
            syncFulfillmentType();
        }, 80);
    }

    function initPickupCalendar() {
        var pickupModal = getBlock().find('.esfw-pickup-date-calendar-modal').first();

        if (!pickupModal.length || pickupModal.data('esfw-init')) {
            return;
        }

        pickupModal.data('esfw-init', true);

        var pickupDate = pickupModal.attr('data-current-date') || '';
        var minDate = pickupModal.attr('data-min-date') || '';
        var maxDate = pickupModal.attr('data-max-date') || '';
        var disabledWeekdays = (pickupModal.attr('data-disabled-weekdays') || '').split(',').filter(Boolean);
        var viewDate = pickupDate ? new Date(pickupDate + 'T00:00:00') : new Date(minDate + 'T00:00:00');
        var pendingDate = pickupDate || minDate;

        function pad(value) {
            return value < 10 ? '0' + value : value;
        }

        function formatDate(date) {
            return date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate());
        }

        function renderCalendar() {
            var grid = pickupModal.find('.esfw-pickup-date-calendar-grid');
            var monthLabel = pickupModal.find('.esfw-pickup-cal-month-label');

            if (!grid.length || !minDate) {
                return;
            }

            var year = viewDate.getFullYear();
            var month = viewDate.getMonth();
            var firstDay = new Date(year, month, 1).getDay();
            var daysInMonth = new Date(year, month + 1, 0).getDate();
            var min = new Date(minDate + 'T00:00:00');
            var max = maxDate ? new Date(maxDate + 'T00:00:00') : null;
            var minMonth = new Date(min.getFullYear(), min.getMonth(), 1);
            var maxMonth = max ?
                new Date(max.getFullYear(), max.getMonth(), 1) :
                null;
            var currentMonth = new Date(year, month, 1);

            monthLabel.text(viewDate.toLocaleString(undefined, {
                month: 'long',
                year: 'numeric'
            }));

            grid.empty();

            pickupModal.find('.esfw-pickup-cal-prev').prop('disabled', currentMonth <= minMonth);
            pickupModal.find('.esfw-pickup-cal-next').prop(
                'disabled',
                maxMonth ? currentMonth >= maxMonth : false
            );

            for (var i = 0; i < firstDay; i++) {
                grid.append('<span class="esfw-cal-empty"></span>');
            }

            for (var day = 1; day <= daysInMonth; day++) {
                var date = new Date(year, month, day);
                var dateString = formatDate(date);
                var disabled =
                    dateString < minDate ||
                    (maxDate && dateString > maxDate) ||
                    disabledWeekdays.indexOf(String(date.getDay())) !== -1;
                var button = $('<button type="button" class="esfw-cal-date"></button>');

                button.text(day).attr('data-date', dateString);

                if (disabled) {
                    button.prop('disabled', true).addClass('disabled');
                }

                if (dateString === pendingDate) {
                    button.addClass('selected');
                }

                grid.append(button);
            }

            var pending = pendingDate ? new Date(pendingDate + 'T00:00:00') : null;
            var pendingDisabled = !pendingDate ||
                pendingDate < minDate ||
                (maxDate && pendingDate > maxDate) ||
                !pending ||
                disabledWeekdays.indexOf(String(pending.getDay())) !== -1;

            pickupModal.find('.esfw-pickup-cal-apply').prop('disabled', pendingDisabled);
        }

        $(document).on('click.esfwPickupCalendar', '.esfw-change-pickup-date-link', function () {
            pendingDate = pickupDate || minDate;
            viewDate = new Date(pendingDate + 'T00:00:00');
            pickupModal.show();
            renderCalendar();
        });

        pickupModal.on('click.esfwPickupCalendar', '.esfw-cal-date:not(:disabled)', function () {
            pendingDate = $(this).attr('data-date');
            pickupModal.find('.esfw-cal-date').removeClass('selected');
            $(this).addClass('selected');
            pickupModal.find('.esfw-pickup-cal-apply').prop('disabled', false);
        });

        pickupModal.on('click.esfwPickupCalendar', '.esfw-pickup-cal-prev', function () {
            var min = new Date(minDate + 'T00:00:00');
            var previous = new Date(viewDate.getFullYear(), viewDate.getMonth() - 1, 1);

            if (previous >= new Date(min.getFullYear(), min.getMonth(), 1)) {
                viewDate = previous;
                renderCalendar();
            }
        });

        pickupModal.on('click.esfwPickupCalendar', '.esfw-pickup-cal-next', function () {
            var nextMonth = new Date(
                viewDate.getFullYear(),
                viewDate.getMonth() + 1,
                1
            );

            if (
                !maxDate ||
                nextMonth <= new Date(
                    new Date(maxDate + 'T00:00:00').getFullYear(),
                    new Date(maxDate + 'T00:00:00').getMonth(),
                    1
                )
            ) {
                viewDate = nextMonth;
                renderCalendar();
            }
        });

        pickupModal.on('click.esfwPickupCalendar', '.esfw-pickup-cal-cancel', function () {
            pendingDate = pickupDate || minDate;
            pickupModal.hide();
            pickupModal.find('.esfw-pickup-date-error').hide().text('');
        });

        pickupModal.on('click.esfwPickupCalendar', '.esfw-pickup-cal-apply', function () {
            var button = $(this);
            var date = pendingDate;
            var nonce = pickupModal.attr('data-nonce');

            if (!date || button.prop('disabled')) {
                return;
            }

            button.prop('disabled', true);
            pickupModal.find('.esfw-pickup-date-error').hide().text('');

            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: {
                    action: 'esfw_set_pickup_date',
                    nonce: nonce,
                    date: date
                }
            }).done(function (response) {
                if (response && response.success) {
                    pickupDate = response.data.date;
                    pendingDate = pickupDate;
                    pickupModal.attr('data-current-date', pickupDate);
                    getBlock().find('#esfw-final-pickup-date').text(response.data.display_date);
                    pickupModal.hide();

                    // Refresh the checkout store so the Order Summary shows the new pickup date.
                    if (
                        window.wp &&
                        wp.data &&
                        typeof wp.data.dispatch === 'function'
                    ) {
                        try {
                            wp.data
                                .dispatch('wc/store/cart')
                                .invalidateResolutionForStore();
                        } catch (error) {
                            $(document.body).trigger('update_checkout');
                        }
                    } else {
                        $(document.body).trigger('update_checkout');
                    }

                    setTimeout(function () {
                        $(document.body).trigger('updated_checkout');
                    }, 300);

                    scheduleOrderSummaryDateSync();
                } else {
                    var message = response && response.data && response.data.message ?
                        response.data.message :
                        'That date is not available. Please choose another date.';

                    pickupModal.find('.esfw-pickup-date-error').text(message).show();
                }
            }).fail(function () {
                pickupModal.find('.esfw-pickup-date-error')
                    .text('Unable to save the pickup date. Please try again.')
                    .show();
            }).always(function () {
                button.prop('disabled', false);
            });
        });
    }


    // Shipping method / Choose Delivery changes can rebuild the
    // Checkout Block Order Summary and temporarily restore its old
    // snapshot. Re-apply the currently selected date after every
    // such rebuild.
    $(document).on(
        'change.esfwScheduling',
        'input[name^="shipping_method"], input[type="radio"][name*="shipping"], input[type="radio"][name*="delivery"]',
        function () {
            scheduleOrderSummaryDateSync();
        }
    );

    $(document).on(
        'click.esfwScheduling',
        '[role="radio"], button[aria-pressed], button[aria-selected]',
        function () {
            scheduleOrderSummaryDateSync();
        }
    );

    $(document).on('change.esfwScheduling', 'input[name="esfw_delivery_type"]', function () {
        var type = $(this).val();
        showType(type);
        saveFulfillmentType(type);
    });

    $(document).on('esfw_delivery_datetime_inserted.esfwScheduling', function () {
        getBlock();
        initPickupCalendar();
        syncFulfillmentType();
    });

    $(document.body).on('updated_checkout.esfwScheduling', function () {
        getBlock();
        initPickupCalendar();
        syncFulfillmentType();
        scheduleOrderSummaryDateSync();
    });

    var observer = new MutationObserver(function () {
        scheduleSync();
        initPickupCalendar();
    });

    observer.observe(document.body, {
        childList: true,
        subtree: true
    });

    initPickupCalendar();
    syncFulfillmentType();
    scheduleOrderSummaryDateSync();
});
/*
 * Show a short working-days note after changing unavailable days.
 */
jQuery(function ($) {

    var workingDaysNoteTimer = null;

    function esfwToggleWorkingDaysNote(showMessage) {

        var $note =
            $('.esfw-delivery-working-days-note');

        var $message =
            $('.esfw-delivery-working-days-message');

        if (!$note.length) {
            return;
        }

        /*
         * Do not show the note on page load.
         */
        if (!showMessage) {
            $note.hide();
            return;
        }

        /*
         * Set the note message.
         */
        $message.text(
            'Delivery days are calculated as working days. Unavailable weekdays are skipped automatically, so the final delivery date moves forward when an unavailable day falls in the delivery period.'
        );

        /*
         * Show the note for a few seconds.
         */
        $note
            .stop(true, true)
            .hide()
            .fadeIn(200);

        clearTimeout(workingDaysNoteTimer);

        workingDaysNoteTimer = setTimeout(function () {

            $note.fadeOut(300);

        }, 4500);
    }

    /*
     * Show note when an unavailable day is changed.
     */
    $(document).on(
        'change.esfwWorkingDaysNote',
        '.esfw_disbled_weekeday',
        function () {

            esfwToggleWorkingDaysNote(true);

        }
    );

});
/* =========================================================
   ADMIN DELIVERY & PICKUP SETTINGS
========================================================= */

/* Keep Quick Delivery and Date Change settings compatible. */
function esfwSyncQuickDeliveryDateChange() {
    var $quickDelivery = $('#esfw-quick-delivery');
    var $dateChange = $('#esfw-allow-delivery-date-change');

    if (!$quickDelivery.length || !$dateChange.length) {
        return;
    }

    var quickDeliveryEnabled = $quickDelivery.prop('checked');
    var dateChangeEnabled = $dateChange.prop('checked');

    /*
     * Quick Delivery needs Delivery Date Change.
     * Turn it on automatically when Quick Delivery is enabled.
     */
    if (quickDeliveryEnabled && !dateChangeEnabled) {
        $dateChange
            .prop('checked', true)
            .trigger('change');

        dateChangeEnabled = true;
    }

    /*
     * Show or hide Previous Delivery Days.
     */
    if (dateChangeEnabled) {
        $('.esfw-date-change-limits').show();
    } else {
        $('.esfw-date-change-limits').hide();
    }

    /*
     * Show warning when Quick Delivery forced Date Change on.
     */
    var $warning = $('#esfw-quick-delivery-date-change-warning');

    if (quickDeliveryEnabled) {

        if (!$warning.length) {
            $warning = $('<div/>', {
                id: 'esfw-quick-delivery-date-change-warning',
                class: 'notice notice-warning inline'
            }).css({
                margin: '8px 0',
                padding: '8px 12px'
            });

            $warning.text(
                'Quick Delivery requires "Allow Delivery Date Change". It has been enabled automatically.'
            );

            $dateChange
                .closest('.esfw-display-list')
                .after($warning);
        }

        $warning.show();

    } else {

        if ($warning.length) {
            $warning.hide();
        }
    }
}
/*
 * Keep Quick Delivery dependent on Date Change.
 */
jQuery(function ($) {

    var $quickToggle =
        $('#esfw-quick-delivery');

    var $dateChangeToggle =
        $('#esfw-allow-delivery-date-change');

    var $quickWrap =
        $('.esfw-quick-delivery-options-wrap');

    var quickMessageTimer = null;


    /*
     * Show dependency message for a few seconds.
     */
    function esfwShowQuickDeliveryMessage(message) {

        var $message =
            $('#esfw-quick-delivery-dependency-message');

        if (!$message.length) {

            $message = $('<p/>', {
                id: 'esfw-quick-delivery-dependency-message',
                class: 'description'
            });

            $message.css({
                color: '#b32d2e',
                marginTop: '8px',
                marginBottom: '8px'
            });

            $quickToggle
                .closest('.esfw-display-item')
                .after($message);
        }

        if (quickMessageTimer) {
            clearTimeout(quickMessageTimer);
        }

        $message
            .stop(true, true)
            .text(message)
            .show();

        quickMessageTimer = setTimeout(
            function () {

                $message
                    .fadeOut(300);

            },
            5500
        );
    }


    /*
     * Check the current settings without showing a message.
     */
    function esfwSyncQuickDeliveryState() {

        if (
            !$quickToggle.length ||
            !$dateChangeToggle.length
        ) {
            return;
        }

        var dateChangeEnabled =
            $dateChangeToggle.prop('checked');

        /*
         * Date Change is OFF.
         * Quick Delivery must stay OFF.
         */
        if (!dateChangeEnabled) {

            if ($quickToggle.prop('checked')) {

                $quickToggle
                    .prop('checked', false);
            }

            if ($quickWrap.length) {
                $quickWrap.hide();
            }

            return;
        }

        /*
         * Date Change is ON.
         */
        if ($quickToggle.prop('checked')) {

            if ($quickWrap.length) {
                $quickWrap.show();
            }

        } else {

            if ($quickWrap.length) {
                $quickWrap.hide();
            }
        }
    }


    /*
     * Quick Delivery toggle.
     */
    $quickToggle.on(
        'change.esfwQuickDeliveryDependency',
        function () {

            /*
             * User tried to enable Quick Delivery
             * while Date Change is OFF.
             */
            if (
                $(this).prop('checked') &&
                !$dateChangeToggle.prop('checked')
            ) {

                /*
                 * Turn Quick Delivery back OFF.
                 */
                $(this)
                    .prop('checked', false);

                if ($quickWrap.length) {
                    $quickWrap.hide();
                }

                /*
                 * Show message only because
                 * the user clicked the toggle.
                 */
                esfwShowQuickDeliveryMessage(
                    'Please enable "Allow Customer to Change Date" first to use Quick Delivery.'
                );

                return;
            }


            /*
             * Quick Delivery is allowed.
             */
            if ($(this).prop('checked')) {

                if ($quickWrap.length) {
                    $quickWrap.show();
                }

            } else {

                if ($quickWrap.length) {
                    $quickWrap.hide();
                }
            }
        }
    );


    /*
     * Date Change toggle.
     */
    $dateChangeToggle.on(
        'change.esfwQuickDeliveryDependency',
        function () {

            /*
             * Date Change turned OFF.
             */
            if (!$(this).prop('checked')) {

                if ($quickToggle.prop('checked')) {

                    $quickToggle
                        .prop('checked', false);

                    if ($quickWrap.length) {
                        $quickWrap.hide();
                    }

                    esfwShowQuickDeliveryMessage(
                        'Quick Delivery has been disabled because "Allow Customer to Change Date" is required.'
                    );
                }
            }


            /*
             * Keep Previous Delivery Days working.
             */
            if (
                typeof esfwToggleDateChangeOptions ===
                'function'
            ) {

                esfwToggleDateChangeOptions();

            } else {

                if ($(this).prop('checked')) {

                    $('.esfw-date-change-limits')
                        .show();

                } else {

                    $('.esfw-date-change-limits')
                        .hide();
                }
            }
        }
    );


    /*
     * Initial page state.
     * Do NOT show any message here.
     */
    esfwSyncQuickDeliveryState();

});
