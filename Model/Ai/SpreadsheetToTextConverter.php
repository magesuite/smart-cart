<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Ai;

class SpreadsheetToTextConverter
{
    public const int MAX_ROWS = 500;

    protected const array CSV_DELIMITER_CANDIDATES = [',', ';', "\t"];

    public function __construct(
        protected \Magento\Framework\Filesystem\Driver\File $file,
        protected \MageSuite\SmartCart\Model\Ai\SpreadsheetRowLimitFilterFactory $spreadsheetRowLimitFilterFactory,
        protected \PhpOffice\PhpSpreadsheet\Cell\StringValueBinderFactory $stringValueBinderFactory
    ) {
    }

    public function convert(\MageSuite\SmartCart\Model\Data\UploadedFile $file): string
    {
        $tempFile = sys_get_temp_dir() . '/smartcart_' . bin2hex(random_bytes(16)) . '.' . $file->getExtension();
        $this->file->filePutContents($tempFile, $file->getContents());

        try {
            return $this->readAsText($tempFile);
        } finally {
            $this->file->deleteFile($tempFile);
        }
    }

    protected function readAsText(string $tempFile): string
    {
        $rows = $this->loadRows($tempFile);

        return $this->rowsToText(array_slice($rows, 0, self::MAX_ROWS));
    }

    protected function loadRows(string $tempFile): array
    {
        try {
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($tempFile);
            $reader->setReadFilter($this->spreadsheetRowLimitFilterFactory->create(['maxRow' => self::MAX_ROWS]));

            if ($reader instanceof \PhpOffice\PhpSpreadsheet\Reader\Csv) {
                $reader->setDelimiter($this->sniffCsvDelimiter($tempFile));
            }

            $spreadsheet = $this->loadSpreadsheet($reader, $tempFile);
            $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
            $spreadsheet->disconnectWorksheets();
        } catch (\Throwable $exception) {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('The spreadsheet could not be read. Please check the file and try again.'),
                $exception
            );
        }

        return $rows;
    }

    protected function loadSpreadsheet(
        \PhpOffice\PhpSpreadsheet\Reader\IReader $reader,
        string $tempFile
    ): \PhpOffice\PhpSpreadsheet\Spreadsheet {
        if (!$reader instanceof \PhpOffice\PhpSpreadsheet\Reader\Csv) {
            return $reader->load($tempFile);
        }

        $originalValueBinder = \PhpOffice\PhpSpreadsheet\Cell\Cell::getValueBinder();
        \PhpOffice\PhpSpreadsheet\Cell\Cell::setValueBinder($this->stringValueBinderFactory->create());

        try {
            return $reader->load($tempFile);
        } finally {
            \PhpOffice\PhpSpreadsheet\Cell\Cell::setValueBinder($originalValueBinder);
        }
    }

    protected function sniffCsvDelimiter(string $tempFile): string
    {
        $counts = $this->countDelimitersOutsideQuotes($this->readFirstNonEmptyLine($tempFile));
        $bestDelimiter = self::CSV_DELIMITER_CANDIDATES[0];
        $bestCount = 0;

        foreach (self::CSV_DELIMITER_CANDIDATES as $delimiter) {
            if ($counts[$delimiter] > $bestCount) {
                $bestDelimiter = $delimiter;
                $bestCount = $counts[$delimiter];
            }
        }

        return $bestDelimiter;
    }

    protected function readFirstNonEmptyLine(string $tempFile): string
    {
        foreach (explode("\n", (string) $this->file->fileGetContents($tempFile)) as $line) {
            if (trim($line) !== '') {
                return $line;
            }
        }

        return '';
    }

    protected function countDelimitersOutsideQuotes(string $line): array
    {
        $counts = array_fill_keys(self::CSV_DELIMITER_CANDIDATES, 0);
        $insideQuotes = false;

        foreach (str_split($line) as $char) {
            if ($char === '"') {
                $insideQuotes = !$insideQuotes;

                continue;
            }

            if (!$insideQuotes && isset($counts[$char])) {
                $counts[$char]++;
            }
        }

        return $counts;
    }

    protected function rowsToText(array $rows): string
    {
        $lines = [];

        foreach ($rows as $row) {
            $cells = array_map(static fn ($cell): string => trim((string) $cell), $row);

            if (implode('', $cells) === '') {
                continue;
            }

            $lines[] = implode("\t", $cells);
        }

        if (empty($lines)) {
            throw new \Magento\Framework\Exception\LocalizedException(__('The spreadsheet appears to be empty.'));
        }

        return implode("\n", $lines);
    }
}
