<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Controller\Index;

class Index implements \Magento\Framework\App\Action\HttpGetActionInterface
{
    public function __construct(
        protected \Magento\Framework\View\Result\PageFactory $resultPageFactory,
        protected \MageSuite\SmartCart\Helper\Configuration $configuration
    ) {
    }

    public function execute(): \Magento\Framework\View\Result\Page
    {
        if (!$this->configuration->isEnabled()) {
            throw new \Magento\Framework\Exception\NotFoundException(__('Page not found.'));
        }

        $resultPage = $this->resultPageFactory->create();
        $resultPage->getConfig()->getTitle()->set(__('Smart Cart'));

        return $resultPage;
    }
}
