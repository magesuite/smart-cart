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
    protected const CAMERA_CAPTURE_EXTENSIONS = ['jpg', 'jpeg'];

    public function __construct(
        protected \Magento\Framework\Data\Form\FormKey $formKey,
        protected \Magento\Framework\UrlInterface $urlBuilder,
        protected \MageSuite\SmartCart\Helper\Configuration $configuration,
        protected \Magento\Framework\View\LayoutInterface $layout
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

    /**
     * HTML accept attribute value, e.g. ".pdf,.png,.jpg".
     */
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

    /**
     * Whether the admin-configured allowed extensions include a format a phone camera can
     * realistically produce, so offering "take a photo" wouldn't hand the server a file type
     * it will then reject (e.g. only "png" allowed, but the camera always captures JPEG).
     */
    public function isCameraCaptureSupported(): bool
    {
        return (bool) $this->getCameraAcceptExtensions();
    }

    /**
     * HTML accept attribute value for the camera input, restricted to the configured extensions
     * a camera capture can actually satisfy, e.g. ".jpg,.jpeg".
     */
    public function getCameraAcceptAttribute(): string
    {
        $extensions = array_map(
            static fn (string $extension): string => '.' . $extension,
            $this->getCameraAcceptExtensions()
        );

        return implode(',', $extensions);
    }

    /**
     * @return string[]
     */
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
}
