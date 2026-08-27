<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Backpressure;

class UploadBackpressureGuard
{
    public function __construct(
        protected \Magento\Framework\App\RequestInterface $request,
        protected \Magento\Framework\App\BackpressureEnforcerInterface $backpressureEnforcer,
        protected \Magento\Framework\App\Backpressure\IdentityProviderInterface $identityProvider,
        protected \MageSuite\SmartCart\Model\Backpressure\ExtractLimitConfigManager $limitConfigManager
    ) {
    }

    public function guard(\Magento\Framework\App\ActionInterface $action): void
    {
        if (!$this->limitConfigManager->isEnforcementEnabled()) {
            return;
        }

        $context = new \Magento\Framework\App\Request\Backpressure\ControllerContext(
            $this->request,
            $this->identityProvider->fetchIdentity(),
            $this->identityProvider->fetchIdentityType(),
            \MageSuite\SmartCart\Model\Backpressure\ExtractLimitConfigManager::REQUEST_TYPE_ID,
            $action
        );

        $this->backpressureEnforcer->enforce($context);
    }
}
