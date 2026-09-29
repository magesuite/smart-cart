<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Unit\Model\Ai;

class SpreadsheetSizeLimitFilterTest extends \PHPUnit\Framework\TestCase
{
    public function testAcceptsCellsUpToAndIncludingBothLimits(): void
    {
        $filter = new \MageSuite\SmartCart\Model\Ai\SpreadsheetSizeLimitFilter(500, 100);

        $this->assertTrue($filter->readCell('A', 1));
        $this->assertTrue($filter->readCell('CV', 500));
    }

    public function testRejectsCellsBeyondEitherLimit(): void
    {
        $filter = new \MageSuite\SmartCart\Model\Ai\SpreadsheetSizeLimitFilter(500, 100);

        $this->assertFalse($filter->readCell('A', 501));
        $this->assertFalse($filter->readCell('CW', 1));
    }
}
