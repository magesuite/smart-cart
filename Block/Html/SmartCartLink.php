<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Block\Html;

class SmartCartLink extends \Magento\Framework\View\Element\Html\Link\Current
{
    public function __construct(
        \Magento\Framework\View\Element\Template\Context $context,
        \Magento\Framework\App\DefaultPathInterface $defaultPath,
        protected \MageSuite\SmartCart\Helper\Configuration $configuration,
        array $data = []
    ) {
        parent::__construct($context, $defaultPath, $data);
    }

    protected function _toHtml() //phpcs:ignore
    {
        if (!$this->configuration->isEnabled()) {
            return '';
        }

        return parent::_toHtml();
    }
}
