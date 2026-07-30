define([
    'jquery',
    'Magento_Ui/js/modal/modal',
    'mage/translate',
    'mage/cookies'
], function ($, modal, $t) {
    'use strict';

    /**
     * Smart Cart widget: opens a popup to upload an invoice/order PDF, reads it via XHR,
     * lets the shopper review and deselect products, then adds the selection to the cart.
     *
     * @param {Object} config - urls, form key and file field name provided via x-magento-init
     * @param {HTMLElement} element - the widget root element
     */
    return function (config, element) {
        var $root = $(element),
            $trigger = $root.find('[data-role="open"]'),
            $modal = $root.find('[data-role="modal"]'),
            $uploadStep = $modal.find('[data-role="upload-step"]'),
            $dropzone = $modal.find('.smart-order-modal__dropzone'),
            $file = $modal.find('[data-role="file"]'),
            $camera = $modal.find('[data-role="camera"]'),
            $fileName = $modal.find('[data-role="file-name"]'),
            $uploadBtn = $modal.find('[data-role="upload-btn"]'),
            $loader = $modal.find('[data-role="loader"]'),
            $resultsStep = $modal.find('[data-role="results-step"]'),
            $rows = $modal.find('[data-role="rows"]'),
            $addBtn = $modal.find('[data-role="add-btn"]'),
            $unmatched = $modal.find('[data-role="unmatched"]'),
            $error = $modal.find('[data-role="error"]'),
            defaultHint = $fileName.text();

        $modal.modal({
            type: 'popup',
            modalClass: 'smart-order-modal-wrapper',
            title: config.title,
            responsive: true,
            clickableOverlay: true,
            buttons: []
        });

        $trigger.on('click', function (event) {
            event.preventDefault();
            reset();
            $modal.modal('openModal');
        });

        $uploadBtn.on('click', upload);
        $addBtn.on('click', addToCart);
        $file.on('change', syncFileName);
        $camera.on('change', useCameraCapture);
        bindDragAndDrop();

        function getFormKey() {
            return $.mage.cookies.get('form_key') || config.formKey;
        }

        function syncFileName() {
            var file = $file.length ? $file[0].files[0] : null;

            $dropzone.toggleClass('has-file', !!file);
            $fileName.text(file ? file.name : defaultHint);
        }

        /**
         * Funnels a photo captured via the camera input into the main file input,
         * so upload() has a single source of truth regardless of how the file arrived.
         */
        function useCameraCapture() {
            var file = $camera.length ? $camera[0].files[0] : null,
                dataTransfer;

            if (!file || typeof DataTransfer === 'undefined') {
                return;
            }

            dataTransfer = new DataTransfer();
            dataTransfer.items.add(file);
            $file[0].files = dataTransfer.files;
            $camera.val('');
            syncFileName();
        }

        function bindDragAndDrop() {
            if (!$dropzone.length) {
                return;
            }

            ['dragenter', 'dragover'].forEach(function (name) {
                $dropzone.on(name, function (event) {
                    event.preventDefault();
                    $dropzone.addClass('is-dragover');
                });
            });

            ['dragleave', 'drop'].forEach(function (name) {
                $dropzone.on(name, function (event) {
                    event.preventDefault();
                    $dropzone.removeClass('is-dragover');
                });
            });

            $dropzone.on('drop', function (event) {
                var files = event.originalEvent.dataTransfer && event.originalEvent.dataTransfer.files;

                if (files && files.length) {
                    $file[0].files = files;
                    syncFileName();
                }
            });
        }

        function reset() {
            showStep('upload');
            hideError();
            $rows.empty();
            $unmatched.hide().empty();
            $file.val('');
            $camera.val('');
            syncFileName();
        }

        function showStep(step) {
            $uploadStep.toggle(step === 'upload');
            $loader.toggle(step === 'loading');
            $resultsStep.toggle(step === 'results');
        }

        function showError(message) {
            $error.text(message).show();
        }

        function hideError() {
            $error.hide().empty();
        }

        function upload() {
            var file = $file.length ? $file[0].files[0] : null,
                formData;

            if (!file) {
                showError($t('Please choose a file first.'));
                return;
            }

            hideError();
            formData = new FormData();
            formData.append('form_key', getFormKey());
            formData.append(config.fileField, file);
            showStep('loading');

            $.ajax({
                url: config.extractUrl,
                type: 'POST',
                data: formData,
                dataType: 'json',
                processData: false,
                contentType: false
            }).done(function (response) {
                if (!response.success || !response.items || !response.items.length) {
                    showStep('upload');
                    showError(response.message || $t('We could not find any products in that file.'));
                    return;
                }

                renderRows(response.items);
                renderUnmatched(response.unmatched);
                showStep('results');
                updateAddState();
            }).fail(function () {
                showStep('upload');
                showError($t('Upload failed. Please try again.'));
            });
        }

        function renderRows(items) {
            $rows.empty();

            $.each(items, function (index, item) {
                $rows.append(renderItem(item));
            });

            $rows.find('[data-role="select"]').on('change', function () {
                $(this).closest('.smart-order-modal__item')
                    .toggleClass('is-unselected', !$(this).prop('checked'));
                updateAddState();
            });
        }

        function renderItem(item) {
            var $item = $('<div>').addClass('smart-order-modal__item').attr('data-sku', item.sku),
                $select = $('<input type="checkbox" checked>')
                    .addClass('smart-order-modal__select').attr('data-role', 'select'),
                $thumb = $('<div>').addClass('smart-order-modal__thumb'),
                $qty = $('<input type="number" min="1" step="1">')
                    .addClass('smart-order-modal__qty').attr('data-role', 'qty').val(item.qty);

            if (item.image) {
                $('<img>').attr({ src: item.image, alt: item.name, loading: 'lazy' }).appendTo($thumb);
            }

            $select.appendTo($item);
            $thumb.appendTo($item);
            renderInfo(item).appendTo($item);
            $qty.appendTo($item);
            $('<div>').addClass('smart-order-modal__price').text(item.price_formatted).appendTo($item);

            return $item;
        }

        function renderInfo(item) {
            var $info = $('<div>').addClass('smart-order-modal__info');

            $('<span>').addClass('smart-order-modal__name').text(item.name).appendTo($info);
            $('<span>').addClass('smart-order-modal__sku').text(item.sku).appendTo($info);

            if (item.type === 'configurable' && item.options && item.options.length) {
                var $options = $('<div>').addClass('smart-order-modal__options');

                $.each(item.options, function (index, option) {
                    $('<span>').addClass('smart-order-modal__option')
                        .append($('<b>').text(option.label + ':'))
                        .append(document.createTextNode(' ' + option.value))
                        .appendTo($options);
                });

                $options.appendTo($info);
            }

            return $info;
        }

        function renderUnmatched(unmatched) {
            if (!unmatched || !unmatched.length) {
                $unmatched.hide().empty();
                return;
            }

            $unmatched
                .text($t('We could not match these lines: ') + unmatched.join(', '))
                .show();
        }

        function collectSelected() {
            var items = [];

            $rows.find('.smart-order-modal__item').each(function () {
                var $row = $(this);

                if (!$row.find('[data-role="select"]').prop('checked')) {
                    return;
                }

                items.push({
                    sku: $row.attr('data-sku'),
                    qty: parseFloat($row.find('[data-role="qty"]').val()) || 1
                });
            });

            return items;
        }

        function updateAddState() {
            $addBtn.prop('disabled', $rows.find('[data-role="select"]:checked').length === 0);
        }

        function addToCart() {
            var items = collectSelected();

            if (!items.length) {
                showError($t('Please select at least one product.'));
                return;
            }

            hideError();
            showStep('loading');

            $.ajax({
                url: config.addToCartUrl,
                type: 'POST',
                dataType: 'json',
                data: { form_key: getFormKey(), items: JSON.stringify(items) }
            }).done(function (response) {
                if (response.success && response.redirect_url) {
                    window.location.href = response.redirect_url;
                    return;
                }

                showStep('results');
                showError(response.message || $t('We could not add the products to your basket.'));
            }).fail(function () {
                showStep('results');
                showError($t('We could not add the products. Please try again.'));
            });
        }
    };
});
