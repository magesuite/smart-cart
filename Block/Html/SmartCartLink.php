<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Block\Html;

class SmartCartLink extends \Magento\Framework\View\Element\Html\Link\Current
{
    public function __construct(
        \Magento\Framework\View\Element\Template\Context $context,
        \Magento\Framework\App\DefaultPathInterface $defaultPath,
        protected \MageSuite\SmartCart\Helper\Configuration $configuration,
        protected \Magento\Framework\App\Http\Context $httpContext,
        array $data = []
    ) {
        parent::__construct($context, $defaultPath, $data);
    }

    protected function _toHtml() //phpcs:ignore
    {
        if (!$this->isAvailable()) {
            return '';
        }

        return parent::_toHtml();
    }

    protected function isAvailable(): bool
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
}
