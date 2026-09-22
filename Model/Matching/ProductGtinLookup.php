<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Matching;

class ProductGtinLookup
{
    public function __construct(
        protected \Magento\Catalog\Model\ResourceModel\Product\CollectionFactory $productCollectionFactory
    ) {
    }

    public function findProductId(string $gtin, string $attributeCode, int $websiteId): ?int
    {
        $collection = $this->productCollectionFactory->create();
        $collection->addWebsiteFilter($websiteId);
        $collection->addAttributeToFilter(
            'status',
            \Magento\Catalog\Model\Product\Attribute\Source\Status::STATUS_ENABLED
        );
        $collection->addAttributeToFilter($attributeCode, $gtin);
        $collection->setPageSize(2);

        $items = array_values($collection->getItems());

        return count($items) === 1 ? (int) $items[0]->getId() : null;
    }
}
