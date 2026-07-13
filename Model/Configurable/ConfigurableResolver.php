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

    /**
     * Resolves the configurable parent and the options that select the given child variant.
     *
     * Returns null when the product is not a variant of a configurable product or the selection
     * cannot be fully derived from the child's attribute values.
     */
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

    /**
     * Picks the variant of a configurable product whose option labels appear as tokens in the given hint.
     *
     * Lets a line that resolved to a configurable parent (matched by name, or by a slightly mis-read SKU)
     * still select the intended variant using the option tokens printed on the document, e.g. "M" and "Blue".
     * Returns null when the variant cannot be resolved unambiguously.
     */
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

    /**
     * @param string[] $tokens
     * @return array<int, int>|null
     */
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

    /**
     * @param array<int, int> $superAttribute
     */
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

    /**
     * @return string[]
     */
    protected function tokenize(string $text): array
    {
        $parts = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY);

        return $parts === false ? [] : array_values(array_unique($parts));
    }

    /**
     * Returns the option value index when exactly one option label matches a hint token, null otherwise.
     *
     * @param array<int, array{value?: mixed, label?: mixed}> $options
     * @param string[] $tokens
     */
    protected function matchOptionValueByTokens(array $options, array $tokens): ?int
    {
        $matchedValues = [];

        foreach ($options as $option) {
            $label = mb_strtolower(trim((string) ($option['label'] ?? '')));

            if ($label === '' || !in_array($label, $tokens, true)) {
                continue;
            }

            $matchedValues[(int) ($option['value'] ?? 0)] = true;
        }

        return count($matchedValues) === 1 ? (int) array_key_first($matchedValues) : null;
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

    /**
     * @param array<int, array{value?: mixed, label?: mixed}> $options
     */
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
