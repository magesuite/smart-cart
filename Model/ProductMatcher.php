<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model;

class ProductMatcher implements \MageSuite\SmartCart\Api\ProductMatcherInterface
{
    public function __construct(
        protected \Magento\Catalog\Api\ProductRepositoryInterface $productRepository,
        protected \Magento\Catalog\Model\ResourceModel\Product\CollectionFactory $productCollectionFactory,
        protected \MageSuite\SmartCart\Model\Data\MatchResultFactory $matchResultFactory,
        protected \Magento\Store\Model\StoreManagerInterface $storeManager,
        protected \MageSuite\SmartCart\Model\Configurable\ConfigurableResolver $configurableResolver
    ) {
    }

    public function match(\MageSuite\SmartCart\Model\Data\LineItem $lineItem): \MageSuite\SmartCart\Model\Data\MatchResult
    {
        $product = $this->matchBySku($lineItem->getSku()) ?? $this->matchByName($lineItem->getName());
        $product = $this->resolveConfigurableParentToVariant($product, $lineItem);

        $data = [
            'line_item' => $lineItem,
            'product' => $product,
        ];

        if ($product !== null) {
            $configurableSelection = $this->configurableResolver->resolve($product, $this->getCurrentStoreId());

            if ($configurableSelection !== null && $this->isPurchasable($configurableSelection->getParentProduct())) {
                $data['configurable_selection'] = $configurableSelection;
            }
        }

        return $this->matchResultFactory->create(['data' => $data]);
    }

    /**
     * A line that matched a configurable parent (by name, or a mis-read SKU) carries no chosen options,
     * so it is resolved to the concrete variant using the option tokens on the document. When the variant
     * cannot be resolved the line stays unmatched instead of being added without options.
     */
    protected function resolveConfigurableParentToVariant(
        ?\Magento\Catalog\Api\Data\ProductInterface $product,
        \MageSuite\SmartCart\Model\Data\LineItem $lineItem
    ): ?\Magento\Catalog\Api\Data\ProductInterface {
        if ($product === null) {
            return null;
        }

        if ($product->getTypeId() !== \Magento\ConfigurableProduct\Model\Product\Type\Configurable::TYPE_CODE) {
            return $product;
        }

        $hint = trim(($lineItem->getSku() ?? '') . ' ' . ($lineItem->getName() ?? ''));

        return $this->configurableResolver->findVariantByHint($product, $hint, $this->getCurrentStoreId());
    }

    protected function matchBySku(?string $sku): ?\Magento\Catalog\Api\Data\ProductInterface
    {
        if ($sku === null) {
            return null;
        }

        try {
            $product = $this->productRepository->get($sku, false, $this->getCurrentStoreId());
        } catch (\Magento\Framework\Exception\NoSuchEntityException $exception) {
            return null;
        }

        return $this->isPurchasable($product) ? $product : null;
    }

    protected function matchByName(?string $name): ?\Magento\Catalog\Api\Data\ProductInterface
    {
        if ($name === null) {
            return null;
        }

        $productId = $this->findProductIdByTerm($name);

        if ($productId === null) {
            return null;
        }

        try {
            $product = $this->productRepository->getById($productId, false, $this->getCurrentStoreId());
        } catch (\Magento\Framework\Exception\NoSuchEntityException $exception) {
            return null;
        }

        return $this->isPurchasable($product) ? $product : null;
    }

    protected function findProductIdByTerm(string $term): ?int
    {
        $collection = $this->productCollectionFactory->create();
        $collection->addAttributeToFilter(
            'status',
            \Magento\Catalog\Model\Product\Attribute\Source\Status::STATUS_ENABLED
        );
        $collection->addAttributeToFilter(
            'visibility',
            ['neq' => \Magento\Catalog\Model\Product\Visibility::VISIBILITY_NOT_VISIBLE]
        );
        $collection->addAttributeToFilter([
            ['attribute' => 'name', 'like' => '%' . $term . '%'],
            ['attribute' => 'sku', 'like' => '%' . $term . '%'],
        ]);
        $collection->setPageSize(1);

        $productId = (int) $collection->getFirstItem()->getId();

        return $productId > 0 ? $productId : null;
    }

    protected function isPurchasable(\Magento\Catalog\Api\Data\ProductInterface $product): bool
    {
        return (int) $product->getStatus() === \Magento\Catalog\Model\Product\Attribute\Source\Status::STATUS_ENABLED;
    }

    protected function getCurrentStoreId(): int
    {
        return (int) $this->storeManager->getStore()->getId();
    }
}
