<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Ajax;

class RequestedItemsResolver
{
    /**
     * Generous per-item byte budget used to bound the raw payload before it is even decoded,
     * so an oversized "items" string cannot force a large json_decode() allocation.
     */
    protected const BYTES_PER_ITEM_BUDGET = 512;

    public function __construct(
        protected \Magento\Framework\Serialize\Serializer\Json $json,
        protected \MageSuite\SmartCart\Api\ProductMatcherInterface $productMatcher,
        protected \MageSuite\SmartCart\Model\Data\LineItemFactory $lineItemFactory,
        protected \MageSuite\SmartCart\Helper\Configuration $configuration
    ) {
    }

    /**
     * @return \MageSuite\SmartCart\Model\Data\MatchResult[]
     */
    public function resolve(\Magento\Framework\App\RequestInterface $request): array
    {
        return $this->buildMatchResults($this->getRequestedItems($request));
    }

    protected function getRequestedItems(\Magento\Framework\App\RequestInterface $request): array
    {
        $raw = (string) $request->getParam('items', '');

        if ($raw === '') {
            return [];
        }

        $this->assertWithinRawSizeLimit($raw);

        try {
            $items = $this->json->unserialize($raw);
        } catch (\InvalidArgumentException $exception) {
            return [];
        }

        return is_array($items) ? $items : [];
    }

    /**
     * Rejects an oversized payload before it is decoded, so a multi-megabyte "items" string
     * cannot force a large allocation merely to find out afterward that it has too many items.
     */
    protected function assertWithinRawSizeLimit(string $raw): void
    {
        $maxItems = $this->configuration->getMaxItemsPerRequest();

        if (strlen($raw) > $maxItems * self::BYTES_PER_ITEM_BUDGET) {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('You can add at most %1 products at a time. Please select fewer products.', $maxItems)
            );
        }
    }

    /**
     * @return \MageSuite\SmartCart\Model\Data\MatchResult[]
     */
    protected function buildMatchResults(array $requestedItems): array
    {
        $maxItems = $this->configuration->getMaxItemsPerRequest();

        if (count($requestedItems) > $maxItems) {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('You can add at most %1 products at a time. Please select fewer products.', $maxItems)
            );
        }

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
}
