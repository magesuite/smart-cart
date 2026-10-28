<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Stock;

class AvailableQtyResolver
{
    protected const int INCREMENT_PRECISION = 4;

    public function __construct(
        protected \Magento\InventorySalesApi\Api\GetProductSalableQtyInterface $getProductSalableQty,
        protected \Magento\InventoryConfigurationApi\Api\GetStockItemConfigurationInterface $getStockItemConfiguration,
        protected \Magento\InventorySalesApi\Api\StockResolverInterface $stockResolver,
        protected \Magento\Store\Model\StoreManagerInterface $storeManager,
        protected \Psr\Log\LoggerInterface $logger
    ) {
    }

    public function getMaxPurchasableQty(\Magento\Catalog\Api\Data\ProductInterface $product): ?float
    {
        $sku = (string) $product->getSku();

        try {
            $stockId = $this->getCurrentStockId();
            $stockItemConfiguration = $this->getStockItemConfiguration->execute($sku, $stockId);

            if (!$this->isQtyLimited($stockItemConfiguration)) {
                return null;
            }

            return $this->roundDownToIncrement($this->getProductSalableQty->execute($sku, $stockId), $this->getQtyIncrement($stockItemConfiguration));
        } catch (\Magento\Framework\Exception\LocalizedException $exception) {
            $this->logger->notice(sprintf('Smart Cart could not resolve available quantity of product "%s": %s', $sku, $exception->getMessage()));

            return null;
        }
    }

    protected function getCurrentStockId(): int
    {
        $websiteCode = (string) $this->storeManager->getWebsite()->getCode();

        return (int) $this->stockResolver->execute(\Magento\InventorySalesApi\Api\Data\SalesChannelInterface::TYPE_WEBSITE, $websiteCode)->getStockId();
    }

    protected function isQtyLimited(\Magento\InventoryConfigurationApi\Api\Data\StockItemConfigurationInterface $stockItemConfiguration): bool
    {
        return $stockItemConfiguration->isManageStock()
            && $stockItemConfiguration->getBackorders() === \Magento\InventoryConfigurationApi\Api\Data\StockItemConfigurationInterface::BACKORDERS_NO;
    }

    protected function getQtyIncrement(\Magento\InventoryConfigurationApi\Api\Data\StockItemConfigurationInterface $stockItemConfiguration): ?float
    {
        if ($stockItemConfiguration->isEnableQtyIncrements() && $stockItemConfiguration->getQtyIncrements() > 0) {
            return $stockItemConfiguration->getQtyIncrements();
        }

        return $stockItemConfiguration->isQtyDecimal() ? null : 1.0;
    }

    protected function roundDownToIncrement(float $qty, ?float $increment): float
    {
        if ($increment === null) {
            return $qty;
        }

        return floor(round($qty / $increment, self::INCREMENT_PRECISION)) * $increment;
    }
}
