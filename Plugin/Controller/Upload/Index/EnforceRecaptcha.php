<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Plugin\Controller\Upload\Index;

class EnforceRecaptcha
{
    public function __construct(
        protected \MageSuite\SmartCart\Model\Recaptcha\RecaptchaGuard $recaptchaGuard,
        protected \Magento\Framework\Controller\ResultFactory $resultFactory,
        protected \Magento\Framework\Message\ManagerInterface $messageManager
    ) {
    }

    public function aroundExecute(
        \MageSuite\SmartCart\Controller\Upload\Index $subject,
        callable $proceed
    ): \Magento\Framework\Controller\ResultInterface {
        if ($this->recaptchaGuard->isValid()) {
            return $proceed();
        }

        $this->messageManager->addErrorMessage(__('Please confirm you are not a robot and try again.'));

        return $this->resultFactory->create(\Magento\Framework\Controller\ResultFactory::TYPE_REDIRECT)->setPath('smartcart');
    }
}
