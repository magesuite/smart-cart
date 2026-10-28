define([
    'jquery',
    'mage/translate'
], function ($, $t) {
    'use strict';

    return {
        renderItem: function (item, options) {
            var enableQtyStepper = !options || options.enableQtyStepper !== false,
                $item = $('<div>').addClass('smart-cart-modal__item').attr('data-sku', item.sku),
                $select = $('<input type="checkbox" checked>')
                    .addClass('smart-cart-modal__select').attr('data-role', 'select'),
                $thumb = $('<div>').addClass('smart-cart-modal__thumb'),
                $qtyWrap = this.renderQty(item, enableQtyStepper);

            if (item.image) {
                $('<img>').attr({ src: item.image, alt: item.name, loading: 'lazy' }).appendTo($thumb);
            }

            $select.appendTo($item);
            $thumb.appendTo($item);
            this.renderInfo(item).appendTo($item);
            $qtyWrap.appendTo($item);
            $('<div>').addClass('smart-cart-modal__price').text(item.price_formatted).appendTo($item);

            return $item;
        },

        renderQty: function (item, enableQtyStepper) {
            var min = item.is_qty_decimal ? 0.0001 : 1,
                $qty = $('<input type="number">')
                    .attr(item.is_qty_decimal ? { min: '0.0001', step: 'any' } : { min: '1', step: '1' })
                    .attr('data-role', 'qty').attr('data-is-qty-decimal', !!item.is_qty_decimal)
                    .addClass('smart-cart-modal__qty').val(item.qty),
                max = this.hasMaxQty(item) ? item.max_qty : Infinity,
                $wrap,
                $decrement,
                $increment;

            if (this.hasMaxQty(item)) {
                $qty.attr('max', item.max_qty);
            }

            if (!enableQtyStepper) {
                return $qty;
            }

            $wrap = $('<div>').addClass('smart-cart-modal__qty-wrap');
            $decrement = this.buildQtyButton('decrement', $t('Decrease quantity'), '0 0 8 2', 'M0 0h8v2H0z');
            $increment = this.buildQtyButton(
                'increment',
                $t('Increase quantity'),
                '0 0 8.72 8.72',
                'M8.72 3.65H5.07V0H3.65v3.65H0v1.42h3.65v3.65h1.42V5.07h3.65V3.65'
            );

            this.bindQtyStepper($qty, $decrement, $increment, min, max);

            $decrement.appendTo($wrap);
            $qty.appendTo($wrap);
            $increment.appendTo($wrap);

            return $wrap;
        },

        buildQtyButton: function (direction, label, iconViewBox, iconPath) {
            var svgMarkup = '<svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="'
                + iconViewBox + '" fill="currentColor"><path d="' + iconPath + '"></path></svg>';

            return $('<span role="button" tabindex="0"></span>')
                .addClass('smart-cart-modal__qty-btn smart-cart-modal__qty-btn--' + direction)
                .attr('aria-label', label)
                .append($(svgMarkup).addClass('smart-cart-modal__qty-icon'));
        },

        hasMaxQty: function (item) {
            return item.max_qty !== null && item.max_qty !== undefined;
        },

        bindQtyStepper: function ($qty, $decrement, $increment, min, max) {
            function changeBy(delta) {
                var value = parseFloat($qty.val());

                if (isNaN(value)) {
                    value = min;
                }

                $qty.val(Math.min(max, Math.max(min, value + delta))).trigger('change');
            }

            function onButtonKeydown(event) {
                if (event.key === 'Enter' || event.key === ' ' || event.key === 'Spacebar') {
                    event.preventDefault();
                    $(event.currentTarget).trigger('click');
                }
            }

            $decrement.on('click', function () { changeBy(-1); }).on('keydown', onButtonKeydown);
            $increment.on('click', function () { changeBy(1); }).on('keydown', onButtonKeydown);
        },

        renderInfo: function (item) {
            var $info = $('<div>').addClass('smart-cart-modal__info'),
                $name = $('<span>').addClass('smart-cart-modal__name'),
                $options;

            if (item.url) {
                $('<a>').attr({ href: item.url, target: '_blank', rel: 'noopener' }).text(item.name).appendTo($name);
            } else {
                $name.text(item.name);
            }

            $name.appendTo($info);
            $('<span>').addClass('smart-cart-modal__sku').text(item.sku).appendTo($info);

            if (this.hasMaxQty(item) && item.requested_qty > item.max_qty) {
                $('<span>').addClass('smart-cart-modal__stock-note')
                    .text($t('Requested: %1, available: %2').replace('%1', item.requested_qty).replace('%2', item.max_qty))
                    .appendTo($info);
            }

            if (item.type === 'configurable' && item.options && item.options.length) {
                $options = $('<div>').addClass('smart-cart-modal__options');

                $.each(item.options, function (index, option) {
                    $('<span>').addClass('smart-cart-modal__option')
                        .append($('<b>').text(option.label + ':'))
                        .append(document.createTextNode(' ' + option.value))
                        .appendTo($options);
                });

                $options.appendTo($info);
            }

            return $info;
        },

        unmatchedMessage: function (unmatched) {
            return $t('We could not match these lines: ') + unmatched.join(', ');
        },

        collectSelected: function ($rows) {
            var items = [];

            $rows.find('.smart-cart-modal__item').each(function () {
                var $row = $(this);

                if (!$row.find('[data-role="select"]').prop('checked')) {
                    return;
                }

                items.push({
                    sku: $row.attr('data-sku'),
                    qty: $row.find('[data-role="qty"]').val(),
                    is_qty_decimal: $row.find('[data-role="qty"]').attr('data-is-qty-decimal') === 'true'
                });
            });

            return items;
        },

        hasInvalidQuantity: function (items) {
            return items.some(function (item) {
                var qty = Number(item.qty);

                if (isNaN(qty) || qty <= 0) {
                    return true;
                }

                return !item.is_qty_decimal && !Number.isInteger(qty);
            });
        },

        getAjaxErrorMessage: function (jqXHR, fallbackMessage) {
            if (jqXHR && jqXHR.status === 429 && jqXHR.responseJSON && jqXHR.responseJSON.message) {
                return jqXHR.responseJSON.message;
            }

            return fallbackMessage;
        }
    };
});
