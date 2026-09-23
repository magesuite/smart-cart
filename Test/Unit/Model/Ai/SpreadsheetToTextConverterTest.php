<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Unit\Model\Ai;

class SpreadsheetToTextConverterTest extends \PHPUnit\Framework\TestCase
{
    protected \MageSuite\SmartCart\Model\Ai\SpreadsheetToTextConverter $converter;

    protected function setUp(): void
    {
        $filterFactory = $this->createMock(\MageSuite\SmartCart\Model\Ai\SpreadsheetRowLimitFilterFactory::class);
        $filterFactory->method('create')->willReturnCallback(
            static fn (array $data): \MageSuite\SmartCart\Model\Ai\SpreadsheetRowLimitFilter
                => new \MageSuite\SmartCart\Model\Ai\SpreadsheetRowLimitFilter($data['maxRow'])
        );

        $stringValueBinderFactory = $this->createMock(\PhpOffice\PhpSpreadsheet\Cell\StringValueBinderFactory::class);
        $stringValueBinderFactory->method('create')->willReturnCallback(
            static fn (): \PhpOffice\PhpSpreadsheet\Cell\StringValueBinder
                => new \PhpOffice\PhpSpreadsheet\Cell\StringValueBinder()
        );

        $zipArchiveFactory = $this->createMock(\ZipArchiveFactory::class);
        $zipArchiveFactory->method('create')->willReturnCallback(static fn (): \ZipArchive => new \ZipArchive());

        $this->converter = new \MageSuite\SmartCart\Model\Ai\SpreadsheetToTextConverter(
            new \Magento\Framework\Filesystem\Driver\File(),
            $filterFactory,
            $stringValueBinderFactory,
            $zipArchiveFactory
        );
    }

    public function testConvertsCsvIntoATabSeparatedTextTableAndSkipsBlankRows(): void
    {
        $csv = "SKU,Name,Qty\nABC-1,Blue Mug,2\n\nABC-2,Red Mug,1\n";
        $file = $this->buildUploadedFile($csv, 'csv');

        $text = $this->converter->convert($file);

        $this->assertSame("SKU\tName\tQty\nABC-1\tBlue Mug\t2\nABC-2\tRed Mug\t1", $text);
    }

    public function testConvertsXlsxIntoATabSeparatedTextTable(): void
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(['ABC-1', 'Blue Mug', 2]);

        $xlsxContents = $this->writeSpreadsheetToString($spreadsheet);
        $file = $this->buildUploadedFile($xlsxContents, 'xlsx');

        $this->assertSame("ABC-1\tBlue Mug\t2", $this->converter->convert($file));
    }

    public function testThrowsALocalizedExceptionWhenTheSpreadsheetHasNoContent(): void
    {
        $this->expectException(\Magento\Framework\Exception\LocalizedException::class);

        $this->converter->convert($this->buildUploadedFile("\n\n,,\n", 'csv'));
    }

    public function testBoundsMemoryByFilteringRowsDuringLoadInsteadOfAfter(): void
    {
        $rowCount = \MageSuite\SmartCart\Model\Ai\SpreadsheetToTextConverter::MAX_ROWS + 19500;
        $lines = [];

        for ($row = 1; $row <= $rowCount; $row++) {
            $lines[] = sprintf('SKU-%d,Product %d,1', $row, $row);
        }

        $file = $this->buildUploadedFile(implode("\n", $lines), 'csv');

        $memoryBefore = memory_get_usage();
        $text = $this->converter->convert($file);
        $memoryUsed = memory_get_peak_usage() - $memoryBefore;

        $this->assertCount(\MageSuite\SmartCart\Model\Ai\SpreadsheetToTextConverter::MAX_ROWS, explode("\n", $text));
        $this->assertStringContainsString('SKU-500', $text);
        $this->assertStringNotContainsString('SKU-501', $text);
        $this->assertLessThan(15 * 1024 * 1024, $memoryUsed);
    }

    public function testPreservesNumberFormatWhenExtractingIdentifiers(): void
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 12345);
        $sheet->getStyle('A1')->getNumberFormat()->setFormatCode('00000000');

        $file = $this->buildUploadedFile($this->writeSpreadsheetToString($spreadsheet), 'xlsx');

        $this->assertSame('00012345', $this->converter->convert($file));
    }

    public function testDetectsDelimiterOutsideQuotedFieldContent(): void
    {
        $csv = 'ABC;"Mug, blue, large, ceramic";2';

        $text = $this->converter->convert($this->buildUploadedFile($csv, 'csv'));

        $this->assertSame("ABC\tMug, blue, large, ceramic\t2", $text);
    }

    public function testPreservesCsvIdentifiersAsStringsInsteadOfCoercingScientificNotation(): void
    {
        $csv = "SKU,Qty\n123E4,2";

        $text = $this->converter->convert($this->buildUploadedFile($csv, 'csv'));

        $this->assertSame("SKU\tQty\n123E4\t2", $text);
    }

    public function testRejectsAnXlsxWhoseArchiveDecompressesFarBeyondItsCompressedSize(): void
    {
        $this->expectException(\Magento\Framework\Exception\LocalizedException::class);

        $this->converter->convert($this->buildUploadedFile($this->buildOversizedSharedStringsXlsx(), 'xlsx'));
    }

    protected function buildOversizedSharedStringsXlsx(): string
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $spreadsheet->getActiveSheet()->setCellValue('A1', 'placeholder');

        $tempFile = sys_get_temp_dir() . '/smartcart_test_' . bin2hex(random_bytes(8)) . '.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($tempFile);

        $zip = new \ZipArchive();
        $zip->open($tempFile);
        $zip->deleteName('xl/sharedStrings.xml');
        $zip->addFromString(
            'xl/sharedStrings.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="1" uniqueCount="1">'
            . '<si><t>' . str_repeat('A', 25 * 1024 * 1024) . '</t></si>'
            . '</sst>'
        );
        $zip->close();

        $contents = (string) file_get_contents($tempFile);
        unlink($tempFile);

        return $contents;
    }

    protected function buildUploadedFile(string $contents, string $extension): \MageSuite\SmartCart\Model\Data\UploadedFile
    {
        return new \MageSuite\SmartCart\Model\Data\UploadedFile($contents, 'application/octet-stream', $extension, 'file.' . $extension);
    }

    protected function writeSpreadsheetToString(\PhpOffice\PhpSpreadsheet\Spreadsheet $spreadsheet): string
    {
        $tempFile = sys_get_temp_dir() . '/smartcart_test_' . bin2hex(random_bytes(8)) . '.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($tempFile);

        $contents = (string) file_get_contents($tempFile);
        unlink($tempFile);

        return $contents;
    }
}
