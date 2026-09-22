<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Unit\Model\Ai;

class SpreadsheetToTextConverterTest extends \PHPUnit\Framework\TestCase
{
    protected \MageSuite\SmartCart\Model\Ai\SpreadsheetToTextConverter $converter;

    protected function setUp(): void
    {
        $this->converter = new \MageSuite\SmartCart\Model\Ai\SpreadsheetToTextConverter(
            new \Magento\Framework\Filesystem\Driver\File()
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
