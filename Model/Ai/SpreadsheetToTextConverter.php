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
    protected const string LONE_CARRIAGE_RETURN_PATTERN = '/\r(?!\n)/';
    protected const string UTF8_ENCODING = 'UTF-8';
    protected const string WINDOWS_1252_ENCODING = 'Windows-1252';
    protected const int BOM_MAX_LENGTH = 4;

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
        $this->file->filePutContents($tempFile, $this->prepareContents($file->getContents(), $readerType));

        try {
            return $this->readAsText($tempFile, $readerType);
        } finally {
            $this->file->deleteFile($tempFile);
        }
    }

    protected function prepareContents(string $contents, string $readerType): string
    {
        if ($readerType !== self::READER_TYPE_CSV) {
            return $contents;
        }

        return (string) preg_replace(self::LONE_CARRIAGE_RETURN_PATTERN, "\n", $this->convertToUtf8($contents));
    }

    protected function convertToUtf8(string $contents): string
    {
        $encoding = $this->detectEncoding($contents);

        if ($encoding === self::UTF8_ENCODING) {
            return $contents;
        }

        return \PhpOffice\PhpSpreadsheet\Shared\StringHelper::convertEncoding($contents, self::UTF8_ENCODING, $encoding);
    }

    protected function detectEncoding(string $contents): string
    {
        $encoding = \PhpOffice\PhpSpreadsheet\Reader\Csv::guessEncodingBom('', substr($contents, 0, self::BOM_MAX_LENGTH));

        if ($encoding !== '') {
            return $encoding;
        }

        return mb_check_encoding($contents, self::UTF8_ENCODING) ? self::UTF8_ENCODING : self::WINDOWS_1252_ENCODING;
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

        $this->replaceFormulasWithCachedValues($worksheet);

        yield from $worksheet->rangeToArrayYieldRows($range, null, false, true, false);
    }

    protected function replaceFormulasWithCachedValues(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $worksheet): void
    {
        $cellCollection = $worksheet->getCellCollection();

        foreach ($cellCollection->getCoordinates() as $coordinate) {
            $cell = $cellCollection->get($coordinate);

            if ($cell !== null && $cell->getDataType() === \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_FORMULA) {
                $this->setCachedValue($cell, $cell->getOldCalculatedValue());
            }
        }
    }

    protected function setCachedValue(\PhpOffice\PhpSpreadsheet\Cell\Cell $cell, mixed $cachedValue): void
    {
        $dataType = match (true) {
            $cachedValue === null => \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NULL,
            is_bool($cachedValue) => \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_BOOL,
            is_int($cachedValue) || is_float($cachedValue) => \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC,
            default => \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING,
        };

        $cell->setValueExplicit($cachedValue, $dataType);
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
