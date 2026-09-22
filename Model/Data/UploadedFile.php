<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Data;

class UploadedFile
{
    protected const array SPREADSHEET_EXTENSIONS = ['csv', 'xls', 'xlsx'];

    public function __construct(
        protected string $contents,
        protected string $mimeType,
        protected string $extension,
        protected string $name
    ) {
    }

    public function getContents(): string
    {
        return $this->contents;
    }

    public function getBase64Contents(): string
    {
        return base64_encode($this->contents);
    }

    public function getMimeType(): string
    {
        return $this->mimeType;
    }

    public function getExtension(): string
    {
        return $this->extension;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function isPdf(): bool
    {
        return $this->mimeType === 'application/pdf' || $this->extension === 'pdf';
    }

    public function isSpreadsheet(): bool
    {
        return in_array($this->extension, self::SPREADSHEET_EXTENSIONS, true);
    }
}
