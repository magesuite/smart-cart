<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Plugin\Controller\Ajax\AddToCart;

class EnforceRecaptcha
{
    public function __construct(
        protected \MageSuite\SmartCart\Model\Recaptcha\RecaptchaGuard $recaptchaGuard,
        protected \Magento\Framework\Controller\ResultFactory $resultFactory
    ) {
    }

    public function aroundExecute(
        \MageSuite\SmartCart\Controller\Ajax\AddToCart $subject,
        callable $proceed
    ): \Magento\Framework\Controller\ResultInterface {
        if ($this->recaptchaGuard->isValid()) {
            return $proceed();
        }

        return $this->resultFactory->create(\Magento\Framework\Controller\ResultFactory::TYPE_JSON)->setData([
            'success' => false,
            'message' => (string) __('Please confirm you are not a robot and try again.'),
        ]);
    }
}
