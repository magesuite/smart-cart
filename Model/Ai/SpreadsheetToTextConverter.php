<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Ai;

class SpreadsheetToTextConverter
{
    public const int MAX_ROWS = 500;

    /**
     * PhpSpreadsheet's own delimiter auto-detection weighs consistency across lines over raw
     * frequency, so a single blank or ragged line in an otherwise comma-separated file can make
     * it pick an unrelated character (e.g. a stray space) instead. Sniffing the most frequent of
     * these candidates on the first non-empty line only is far more predictable for the kind of
     * short, irregular order lists this converter actually receives.
     */
    protected const array CSV_DELIMITER_CANDIDATES = [',', ';', "\t"];

    public function __construct(
        protected \Magento\Framework\Filesystem\Driver\File $file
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
            $reader->setReadDataOnly(true);

            if ($reader instanceof \PhpOffice\PhpSpreadsheet\Reader\Csv) {
                $reader->setDelimiter($this->sniffCsvDelimiter($tempFile));
            }

            $spreadsheet = $reader->load($tempFile);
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

    protected function sniffCsvDelimiter(string $tempFile): string
    {
        $firstLine = '';

        foreach (explode("\n", (string) $this->file->fileGetContents($tempFile)) as $line) {
            if (trim($line) !== '') {
                $firstLine = $line;

                break;
            }
        }

        $bestDelimiter = self::CSV_DELIMITER_CANDIDATES[0];
        $bestCount = 0;

        foreach (self::CSV_DELIMITER_CANDIDATES as $delimiter) {
            $count = substr_count($firstLine, $delimiter);

            if ($count > $bestCount) {
                $bestDelimiter = $delimiter;
                $bestCount = $count;
            }
        }

        return $bestDelimiter;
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
