<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Ai;

class LineItemJsonParser
{
    public function __construct(
        protected \Magento\Framework\Serialize\Serializer\Json $json,
        protected \MageSuite\SmartCart\Model\Data\LineItemFactory $lineItemFactory
    ) {
    }

    public function parse(string $text): array
    {
        $lineItems = [];

        foreach ($this->decodeItems($text) as $item) {
            if (!is_array($item)) {
                continue;
            }

            $lineItem = $this->lineItemFactory->create();
            $lineItem->setData('sku', isset($item['sku']) ? trim((string) $item['sku']) : null);
            $lineItem->setData('name', isset($item['name']) ? trim((string) $item['name']) : null);
            $lineItem->setData('variant', isset($item['variant']) ? trim((string) $item['variant']) : null);
            $lineItem->setData('quantity', isset($item['quantity']) ? (float) $item['quantity'] : 1.0);
            $lineItem->setData('gtin', isset($item['gtin']) ? trim((string) $item['gtin']) : null);

            if ($lineItem->getSku() === null && $lineItem->getName() === null && $lineItem->getGtin() === null) {
                continue;
            }

            $lineItems[] = $lineItem;
        }

        return $lineItems;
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
            $decoded = $this->json->unserialize($jsonString);
        } catch (\InvalidArgumentException $exception) {
            return [];
        }

        return isset($decoded['items']) && is_array($decoded['items']) ? $decoded['items'] : [];
    }
}
