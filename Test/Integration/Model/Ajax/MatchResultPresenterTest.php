<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Integration\Model\Ajax;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
#[\Magento\TestFramework\Fixture\AppArea('frontend')]
class MatchResultPresenterTest extends \PHPUnit\Framework\TestCase
{
    protected \Magento\TestFramework\ObjectManager $objectManager;
    protected ?\MageSuite\SmartCart\Model\Ajax\MatchResultPresenter $presenter;
    protected ?\MageSuite\SmartCart\Api\ProductMatcherInterface $productMatcher;
    protected ?\MageSuite\SmartCart\Model\Data\LineItemFactory $lineItemFactory;

    protected function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $this->presenter = $this->objectManager->get(\MageSuite\SmartCart\Model\Ajax\MatchResultPresenter::class);
        $this->productMatcher = $this->objectManager->get(\MageSuite\SmartCart\Api\ProductMatcherInterface::class);
        $this->lineItemFactory = $this->objectManager->get(\MageSuite\SmartCart\Model\Data\LineItemFactory::class);
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'smart-order-widget', 'name' => 'Smart Cart Widget', 'price' => 20],
        'product'
    )]
    public function testPresentsMatchedAndUnmatchedResults(): void
    {
        $matched = $this->productMatcher->match(
            $this->lineItemFactory->create(['data' => ['sku' => 'smart-order-widget', 'quantity' => 3]])
        );
        $unmatched = $this->productMatcher->match(
            $this->lineItemFactory->create(['data' => ['sku' => 'nope', 'name' => 'Totally Unknown Product XYZ']])
        );

        $payload = $this->presenter->present([$matched, $unmatched]);

        $this->assertCount(1, $payload['items']);
        $this->assertSame(['Totally Unknown Product XYZ'], $payload['unmatched']);

        $item = $payload['items'][0];
        $this->assertSame('smart-order-widget', $item['sku']);
        $this->assertSame('Smart Cart Widget', $item['name']);
        $this->assertSame('simple', $item['type']);
        $this->assertSame([], $item['options']);
        $this->assertSame(3.0, $item['qty']);
        $this->assertFalse($item['is_qty_decimal']);
        $this->assertSame(20.0, $item['price']);
        $this->assertNotSame('', $item['price_formatted']);
        $this->assertIsString($item['image']);
        $this->assertStringContainsString('smart-cart-widget', $item['url']);
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        [
            'sku' => 'smart-order-decimal-qty',
            'name' => 'Smart Cart Decimal Qty',
            'extension_attributes' => ['stock_item' => ['is_qty_decimal' => true]],
        ],
        'product'
    )]
    public function testFlagsDecimalQuantityProduct(): void
    {
        $matched = $this->productMatcher->match(
            $this->lineItemFactory->create(['data' => ['sku' => 'smart-order-decimal-qty', 'quantity' => 1.5]])
        );

        $payload = $this->presenter->present([$matched]);

        $this->assertTrue($payload['items'][0]['is_qty_decimal']);
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'smart-order-low-stock', 'extension_attributes' => ['stock_item' => ['qty' => 2]]],
        'product'
    )]
    public function testLimitsQuantityToAvailableStock(): void
    {
        $matched = $this->productMatcher->match(
            $this->lineItemFactory->create(['data' => ['sku' => 'smart-order-low-stock', 'quantity' => 201]])
        );

        $item = $this->presenter->present([$matched])['items'][0];

        $this->assertSame(2.0, $item['qty']);
        $this->assertSame(201.0, $item['requested_qty']);
        $this->assertSame(2.0, $item['max_qty']);
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'smart-order-fractional-stock', 'extension_attributes' => ['stock_item' => ['qty' => 2.5]]],
        'product'
    )]
    public function testRoundsFractionalStockDownForWholeUnitProduct(): void
    {
        $matched = $this->productMatcher->match(
            $this->lineItemFactory->create(['data' => ['sku' => 'smart-order-fractional-stock', 'quantity' => 3]])
        );

        $item = $this->presenter->present([$matched])['items'][0];

        $this->assertSame(2.0, $item['qty']);
        $this->assertSame(2.0, $item['max_qty']);
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        [
            'sku' => 'smart-order-qty-increments',
            'extension_attributes' => [
                'stock_item' => ['qty' => 8, 'use_config_enable_qty_inc' => false, 'enable_qty_increments' => true, 'use_config_qty_increments' => false, 'qty_increments' => 5],
            ],
        ],
        'product'
    )]
    public function testRoundsStockDownToQuantityIncrement(): void
    {
        $matched = $this->productMatcher->match(
            $this->lineItemFactory->create(['data' => ['sku' => 'smart-order-qty-increments', 'quantity' => 10]])
        );

        $item = $this->presenter->present([$matched])['items'][0];

        $this->assertSame(5.0, $item['qty']);
        $this->assertSame(5.0, $item['max_qty']);
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        [
            'sku' => 'smart-order-backorders',
            'extension_attributes' => ['stock_item' => ['qty' => 2, 'use_config_backorders' => false, 'backorders' => 1]],
        ],
        'product'
    )]
    public function testDoesNotLimitQuantityWhenBackordersAreAllowed(): void
    {
        $matched = $this->productMatcher->match(
            $this->lineItemFactory->create(['data' => ['sku' => 'smart-order-backorders', 'quantity' => 201]])
        );

        $item = $this->presenter->present([$matched])['items'][0];

        $this->assertSame(201.0, $item['qty']);
        $this->assertNull($item['max_qty']);
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'smart-order-variant', 'price' => 25],
        'child'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\ConfigurableProduct\Test\Fixture\Attribute::class,
        as: 'attribute'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\ConfigurableProduct\Test\Fixture\Product::class,
        ['sku' => 'smart-order-configurable', 'name' => 'Smart Cart Configurable', '_options' => ['$attribute$'], '_links' => ['$child$']],
        'configurable'
    )]
    public function testPresentsConfigurableVariantWithParentNameAndOptions(): void
    {
        $matched = $this->productMatcher->match(
            $this->lineItemFactory->create(['data' => ['sku' => 'smart-order-variant', 'quantity' => 1]])
        );

        $payload = $this->presenter->present([$matched]);

        $this->assertCount(1, $payload['items']);

        $item = $payload['items'][0];
        $this->assertSame('smart-order-variant', $item['sku']);
        $this->assertSame('Smart Cart Configurable', $item['name']);
        $this->assertSame('configurable', $item['type']);
        $this->assertNotEmpty($item['options']);
        $this->assertArrayHasKey('label', $item['options'][0]);
        $this->assertArrayHasKey('value', $item['options'][0]);
    }
}
