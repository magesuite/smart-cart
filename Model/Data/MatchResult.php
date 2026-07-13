<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Data;

class MatchResult extends \Magento\Framework\DataObject
{
    public function getLineItem(): \MageSuite\SmartCart\Model\Data\LineItem
    {
        return $this->getData('line_item');
    }

    public function getProduct(): ?\Magento\Catalog\Api\Data\ProductInterface
    {
        return $this->getData('product');
    }

    public function getConfigurableSelection(): ?\MageSuite\SmartCart\Model\Data\ConfigurableSelection
    {
        return $this->getData('configurable_selection');
    }

    public function isConfigurable(): bool
    {
        return $this->getConfigurableSelection() !== null;
    }

    /**
     * Product to show in the review table: the configurable parent for a variant, otherwise the match itself.
     */
    public function getDisplayProduct(): ?\Magento\Catalog\Api\Data\ProductInterface
    {
        $configurableSelection = $this->getConfigurableSelection();

        return $configurableSelection !== null ? $configurableSelection->getParentProduct() : $this->getProduct();
    }

    public function isMatched(): bool
    {
        return $this->getProduct() !== null;
    }

    public function getQuantity(): float
    {
        return $this->getLineItem()->getQuantity();
    }
}
