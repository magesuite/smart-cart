/* global grecaptcha */
define([
    'jquery',
    'Magento_Ui/js/modal/modal',
    'mage/translate',
    'MageSuite_SmartCart/js/results-renderer',
    'mage/cookies'
], function ($, modal, $t, resultsRenderer, mageCookies) {
    'use strict';

    /**
     * Smart Cart widget: opens a popup to upload an invoice/order PDF, spreadsheet or photo,
     * reads it via XHR, lets the shopper review and deselect products, then adds the selection
     * to the cart.
     *
     * @param {Object} config - urls, form key and file field name provided via x-magento-init
     * @param {HTMLElement} element - the widget root element
     */
    return function (config, element) {
        var $root = $(element),
            $trigger = $root.find('[data-role="open"]'),
            $modal = $root.find('[data-role="modal"]'),
            $uploadStep = $modal.find('[data-role="upload-step"]'),
            $dropzone = $modal.find('.smart-cart-modal__dropzone'),
            $file = $modal.find('[data-role="file"]'),
            $camera = $modal.find('[data-role="camera"]'),
            $fileName = $modal.find('[data-role="file-name"]'),
            $uploadBtn = $modal.find('[data-role="upload-btn"]'),
            $loader = $modal.find('[data-role="loader"]'),
            $loaderText = $modal.find('[data-role="loader-text"]'),
            defaultLoaderText = $loaderText.text(),
            $resultsStep = $modal.find('[data-role="results-step"]'),
            $rows = $modal.find('[data-role="rows"]'),
            $addBtn = $modal.find('[data-role="add-btn"]'),
            $unmatched = $modal.find('[data-role="unmatched"]'),
            $error = $modal.find('[data-role="error"]'),
            defaultHint = $fileName.text();

        $modal.modal({
            type: 'popup',
            modalClass: 'smart-cart-modal-wrapper',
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
            if (config.preferCookieFormKey) {
                return $.mage.cookies.get('form_key') || config.formKey;
            }

            return config.formKey;
        }

        /**
         * Only ever reached on the storefront: config.recaptcha is set solely by the frontend widget
         * block, never by the admin order-create one, so the admin widget never triggers this require()
         * call. Magento_ReCaptchaWebapiUi ships no adminhtml web assets at all, so loading it eagerly
         * via the top-level define() would break the admin widget with a RequireJS script error even
         * though it never uses reCAPTCHA.
         *
         * @param {String} recaptchaId
         * @return {jQuery.Deferred}
         */
        function getRecaptchaToken(recaptchaId) {
            var deferred = $.Deferred();

            if (!config.recaptcha || !config.recaptcha.enabled || !recaptchaId) {
                deferred.resolve('');
                return deferred.promise();
            }

            require(['Magento_ReCaptchaWebapiUi/js/webapiReCaptchaRegistry'], function (recaptchaRegistry) {
                if (typeof recaptchaRegistry.triggers[recaptchaId] !== 'function') {
                    deferred.resolve('');
                    return;
                }

                delete recaptchaRegistry.tokens[recaptchaId];
                recaptchaRegistry.addListener(recaptchaId, function (token) {
                    deferred.resolve(token || '');
                });
                recaptchaRegistry.triggers[recaptchaId]();
            });

            return deferred.promise();
        }

        /**
         * A visible reCAPTCHA widget keeps showing its already-solved state after its token is consumed
         * by a request, so re-triggering it just returns the same spent token via grecaptcha.getResponse()
         * instead of asking the shopper to verify again. Resetting it after every submission forces a
         * fresh token on the next attempt, whether that attempt succeeded or failed.
         *
         * @param {String} recaptchaId
         */
        function resetRecaptchaWidget(recaptchaId) {
            if (!config.recaptcha || !config.recaptcha.enabled || !recaptchaId) {
                return;
            }

            require([
                'Magento_ReCaptchaFrontendUi/js/registry',
                'Magento_ReCaptchaWebapiUi/js/webapiReCaptchaRegistry'
            ], function (widgetRegistry, tokenRegistry) {
                var index = widgetRegistry.ids().indexOf(recaptchaId),
                    widgetId = index !== -1 ? widgetRegistry.captchaList()[index] : null;

                delete tokenRegistry.tokens[recaptchaId];

                if (widgetId === null || typeof grecaptcha === 'undefined' || typeof grecaptcha.reset !== 'function') {
                    return;
                }

                grecaptcha.reset(widgetId);
            });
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

        function showStep(step, loaderMessage) {
            $uploadStep.toggle(step === 'upload');
            $loader.toggle(step === 'loading');
            $resultsStep.toggle(step === 'results');

            if (step === 'loading') {
                $loaderText.text(loaderMessage || defaultLoaderText);
            }
        }

        function showError(message) {
            $error.text(message).show();
        }

        function hideError() {
            $error.hide().empty();
        }

        function upload() {
            var file = $file.length ? $file[0].files[0] : null,
                recaptchaId = config.recaptcha && config.recaptcha.uploadId;

            if (!file) {
                showError($t('Please choose a file first.'));
                return;
            }

            hideError();
            showStep('loading');

            getRecaptchaToken(recaptchaId).then(function (recaptchaToken) {
                var formData = new FormData();

                formData.append('form_key', getFormKey());
                formData.append(config.fileField, file);
                formData.append('g-recaptcha-response', recaptchaToken);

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
                }).fail(function (jqXHR) {
                    showStep('upload');
                    showError(resultsRenderer.getAjaxErrorMessage(jqXHR, $t('Upload failed. Please try again.')));
                }).always(function () {
                    resetRecaptchaWidget(recaptchaId);
                });
            });
        }

        function renderRows(items) {
            var renderOptions = { enableQtyStepper: config.enableQtyStepper !== false };

            $rows.empty();

            $.each(items, function (index, item) {
                $rows.append(resultsRenderer.renderItem(item, renderOptions));
            });

            $rows.find('[data-role="select"]').on('change', function () {
                $(this).closest('.smart-cart-modal__item')
                    .toggleClass('is-unselected', !$(this).prop('checked'));
                updateAddState();
            });
        }

        function renderUnmatched(unmatched) {
            if (!unmatched || !unmatched.length) {
                $unmatched.hide().empty();
                return;
            }

            $unmatched.text(resultsRenderer.unmatchedMessage(unmatched)).show();
        }

        function updateAddState() {
            $addBtn.prop('disabled', $rows.find('[data-role="select"]:checked').length === 0);
        }

        function addToCart() {
            var items = resultsRenderer.collectSelected($rows),
                recaptchaId = config.recaptcha && config.recaptcha.addToCartId;

            if (!items.length) {
                showError($t('Please select at least one product.'));
                return;
            }

            if (resultsRenderer.hasInvalidQuantity(items)) {
                showError($t('Please enter a valid quantity greater than 0 for each selected product.'));
                return;
            }

            hideError();
            showStep('loading', $t('Adding the selected products to your cart…'));

            getRecaptchaToken(recaptchaId).then(function (recaptchaToken) {
                $.ajax({
                    url: config.addToCartUrl,
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        form_key: getFormKey(),
                        'g-recaptcha-response': recaptchaToken,
                        items: JSON.stringify(items.map(function (item) {
                            return { sku: item.sku, qty: Number(item.qty) };
                        }))
                    }
                }).done(function (response) {
                    if (!response.success) {
                        showStep('results');
                        showError(response.message || $t('We could not add the products to your basket.'));
                        return;
                    }

                    if (response.redirect_url) {
                        window.location.href = response.redirect_url;
                        return;
                    }

                    if (window.order && typeof window.order.loadArea === 'function') {
                        $modal.modal('closeModal');
                        window.order.loadArea(['items', 'shipping_method', 'totals', 'billing_method'], true);
                        return;
                    }

                    window.location.reload();
                }).fail(function () {
                    showStep('results');
                    showError($t('We could not add the products. Please try again.'));
                }).always(function () {
                    resetRecaptchaWidget(recaptchaId);
                });
            });
        }
    };
});
