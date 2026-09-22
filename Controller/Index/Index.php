<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Controller\Index;

class Index implements \Magento\Framework\App\Action\HttpGetActionInterface
{
    public function __construct(
        protected \Magento\Framework\View\Result\PageFactory $resultPageFactory,
        protected \Magento\Framework\Controller\ResultFactory $resultFactory,
        protected \Magento\Framework\UrlInterface $urlBuilder,
        protected \Magento\Customer\Model\Session $customerSession,
        protected \MageSuite\SmartCart\Helper\Configuration $configuration
    ) {
    }

    public function execute(): \Magento\Framework\Controller\ResultInterface
    {
        if (!$this->configuration->isFrontendEnabled()) {
            throw new \Magento\Framework\Exception\NotFoundException(__('Page not found.'));
        }

        if (!$this->configuration->isAllowedForCustomerGroup((int) $this->customerSession->getCustomerGroupId())) {
            throw new \Magento\Framework\Exception\NotFoundException(__('Page not found.'));
        }

        if ($this->configuration->isCustomerLoginRequired() && !$this->customerSession->isLoggedIn()) {
            return $this->redirectToLogin();
        }

        $resultPage = $this->resultPageFactory->create();
        $resultPage->getConfig()->getTitle()->set(__('Smart Cart'));

        return $resultPage;
    }

    protected function redirectToLogin(): \Magento\Framework\Controller\ResultInterface
    {
        $this->customerSession->setBeforeAuthUrl($this->urlBuilder->getUrl('smartcart'));

        $resultRedirect = $this->resultFactory->create(\Magento\Framework\Controller\ResultFactory::TYPE_REDIRECT);

        return $resultRedirect->setPath('customer/account/login');
    }
}
