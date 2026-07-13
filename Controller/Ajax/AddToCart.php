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
        protected \Magento\Framework\Serialize\Serializer\Json $json,
        protected \MageSuite\SmartCart\Helper\Configuration $configuration,
        protected \MageSuite\SmartCart\Api\ProductMatcherInterface $productMatcher,
        protected \MageSuite\SmartCart\Model\Cart\CartFiller $cartFiller,
        protected \MageSuite\SmartCart\Model\Data\LineItemFactory $lineItemFactory,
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
            $matchResults = $this->buildMatchResults($this->getRequestedItems());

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

    /**
     * @return array<int, array{sku?: string, qty?: mixed}>
     */
    protected function getRequestedItems(): array
    {
        $raw = (string) $this->request->getParam('items', '');

        if ($raw === '') {
            return [];
        }

        try {
            $items = $this->json->unserialize($raw);
        } catch (\InvalidArgumentException $exception) {
            return [];
        }

        return is_array($items) ? $items : [];
    }

    /**
     * @param array<int, array{sku?: string, qty?: mixed}> $requestedItems
     * @return \MageSuite\SmartCart\Model\Data\MatchResult[]
     */
    protected function buildMatchResults(array $requestedItems): array
    {
        $matchResults = [];

        foreach ($requestedItems as $requestedItem) {
            $sku = isset($requestedItem['sku']) ? trim((string) $requestedItem['sku']) : '';

            if ($sku === '') {
                continue;
            }

            $lineItem = $this->lineItemFactory->create([
                'data' => ['sku' => $sku, 'quantity' => (float) ($requestedItem['qty'] ?? 1)],
            ]);
            $matchResults[] = $this->productMatcher->match($lineItem);
        }

        return $matchResults;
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
