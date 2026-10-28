<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Stock;

class AvailableQtyResolver
{
    public function __construct(
        protected \Magento\InventorySalesApi\Api\GetProductSalableQtyInterface $getProductSalableQty,
        protected \Magento\InventoryConfigurationApi\Api\GetStockItemConfigurationInterface $getStockItemConfiguration,
        protected \Magento\InventorySalesApi\Api\StockResolverInterface $stockResolver,
        protected \Magento\Store\Model\StoreManagerInterface $storeManager,
        protected \Psr\Log\LoggerInterface $logger
    ) {
    }

    public function getAvailableQty(\Magento\Catalog\Api\Data\ProductInterface $product): ?float
    {
        $sku = (string) $product->getSku();

        try {
            $stockId = $this->getCurrentStockId();

            if (!$this->isQtyLimited($sku, $stockId)) {
                return null;
            }

            return $this->getProductSalableQty->execute($sku, $stockId);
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

    protected function isQtyLimited(string $sku, int $stockId): bool
    {
        $stockItemConfiguration = $this->getStockItemConfiguration->execute($sku, $stockId);

        return $stockItemConfiguration->isManageStock()
            && $stockItemConfiguration->getBackorders() === \Magento\InventoryConfigurationApi\Api\Data\StockItemConfigurationInterface::BACKORDERS_NO;
    }
}
