<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Ai;

class SpreadsheetToTextConverter
{
    public const int MAX_ROWS = 500;
    public const int MAX_COLUMNS = 100;
    public const int MAX_TEXT_BYTES = 1024 * 1024;

    protected const string READER_TYPE_CSV = 'Csv';
    protected const string READER_TYPE_XLS = 'Xls';
    protected const string READER_TYPE_XLSX = 'Xlsx';
    protected const array READER_TYPES_BY_EXTENSION = [
        'csv' => self::READER_TYPE_CSV,
        'xls' => self::READER_TYPE_XLS,
        'xlsx' => self::READER_TYPE_XLSX,
    ];
    protected const string ZIP_SIGNATURE = "PK\x03\x04";
    protected const string OLE_SIGNATURE = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1";

    public function __construct(
        protected \Magento\Framework\Filesystem\Driver\File $file,
        protected \MageSuite\SmartCart\Model\Ai\XlsxArchiveGuard $xlsxArchiveGuard,
        protected \MageSuite\SmartCart\Model\Ai\SpreadsheetLoader $spreadsheetLoader
    ) {
    }

    public function convert(\MageSuite\SmartCart\Model\Data\UploadedFile $file): string
    {
        $readerType = $this->resolveReaderType($file);
        $tempFile = sprintf('%s/smartcart_%s.%s', sys_get_temp_dir(), bin2hex(random_bytes(16)), strtolower($file->getExtension()));
        $this->file->filePutContents($tempFile, $file->getContents());

        try {
            return $this->readAsText($tempFile, $readerType);
        } finally {
            $this->file->deleteFile($tempFile);
        }
    }

    /**
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    protected function resolveReaderType(\MageSuite\SmartCart\Model\Data\UploadedFile $file): string
    {
        $readerType = self::READER_TYPES_BY_EXTENSION[strtolower($file->getExtension())] ?? null;

        if ($readerType === null || $readerType !== $this->detectReaderType($file->getContents())) {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('The file content does not match its extension. Please upload a CSV, XLS or XLSX file.')
            );
        }

        return $readerType;
    }

    protected function detectReaderType(string $contents): string
    {
        if (str_starts_with($contents, self::ZIP_SIGNATURE)) {
            return self::READER_TYPE_XLSX;
        }

        return str_starts_with($contents, self::OLE_SIGNATURE) ? self::READER_TYPE_XLS : self::READER_TYPE_CSV;
    }

    /**
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    protected function readAsText(string $tempFile, string $readerType): string
    {
        if ($readerType === self::READER_TYPE_XLSX) {
            $this->xlsxArchiveGuard->assertWithinLimits($tempFile);
        }

        $spreadsheet = $this->spreadsheetLoader->load($tempFile, $readerType, self::MAX_ROWS, self::MAX_COLUMNS);

        try {
            return $this->rowsToText($this->iterateDataRows($spreadsheet->getActiveSheet()));
        } catch (\Magento\Framework\Exception\LocalizedException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('The spreadsheet could not be read. Please check the file and try again.'),
                $exception
            );
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }

    protected function iterateDataRows(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $worksheet): \Generator
    {
        $lastRow = min($worksheet->getHighestDataRow(), self::MAX_ROWS);
        $lastColumnIndex = min(
            \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($worksheet->getHighestDataColumn()),
            self::MAX_COLUMNS
        );
        $range = sprintf('A1:%s%d', \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($lastColumnIndex), $lastRow);

        yield from $worksheet->rangeToArrayYieldRows($range, null, true, true, false);
    }

    /**
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    protected function rowsToText(iterable $rows): string
    {
        $lines = [];
        $textBytes = 0;

        foreach ($rows as $row) {
            $cells = array_map(static fn ($cell): string => trim((string) $cell), $row);

            if (implode('', $cells) === '') {
                continue;
            }

            $line = implode("\t", $cells);
            $textBytes += strlen($line) + 1;

            if ($textBytes > self::MAX_TEXT_BYTES) {
                throw new \Magento\Framework\Exception\LocalizedException(
                    __('The spreadsheet contains too much text. Please upload a smaller file.')
                );
            }

            $lines[] = $line;
        }

        if (empty($lines)) {
            throw new \Magento\Framework\Exception\LocalizedException(__('The spreadsheet appears to be empty.'));
        }

        return implode("\n", $lines);
    }
}
