<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\File;

class MimeTypeResolver
{
    protected const array MIME_TYPES = [
        'pdf' => 'application/pdf',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
    ];

    public function resolve(string $extension): ?string
    {
        return self::MIME_TYPES[strtolower($extension)] ?? null;
    }

    public function getSupportedExtensions(): array
    {
        return array_keys(self::MIME_TYPES);
    }
}
