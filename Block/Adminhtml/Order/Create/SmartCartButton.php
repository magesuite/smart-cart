<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Block\Adminhtml\Order\Create;

class SmartCartButton extends \Magento\Backend\Block\Template
{
    public const TEMPLATE = 'MageSuite_SmartCart::order/create/smart-cart.phtml';

    public function __construct(
        \Magento\Backend\Block\Template\Context $context,
        protected \MageSuite\SmartCart\Helper\Configuration $configuration,
        protected \Magento\Framework\Serialize\Serializer\Json $json,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    protected function _construct(): void //phpcs:ignore
    {
        parent::_construct();

        if (!$this->hasData('template')) {
            $this->setTemplate(self::TEMPLATE);
        }
    }

    public function isEnabled(): bool
    {
        if (!$this->configuration->isEnabledForAdmin()) {
            return false;
        }

        return $this->_authorization->isAllowed(
            \MageSuite\SmartCart\Controller\Adminhtml\Order\Extract::ADMIN_RESOURCE
        );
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

    public function getInitDataForJS(): string
    {
        return $this->json->serialize([
            'MageSuite_SmartCart/js/smart-cart-modal' => [
                'extractUrl' => $this->getUrl('smartcart/order/extract'),
                'addToCartUrl' => $this->getUrl('smartcart/order/addItems'),
                'formKey' => $this->getFormKey(),
                'fileField' => \MageSuite\SmartCart\Controller\Upload\Index::FILE_FIELD,
                'title' => (string) __('Fill order items from a file'),
                // The frontend-only qty stepper's SVG icons rely on the storefront theme's SCSS
                // (theme-creativeshop/src/MageSuite_SmartCart), which the admin LESS module does
                // not carry over, so the buttons would render unstyled here.
                'enableQtyStepper' => false,
            ],
            'MageSuite_SmartCart/js/order-create-button' => [
                'label' => (string) __('Fill Items From File'),
            ],
        ]);
    }
}
