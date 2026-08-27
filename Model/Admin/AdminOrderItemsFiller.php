<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Admin;

class AdminOrderItemsFiller
{
    public function __construct(
        protected \Magento\Sales\Model\AdminOrder\Create $orderCreate,
        protected \MageSuite\SmartCart\Model\Data\FillSummaryFactory $fillSummaryFactory,
        protected \Psr\Log\LoggerInterface $logger
    ) {
    }

    public function fill(array $matchResults): \MageSuite\SmartCart\Model\Data\FillSummary
    {
        $items = [];
        $addedResults = [];
        $unmatchedLabels = [];

        foreach ($matchResults as $matchResult) {
            if (!$matchResult->isMatched()) {
                $unmatchedLabels[] = $matchResult->getLineItem()->getLabel();

                continue;
            }

            $productId = (int) $this->getProductToAdd($matchResult)->getId();
            $items[$productId] = $this->buildItemConfig($matchResult);
            $addedResults[] = $matchResult;
        }

        if (!empty($items)) {
            $this->addItemsToQuote($items);
        }

        return $this->fillSummaryFactory->create([
            'data' => [
                'added_count' => count($addedResults),
                'added_results' => $addedResults,
                'unmatched_labels' => $unmatchedLabels,
            ],
        ]);
    }

    protected function addItemsToQuote(array $items): void
    {
        $result = $this->orderCreate->addProducts($items);

        if ($result instanceof \Exception) {
            $this->logger->error('Smart Cart admin add failed: ' . $result->getMessage(), ['exception' => $result]);

            throw new \Magento\Framework\Exception\LocalizedException(
                __('Sorry, we could not add the products to this order. Please try again.')
            );
        }

        $this->orderCreate->saveQuote();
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
