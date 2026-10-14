<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Ai;

class XlsxArchiveGuard
{
    protected const int MAX_ENTRIES = 50;
    protected const int MAX_ENTRY_UNCOMPRESSED_BYTES = 20 * 1024 * 1024;
    protected const int MAX_TOTAL_UNCOMPRESSED_BYTES = 50 * 1024 * 1024;
    protected const int READ_CHUNK_BYTES = 1024 * 1024;

    public function __construct(
        protected \ZipArchiveFactory $zipArchiveFactory
    ) {
    }

    /**
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function assertWithinLimits(string $archivePath): void
    {
        $zip = $this->zipArchiveFactory->create();

        if ($zip->open($archivePath) !== true) {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('The spreadsheet could not be read. Please check the file and try again.')
            );
        }

        try {
            $this->assertEntriesWithinLimits($zip);
        } finally {
            $zip->close();
        }
    }

    protected function assertEntriesWithinLimits(\ZipArchive $zip): void
    {
        if ($zip->numFiles > self::MAX_ENTRIES) {
            throw new \Magento\Framework\Exception\LocalizedException(__('The spreadsheet is too large to process.'));
        }

        $totalBytes = 0;

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $totalBytes += $this->readEntryWithinLimit($zip, (string) $zip->getNameIndex($index));

            if ($totalBytes > self::MAX_TOTAL_UNCOMPRESSED_BYTES) {
                throw new \Magento\Framework\Exception\LocalizedException(__('The spreadsheet is too large to process.'));
            }
        }
    }

    protected function readEntryWithinLimit(\ZipArchive $zip, string $entryName): int
    {
        $stream = $zip->getStream($entryName);

        if ($stream === false) {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('The spreadsheet could not be read. Please check the file and try again.')
            );
        }

        $bytesRead = 0;

        try {
            while (!feof($stream)) {
                $chunk = fread($stream, self::READ_CHUNK_BYTES);

                if ($chunk === false) {
                    break;
                }

                $bytesRead += strlen($chunk);

                if ($bytesRead > self::MAX_ENTRY_UNCOMPRESSED_BYTES) {
                    throw new \Magento\Framework\Exception\LocalizedException(
                        __('The spreadsheet is too large to process.')
                    );
                }
            }
        } finally {
            fclose($stream);
        }

        return $bytesRead;
    }
}
