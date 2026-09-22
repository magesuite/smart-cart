<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Unit\Model\Ai;

class SpreadsheetRowLimitFilterTest extends \PHPUnit\Framework\TestCase
{
    public function testAcceptsRowsUpToAndIncludingTheLimit(): void
    {
        $filter = new \MageSuite\SmartCart\Model\Ai\SpreadsheetRowLimitFilter(500);

        $this->assertTrue($filter->readCell('A', 1));
        $this->assertTrue($filter->readCell('A', 500));
    }

    public function testRejectsRowsBeyondTheLimit(): void
    {
        $filter = new \MageSuite\SmartCart\Model\Ai\SpreadsheetRowLimitFilter(500);

        $this->assertFalse($filter->readCell('A', 501));
    }
}
