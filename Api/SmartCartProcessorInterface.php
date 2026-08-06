<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Api;

interface SmartCartProcessorInterface
{
    public function process(\MageSuite\SmartCart\Model\Data\UploadedFile $file): array;
}
