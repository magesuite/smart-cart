<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Ajax;

class MatchResultPresenter
{
    public const string IMAGE_TYPE = 'product_thumbnail_image';

    public function __construct(
        protected \Magento\Catalog\Helper\Image $imageHelper,
        protected \Magento\Framework\Pricing\PriceCurrencyInterface $priceCurrency,
        protected \Magento\CatalogInventory\Api\StockRegistryInterface $stockRegistry,
        protected \MageSuite\SmartCart\Model\Stock\AvailableQtyResolver $availableQtyResolver
    ) {
    }

    public function present(array $matchResults): array
    {
        $items = [];
        $unmatched = [];

        foreach ($matchResults as $matchResult) {
            if (!$matchResult->isMatched()) {
                $unmatched[] = $matchResult->getLineItem()->getLabel();

                continue;
            }

            $items[] = $this->presentItem($matchResult);
        }

        return ['items' => $items, 'unmatched' => $unmatched];
    }

    protected function presentItem(\MageSuite\SmartCart\Model\Data\MatchResult $matchResult): array
    {
        $product = $matchResult->getProduct();
        $displayProduct = $matchResult->getDisplayProduct();
        $configurableSelection = $matchResult->getConfigurableSelection();
        $price = (float) $product->getFinalPrice();
        $availableQty = $this->availableQtyResolver->getAvailableQty($product);

        return [
            'product_id' => (int) $product->getId(),
            'sku' => (string) $product->getSku(),
            'name' => (string) $displayProduct->getName(),
            'type' => $configurableSelection !== null ? 'configurable' : 'simple',
            'options' => $configurableSelection !== null ? $configurableSelection->getOptions() : [],
            'qty' => $this->limitQty($matchResult->getQuantity(), $availableQty),
            'requested_qty' => $matchResult->getQuantity(),
            'max_qty' => $availableQty,
            'is_qty_decimal' => $this->isQtyDecimal($product),
            'price' => $price,
            'price_formatted' => $this->priceCurrency->format($price, false),
            'image' => $this->getImageUrl($product),
            'url' => $this->getProductUrl($displayProduct),
        ];
    }

    protected function limitQty(float $requestedQty, ?float $availableQty): float
    {
        return $availableQty === null ? $requestedQty : min($requestedQty, $availableQty);
    }

    protected function getImageUrl(\Magento\Catalog\Api\Data\ProductInterface $product): string
    {
        try {
            return (string) $this->imageHelper->init($product, self::IMAGE_TYPE)->getUrl();
        } catch (\Throwable $exception) {
            return '';
        }
    }

    protected function getProductUrl(\Magento\Catalog\Api\Data\ProductInterface $product): string
    {
        try {
            return (string) $product->getProductUrl();
        } catch (\Throwable $exception) {
            return '';
        }
    }

    protected function isQtyDecimal(\Magento\Catalog\Api\Data\ProductInterface $product): bool
    {
        return (bool) $this->stockRegistry->getStockItem($product->getId())->getIsQtyDecimal();
    }
}
