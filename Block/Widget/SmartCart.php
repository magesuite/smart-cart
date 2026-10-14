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
        protected \Magento\Framework\Serialize\SerializerInterface $serializer,
        protected \Magento\Framework\App\Http\Context $httpContext,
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
        if (!$this->configuration->isFrontendEnabled()) {
            return false;
        }

        if (!$this->configuration->isAllowedForCustomerGroup($this->getCurrentCustomerGroupId())) {
            return false;
        }

        return !$this->configuration->isCustomerLoginRequired()
            || (bool) $this->httpContext->getValue(\Magento\Customer\Model\Context::CONTEXT_AUTH);
    }

    protected function getCurrentCustomerGroupId(): int
    {
        return (int) $this->httpContext->getValue(\Magento\Customer\Model\Context::CONTEXT_GROUP);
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
        return $this->serializer->serialize([
            '#' . $uid => [
                'MageSuite_SmartCart/js/smart-cart-modal' => [
                    'extractUrl' => $this->formConfig->getExtractUrl(),
                    'addToCartUrl' => $this->formConfig->getAddToCartUrl(),
                    'formKey' => $this->formConfig->getFormKey(),
                    'fileField' => $this->formConfig->getFileFieldName(),
                    'title' => $this->getModalTitle(),
                    'preferCookieFormKey' => true,
                    'recaptcha' => [
                        'enabled' => $this->isRecaptchaEnabled(),
                        'uploadId' => $this->getUploadRecaptchaId($uid),
                        'addToCartId' => $this->getAddToCartRecaptchaId($uid),
                    ],
                ],
            ],
        ]);
    }

    public function isRecaptchaEnabled(): bool
    {
        return $this->formConfig->isRecaptchaEnabled();
    }

    public function getUploadRecaptchaId(string $uid): string
    {
        return $this->formConfig->getUploadRecaptchaId($uid);
    }

    public function getAddToCartRecaptchaId(string $uid): string
    {
        return $this->formConfig->getAddToCartRecaptchaId($uid);
    }

    public function getRecaptchaHtml(string $recaptchaId): string
    {
        return $this->formConfig->getRecaptchaHtml($recaptchaId);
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
