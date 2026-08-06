define([
    'jquery',
    'mage/translate'
], function ($, $t) {
    'use strict';

    /**
     * Builds the review-table markup and validates the selection for extracted Smart Cart line
     * items. Shared between the modal widget and the standalone upload form so both present and
     * validate results identically.
     */
    return {
        renderItem: function (item) {
            var $item = $('<div>').addClass('smart-cart-modal__item').attr('data-sku', item.sku),
                $select = $('<input type="checkbox" checked>')
                    .addClass('smart-cart-modal__select').attr('data-role', 'select'),
                $thumb = $('<div>').addClass('smart-cart-modal__thumb'),
                $qty = $('<input type="number">')
                    .attr(item.is_qty_decimal ? { min: '0.0001', step: 'any' } : { min: '1', step: '1' })
                    .attr('data-role', 'qty').attr('data-is-qty-decimal', !!item.is_qty_decimal)
                    .addClass('smart-cart-modal__qty').val(item.qty);

            if (item.image) {
                $('<img>').attr({ src: item.image, alt: item.name, loading: 'lazy' }).appendTo($thumb);
            }

            $select.appendTo($item);
            $thumb.appendTo($item);
            this.renderInfo(item).appendTo($item);
            $qty.appendTo($item);
            $('<div>').addClass('smart-cart-modal__price').text(item.price_formatted).appendTo($item);

            return $item;
        },

        renderInfo: function (item) {
            var $info = $('<div>').addClass('smart-cart-modal__info'),
                $options;

            $('<span>').addClass('smart-cart-modal__name').text(item.name).appendTo($info);
            $('<span>').addClass('smart-cart-modal__sku').text(item.sku).appendTo($info);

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

        /**
         * On HTTP 429 (rate/concurrency limit exceeded) the extract controller returns an
         * actionable message explaining when to retry; surface that instead of a generic
         * failure message so shoppers aren't told to just try again immediately.
         */
        getAjaxErrorMessage: function (jqXHR, fallbackMessage) {
            if (jqXHR && jqXHR.status === 429 && jqXHR.responseJSON && jqXHR.responseJSON.message) {
                return jqXHR.responseJSON.message;
            }

            return fallbackMessage;
        }
    };
});
