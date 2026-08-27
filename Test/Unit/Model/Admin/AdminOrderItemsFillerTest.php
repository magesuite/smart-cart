<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Unit\Model\Admin;

class AdminOrderItemsFillerTest extends \PHPUnit\Framework\TestCase
{
    protected \Magento\Sales\Model\AdminOrder\Create&\PHPUnit\Framework\MockObject\MockObject $orderCreate;
    protected \Psr\Log\LoggerInterface&\PHPUnit\Framework\MockObject\MockObject $logger;
    protected \MageSuite\SmartCart\Model\Admin\AdminOrderItemsFiller $filler;

    protected function setUp(): void
    {
        $this->orderCreate = $this->createMock(\Magento\Sales\Model\AdminOrder\Create::class);
        $this->logger = $this->createMock(\Psr\Log\LoggerInterface::class);

        $this->filler = new \MageSuite\SmartCart\Model\Admin\AdminOrderItemsFiller(
            $this->orderCreate,
            $this->createFillSummaryFactory(),
            $this->logger
        );
    }

    public function testAddsMatchedSimpleProductToTheOrderQuote(): void
    {
        $matchResult = $this->createSimpleMatchResult(42, 3.0);

        $this->orderCreate->expects($this->once())
            ->method('addProducts')
            ->with([42 => ['qty' => 3.0]])
            ->willReturn($this->orderCreate);
        $this->orderCreate->expects($this->once())->method('saveQuote');

        $summary = $this->filler->fill([$matchResult]);

        $this->assertSame(1, $summary->getAddedCount());
        $this->assertFalse($summary->hasUnmatched());
    }

    public function testAddsConfigurableSelectionWithParentProductIdAndSuperAttribute(): void
    {
        $parentProduct = $this->createProductMock(7);
        $configurableSelection = new \MageSuite\SmartCart\Model\Data\ConfigurableSelection([
            'parent_product' => $parentProduct,
            'super_attribute' => [93 => 12],
        ]);
        $matchResult = new \MageSuite\SmartCart\Model\Data\MatchResult([
            'line_item' => new \MageSuite\SmartCart\Model\Data\LineItem(['sku' => 'variant-sku', 'quantity' => 1]),
            'product' => $this->createProductMock(19),
            'configurable_selection' => $configurableSelection,
        ]);

        $this->orderCreate->expects($this->once())
            ->method('addProducts')
            ->with([7 => ['qty' => 1.0, 'super_attribute' => [93 => 12]]])
            ->willReturn($this->orderCreate);

        $summary = $this->filler->fill([$matchResult]);

        $this->assertSame(1, $summary->getAddedCount());
    }

    public function testReportsUnmatchedLineWithoutTouchingTheQuote(): void
    {
        $matchResult = new \MageSuite\SmartCart\Model\Data\MatchResult([
            'line_item' => new \MageSuite\SmartCart\Model\Data\LineItem(['name' => 'Unknown Item', 'quantity' => 1]),
            'product' => null,
        ]);

        $this->orderCreate->expects($this->never())->method('addProducts');
        $this->orderCreate->expects($this->never())->method('saveQuote');

        $summary = $this->filler->fill([$matchResult]);

        $this->assertSame(0, $summary->getAddedCount());
        $this->assertTrue($summary->hasUnmatched());
        $this->assertSame(['Unknown Item'], $summary->getUnmatchedLabels());
    }

    public function testThrowsALocalizedExceptionWhenAdminOrderCreateReturnsAnException(): void
    {
        $matchResult = $this->createSimpleMatchResult(42, 1.0);

        $this->orderCreate->method('addProducts')->willReturn(new \Exception('quote is broken'));
        $this->orderCreate->expects($this->never())->method('saveQuote');
        $this->logger->expects($this->once())->method('error');

        $this->expectException(\Magento\Framework\Exception\LocalizedException::class);

        $this->filler->fill([$matchResult]);
    }

    protected function createSimpleMatchResult(int $productId, float $quantity): \MageSuite\SmartCart\Model\Data\MatchResult
    {
        return new \MageSuite\SmartCart\Model\Data\MatchResult([
            'line_item' => new \MageSuite\SmartCart\Model\Data\LineItem(['sku' => 'sku-' . $productId, 'quantity' => $quantity]),
            'product' => $this->createProductMock($productId),
        ]);
    }

    protected function createProductMock(int $id): \Magento\Catalog\Api\Data\ProductInterface&\PHPUnit\Framework\MockObject\MockObject
    {
        $product = $this->createMock(\Magento\Catalog\Api\Data\ProductInterface::class);
        $product->method('getId')->willReturn($id);

        return $product;
    }

    protected function createFillSummaryFactory(): \MageSuite\SmartCart\Model\Data\FillSummaryFactory
    {
        $factory = $this->createMock(\MageSuite\SmartCart\Model\Data\FillSummaryFactory::class);
        $factory->method('create')->willReturnCallback(
            static fn (array $arguments): \MageSuite\SmartCart\Model\Data\FillSummary
                => new \MageSuite\SmartCart\Model\Data\FillSummary($arguments['data'])
        );

        return $factory;
    }
}
