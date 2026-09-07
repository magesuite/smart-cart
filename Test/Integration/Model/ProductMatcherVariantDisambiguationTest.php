<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Integration\Model;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
class ProductMatcherVariantDisambiguationTest extends \PHPUnit\Framework\TestCase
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
        ['sku' => 'tshirt-small', 'name' => 'T-Shirt Small'],
        'small'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'tshirt-large', 'name' => 'T-Shirt Large'],
        'large'
    )]
    public function testDisambiguatesSeparateSimpleProductsBySeparateVariantField(): void
    {
        $result = $this->productMatcher->match($this->lineItem(['name' => 'T-Shirt', 'variant' => 'Large']));

        $this->assertTrue($result->isMatched());
        $this->assertSame('tshirt-large', $result->getProduct()->getSku());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'tshirt-small', 'name' => 'T-Shirt Small'],
        'small'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'tshirt-large', 'name' => 'T-Shirt Large'],
        'large'
    )]
    public function testDoesNotGuessWhenVariantMatchesNoneOfTheAmbiguousCandidates(): void
    {
        $result = $this->productMatcher->match($this->lineItem(['name' => 'T-Shirt', 'variant' => 'Extra Large']));

        $this->assertFalse($result->isMatched());
        $this->assertNull($result->getProduct());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'tshirt-small', 'name' => 'T-Shirt Small'],
        'small'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'tshirt-extra-large', 'name' => 'T-Shirt Extra Large'],
        'extraLarge'
    )]
    public function testDoesNotMistakeExtraLargeForLargeVariant(): void
    {
        $result = $this->productMatcher->match($this->lineItem(['name' => 'T-Shirt', 'variant' => 'Large']));

        $this->assertFalse($result->isMatched());
        $this->assertNull($result->getProduct());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'shirt-s', 'name' => 'Shirt S'],
        'small'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'shirt-m', 'name' => 'Shirt M'],
        'medium'
    )]
    public function testDisambiguatesSingleCharacterSizeVariant(): void
    {
        $result = $this->productMatcher->match($this->lineItem(['name' => 'Shirt', 'variant' => 'S']));

        $this->assertTrue($result->isMatched());
        $this->assertSame('shirt-s', $result->getProduct()->getSku());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'code042-red', 'name' => 'Red'],
        'red'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'code042-blue', 'name' => 'Blue'],
        'blue'
    )]
    public function testDisambiguatesCandidatesMatchedBySkuUsingTheirLoadedName(): void
    {
        $result = $this->productMatcher->match($this->lineItem(['name' => 'code042', 'variant' => 'Red']));

        $this->assertTrue($result->isMatched());
        $this->assertSame('code042-red', $result->getProduct()->getSku());
    }

    protected function lineItem(array $data): \MageSuite\SmartCart\Model\Data\LineItem
    {
        return $this->lineItemFactory->create(['data' => $data]);
    }
}
