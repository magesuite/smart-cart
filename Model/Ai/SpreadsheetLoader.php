<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Ai;

class SpreadsheetLoader
{
    public function __construct(
        protected \MageSuite\SmartCart\Model\Ai\SpreadsheetSizeLimitFilterFactory $spreadsheetSizeLimitFilterFactory,
        protected \PhpOffice\PhpSpreadsheet\Cell\StringValueBinderFactory $stringValueBinderFactory,
        protected \MageSuite\SmartCart\Model\Ai\CsvDelimiterDetector $csvDelimiterDetector
    ) {
    }

    /**
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function load(string $path, string $readerType, int $maxRows, int $maxColumns): \PhpOffice\PhpSpreadsheet\Spreadsheet
    {
        $reader = $this->createReader($path, $readerType, $maxRows, $maxColumns);
        $this->assertWithinColumnLimit($reader, $path, $maxColumns);

        try {
            return $this->loadWithReader($reader, $path);
        } catch (\Throwable $exception) {
            throw $this->createUnreadableException($exception);
        }
    }

    protected function createReader(
        string $path,
        string $readerType,
        int $maxRows,
        int $maxColumns
    ): \PhpOffice\PhpSpreadsheet\Reader\BaseReader {
        $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader($readerType);
        $reader->setReadFilter($this->spreadsheetSizeLimitFilterFactory->create([
            'maxRow' => $maxRows,
            'maxColumn' => $maxColumns,
        ]));

        if ($reader instanceof \PhpOffice\PhpSpreadsheet\Reader\Csv) {
            $reader->setDelimiter($this->csvDelimiterDetector->detect($path));
        }

        return $reader;
    }

    /**
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    protected function assertWithinColumnLimit(
        \PhpOffice\PhpSpreadsheet\Reader\BaseReader $reader,
        string $path,
        int $maxColumns
    ): void {
        try {
            $worksheetsInfo = $reader->listWorksheetInfo($path);
        } catch (\Throwable $exception) {
            throw $this->createUnreadableException($exception);
        }

        if (max([0, ...array_column($worksheetsInfo, 'totalColumns')]) > $maxColumns) {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('The spreadsheet has more than %1 columns. Please remove unused columns and try again.', $maxColumns)
            );
        }
    }

    protected function loadWithReader(
        \PhpOffice\PhpSpreadsheet\Reader\BaseReader $reader,
        string $path
    ): \PhpOffice\PhpSpreadsheet\Spreadsheet {
        if (!$reader instanceof \PhpOffice\PhpSpreadsheet\Reader\Csv) {
            return $reader->load($path);
        }

        $originalValueBinder = \PhpOffice\PhpSpreadsheet\Cell\Cell::getValueBinder();
        \PhpOffice\PhpSpreadsheet\Cell\Cell::setValueBinder($this->stringValueBinderFactory->create());

        try {
            return $reader->load($path);
        } finally {
            \PhpOffice\PhpSpreadsheet\Cell\Cell::setValueBinder($originalValueBinder);
        }
    }

    protected function createUnreadableException(\Throwable $exception): \Magento\Framework\Exception\LocalizedException
    {
        return new \Magento\Framework\Exception\LocalizedException(
            __('The spreadsheet could not be read. Please check the file and try again.'),
            $exception
        );
    }
}
