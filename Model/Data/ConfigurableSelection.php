<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Data;

class ConfigurableSelection extends \Magento\Framework\DataObject
{
    public function getParentProduct(): \Magento\Catalog\Api\Data\ProductInterface
    {
        return $this->getData('parent_product');
    }

    public function getSuperAttribute(): array
    {
        return (array) $this->getData('super_attribute');
    }

    public function getOptions(): array
    {
        return (array) $this->getData('options');
    }
}
