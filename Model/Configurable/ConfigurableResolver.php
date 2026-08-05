<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Configurable;

class ConfigurableResolver
{
    public function __construct(
        protected \Magento\ConfigurableProduct\Model\ResourceModel\Product\Type\Configurable $configurableResource,
        protected \Magento\ConfigurableProduct\Model\Product\Type\Configurable $configurableType,
        protected \Magento\Catalog\Api\ProductRepositoryInterface $productRepository,
        protected \MageSuite\SmartCart\Model\Data\ConfigurableSelectionFactory $configurableSelectionFactory
    ) {
    }

    public function resolve(
        \Magento\Catalog\Api\Data\ProductInterface $childProduct,
        int $storeId
    ): ?\MageSuite\SmartCart\Model\Data\ConfigurableSelection {
        if ($childProduct->getTypeId() !== \Magento\Catalog\Model\Product\Type::TYPE_SIMPLE) {
            return null;
        }

        $parentProduct = $this->loadParentProduct((int) $childProduct->getId(), $storeId);

        if ($parentProduct === null) {
            return null;
        }

        return $this->buildSelection($parentProduct, $childProduct);
    }

    public function findVariantByHint(
        \Magento\Catalog\Api\Data\ProductInterface $parentProduct,
        string $hint,
        int $storeId
    ): ?\Magento\Catalog\Api\Data\ProductInterface {
        if ($parentProduct->getTypeId() !== \Magento\ConfigurableProduct\Model\Product\Type\Configurable::TYPE_CODE) {
            return null;
        }

        $tokens = $this->tokenize($hint);

        if (empty($tokens)) {
            return null;
        }

        $superAttribute = $this->resolveSuperAttributeFromTokens($parentProduct, $tokens);

        if ($superAttribute === null) {
            return null;
        }

        return $this->loadVariantProduct($parentProduct, $superAttribute, $storeId);
    }

    protected function resolveSuperAttributeFromTokens(
        \Magento\Catalog\Api\Data\ProductInterface $parentProduct,
        array $tokens
    ): ?array {
        $superAttribute = [];

        foreach ($this->configurableType->getConfigurableAttributesAsArray($parentProduct) as $attribute) {
            $valueIndex = $this->matchOptionValueByTokens($attribute['options'] ?? [], $tokens);

            if ($valueIndex === null) {
                return null;
            }

            $superAttribute[(int) $attribute['attribute_id']] = $valueIndex;
        }

        return empty($superAttribute) ? null : $superAttribute;
    }

    protected function loadVariantProduct(
        \Magento\Catalog\Api\Data\ProductInterface $parentProduct,
        array $superAttribute,
        int $storeId
    ): ?\Magento\Catalog\Api\Data\ProductInterface {
        $variant = $this->configurableType->getProductByAttributes($superAttribute, $parentProduct);

        if ($variant === null || !$variant->getId()) {
            return null;
        }

        try {
            return $this->productRepository->getById((int) $variant->getId(), false, $storeId);
        } catch (\Magento\Framework\Exception\NoSuchEntityException $exception) {
            return null;
        }
    }

    protected function tokenize(string $text): array
    {
        $normalized = str_replace('\'', '', mb_strtolower($text));
        $parts = preg_split('/[^\p{L}\p{N}]+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY);

        return $parts === false ? [] : array_values(array_unique($parts));
    }

    protected function matchOptionValueByTokens(array $options, array $tokens): ?int
    {
        $matchedValues = [];

        foreach ($options as $option) {
            $labelTokens = $this->tokenize((string) ($option['label'] ?? ''));

            if (empty($labelTokens) || !$this->containsPhrase($tokens, $labelTokens)) {
                continue;
            }

            $matchedValues[(int) ($option['value'] ?? 0)] = true;
        }

        return count($matchedValues) === 1 ? (int) array_key_first($matchedValues) : null;
    }

    protected function containsPhrase(array $haystack, array $needle): bool
    {
        $needleLength = count($needle);

        for ($start = 0, $limit = count($haystack) - $needleLength; $start <= $limit; $start++) {
            if (array_slice($haystack, $start, $needleLength) === $needle) {
                return true;
            }
        }

        return false;
    }

    protected function loadParentProduct(int $childId, int $storeId): ?\Magento\Catalog\Api\Data\ProductInterface
    {
        foreach ($this->configurableResource->getParentIdsByChild($childId) as $parentId) {
            try {
                $parentProduct = $this->productRepository->getById((int) $parentId, false, $storeId);
            } catch (\Magento\Framework\Exception\NoSuchEntityException $exception) {
                continue;
            }

            if ($parentProduct->getTypeId() === \Magento\ConfigurableProduct\Model\Product\Type\Configurable::TYPE_CODE) {
                return $parentProduct;
            }
        }

        return null;
    }

    protected function buildSelection(
        \Magento\Catalog\Api\Data\ProductInterface $parentProduct,
        \Magento\Catalog\Api\Data\ProductInterface $childProduct
    ): ?\MageSuite\SmartCart\Model\Data\ConfigurableSelection {
        $superAttribute = [];
        $options = [];

        foreach ($this->configurableType->getConfigurableAttributesAsArray($parentProduct) as $attribute) {
            $valueIndex = (int) $childProduct->getData($attribute['attribute_code']);

            if ($valueIndex === 0) {
                return null;
            }

            $superAttribute[(int) $attribute['attribute_id']] = $valueIndex;
            $options[] = [
                'label' => (string) ($attribute['store_label'] ?? $attribute['label'] ?? $attribute['frontend_label']),
                'value' => $this->resolveOptionLabel($attribute['options'] ?? [], $valueIndex),
            ];
        }

        if (empty($superAttribute)) {
            return null;
        }

        return $this->configurableSelectionFactory->create([
            'data' => [
                'parent_product' => $parentProduct,
                'super_attribute' => $superAttribute,
                'options' => $options,
            ],
        ]);
    }

    protected function resolveOptionLabel(array $options, int $valueIndex): string
    {
        foreach ($options as $option) {
            if ((int) ($option['value'] ?? 0) === $valueIndex) {
                return (string) ($option['label'] ?? '');
            }
        }

        return '';
    }
}
