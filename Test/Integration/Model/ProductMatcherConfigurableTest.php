<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Integration\Model;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
class ProductMatcherConfigurableTest extends \PHPUnit\Framework\TestCase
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
        ['sku' => 'variant-disabled-parent', 'price' => 25],
        'child'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\ConfigurableProduct\Test\Fixture\Attribute::class,
        ['options' => ['Blue', 'Red']],
        'attribute'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\ConfigurableProduct\Test\Fixture\Product::class,
        [
            'sku' => 'disabled-configurable-parent',
            'name' => 'Disabled Configurable Parent',
            'status' => \Magento\Catalog\Model\Product\Attribute\Source\Status::STATUS_DISABLED,
            '_options' => ['$attribute$'],
            '_links' => ['$child$'],
        ],
        'configurable'
    )]
    public function testDoesNotAttachConfigurableSelectionWhenParentIsDisabled(): void
    {
        $result = $this->productMatcher->match(
            $this->lineItem(['sku' => 'variant-disabled-parent', 'quantity' => 1])
        );

        $this->assertTrue($result->isMatched());
        $this->assertFalse($result->isConfigurable());
        $this->assertSame('variant-disabled-parent', $result->getProduct()->getSku());
        $this->assertNull($result->getConfigurableSelection());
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
        ['sku' => 'variant-dark-blue', 'price' => 25],
        'child'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\ConfigurableProduct\Test\Fixture\Attribute::class,
        ['options' => ['Dark Blue', 'Red']],
        'attribute'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\ConfigurableProduct\Test\Fixture\Product::class,
        [
            'sku' => 'multiword-configurable',
            'name' => 'Multiword Configurable',
            '_options' => ['$attribute$'],
            '_links' => ['$child$'],
        ],
        'configurable'
    )]
    public function testResolvesVariantWithMultiWordOptionLabel(): void
    {
        $result = $this->productMatcher->match(
            $this->lineItem(['sku' => 'variant-dark-blue-typo', 'name' => 'Multiword Configurable'])
        );

        $this->assertTrue($result->isMatched());
        $this->assertTrue($result->isConfigurable());
        $this->assertSame('variant-dark-blue', $result->getProduct()->getSku());
        $this->assertSame('multiword-configurable', $result->getConfigurableSelection()->getParentProduct()->getSku());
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
        ['sku' => 'variant-parent-required-option', 'price' => 25],
        'child'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\ConfigurableProduct\Test\Fixture\Attribute::class,
        as: 'attribute'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\ConfigurableProduct\Test\Fixture\Product::class,
        [
            'sku' => 'configurable-with-required-option',
            'name' => 'Configurable With Required Option',
            '_options' => ['$attribute$'],
            '_links' => ['$child$'],
            'options' => [
                [
                    'type' => \Magento\Catalog\Api\Data\ProductCustomOptionInterface::OPTION_TYPE_FIELD,
                    'title' => 'Engraving',
                    'is_require' => true,
                ],
            ],
        ],
        'configurable'
    )]
    public function testConfigurableParentWithRequiredCustomOptionStaysUnmatched(): void
    {
        $result = $this->productMatcher->match($this->lineItem(['sku' => 'configurable-with-required-option']));

        $this->assertFalse($result->isMatched());
        $this->assertNull($result->getProduct());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        [
            'sku' => 'variant-blue-oos',
            'price' => 25,
            'extension_attributes' => ['stock_item' => ['is_in_stock' => false]],
        ],
        'child'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\ConfigurableProduct\Test\Fixture\Attribute::class,
        ['options' => ['Blue', 'Red']],
        'attribute'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\ConfigurableProduct\Test\Fixture\Product::class,
        ['sku' => 'oos-variant-configurable', 'name' => 'Oos Variant Configurable', '_options' => ['$attribute$'], '_links' => ['$child$']],
        'configurable'
    )]
    public function testConfigurableParentStaysUnmatchedWhenResolvedVariantIsOutOfStock(): void
    {
        $result = $this->productMatcher->match(
            $this->lineItem(['sku' => 'variant-blue-oos-typo', 'name' => 'Oos Variant Configurable'])
        );

        $this->assertFalse($result->isMatched());
        $this->assertNull($result->getProduct());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'variant-shirt-s', 'price' => 25],
        'child'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\ConfigurableProduct\Test\Fixture\Attribute::class,
        ['options' => ['S']],
        'attribute'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\ConfigurableProduct\Test\Fixture\Product::class,
        [
            'sku' => 'mens-shirt-configurable',
            'name' => "Men's Shirt",
            '_options' => ['$attribute$'],
            '_links' => ['$child$'],
        ],
        'configurable'
    )]
    public function testDoesNotMistakeAPossessiveSForAOneLetterSizeOption(): void
    {
        $result = $this->productMatcher->match(
            $this->lineItem(['sku' => 'unknown', 'name' => "Men's Shirt"])
        );

        $this->assertFalse($result->isMatched());
        $this->assertNull($result->getProduct());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'variant-shirt-small', 'price' => 25],
        'child'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\ConfigurableProduct\Test\Fixture\Attribute::class,
        ['options' => ['Small', 'Large']],
        'attribute'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\ConfigurableProduct\Test\Fixture\Product::class,
        ['sku' => 'shirt-configurable', 'name' => 'Cotton Shirt', '_options' => ['$attribute$'], '_links' => ['$child$']],
        'configurable'
    )]
    public function testResolvesVariantFromSeparateVariantFieldWhenNameHasNoSizeWords(): void
    {
        $result = $this->productMatcher->match(
            $this->lineItem(['name' => 'Cotton Shirt', 'variant' => 'Small'])
        );

        $this->assertTrue($result->isMatched());
        $this->assertTrue($result->isConfigurable());
        $this->assertSame('variant-shirt-small', $result->getProduct()->getSku());
        $this->assertSame('shirt-configurable', $result->getConfigurableSelection()->getParentProduct()->getSku());
    }

    protected function lineItem(array $data): \MageSuite\SmartCart\Model\Data\LineItem
    {
        return $this->lineItemFactory->create(['data' => $data]);
    }
}
