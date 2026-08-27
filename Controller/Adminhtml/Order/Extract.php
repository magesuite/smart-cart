<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Controller\Adminhtml\Order;

class Extract extends \Magento\Backend\App\Action implements
    \Magento\Framework\App\Action\HttpPostActionInterface,
    \Magento\Framework\App\CsrfAwareActionInterface
{
    public const ADMIN_RESOURCE = 'MageSuite_SmartCart::admin_order_upload';

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        protected \Magento\Framework\Data\Form\FormKey\Validator $formKeyValidator,
        protected \MageSuite\SmartCart\Helper\Configuration $configuration,
        protected \MageSuite\SmartCart\Model\Ajax\ExtractionResultBuilder $extractionResultBuilder,
        protected \MageSuite\SmartCart\Model\Admin\AdminOrderStoreEmulator $adminOrderStoreEmulator,
        protected \Psr\Log\LoggerInterface $logger
    ) {
        parent::__construct($context);
    }

    public function createCsrfValidationException(
        \Magento\Framework\App\RequestInterface $request
    ): ?\Magento\Framework\App\Request\InvalidRequestException {
        return null;
    }

    public function validateForCsrf(\Magento\Framework\App\RequestInterface $request): ?bool
    {
        return $request->isXmlHttpRequest() || $this->formKeyValidator->validate($request);
    }

    public function execute(): \Magento\Framework\Controller\ResultInterface
    {
        $result = $this->resultFactory->create(\Magento\Framework\Controller\ResultFactory::TYPE_JSON);

        if (!$this->configuration->isEnabledForAdmin()) {
            throw new \Magento\Framework\Exception\NotFoundException(__('Page not found.'));
        }

        try {
            $this->adminOrderStoreEmulator->emulateSelectedOrderStore();

            $payload = $this->extractionResultBuilder->build($this->getRequest());
            $payload['success'] = true;

            if (empty($payload['items'])) {
                $payload['message'] = (string) __(
                    'We could not match any products from your file. Please try a clearer file.'
                );
            }

            return $result->setData($payload);
        } catch (\MageSuite\SmartCart\Model\Throttle\ThrottleLimitExceededException $exception) {
            $result->setHttpResponseCode(429);

            return $result->setData(['success' => false, 'message' => $exception->getMessage()]);
        } catch (\Magento\Framework\Exception\LocalizedException $exception) {
            return $result->setData(['success' => false, 'message' => $exception->getMessage()]);
        } catch (\Throwable $exception) {
            $this->logger->error('Smart Cart admin extract failed: ' . $exception->getMessage(), ['exception' => $exception]);

            return $result->setData([
                'success' => false,
                'message' => (string) __('Sorry, we could not process your file. Please try again.'),
            ]);
        }
    }
}
