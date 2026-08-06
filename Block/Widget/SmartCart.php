<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Block\Widget;

class SmartCart extends \Magento\Framework\View\Element\Template implements \Magento\Widget\Block\BlockInterface
{
    public const string TEMPLATE = 'MageSuite_SmartCart::widget/smart-cart.phtml';

    public function __construct(
        \Magento\Framework\View\Element\Template\Context $context,
        protected \MageSuite\SmartCart\Helper\Configuration $configuration,
        protected \MageSuite\SmartCart\ViewModel\FormConfig $formConfig,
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
        return $this->configuration->isEnabled();
    }

    public function getFormConfig(): \MageSuite\SmartCart\ViewModel\FormConfig
    {
        return $this->formConfig;
    }

    public function getButtonLabel(): string
    {
        $label = trim((string) $this->getData('button_label'));

        return $label !== '' ? $label : (string) __('Order from a file');
    }

    public function getModalTitle(): string
    {
        $title = trim((string) $this->getData('modal_title'));

        return $title !== '' ? $title : (string) __('Order from an invoice or order file');
    }

    public function getInitDataForJS(string $uid): string
    {
        return $this->json->serialize([
            '#' . $uid => [
                'MageSuite_SmartCart/js/smart-cart-modal' => [
                    'extractUrl' => $this->formConfig->getExtractUrl(),
                    'addToCartUrl' => $this->formConfig->getAddToCartUrl(),
                    'formKey' => $this->formConfig->getFormKey(),
                    'fileField' => $this->formConfig->getFileFieldName(),
                    'title' => $this->getModalTitle(),
                ],
            ],
        ]);
    }

    public function getButtonIconHtml(): string
    {
        return $this->getLayout()->createBlock(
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

    protected function _toHtml() //phpcs:ignore
    {
        if (!$this->isEnabled()) {
            return '';
        }

        return parent::_toHtml();
    }
}
