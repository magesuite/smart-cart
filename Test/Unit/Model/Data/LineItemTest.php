<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Unit\Model\Data;

class LineItemTest extends \PHPUnit\Framework\TestCase
{
    public function testIncludesVariantInLabelWhenPresent(): void
    {
        $lineItem = new \MageSuite\SmartCart\Model\Data\LineItem();
        $lineItem->setData(['name' => 'T-Shirt', 'variant' => 'Small']);

        $this->assertSame('T-Shirt / Small', $lineItem->getLabel());
    }

    public function testLabelFallsBackToNameAloneWhenVariantAbsent(): void
    {
        $lineItem = new \MageSuite\SmartCart\Model\Data\LineItem();
        $lineItem->setData(['name' => 'T-Shirt']);

        $this->assertSame('T-Shirt', $lineItem->getLabel());
    }
}
