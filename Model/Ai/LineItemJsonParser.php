<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Ai;

class LineItemJsonParser
{
    public function __construct(
        protected \Magento\Framework\Serialize\SerializerInterface $serializer,
        protected \MageSuite\SmartCart\Model\Data\LineItemFactory $lineItemFactory
    ) {
    }

    public function parse(string $text): array
    {
        $lineItems = [];

        foreach ($this->decodeItems($text) as $item) {
            $lineItem = is_array($item) ? $this->buildLineItem($item) : null;

            if ($lineItem !== null) {
                $lineItems[] = $lineItem;
            }
        }

        return $lineItems;
    }

    protected function buildLineItem(array $item): ?\MageSuite\SmartCart\Model\Data\LineItem
    {
        $lineItem = $this->lineItemFactory->create();
        $lineItem->setData('sku', $this->extractString($item, 'sku'));
        $lineItem->setData('name', $this->extractString($item, 'name'));
        $lineItem->setData('variant', $this->extractString($item, 'variant'));
        $lineItem->setData('quantity', isset($item['quantity']) ? (float) $item['quantity'] : 1.0);
        $lineItem->setData('gtin', $this->extractString($item, 'gtin'));

        return $this->hasAnyIdentifier($lineItem) ? $lineItem : null;
    }

    protected function hasAnyIdentifier(\MageSuite\SmartCart\Model\Data\LineItem $lineItem): bool
    {
        return $lineItem->getSku() !== null || $lineItem->getName() !== null || $lineItem->getGtin() !== null;
    }

    protected function extractString(array $item, string $key): ?string
    {
        return isset($item[$key]) ? trim((string) $item[$key]) : null;
    }

    protected function decodeItems(string $text): array
    {
        $start = strpos($text, '{');
        $end = strrpos($text, '}');

        if ($start === false || $end === false || $end < $start) {
            return [];
        }

        $jsonString = substr($text, $start, $end - $start + 1);

        try {
            $decoded = $this->serializer->unserialize($jsonString);
        } catch (\InvalidArgumentException $exception) {
            return [];
        }

        return isset($decoded['items']) && is_array($decoded['items']) ? $decoded['items'] : [];
    }
}
