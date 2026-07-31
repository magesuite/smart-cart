<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model;

class ProductMatcher implements \MageSuite\SmartCart\Api\ProductMatcherInterface
{
    /**
     * Product types this flow can add to cart: a plain buy request carrying only qty and,
     * for a resolved configurable variant, super_attribute. Bundle, downloadable and grouped
     * products need selections (bundle options, links, per-child quantities) this flow never
     * collects, so matching them would let the review UI present something the cart cannot add.
     */
    protected const SUPPORTED_PRODUCT_TYPES = [
        \Magento\Catalog\Model\Product\Type::TYPE_SIMPLE,
        \Magento\Catalog\Model\Product\Type::TYPE_VIRTUAL,
    ];

    public function __construct(
        protected \Magento\Catalog\Api\ProductRepositoryInterface $productRepository,
        protected \Magento\Catalog\Model\ResourceModel\Product\CollectionFactory $productCollectionFactory,
        protected \MageSuite\SmartCart\Model\Data\MatchResultFactory $matchResultFactory,
        protected \Magento\Store\Model\StoreManagerInterface $storeManager,
        protected \MageSuite\SmartCart\Model\Configurable\ConfigurableResolver $configurableResolver,
        protected \Magento\Catalog\Api\ProductCustomOptionRepositoryInterface $customOptionRepository
    ) {
    }

    public function match(\MageSuite\SmartCart\Model\Data\LineItem $lineItem): \MageSuite\SmartCart\Model\Data\MatchResult
    {
        $product = $this->matchBySku($lineItem->getSku()) ?? $this->matchByName($lineItem->getName());
        $product = $this->resolveConfigurableParentToVariant($product, $lineItem);
        $product = $this->rejectUnsupportedProduct($product);

        $data = [
            'line_item' => $lineItem,
            'product' => $product,
        ];

        if ($product !== null) {
            $configurableSelection = $this->configurableResolver->resolve($product, $this->getCurrentStoreId());

            if ($configurableSelection !== null && $this->isEnabledAndSalable($configurableSelection->getParentProduct())) {
                $data['configurable_selection'] = $configurableSelection;
            }
        }

        return $this->matchResultFactory->create(['data' => $data]);
    }

    /**
     * Rejects a product this flow cannot correctly add to cart: an unsupported type, or one
     * with required custom options whose values were never collected from the shopper.
     */
    protected function rejectUnsupportedProduct(
        ?\Magento\Catalog\Api\Data\ProductInterface $product
    ): ?\Magento\Catalog\Api\Data\ProductInterface {
        if ($product === null) {
            return null;
        }

        if (!in_array($product->getTypeId(), self::SUPPORTED_PRODUCT_TYPES, true)) {
            return null;
        }

        return empty($this->customOptionRepository->getProductOptions($product, true)) ? $product : null;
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

        return $this->isEnabledAndSalable($product) ? $product : null;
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

        return $this->isEnabledAndSalable($product) ? $product : null;
    }

    protected function findProductIdByTerm(string $term): ?int
    {
        $likeTerm = '%' . $this->escapeLikeWildcards($term) . '%';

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
            ['attribute' => 'name', 'like' => $likeTerm],
            ['attribute' => 'sku', 'like' => $likeTerm],
        ]);
        $collection->setPageSize(1);

        $productId = (int) $collection->getFirstItem()->getId();

        return $productId > 0 ? $productId : null;
    }

    /**
     * Escapes MySQL LIKE metacharacters (%, _ and the backslash escape character itself) so an
     * extracted name such as "100% Cotton" is matched literally instead of expanding into wildcards.
     */
    protected function escapeLikeWildcards(string $term): string
    {
        // Escape existing backslashes first, so the wildcard-escaping backslashes
        // added below are never themselves re-escaped by a later replacement.
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);
    }

    protected function isEnabledAndSalable(\Magento\Catalog\Api\Data\ProductInterface $product): bool
    {
        if ((int) $product->getStatus() !== \Magento\Catalog\Model\Product\Attribute\Source\Status::STATUS_ENABLED) {
            return false;
        }

        return $product->isSalable();
    }

    protected function getCurrentStoreId(): int
    {
        return (int) $this->storeManager->getStore()->getId();
    }
}
