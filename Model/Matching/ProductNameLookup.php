<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Matching;

class ProductNameLookup
{
    protected const int MAX_CANDIDATES = 20;
    protected const array LOOKUP_ATTRIBUTES = ['name', 'sku'];

    public function __construct(
        protected \Magento\Catalog\Model\ResourceModel\Product\CollectionFactory $productCollectionFactory,
        protected \MageSuite\SmartCart\Model\Matching\Tokenizer $tokenizer
    ) {
    }

    public function findProductId(string $name, ?string $variant, int $websiteId): ?int
    {
        $nameTokens = $this->significantTokens($name);

        if (empty($nameTokens)) {
            return null;
        }

        foreach (self::LOOKUP_ATTRIBUTES as $attribute) {
            $candidates = $this->loadCandidates($attribute, $nameTokens, $websiteId);
            $productId = $this->resolveFromCandidates($candidates, $variant);

            if ($productId !== null) {
                return $productId;
            }
        }

        return null;
    }

    protected function resolveFromCandidates(array $candidates, ?string $variant): ?int
    {
        if (count($candidates) === 1) {
            return (int) $candidates[0]->getId();
        }

        if (count($candidates) > 1 && $variant !== null) {
            return $this->narrowByVariant($candidates, $variant);
        }

        return null;
    }

    protected function loadCandidates(string $attribute, array $tokens, int $websiteId): array
    {
        $collection = $this->productCollectionFactory->create();
        $collection->addWebsiteFilter($websiteId);
        $collection->addAttributeToFilter(
            'status',
            \Magento\Catalog\Model\Product\Attribute\Source\Status::STATUS_ENABLED
        );
        $collection->addAttributeToFilter(
            'visibility',
            ['neq' => \Magento\Catalog\Model\Product\Visibility::VISIBILITY_NOT_VISIBLE]
        );

        foreach ($tokens as $token) {
            $collection->addAttributeToFilter($attribute, ['like' => '%' . $this->escapeLikeWildcards($token) . '%']);
        }

        $collection->setPageSize(self::MAX_CANDIDATES);

        return array_values($collection->getItems());
    }

    protected function narrowByVariant(array $candidates, string $variant): ?int
    {
        $variantTokens = $this->significantTokens($variant);

        if (empty($variantTokens)) {
            return null;
        }

        $matches = array_values(array_filter(
            $candidates,
            fn (\Magento\Catalog\Api\Data\ProductInterface $candidate): bool
                => $this->identifierContainsAllTokens($candidate, $variantTokens)
        ));

        return count($matches) === 1 ? (int) $matches[0]->getId() : null;
    }

    protected function identifierContainsAllTokens(\Magento\Catalog\Api\Data\ProductInterface $product, array $tokens): bool
    {
        $haystack = mb_strtolower($product->getName() . ' ' . $product->getSku());

        foreach ($tokens as $token) {
            if (!str_contains($haystack, $token)) {
                return false;
            }
        }

        return true;
    }

    protected function significantTokens(string $term): array
    {
        $tokens = $this->tokenizer->tokenize($term);
        $longTokens = array_values(array_filter($tokens, static fn (string $token): bool => mb_strlen($token) >= 2));

        return empty($longTokens) ? $tokens : $longTokens;
    }

    protected function escapeLikeWildcards(string $term): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);
    }
}
