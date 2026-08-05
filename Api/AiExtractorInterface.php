<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Api;

interface AiExtractorInterface
{
    public function extract(\MageSuite\SmartCart\Model\Data\UploadedFile $file): array;
}
