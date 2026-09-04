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
    protected const array SUPPORTED_PRODUCT_TYPES = [
        \Magento\Catalog\Model\Product\Type::TYPE_SIMPLE,
        \Magento\Catalog\Model\Product\Type::TYPE_VIRTUAL,
    ];

    public function __construct(
        protected \Magento\Catalog\Api\ProductRepositoryInterface $productRepository,
        protected \Magento\Catalog\Model\ResourceModel\Product\CollectionFactory $productCollectionFactory,
        protected \MageSuite\SmartCart\Model\Data\MatchResultFactory $matchResultFactory,
        protected \Magento\Store\Model\StoreManagerInterface $storeManager,
        protected \MageSuite\SmartCart\Model\Configurable\ConfigurableResolver $configurableResolver,
        protected \Magento\Catalog\Api\ProductCustomOptionRepositoryInterface $customOptionRepository,
        protected \MageSuite\SmartCart\Model\Matching\Tokenizer $tokenizer
    ) {
    }

    public function match(\MageSuite\SmartCart\Model\Data\LineItem $lineItem): \MageSuite\SmartCart\Model\Data\MatchResult
    {
        $product = $this->matchByIdentifiers($lineItem);
        $product = $this->resolveConfigurableParentToVariant($product, $lineItem);
        $product = $this->rejectUnsupportedProduct($product);

        $data = [
            'line_item' => $lineItem,
            'product' => $product,
        ];

        if ($product !== null) {
            $configurableSelection = $this->configurableResolver->resolve($product, $this->getCurrentStoreId());

            if ($configurableSelection !== null && $this->isAcceptableConfigurableParent($configurableSelection->getParentProduct())) {
                $data['configurable_selection'] = $configurableSelection;
            }
        }

        return $this->matchResultFactory->create(['data' => $data]);
    }

    protected function rejectUnsupportedProduct(
        ?\Magento\Catalog\Api\Data\ProductInterface $product
    ): ?\Magento\Catalog\Api\Data\ProductInterface {
        if ($product === null) {
            return null;
        }

        if (!in_array($product->getTypeId(), self::SUPPORTED_PRODUCT_TYPES, true)) {
            return null;
        }

        return $this->hasNoRequiredCustomOptions($product) ? $product : null;
    }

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

        if (!$this->hasNoRequiredCustomOptions($product)) {
            return null;
        }

        $hint = trim(
            ($lineItem->getSku() ?? '') . ' ' . ($lineItem->getName() ?? '') . ' ' . ($lineItem->getVariant() ?? '')
        );
        $variant = $this->configurableResolver->findVariantByHint($product, $hint, $this->getCurrentStoreId());

        if ($variant === null) {
            return null;
        }

        return $this->isAddable($variant) ? $variant : null;
    }

    protected function matchByIdentifiers(\MageSuite\SmartCart\Model\Data\LineItem $lineItem): ?\Magento\Catalog\Api\Data\ProductInterface
    {
        $sku = $lineItem->getSku();

        if ($sku === null) {
            return $this->matchByName($lineItem->getName());
        }

        $product = $this->findProductBySku($sku);

        if ($product === null) {
            return $this->matchByName($lineItem->getName());
        }

        return $this->isAddable($product) ? $product : null;
    }

    protected function findProductBySku(string $sku): ?\Magento\Catalog\Api\Data\ProductInterface
    {
        try {
            return $this->productRepository->get($sku, false, $this->getCurrentStoreId());
        } catch (\Magento\Framework\Exception\NoSuchEntityException $exception) {
            return null;
        }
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

        return $this->isAddable($product) ? $product : null;
    }

    protected function findProductIdByTerm(string $term): ?int
    {
        $tokens = $this->significantTokens($term);

        if (empty($tokens)) {
            return null;
        }

        $collection = $this->productCollectionFactory->create();
        $collection->addWebsiteFilter($this->getCurrentWebsiteId());
        $collection->addAttributeToFilter(
            'status',
            \Magento\Catalog\Model\Product\Attribute\Source\Status::STATUS_ENABLED
        );
        $collection->addAttributeToFilter(
            'visibility',
            ['neq' => \Magento\Catalog\Model\Product\Visibility::VISIBILITY_NOT_VISIBLE]
        );

        foreach ($tokens as $token) {
            $this->filterCollectionByToken($collection, $token);
        }

        $collection->setPageSize(1);

        $productId = (int) $collection->getFirstItem()->getId();

        return $productId > 0 ? $productId : null;
    }

    protected function significantTokens(string $term): array
    {
        $tokens = $this->tokenizer->tokenize($term);
        $longTokens = array_values(array_filter($tokens, static fn (string $token): bool => mb_strlen($token) >= 2));

        return empty($longTokens) ? $tokens : $longTokens;
    }

    protected function filterCollectionByToken(
        \Magento\Catalog\Model\ResourceModel\Product\Collection $collection,
        string $token
    ): void {
        $likeToken = '%' . $this->escapeLikeWildcards($token) . '%';

        $collection->addAttributeToFilter([
            ['attribute' => 'name', 'like' => $likeToken],
            ['attribute' => 'sku', 'like' => $likeToken],
        ]);
    }

    protected function escapeLikeWildcards(string $term): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);
    }

    protected function isAddable(\Magento\Catalog\Api\Data\ProductInterface $product): bool
    {
        if (!$this->isAssignedToCurrentWebsite($product)) {
            return false;
        }

        return $this->isEnabledAndSalable($product);
    }

    protected function isAcceptableConfigurableParent(\Magento\Catalog\Api\Data\ProductInterface $parent): bool
    {
        if (!$this->isAddable($parent)) {
            return false;
        }

        return $this->hasNoRequiredCustomOptions($parent);
    }

    protected function isAssignedToCurrentWebsite(\Magento\Catalog\Api\Data\ProductInterface $product): bool
    {
        $websiteIds = array_map('intval', $product->getWebsiteIds());

        return in_array($this->getCurrentWebsiteId(), $websiteIds, true);
    }

    protected function hasNoRequiredCustomOptions(\Magento\Catalog\Api\Data\ProductInterface $product): bool
    {
        return empty($this->customOptionRepository->getProductOptions($product, true));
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

    protected function getCurrentWebsiteId(): int
    {
        return (int) $this->storeManager->getStore()->getWebsiteId();
    }
}
