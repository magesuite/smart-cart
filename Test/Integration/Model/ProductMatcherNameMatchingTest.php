<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Integration\Model;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
class ProductMatcherNameMatchingTest extends \PHPUnit\Framework\TestCase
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
        ['sku' => 'reordered-shirt', 'name' => 'Blue Cotton Shirt'],
        'product'
    )]
    public function testMatchesByNameWhenWordOrderDiffersFromCatalog(): void
    {
        $result = $this->productMatcher->match($this->lineItem(['name' => 'Cotton Shirt Blue']));

        $this->assertTrue($result->isMatched());
        $this->assertSame('reordered-shirt', $result->getProduct()->getSku());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'decoy-poster', 'name' => 'Blue Ocean Poster'],
        'decoy'
    )]
    public function testDoesNotMatchWhenOnlyOneWordOverlapsWithCatalogName(): void
    {
        $result = $this->productMatcher->match($this->lineItem(['name' => 'Blue Cotton Shirt']));

        $this->assertFalse($result->isMatched());
        $this->assertNull($result->getProduct());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'levis-jeans', 'name' => "Levi's Jeans"],
        'product'
    )]
    public function testMatchesNameWithApostropheAgainstCatalogValue(): void
    {
        $result = $this->productMatcher->match($this->lineItem(['name' => "Levi's Jeans"]));

        $this->assertTrue($result->isMatched());
        $this->assertSame('levis-jeans', $result->getProduct()->getSku());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'cotton-shirt', 'name' => 'Blue Ocean Poster'],
        'decoy'
    )]
    public function testDoesNotMatchWhenTokensAreSatisfiedAcrossDifferentFields(): void
    {
        $result = $this->productMatcher->match($this->lineItem(['name' => 'Blue Cotton Shirt']));

        $this->assertFalse($result->isMatched());
        $this->assertNull($result->getProduct());
    }

    protected function lineItem(array $data): \MageSuite\SmartCart\Model\Data\LineItem
    {
        return $this->lineItemFactory->create(['data' => $data]);
    }
}
