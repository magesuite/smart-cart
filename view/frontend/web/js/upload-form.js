define(['jquery', 'mage/translate'], function ($, $t) {
    'use strict';

    const defaults = {
        submitSelector: '[data-smart-order-submit]',
        submitLabelSelector: 'span',
        fileSelector: '[data-smart-order-file]',
        cameraSelector: '[data-smart-order-camera]',
        processingLabel: $t('Processing your file…')
    };

    /**
     * Progressive enhancement for the Smart Cart upload form: keeps the submit
     * button disabled while the file is being uploaded and processed so the
     * shopper cannot submit twice during the (potentially slow) AI step, and
     * funnels a camera-captured photo into the main file input.
     *
     * @param {Object} config - options provided via data-mage-init / x-magento-init
     * @param {HTMLElement} element - the form element the component is bound to
     */
    return function (config, element) {
        const options = $.extend({}, defaults, config || {});
        const $form = $(element);
        const $submit = $form.find(options.submitSelector);
        const $file = $form.find(options.fileSelector);
        const $camera = $form.find(options.cameraSelector);

        $form.on('submit', () => {
            $submit.prop('disabled', true).addClass('disabled');
            $submit.find(options.submitLabelSelector).text(options.processingLabel);
        });

        $camera.on('change', useCameraCapture);

        /**
         * Funnels a photo captured via the camera input into the main file input,
         * so the form only ever submits a single named file field.
         */
        function useCameraCapture() {
            const file = $camera.length ? $camera[0].files[0] : null;

            if (!file || typeof DataTransfer === 'undefined' || !$file.length) {
                return;
            }

            const dataTransfer = new DataTransfer();

            dataTransfer.items.add(file);
            $file[0].files = dataTransfer.files;
            $camera.val('');
        }
    };
});
