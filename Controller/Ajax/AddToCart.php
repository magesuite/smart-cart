<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Controller\Ajax;

class AddToCart implements
    \Magento\Framework\App\Action\HttpPostActionInterface,
    \Magento\Framework\App\CsrfAwareActionInterface
{
    public function __construct(
        protected \Magento\Framework\App\RequestInterface $request,
        protected \Magento\Framework\Controller\ResultFactory $resultFactory,
        protected \Magento\Framework\UrlInterface $urlBuilder,
        protected \Magento\Framework\Data\Form\FormKey\Validator $formKeyValidator,
        protected \Magento\Customer\Model\Session $customerSession,
        protected \MageSuite\SmartCart\Helper\Configuration $configuration,
        protected \MageSuite\SmartCart\Model\Ajax\RequestedItemsResolver $requestedItemsResolver,
        protected \MageSuite\SmartCart\Model\Cart\CartFiller $cartFiller,
        protected \Psr\Log\LoggerInterface $logger
    ) {
    }

    public function execute(): \Magento\Framework\Controller\ResultInterface
    {
        $result = $this->resultFactory->create(\Magento\Framework\Controller\ResultFactory::TYPE_JSON);

        if (!$this->configuration->isFrontendEnabled()) {
            throw new \Magento\Framework\Exception\NotFoundException(__('Page not found.'));
        }

        if (!$this->configuration->isAllowedForCustomerGroup((int) $this->customerSession->getCustomerGroupId())) {
            throw new \Magento\Framework\Exception\NotFoundException(__('Page not found.'));
        }

        if ($this->configuration->isCustomerLoginRequired() && !$this->customerSession->isLoggedIn()) {
            return $result->setData(['success' => false, 'message' => (string) __('Please log in to use Smart Cart.')]);
        }

        try {
            $matchResults = $this->requestedItemsResolver->resolve($this->request);

            if (empty($matchResults)) {
                return $result->setData([
                    'success' => false,
                    'message' => (string) __('Please select at least one product to add.'),
                ]);
            }

            $summary = $this->cartFiller->fill($matchResults);

            if ($summary->getAddedCount() === 0) {
                return $result->setData([
                    'success' => false,
                    'message' => (string) __('We could not add the selected products to your basket.'),
                ]);
            }

            return $result->setData([
                'success' => true,
                'added_count' => $summary->getAddedCount(),
                'redirect_url' => $this->urlBuilder->getUrl('checkout/cart'),
            ]);
        } catch (\Magento\Framework\Exception\LocalizedException $exception) {
            return $result->setData(['success' => false, 'message' => $exception->getMessage()]);
        } catch (\Throwable $exception) {
            $this->logger->error('Smart Cart add to cart failed: ' . $exception->getMessage(), ['exception' => $exception]);

            return $result->setData([
                'success' => false,
                'message' => (string) __('Sorry, we could not add the products. Please try again.'),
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
