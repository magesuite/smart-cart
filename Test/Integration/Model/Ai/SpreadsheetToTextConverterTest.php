<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Integration\Model\Ai;

class SpreadsheetToTextConverterTest extends \PHPUnit\Framework\TestCase
{
    protected const string SHEET_XML = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData><row r="1">'
        . '<c r="A1" t="inlineStr"><is><t>24-MB01</t></is></c>'
        . '<c r="B1"><f>2*5</f><v>7</v></c>'
        . '<c r="C1"><f>SUM(MUNIT(10000))</f></c>'
        . '</row></sheetData></worksheet>';

    public function testFormulasAreNotEvaluatedAndTheirCachedValuesAreUsed(): void
    {
        $converter = \Magento\TestFramework\Helper\Bootstrap::getObjectManager()
            ->create(\MageSuite\SmartCart\Model\Ai\SpreadsheetToTextConverter::class);

        $text = $converter->convert(new \MageSuite\SmartCart\Model\Data\UploadedFile(
            $this->buildXlsx(self::SHEET_XML),
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'xlsx',
            'order.xlsx'
        ));

        $this->assertSame("24-MB01\t7\t", $text);
    }

    public function testCsvWithCarriageReturnLineEndingsIsReadRowByRow(): void
    {
        $rows = array_map(static fn (int $row): string => sprintf('SKU-%d,Product %d,%d', $row, $row, $row), range(1, 61));
        $converter = \Magento\TestFramework\Helper\Bootstrap::getObjectManager()
            ->create(\MageSuite\SmartCart\Model\Ai\SpreadsheetToTextConverter::class);

        $text = $converter->convert(new \MageSuite\SmartCart\Model\Data\UploadedFile(implode("\r", $rows), 'text/csv', 'csv', 'order.csv'));
        $lines = explode("\n", $text);

        $this->assertCount(61, $lines);
        $this->assertSame("SKU-61\tProduct 61\t61", $lines[60]);
    }

    public function testUtf16CsvWithByteOrderMarkKeepsRowsAndMultibyteCharacters(): void
    {
        $rows = array_map(static fn (int $row): string => sprintf('SKU-%d,商品名 %d,%d', $row, $row, $row), range(1, 300));
        $contents = sprintf("\xFF\xFE%s", mb_convert_encoding(implode("\r\n", $rows), 'UTF-16LE', 'UTF-8'));
        $converter = \Magento\TestFramework\Helper\Bootstrap::getObjectManager()
            ->create(\MageSuite\SmartCart\Model\Ai\SpreadsheetToTextConverter::class);

        $text = $converter->convert(new \MageSuite\SmartCart\Model\Data\UploadedFile($contents, 'text/csv', 'csv', 'order.csv'));
        $lines = explode("\n", $text);

        $this->assertCount(300, $lines);
        $this->assertSame("SKU-300\t商品名 300\t300", $lines[299]);
    }

    public function testWindows1252CsvWithoutByteOrderMarkIsConvertedToUtf8(): void
    {
        $contents = mb_convert_encoding("SKU-1;Größe Müller Weiß;2\r\nSKU-2;Kärcher Bürste;1", 'Windows-1252', 'UTF-8');
        $converter = \Magento\TestFramework\Helper\Bootstrap::getObjectManager()
            ->create(\MageSuite\SmartCart\Model\Ai\SpreadsheetToTextConverter::class);

        $text = $converter->convert(new \MageSuite\SmartCart\Model\Data\UploadedFile($contents, 'text/csv', 'csv', 'order.csv'));

        $this->assertSame("SKU-1\tGröße Müller Weiß\t2\nSKU-2\tKärcher Bürste\t1", $text);
    }

    protected function buildXlsx(string $sheetXml): string
    {
        $path = tempnam(sys_get_temp_dir(), 'smartcart_test_');
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Order" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="1"><font/></fonts><fills count="1"><fill/></fills><borders count="1"><border/></borders>'
            . '<cellStyleXfs count="1"><xf/></cellStyleXfs><cellXfs count="1"><xf xfId="0"/></cellXfs></styleSheet>');
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        $contents = (string) file_get_contents($path);
        unlink($path);

        return $contents;
    }
}
