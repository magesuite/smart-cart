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
