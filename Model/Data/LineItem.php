<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Data;

class LineItem extends \Magento\Framework\DataObject
{
    public function getSku(): ?string
    {
        $sku = $this->getData('sku');

        return $sku === null || $sku === '' ? null : (string) $sku;
    }

    public function getName(): ?string
    {
        $name = $this->getData('name');

        return $name === null || $name === '' ? null : (string) $name;
    }

    public function getVariant(): ?string
    {
        $variant = $this->getData('variant');

        return $variant === null || $variant === '' ? null : (string) $variant;
    }

    public function getGtin(): ?string
    {
        $gtin = $this->getData('gtin');

        return $gtin === null || $gtin === '' ? null : (string) $gtin;
    }

    public function getQuantity(): float
    {
        $quantity = (float) $this->getData('quantity');

        return $quantity > 0 ? $quantity : 1.0;
    }

    public function getLabel(): string
    {
        $name = $this->getName() ?? $this->getSku() ?? $this->getGtin();

        if ($name === null) {
            return (string) __('Unknown item');
        }

        $variant = $this->getVariant();

        return $variant === null ? $name : sprintf('%s / %s', $name, $variant);
    }
}
