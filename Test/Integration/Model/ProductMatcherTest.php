<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Integration\Model;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
class ProductMatcherTest extends \PHPUnit\Framework\TestCase
{
    protected \Magento\TestFramework\ObjectManager $objectManager;
    protected ?\MageSuite\SmartCart\Api\ProductMatcherInterface $productMatcher;
    protected ?\MageSuite\SmartCart\Model\Data\LineItemFactory $lineItemFactory;
    protected ?\Magento\TestFramework\Fixture\DataFixtureStorage $fixtures;

    protected function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $this->productMatcher = $this->objectManager->get(\MageSuite\SmartCart\Api\ProductMatcherInterface::class);
        $this->lineItemFactory = $this->objectManager->get(\MageSuite\SmartCart\Model\Data\LineItemFactory::class);
        $this->fixtures = $this->objectManager
            ->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)
            ->getStorage();
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'smart-order-widget', 'name' => 'Smart Cart Widget'],
        'product'
    )]
    public function testMatchesBySku(): void
    {
        $result = $this->productMatcher->match($this->lineItem(['sku' => 'smart-order-widget', 'quantity' => 4]));

        $this->assertTrue($result->isMatched());
        $this->assertSame('smart-order-widget', $result->getProduct()->getSku());
        $this->assertSame(4.0, $result->getQuantity());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'smart-order-widget', 'name' => 'Smart Cart Widget'],
        'product'
    )]
    public function testMatchesByNameWhenSkuUnknown(): void
    {
        $result = $this->productMatcher->match($this->lineItem(['sku' => 'does-not-exist', 'name' => 'Smart Cart Widget']));

        $this->assertTrue($result->isMatched());
        $this->assertSame('smart-order-widget', $result->getProduct()->getSku());
    }

    public function testReturnsUnmatchedResultWhenNothingFound(): void
    {
        $result = $this->productMatcher->match($this->lineItem(['sku' => 'nope', 'name' => 'Totally Unknown Product XYZ']));

        $this->assertFalse($result->isMatched());
        $this->assertNull($result->getProduct());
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
    public function testResolvesConfigurableParentForVariantSku(): void
    {
        $result = $this->productMatcher->match($this->lineItem(['sku' => 'smart-order-variant', 'quantity' => 2]));

        $this->assertTrue($result->isMatched());
        $this->assertTrue($result->isConfigurable());
        $this->assertSame('smart-order-variant', $result->getProduct()->getSku());

        $selection = $result->getConfigurableSelection();
        $this->assertNotNull($selection);
        $this->assertSame('smart-order-configurable', $selection->getParentProduct()->getSku());
        $this->assertNotEmpty($selection->getSuperAttribute());
        $this->assertSame('smart-order-configurable', $result->getDisplayProduct()->getSku());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'variant-blue', 'price' => 25],
        'child'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\ConfigurableProduct\Test\Fixture\Attribute::class,
        ['options' => ['Blue', 'Red']],
        'attribute'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\ConfigurableProduct\Test\Fixture\Product::class,
        ['sku' => 'variant-configurable', 'name' => 'Variant Configurable', '_options' => ['$attribute$'], '_links' => ['$child$']],
        'configurable'
    )]
    public function testResolvesVariantWhenLineMatchesConfigurableParent(): void
    {
        // SKU is unknown (e.g. mis-read from the document) but carries the option token "Blue";
        // the name matches the configurable parent.
        $result = $this->productMatcher->match(
            $this->lineItem(['sku' => 'variant-blue-typo', 'name' => 'Variant Configurable'])
        );

        $this->assertTrue($result->isMatched());
        $this->assertTrue($result->isConfigurable());
        $this->assertSame('variant-blue', $result->getProduct()->getSku());
        $this->assertSame('variant-configurable', $result->getConfigurableSelection()->getParentProduct()->getSku());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'variant-blue', 'price' => 25],
        'child'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\ConfigurableProduct\Test\Fixture\Attribute::class,
        ['options' => ['Blue', 'Red']],
        'attribute'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\ConfigurableProduct\Test\Fixture\Product::class,
        ['sku' => 'variant-configurable', 'name' => 'Variant Configurable', '_options' => ['$attribute$'], '_links' => ['$child$']],
        'configurable'
    )]
    public function testConfigurableParentStaysUnmatchedWhenNoOptionResolvable(): void
    {
        $result = $this->productMatcher->match(
            $this->lineItem(['sku' => 'unknown', 'name' => 'Variant Configurable'])
        );

        $this->assertFalse($result->isMatched());
        $this->assertNull($result->getProduct());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'smart-order-simple', 'name' => 'Smart Cart Simple'],
        'product'
    )]
    public function testSimpleProductIsNotConfigurable(): void
    {
        $result = $this->productMatcher->match($this->lineItem(['sku' => 'smart-order-simple']));

        $this->assertTrue($result->isMatched());
        $this->assertFalse($result->isConfigurable());
        $this->assertNull($result->getConfigurableSelection());
    }

    protected function lineItem(array $data): \MageSuite\SmartCart\Model\Data\LineItem
    {
        return $this->lineItemFactory->create(['data' => $data]);
    }
}
