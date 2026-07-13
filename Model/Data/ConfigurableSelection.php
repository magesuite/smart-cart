<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Data;

class ConfigurableSelection extends \Magento\Framework\DataObject
{
    public function getParentProduct(): \Magento\Catalog\Api\Data\ProductInterface
    {
        return $this->getData('parent_product');
    }

    /**
     * Buy-request options for the configurable product, keyed by super attribute id.
     *
     * @return array<int, int>
     */
    public function getSuperAttribute(): array
    {
        return (array) $this->getData('super_attribute');
    }

    /**
     * Human readable chosen options, e.g. [['label' => 'Size', 'value' => 'M'], ...].
     *
     * @return array<int, array{label: string, value: string}>
     */
    public function getOptions(): array
    {
        return (array) $this->getData('options');
    }
}
