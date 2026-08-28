<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\ViewModel;

class FormConfig implements \Magento\Framework\View\Element\Block\ArgumentInterface
{
    /**
     * Extensions a phone camera realistically produces (JPEG, occasionally transcoded from HEIC
     * by the browser). Used to gate camera capture on formats the server will actually accept,
     * rather than any configured image type.
     */
    protected const array CAMERA_CAPTURE_EXTENSIONS = ['jpg', 'jpeg'];

    public const string RECAPTCHA_KEY = 'smart_cart';

    public function __construct(
        protected \Magento\Framework\Data\Form\FormKey $formKey,
        protected \Magento\Framework\UrlInterface $urlBuilder,
        protected \MageSuite\SmartCart\Helper\Configuration $configuration,
        protected \Magento\Framework\View\LayoutInterface $layout,
        protected \Magento\ReCaptchaUi\Model\IsCaptchaEnabledInterface $isCaptchaEnabled
    ) {
    }

    public function getFormKey(): string
    {
        return $this->formKey->getFormKey();
    }

    public function getExtractUrl(): string
    {
        return $this->urlBuilder->getUrl('smartcart/ajax/extract');
    }

    public function getAddToCartUrl(): string
    {
        return $this->urlBuilder->getUrl('smartcart/ajax/addToCart');
    }

    public function getFileFieldName(): string
    {
        return \MageSuite\SmartCart\Controller\Upload\Index::FILE_FIELD;
    }

    public function getAcceptAttribute(): string
    {
        $extensions = array_map(
            static fn (string $extension): string => '.' . $extension,
            $this->configuration->getAllowedExtensions()
        );

        return implode(',', $extensions);
    }

    public function getAllowedExtensionsLabel(): string
    {
        return implode(', ', $this->configuration->getAllowedExtensions());
    }

    public function getMaxFileSizeMb(): int
    {
        return (int) round($this->configuration->getMaxFileSizeBytes() / 1024 / 1024);
    }

    public function isCameraCaptureSupported(): bool
    {
        return (bool) $this->getCameraAcceptExtensions();
    }

    public function getCameraAcceptAttribute(): string
    {
        $extensions = array_map(
            static fn (string $extension): string => '.' . $extension,
            $this->getCameraAcceptExtensions()
        );

        return implode(',', $extensions);
    }

    protected function getCameraAcceptExtensions(): array
    {
        return array_intersect(self::CAMERA_CAPTURE_EXTENSIONS, $this->configuration->getAllowedExtensions());
    }

    public function getButtonIconHtml(): string
    {
        return $this->layout->createBlock(
            \MageSuite\ThemeHelpers\Block\Icon::class,
            '',
            [
                'data' => [
                    'icon_url' => 'images/icons/button/icon-default-primary.svg',
                    'css_class' => 'cs-button__icon cs-smartcart__button-icon',
                    'alt_text' => (string) __('Submit'),
                    'inlined' => true,
                    'lazy_loaded' => true,
                ],
            ]
        )->toHtml();
    }

    public function isRecaptchaEnabled(): bool
    {
        return $this->isCaptchaEnabled->isCaptchaEnabledFor(self::RECAPTCHA_KEY);
    }

    public function getUploadRecaptchaId(string $uid): string
    {
        return $uid . '-recaptcha-upload';
    }

    public function getAddToCartRecaptchaId(string $uid): string
    {
        return $uid . '-recaptcha-add';
    }

    public function getRecaptchaHtml(string $recaptchaId): string
    {
        return $this->layout->createBlock(
            \Magento\ReCaptchaUi\Block\ReCaptcha::class,
            '',
            [
                'data' => [
                    'template' => 'Magento_ReCaptchaFrontendUi::recaptcha.phtml',
                    'recaptcha_for' => self::RECAPTCHA_KEY,
                    'recaptcha_id' => $recaptchaId,
                    'jsLayout' => [
                        'components' => [
                            'recaptcha' => [
                                'component' => 'Magento_ReCaptchaWebapiUi/js/webapiReCaptcha',
                            ],
                        ],
                    ],
                ],
            ]
        )->toHtml();
    }
}
