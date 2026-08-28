<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Admin;

class AdminOrderItemsFiller
{
    protected const float QTY_COMPARISON_EPSILON = 0.0001;

    public function __construct(
        protected \Magento\Sales\Model\AdminOrder\Create $orderCreate,
        protected \MageSuite\SmartCart\Model\Data\FillSummaryFactory $fillSummaryFactory,
        protected \Psr\Log\LoggerInterface $logger
    ) {
    }

    public function fill(array $matchResults): \MageSuite\SmartCart\Model\Data\FillSummary
    {
        $addedResults = [];
        $unmatchedLabels = [];

        foreach ($matchResults as $matchResult) {
            if (!$matchResult->isMatched()) {
                $unmatchedLabels[] = $matchResult->getLineItem()->getLabel();

                continue;
            }

            $addedResults[] = $matchResult;
        }

        $itemBatches = $this->buildItemBatches($addedResults);
        $rejectedResults = empty($itemBatches) ? [] : $this->addItemsToQuote($itemBatches);
        $acceptedResults = $this->excludeResults($addedResults, $rejectedResults);

        foreach ($rejectedResults as $rejectedResult) {
            $unmatchedLabels[] = $rejectedResult->getLineItem()->getLabel();
        }

        return $this->fillSummaryFactory->create([
            'data' => [
                'added_count' => count($acceptedResults),
                'added_results' => $acceptedResults,
                'unmatched_labels' => $unmatchedLabels,
            ],
        ]);
    }

    protected function excludeResults(array $matchResults, array $resultsToExclude): array
    {
        if (empty($resultsToExclude)) {
            return $matchResults;
        }

        $excludedIds = array_map('spl_object_id', $resultsToExclude);

        return array_values(array_filter(
            $matchResults,
            static fn (\MageSuite\SmartCart\Model\Data\MatchResult $matchResult): bool => !in_array(
                spl_object_id($matchResult),
                $excludedIds,
                true
            )
        ));
    }

    protected function buildItemBatches(array $matchResults): array
    {
        $batches = [];

        foreach ($matchResults as $matchResult) {
            $productId = (int) $this->getProductToAdd($matchResult)->getId();
            $config = $this->buildItemConfig($matchResult);

            $batchIndex = $this->findBatchForItem($batches, $productId, $config);

            if ($batchIndex === null) {
                $batches[] = [$productId => ['config' => $config, 'match_results' => [$matchResult]]];

                continue;
            }

            $batches[$batchIndex][$productId] = $this->mergeItemIntoEntry(
                $batches[$batchIndex][$productId] ?? null,
                $config,
                $matchResult
            );
        }

        return $batches;
    }

    protected function findBatchForItem(array $batches, int $productId, array $config): ?int
    {
        foreach ($batches as $index => $batch) {
            if (!isset($batch[$productId]) || $this->isSameSelection($batch[$productId]['config'], $config)) {
                return $index;
            }
        }

        return null;
    }

    protected function mergeItemIntoEntry(
        ?array $entry,
        array $config,
        \MageSuite\SmartCart\Model\Data\MatchResult $matchResult
    ): array {
        if ($entry === null) {
            return ['config' => $config, 'match_results' => [$matchResult]];
        }

        $entry['config']['qty'] += $config['qty'];
        $entry['match_results'][] = $matchResult;

        return $entry;
    }

    protected function isSameSelection(array $existingConfig, array $newConfig): bool
    {
        $existingSelection = $existingConfig['super_attribute'] ?? null;
        $newSelection = $newConfig['super_attribute'] ?? null;

        if (is_array($existingSelection)) {
            ksort($existingSelection);
        }

        if (is_array($newSelection)) {
            ksort($newSelection);
        }

        return $existingSelection === $newSelection;
    }

    /**
     * AdminOrder\Create::addProducts() swallows a per-item LocalizedException (e.g. a stock/qty limit violation)
     * by recording a session message and moving on, rather than surfacing it as an exception, so acceptance is
     * verified by comparing quote quantities before and after the call instead of trusting its return value.
     */
    protected function addItemsToQuote(array $itemBatches): array
    {
        $rejectedResults = [];

        foreach ($itemBatches as $batch) {
            $productIds = array_keys($batch);
            $quantitiesBefore = $this->getQuoteQuantitiesByProduct($productIds);

            $items = array_map(static fn (array $entry): array => $entry['config'], $batch);
            $result = $this->orderCreate->addProducts($items);

            if ($result instanceof \Exception) {
                $this->logger->error('Smart Cart admin add failed: ' . $result->getMessage(), ['exception' => $result]);

                throw new \Magento\Framework\Exception\LocalizedException(
                    __('Sorry, we could not add the products to this order. Please try again.')
                );
            }

            $quantitiesAfter = $this->getQuoteQuantitiesByProduct($productIds);

            foreach ($batch as $productId => $entry) {
                if ($this->wasEntryAccepted($entry, $quantitiesBefore[$productId], $quantitiesAfter[$productId])) {
                    continue;
                }

                array_push($rejectedResults, ...$entry['match_results']);
            }
        }

        $this->orderCreate->saveQuote();

        return $rejectedResults;
    }

    protected function wasEntryAccepted(array $entry, float $qtyBefore, float $qtyAfter): bool
    {
        $addedQty = $qtyAfter - $qtyBefore;

        return $addedQty >= $entry['config']['qty'] - self::QTY_COMPARISON_EPSILON;
    }

    protected function getQuoteQuantitiesByProduct(array $productIds): array
    {
        $quantities = array_fill_keys($productIds, 0.0);

        foreach ($this->orderCreate->getQuote()->getAllItems() as $item) {
            $productId = (int) $item->getProduct()->getId();

            if (!isset($quantities[$productId])) {
                continue;
            }

            $quantities[$productId] += (float) $item->getQty();
        }

        return $quantities;
    }

    protected function getProductToAdd(
        \MageSuite\SmartCart\Model\Data\MatchResult $matchResult
    ): \Magento\Catalog\Api\Data\ProductInterface {
        $configurableSelection = $matchResult->getConfigurableSelection();

        if ($configurableSelection !== null) {
            return $configurableSelection->getParentProduct();
        }

        return $matchResult->getProduct();
    }

    protected function buildItemConfig(\MageSuite\SmartCart\Model\Data\MatchResult $matchResult): array
    {
        $config = ['qty' => $matchResult->getQuantity()];
        $configurableSelection = $matchResult->getConfigurableSelection();

        if ($configurableSelection !== null) {
            $config['super_attribute'] = $configurableSelection->getSuperAttribute();
        }

        return $config;
    }
}
