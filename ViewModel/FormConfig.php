<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\ViewModel;

class FormConfig implements \Magento\Framework\View\Element\Block\ArgumentInterface
{
    protected const IMAGE_EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp', 'gif'];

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
     * Whether the admin-configured allowed extensions include at least one image type,
     * so a "take a photo" camera capture control makes sense to offer.
     */
    public function isCameraCaptureSupported(): bool
    {
        return (bool) array_intersect(self::IMAGE_EXTENSIONS, $this->configuration->getAllowedExtensions());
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
