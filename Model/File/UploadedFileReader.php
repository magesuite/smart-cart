<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\File;

class UploadedFileReader
{
    public function __construct(
        protected \MageSuite\SmartCart\Model\File\UploadValidator $uploadValidator,
        protected \MageSuite\SmartCart\Model\File\MimeTypeResolver $mimeTypeResolver,
        protected \MageSuite\SmartCart\Model\Data\UploadedFileFactory $uploadedFileFactory,
        protected \Magento\Framework\Filesystem\Driver\File $fileDriver
    ) {
    }

    /**
     * @param array $fileInfo A single entry from the request files ($_FILES) bag.
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function read(array $fileInfo): \MageSuite\SmartCart\Model\Data\UploadedFile
    {
        $this->uploadValidator->validate($fileInfo);

        $extension = strtolower((string) pathinfo((string) $fileInfo['name'], PATHINFO_EXTENSION));
        $mimeType = $this->mimeTypeResolver->resolve($extension);

        if ($mimeType === null) {
            throw new \Magento\Framework\Exception\LocalizedException(__('Unsupported file type.'));
        }

        try {
            $contents = $this->fileDriver->fileGetContents($fileInfo['tmp_name']);
        } catch (\Magento\Framework\Exception\FileSystemException $exception) {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('The uploaded file could not be read. Please try again.'),
                $exception
            );
        }

        return $this->uploadedFileFactory->create([
            'contents' => $contents,
            'mimeType' => $mimeType,
            'extension' => $extension,
            'name' => (string) $fileInfo['name'],
        ]);
    }
}
