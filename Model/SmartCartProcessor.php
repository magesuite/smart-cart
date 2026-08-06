<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model;

class SmartCartProcessor implements \MageSuite\SmartCart\Api\SmartCartProcessorInterface
{
    public function __construct(
        protected \MageSuite\SmartCart\Api\AiExtractorInterface $extractor,
        protected \MageSuite\SmartCart\Api\ProductMatcherInterface $productMatcher
    ) {
    }

    public function process(\MageSuite\SmartCart\Model\Data\UploadedFile $file): array
    {
        $results = [];

        foreach ($this->extractor->extract($file) as $lineItem) {
            $results[] = $this->productMatcher->match($lineItem);
        }

        return $results;
    }
}
