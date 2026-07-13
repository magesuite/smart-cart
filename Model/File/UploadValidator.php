<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\File;

class UploadValidator
{
    public function __construct(
        protected \MageSuite\SmartCart\Helper\Configuration $configuration
    ) {
    }

    /**
     * @param array $fileInfo A single entry from the request files ($_FILES) bag.
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function validate(array $fileInfo): void
    {
        $error = (int) ($fileInfo['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($error === UPLOAD_ERR_NO_FILE || (empty($fileInfo['tmp_name']) && $error === UPLOAD_ERR_OK)) {
            throw new \Magento\Framework\Exception\LocalizedException(__('Please choose a file to upload.'));
        }

        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('The file exceeds the server upload limit of %1. Please upload a smaller file.', $this->getServerUploadLimit())
            );
        }

        if ($error !== UPLOAD_ERR_OK) {
            throw new \Magento\Framework\Exception\LocalizedException(__('The file could not be uploaded. Please try again.'));
        }

        $extension = strtolower((string) pathinfo((string) ($fileInfo['name'] ?? ''), PATHINFO_EXTENSION));
        $allowedExtensions = $this->configuration->getAllowedExtensions();

        if (!in_array($extension, $allowedExtensions, true)) {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('Unsupported file type. Allowed types: %1.', implode(', ', $allowedExtensions))
            );
        }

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
