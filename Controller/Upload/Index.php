<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Controller\Upload;

class Index implements \Magento\Framework\App\Action\HttpPostActionInterface
{
    public const string FILE_FIELD = 'smart_order_file';

    public function __construct(
        protected \Magento\Framework\App\RequestInterface $request,
        protected \Magento\Framework\Controller\ResultFactory $resultFactory,
        protected \Magento\Framework\UrlInterface $urlBuilder,
        protected \Magento\Customer\Model\Session $customerSession,
        protected \MageSuite\SmartCart\Helper\Configuration $configuration,
        protected \MageSuite\SmartCart\Model\Upload\UploadRequestHandler $uploadRequestHandler
    ) {
    }

    public function execute(): \Magento\Framework\Controller\ResultInterface
    {
        $resultRedirect = $this->resultFactory->create(\Magento\Framework\Controller\ResultFactory::TYPE_REDIRECT);

        if (!$this->configuration->isFrontendEnabled()) {
            throw new \Magento\Framework\Exception\NotFoundException(__('Page not found.'));
        }

        if (!$this->configuration->isAllowedForCustomerGroup((int) $this->customerSession->getCustomerGroupId())) {
            throw new \Magento\Framework\Exception\NotFoundException(__('Page not found.'));
        }

        if ($this->configuration->isCustomerLoginRequired() && !$this->customerSession->isLoggedIn()) {
            $this->customerSession->setBeforeAuthUrl($this->urlBuilder->getUrl('smartcart'));

            return $resultRedirect->setPath('customer/account/login');
        }

        $hasAddedItems = $this->uploadRequestHandler->handle($this->request, $this, self::FILE_FIELD);

        return $resultRedirect->setPath($hasAddedItems ? 'checkout/cart' : 'smartcart');
    }
}
