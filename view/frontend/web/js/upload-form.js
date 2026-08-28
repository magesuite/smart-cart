/* global grecaptcha */
define([
    'jquery',
    'mage/translate',
    'MageSuite_SmartCart/js/results-renderer',
    'mage/cookies',
    'Magento_ReCaptchaWebapiUi/js/webapiReCaptchaRegistry',
    'Magento_ReCaptchaFrontendUi/js/registry'
], function ($, $t, resultsRenderer, mageCookies, recaptchaRegistry, recaptchaWidgetRegistry) {
    'use strict';

    /**
     * Standalone Smart Cart upload page: the same upload -> extract -> review -> add-to-cart
     * flow as the popup widget, driven entirely by AJAX so the shopper moves between the two
     * steps (shown via a step bar) without a full page reload.
     *
     * @param {Object} config - urls, form key and file field name provided via x-magento-init
     * @param {HTMLElement} element - the form root element
     */
    return function (config, element) {
        var $root = $(element),
            $steps = $root.find('.smart-cart__step'),
            $uploadStep = $root.find('[data-role="upload-step"]'),
            $dropzone = $root.find('.smart-cart-modal__dropzone'),
            $file = $root.find('[data-role="file"]'),
            $camera = $root.find('[data-role="camera"]'),
            $fileName = $root.find('[data-role="file-name"]'),
            $uploadBtn = $root.find('[data-role="upload-btn"]'),
            $loader = $root.find('[data-role="loader"]'),
            $loaderText = $root.find('[data-role="loader-text"]'),
            defaultLoaderText = $loaderText.text(),
            $resultsStep = $root.find('[data-role="results-step"]'),
            $rows = $root.find('[data-role="rows"]'),
            $addBtn = $root.find('[data-role="add-btn"]'),
            $restartBtn = $root.find('[data-role="restart-btn"]'),
            $unmatched = $root.find('[data-role="unmatched"]'),
            $error = $root.find('[data-role="error"]'),
            defaultHint = $fileName.text();

        $uploadBtn.on('click', upload);
        $addBtn.on('click', addToCart);
        $restartBtn.on('click', reset);
        $file.on('change', syncFileName);
        $camera.on('change', useCameraCapture);
        bindDragAndDrop();
        showStep('upload');

        function getFormKey() {
            return $.mage.cookies.get('form_key') || config.formKey;
        }

        /**
         * @param {String} recaptchaId
         * @return {jQuery.Deferred}
         */
        function getRecaptchaToken(recaptchaId) {
            var deferred = $.Deferred();

            if (!config.recaptcha || !config.recaptcha.enabled || !recaptchaId
                || typeof recaptchaRegistry.triggers[recaptchaId] !== 'function'
            ) {
                deferred.resolve('');
                return deferred.promise();
            }

            delete recaptchaRegistry.tokens[recaptchaId];
            recaptchaRegistry.addListener(recaptchaId, function (token) {
                deferred.resolve(token || '');
            });
            recaptchaRegistry.triggers[recaptchaId]();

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
            var index, widgetId;

            if (!config.recaptcha || !config.recaptcha.enabled || !recaptchaId) {
                return;
            }

            index = recaptchaWidgetRegistry.ids().indexOf(recaptchaId);
            widgetId = index !== -1 ? recaptchaWidgetRegistry.captchaList()[index] : null;

            delete recaptchaRegistry.tokens[recaptchaId];

            if (widgetId === null || typeof grecaptcha === 'undefined' || typeof grecaptcha.reset !== 'function') {
                return;
            }

            grecaptcha.reset(widgetId);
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
                // A transient overlay shown during both the extract and the add-to-cart AJAX
                // calls; the step indicator should keep reflecting whichever step it belongs to
                // (upload vs. results), not be forced back to step 1.
                $loaderText.text(loaderMessage || defaultLoaderText);
                return;
            }

            updateStepIndicator(step);
        }

        function updateStepIndicator(activeStep) {
            $steps.each(function () {
                var $step = $(this),
                    isActive = $step.attr('data-step') === activeStep,
                    isComplete = activeStep === 'results' && $step.attr('data-step') === 'upload';

                $step.toggleClass('is-active', isActive).toggleClass('is-complete', isComplete);
            });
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
            $rows.empty();

            $.each(items, function (index, item) {
                $rows.append(resultsRenderer.renderItem(item));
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
                    if (response.success && response.redirect_url) {
                        window.location.href = response.redirect_url;
                        return;
                    }

                    showStep('results');
                    showError(response.message || $t('We could not add the products to your basket.'));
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
