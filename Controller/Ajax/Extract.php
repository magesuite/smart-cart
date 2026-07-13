<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Controller\Ajax;

class Extract implements
    \Magento\Framework\App\Action\HttpPostActionInterface,
    \Magento\Framework\App\CsrfAwareActionInterface
{
    public function __construct(
        protected \Magento\Framework\App\RequestInterface $request,
        protected \Magento\Framework\Controller\ResultFactory $resultFactory,
        protected \Magento\Framework\Data\Form\FormKey\Validator $formKeyValidator,
        protected \MageSuite\SmartCart\Helper\Configuration $configuration,
        protected \MageSuite\SmartCart\Model\File\UploadedFileReader $uploadedFileReader,
        protected \MageSuite\SmartCart\Api\SmartCartProcessorInterface $smartCartProcessor,
        protected \MageSuite\SmartCart\Model\Ajax\MatchResultPresenter $matchResultPresenter,
        protected \Psr\Log\LoggerInterface $logger
    ) {
    }

    public function execute(): \Magento\Framework\Controller\ResultInterface
    {
        /** @var \Magento\Framework\Controller\Result\Json $result */
        $result = $this->resultFactory->create(\Magento\Framework\Controller\ResultFactory::TYPE_JSON);

        if (!$this->configuration->isEnabled()) {
            throw new \Magento\Framework\Exception\NotFoundException(__('Page not found.'));
        }

        try {
            $file = $this->uploadedFileReader->read(
                (array) $this->request->getFiles(\MageSuite\SmartCart\Controller\Upload\Index::FILE_FIELD)
            );
            $payload = $this->matchResultPresenter->present($this->smartCartProcessor->process($file));
            $payload['success'] = true;

            if (empty($payload['items'])) {
                $payload['message'] = (string) __(
                    'We could not match any products from your file. Please try a clearer file.'
                );
            }

            return $result->setData($payload);
        } catch (\Magento\Framework\Exception\LocalizedException $exception) {
            return $result->setData(['success' => false, 'message' => $exception->getMessage()]);
        } catch (\Throwable $exception) {
            $this->logger->error('Smart Cart extract failed: ' . $exception->getMessage(), ['exception' => $exception]);

            return $result->setData([
                'success' => false,
                'message' => (string) __('Sorry, we could not process your file. Please try again.'),
            ]);
        }
    }

    public function createCsrfValidationException(
        \Magento\Framework\App\RequestInterface $request
    ): ?\Magento\Framework\App\Request\InvalidRequestException {
        return null;
    }

    public function validateForCsrf(\Magento\Framework\App\RequestInterface $request): ?bool
    {
        return $this->formKeyValidator->validate($request);
    }
}
