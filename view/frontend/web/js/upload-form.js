define(['jquery', 'mage/translate'], function ($, $t) {
    'use strict';

    const defaults = {
        submitSelector: '[data-smart-order-submit]',
        submitLabelSelector: 'span',
        processingLabel: $t('Processing your file…')
    };

    /**
     * Progressive enhancement for the Smart Cart upload form: keeps the submit
     * button disabled while the file is being uploaded and processed so the
     * shopper cannot submit twice during the (potentially slow) AI step.
     *
     * @param {Object} config - options provided via data-mage-init / x-magento-init
     * @param {HTMLElement} element - the form element the component is bound to
     */
    return function (config, element) {
        const options = $.extend({}, defaults, config || {});
        const $form = $(element);
        const $submit = $form.find(options.submitSelector);

        $form.on('submit', () => {
            $submit.prop('disabled', true).addClass('disabled');
            $submit.find(options.submitLabelSelector).text(options.processingLabel);
        });
    };
});
