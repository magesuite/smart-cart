<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Integration\Model\Ai;

class CsvDelimiterDetectorTest extends \PHPUnit\Framework\TestCase
{
    protected const int PADDING_BYTES = 1024 * 1024;
    protected const int TRAILING_DELIMITER_BYTES = 8 * 1024 * 1024;

    protected ?string $csvPath = null;

    protected function tearDown(): void
    {
        if ($this->csvPath !== null && is_file($this->csvPath)) {
            unlink($this->csvPath);
        }
    }

    public function testDetectsDelimiterFromStartOfLargeSingleLineFileOnly(): void
    {
        $this->csvPath = tempnam(sys_get_temp_dir(), 'smartcart_delimiter_');
        file_put_contents($this->csvPath, sprintf('SKU,Name,Qty,%s%s', str_repeat('€', intdiv(self::PADDING_BYTES, 3)), str_repeat(';', self::TRAILING_DELIMITER_BYTES)));
        $detector = \Magento\TestFramework\Helper\Bootstrap::getObjectManager()->create(\MageSuite\SmartCart\Model\Ai\CsvDelimiterDetector::class);

        $this->assertSame(',', $detector->detect($this->csvPath));
    }
}
