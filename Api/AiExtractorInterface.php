<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Api;

interface AiExtractorInterface
{
    /**
     * Extracts orderable line items from an uploaded document/image.
     *
     * @param \MageSuite\SmartCart\Model\Data\UploadedFile $file
     * @return \MageSuite\SmartCart\Model\Data\LineItem[]
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function extract(\MageSuite\SmartCart\Model\Data\UploadedFile $file): array;
}
