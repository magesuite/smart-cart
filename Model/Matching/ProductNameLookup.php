<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Matching;

class ProductNameLookup
{
    protected const array LOOKUP_ATTRIBUTES = ['name', 'sku'];

    public function __construct(
        protected \Magento\Catalog\Model\ResourceModel\Product\CollectionFactory $productCollectionFactory,
        protected \MageSuite\SmartCart\Model\Matching\Tokenizer $tokenizer,
        protected int $maxCandidates = 20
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
            $productId = $this->resolveFromCandidates($candidates, $variant, $name);

            if ($productId !== null) {
                return $productId;
            }
        }

        return null;
    }

    protected function resolveFromCandidates(array $candidates, ?string $variant, string $name): ?int
    {
        if (count($candidates) === 1) {
            return (int) $candidates[0]->getId();
        }

        if (count($candidates) > 1 && $variant !== null) {
            return $this->narrowByVariant($candidates, $variant, $name);
        }

        return null;
    }

    protected function loadCandidates(string $attribute, array $tokens, int $websiteId): array
    {
        $collection = $this->buildCollection($attribute, $tokens, $websiteId);
        $totalMatches = $collection->getSize();

        if ($totalMatches === 0 || $totalMatches > $this->maxCandidates) {
            return [];
        }

        return array_values($collection->getItems());
    }

    protected function buildCollection(
        string $attribute,
        array $tokens,
        int $websiteId
    ): \Magento\Catalog\Model\ResourceModel\Product\Collection {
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
        $collection->addAttributeToSelect('name');

        foreach ($tokens as $token) {
            $collection->addAttributeToFilter($attribute, ['like' => '%' . $this->escapeLikeWildcards($token) . '%']);
        }

        return $collection;
    }

    protected function narrowByVariant(array $candidates, string $variant, string $name): ?int
    {
        $variantTokens = $this->sorted($this->tokenizer->tokenize($variant));

        if (empty($variantTokens)) {
            return null;
        }

        $nameTokens = $this->tokenizer->tokenize($name);

        $matches = array_values(array_filter(
            $candidates,
            fn (\Magento\Catalog\Api\Data\ProductInterface $candidate): bool
                => $this->distinguishingTokens($candidate, $nameTokens) === $variantTokens
        ));

        return count($matches) === 1 ? (int) $matches[0]->getId() : null;
    }

    protected function distinguishingTokens(
        \Magento\Catalog\Api\Data\ProductInterface $candidate,
        array $nameTokens
    ): array {
        $candidateNameTokens = $this->tokenizer->tokenize((string) $candidate->getName());

        return $this->sorted(array_values(array_diff($candidateNameTokens, $nameTokens)));
    }

    protected function sorted(array $tokens): array
    {
        sort($tokens);

        return $tokens;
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
