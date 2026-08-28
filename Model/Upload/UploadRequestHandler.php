<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Upload;

class UploadRequestHandler
{
    public function __construct( // phpcs:ignore MageSuite.Classes.MessageManagerOnlyInController.Found
        protected \MageSuite\SmartCart\Model\Upload\UploadedFileProcessor $uploadedFileProcessor,
        protected \MageSuite\SmartCart\Model\Backpressure\UploadBackpressureGuard $backpressureGuard,
        protected \Magento\Framework\Message\ManagerInterface $messageManager,
        protected \Psr\Log\LoggerInterface $logger
    ) {
    }

    public function handle(
        \Magento\Framework\App\RequestInterface $request,
        \Magento\Framework\App\ActionInterface $action,
        string $fileField
    ): bool {
        try {
            $this->backpressureGuard->guard($action);

            $summary = $this->uploadedFileProcessor->process((array) $request->getFiles($fileField));

            $this->addSummaryMessages($summary);

            return $summary->getAddedCount() > 0;
        } catch (\Magento\Framework\App\Backpressure\BackpressureExceededException) {
            $this->messageManager->addErrorMessage(__('Too many requests. Please wait a moment and try again.'));
        } catch (\Magento\Framework\Exception\LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        } catch (\Throwable $exception) {
            $this->logger->error('Smart Cart upload failed: ' . $exception->getMessage(), ['exception' => $exception]);
            $this->messageManager->addErrorMessage(__('Sorry, we could not process your file. Please try again.'));
        }

        return false;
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
