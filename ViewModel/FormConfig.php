<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\ViewModel;

class FormConfig implements \Magento\Framework\View\Element\Block\ArgumentInterface
{
    public function __construct(
        protected \Magento\Framework\Data\Form\FormKey $formKey,
        protected \Magento\Framework\UrlInterface $urlBuilder,
        protected \MageSuite\SmartCart\Helper\Configuration $configuration
    ) {
    }

    public function getFormKey(): string
    {
        return $this->formKey->getFormKey();
    }

    public function getActionUrl(): string
    {
        return $this->urlBuilder->getUrl('smartcart/upload');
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
}
