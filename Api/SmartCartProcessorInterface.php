<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Api;

interface SmartCartProcessorInterface
{
    /**
     * Extracts line items from the file and resolves each to a catalog product.
     *
     * @param \MageSuite\SmartCart\Model\Data\UploadedFile $file
     * @return \MageSuite\SmartCart\Model\Data\MatchResult[]
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function process(\MageSuite\SmartCart\Model\Data\UploadedFile $file): array;
}
