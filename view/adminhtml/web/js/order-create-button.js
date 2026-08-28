define([
    'jquery',
    'prototype'
], function ($) {
    'use strict';

    var MAX_ATTEMPTS = 40,
        RETRY_DELAY_MS = 50;

    /**
     * @param {Object} config - {label} for the button text, provided via data-mage-init
     * @param {HTMLElement} element - the smart-cart widget root; its hidden trigger receives the proxied click
     */
    return function (config, element) {
        var $trigger = $(element).find('[data-role="open"]'),
            buttonId = 'smart_cart_admin_upload_trigger';

        waitForItemsArea(function (order) {
            addButton();

            order.itemsArea.onLoad = order.itemsArea.onLoad.wrap(function (proceed) {
                proceed();
                addButton();
            });
        });

        function waitForItemsArea(callback, attemptsLeft) {
            attemptsLeft = typeof attemptsLeft === 'undefined' ? MAX_ATTEMPTS : attemptsLeft;

            if (window.order && window.order.itemsArea) {
                callback(window.order);
                return;
            }

            if (attemptsLeft <= 0) {
                return;
            }

            window.setTimeout(function () {
                waitForItemsArea(callback, attemptsLeft - 1);
            }, RETRY_DELAY_MS);
        }

        function addButton() {
            var $actions = $('#order-items .admin__page-section-title .actions');

            if (!$actions.length || $('#' + buttonId).length) {
                return;
            }

            $('<button/>', {
                type: 'button',
                id: buttonId,
                'class': 'action-secondary'
            })
                .append($('<span/>').text(config.label))
                .on('click', function (event) {
                    event.preventDefault();
                    $trigger.trigger('click');
                })
                .appendTo($actions);
        }
    };
});
