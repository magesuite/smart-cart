<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Controller\Adminhtml\Order;

class AddItems extends \Magento\Backend\App\Action implements
    \Magento\Framework\App\Action\HttpPostActionInterface,
    \Magento\Framework\App\CsrfAwareActionInterface
{
    public const ADMIN_RESOURCE = 'MageSuite_SmartCart::admin_order_upload';

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        protected \Magento\Framework\Data\Form\FormKey\Validator $formKeyValidator,
        protected \MageSuite\SmartCart\Helper\Configuration $configuration,
        protected \MageSuite\SmartCart\Model\Ajax\RequestedItemsResolver $requestedItemsResolver,
        protected \MageSuite\SmartCart\Model\Admin\AdminOrderItemsFiller $adminOrderItemsFiller,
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

            $matchResults = $this->requestedItemsResolver->resolve($this->getRequest());

            if (empty($matchResults)) {
                return $result->setData([
                    'success' => false,
                    'message' => (string) __('Please select at least one product to add.'),
                ]);
            }

            $summary = $this->adminOrderItemsFiller->fill($matchResults);

            if ($summary->getAddedCount() === 0) {
                return $result->setData([
                    'success' => false,
                    'message' => (string) __('We could not add the selected products to this order.'),
                ]);
            }

            return $result->setData([
                'success' => true,
                'added_count' => $summary->getAddedCount(),
            ]);
        } catch (\Magento\Framework\Exception\LocalizedException $exception) {
            return $result->setData(['success' => false, 'message' => $exception->getMessage()]);
        } catch (\Throwable $exception) {
            $this->logger->error('Smart Cart admin add items failed: ' . $exception->getMessage(), ['exception' => $exception]);

            return $result->setData([
                'success' => false,
                'message' => (string) __('Sorry, we could not add the products. Please try again.'),
            ]);
        }
    }
}
