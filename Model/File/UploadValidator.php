<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\File;

class UploadValidator
{
    public function __construct(
        protected \MageSuite\SmartCart\Helper\Configuration $configuration,
        protected \MageSuite\SmartCart\Model\File\MimeTypeResolver $mimeTypeResolver,
        protected \Magento\Framework\Filesystem\Io\File $file
    ) {
    }

    public function validate(array $fileInfo): void
    {
        $this->assertUploaded($fileInfo);
        $this->assertWithinServerLimits($fileInfo);
        $this->assertAllowedExtension($fileInfo);
        $this->assertWithinConfiguredMaxSize($fileInfo);
    }

    protected function assertUploaded(array $fileInfo): void
    {
        $error = (int) ($fileInfo['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($error === UPLOAD_ERR_NO_FILE || (empty($fileInfo['tmp_name']) && $error === UPLOAD_ERR_OK)) {
            throw new \Magento\Framework\Exception\LocalizedException(__('Please choose a file to upload.'));
        }
    }

    protected function assertWithinServerLimits(array $fileInfo): void
    {
        $error = (int) ($fileInfo['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('The file exceeds the server upload limit of %1. Please upload a smaller file.', $this->getServerUploadLimit())
            );
        }

        if ($error !== UPLOAD_ERR_OK) {
            throw new \Magento\Framework\Exception\LocalizedException(__('The file could not be uploaded. Please try again.'));
        }
    }

    protected function assertAllowedExtension(array $fileInfo): void
    {
        $pathInfo = $this->file->getPathInfo((string) ($fileInfo['name'] ?? ''));
        $extension = strtolower((string) ($pathInfo['extension'] ?? ''));
        $allowedExtensions = $this->getSupportedAllowedExtensions();

        if (!in_array($extension, $allowedExtensions, true)) {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('Unsupported file type. Allowed types: %1.', implode(', ', $allowedExtensions))
            );
        }
    }

    protected function getSupportedAllowedExtensions(): array
    {
        return array_values(array_intersect(
            $this->configuration->getAllowedExtensions(),
            $this->mimeTypeResolver->getSupportedExtensions()
        ));
    }

    protected function assertWithinConfiguredMaxSize(array $fileInfo): void
    {
        $maxSize = $this->configuration->getMaxFileSizeBytes();

        if ($maxSize > 0 && (int) ($fileInfo['size'] ?? 0) > $maxSize) {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('The file is too large. Maximum allowed size is %1 MB.', (int) round($maxSize / 1024 / 1024))
            );
        }
    }

    protected function getServerUploadLimit(): string
    {
        $limit = (string) ini_get('upload_max_filesize');

        return $limit !== '' ? $limit : '2M';
    }
}
