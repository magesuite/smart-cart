<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Backpressure;

class ExtractLimitConfigManager implements \Magento\Framework\App\Backpressure\SlidingWindow\LimitConfigManagerInterface
{
    public const string REQUEST_TYPE_ID = 'smartcart_upload';

    public function __construct(
        protected \MageSuite\SmartCart\Helper\Configuration $configuration
    ) {
    }

    public function readLimit(\Magento\Framework\App\Backpressure\ContextInterface $context): \Magento\Framework\App\Backpressure\SlidingWindow\LimitConfig
    {
        $limit = match ($context->getIdentityType()) {
            \Magento\Framework\App\Backpressure\ContextInterface::IDENTITY_TYPE_ADMIN,
            \Magento\Framework\App\Backpressure\ContextInterface::IDENTITY_TYPE_CUSTOMER => $this->configuration->getBackpressureLimit(),
            \Magento\Framework\App\Backpressure\ContextInterface::IDENTITY_TYPE_IP => $this->configuration->getBackpressureGuestLimit(),
            default => throw new \Magento\Framework\Exception\RuntimeException(__('Identity type not found')),
        };

        return new \Magento\Framework\App\Backpressure\SlidingWindow\LimitConfig($limit, $this->configuration->getBackpressurePeriod());
    }

    public function isEnforcementEnabled(): bool
    {
        return $this->configuration->isBackpressureEnabled();
    }
}
