<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Cart;

class CartFiller
{
    public function __construct(
        protected \Magento\Checkout\Model\Session $checkoutSession,
        protected \Magento\Quote\Api\CartRepositoryInterface $quoteRepository,
        protected \Magento\Catalog\Api\ProductRepositoryInterface $productRepository,
        protected \Magento\Framework\DataObject\Factory $dataObjectFactory,
        protected \MageSuite\SmartCart\Model\Data\FillSummaryFactory $fillSummaryFactory,
        protected \Psr\Log\LoggerInterface $logger
    ) {
    }

    /**
     * Adds every matched product to the current quote and reports what happened.
     *
     * @param \MageSuite\SmartCart\Model\Data\MatchResult[] $matchResults
     * @return \MageSuite\SmartCart\Model\Data\FillSummary
     */
    public function fill(array $matchResults): \MageSuite\SmartCart\Model\Data\FillSummary
    {
        $quote = $this->checkoutSession->getQuote();

        $addedResults = [];
        $unmatchedLabels = [];

        foreach ($matchResults as $matchResult) {
            if (!$matchResult->isMatched()) {
                $unmatchedLabels[] = $matchResult->getLineItem()->getLabel();

                continue;
            }

            if ($this->addToQuote($quote, $matchResult)) {
                $addedResults[] = $matchResult;

                continue;
            }

            $unmatchedLabels[] = $matchResult->getLineItem()->getLabel();
        }

        if (!empty($addedResults)) {
            $quote->setTotalsCollectedFlag(false);
            $quote->collectTotals();
            $this->quoteRepository->save($quote);
        }

        return $this->fillSummaryFactory->create([
            'data' => [
                'added_count' => count($addedResults),
                'added_results' => $addedResults,
                'unmatched_labels' => $unmatchedLabels,
            ],
        ]);
    }

    protected function addToQuote(
        \Magento\Quote\Model\Quote $quote,
        \MageSuite\SmartCart\Model\Data\MatchResult $matchResult
    ): bool {
        try {
            $product = $this->getStoreScopedProduct($quote, $this->getProductToAdd($matchResult));
            $result = $quote->addProduct($product, $this->buildBuyRequest($matchResult));
        } catch (\Magento\Framework\Exception\LocalizedException $exception) {
            $this->logger->notice(sprintf(
                'Smart Cart could not add product "%s" to cart: %s',
                $matchResult->getProduct()->getSku(),
                $exception->getMessage()
            ));

            return false;
        }

        return !is_string($result);
    }

    /**
     * A configurable variant is added through its parent so the quote item stays configurable.
     */
    protected function getProductToAdd(
        \MageSuite\SmartCart\Model\Data\MatchResult $matchResult
    ): \Magento\Catalog\Api\Data\ProductInterface {
        $configurableSelection = $matchResult->getConfigurableSelection();

        return $configurableSelection !== null
            ? $configurableSelection->getParentProduct()
            : $matchResult->getProduct();
    }

    protected function buildBuyRequest(
        \MageSuite\SmartCart\Model\Data\MatchResult $matchResult
    ): \Magento\Framework\DataObject {
        $requestData = ['qty' => $matchResult->getQuantity()];
        $configurableSelection = $matchResult->getConfigurableSelection();

        if ($configurableSelection !== null) {
            $requestData['super_attribute'] = $configurableSelection->getSuperAttribute();
        }

        return $this->dataObjectFactory->create($requestData);
    }

    /**
     * Reloads the product in the quote's store scope so the quote item gets the store-scoped price.
     * Products matched via the repository default to store 0, which yields a zero price in the cart.
     */
    protected function getStoreScopedProduct(
        \Magento\Quote\Model\Quote $quote,
        \Magento\Catalog\Api\Data\ProductInterface $product
    ): \Magento\Catalog\Api\Data\ProductInterface {
        return $this->productRepository->getById((int) $product->getId(), false, (int) $quote->getStoreId());
    }
}
