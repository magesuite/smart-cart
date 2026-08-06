<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Controller\Upload;

class Index implements \Magento\Framework\App\Action\HttpPostActionInterface
{
    public const string FILE_FIELD = 'smart_order_file';

    public function __construct(
        protected \Magento\Framework\App\RequestInterface $request,
        protected \Magento\Framework\Controller\ResultFactory $resultFactory,
        protected \Magento\Framework\Message\ManagerInterface $messageManager,
        protected \MageSuite\SmartCart\Helper\Configuration $configuration,
        protected \MageSuite\SmartCart\Model\File\UploadedFileReader $uploadedFileReader,
        protected \MageSuite\SmartCart\Api\SmartCartProcessorInterface $smartCartProcessor,
        protected \MageSuite\SmartCart\Model\Cart\CartFiller $cartFiller,
        protected \Psr\Log\LoggerInterface $logger
    ) {
    }

    public function execute(): \Magento\Framework\Controller\ResultInterface
    {
        $resultRedirect = $this->resultFactory->create(\Magento\Framework\Controller\ResultFactory::TYPE_REDIRECT);

        if (!$this->configuration->isEnabled()) {
            throw new \Magento\Framework\Exception\NotFoundException(__('Page not found.'));
        }

        try {
            $file = $this->uploadedFileReader->read((array) $this->request->getFiles(self::FILE_FIELD));
            $matchResults = $this->smartCartProcessor->process($file);
            $summary = $this->cartFiller->fill($matchResults);

            $this->addSummaryMessages($summary);

            if ($summary->getAddedCount() > 0) {
                return $resultRedirect->setPath('checkout/cart');
            }
        } catch (\Magento\Framework\Exception\LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        } catch (\Throwable $exception) {
            $this->logger->error('Smart Cart upload failed: ' . $exception->getMessage(), ['exception' => $exception]);
            $this->messageManager->addErrorMessage(__('Sorry, we could not process your file. Please try again.'));
        }

        return $resultRedirect->setPath('smartcart');
    }

    protected function addSummaryMessages(\MageSuite\SmartCart\Model\Data\FillSummary $summary): void
    {
        if ($summary->getAddedCount() > 0) {
            $this->messageManager->addSuccessMessage(
                __('We added %1 product(s) to your basket. Please review it before checkout.', $summary->getAddedCount())
            );
        }

        if ($summary->getAddedCount() === 0) {
            $this->messageManager->addNoticeMessage(
                __('We could not match any products from your file. Please try a clearer file or add products manually.')
            );
        }

        if ($summary->hasUnmatched()) {
            $this->messageManager->addNoticeMessage(
                __('These lines could not be matched: %1.', implode(', ', $summary->getUnmatchedLabels()))
            );
        }
    }
}
