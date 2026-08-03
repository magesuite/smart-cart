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

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Bundle\Test\Fixture\Product::class,
        ['sku' => 'unsupported-bundle', 'name' => 'Unsupported Bundle'],
        'product'
    )]
    public function testRejectsBundleProductAsUnsupportedType(): void
    {
        // The cart layer needs bundle option selections this flow never collects, so a
        // directly-matched bundle product must stay unmatched rather than fail on add.
        $result = $this->productMatcher->match($this->lineItem(['sku' => 'unsupported-bundle']));

        $this->assertFalse($result->isMatched());
        $this->assertNull($result->getProduct());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        [
            'sku' => 'requires-custom-option',
            'name' => 'Requires Custom Option',
            'options' => [
                [
                    'type' => \Magento\Catalog\Api\Data\ProductCustomOptionInterface::OPTION_TYPE_FIELD,
                    'title' => 'Personalization',
                    'is_require' => true,
                ],
            ],
        ],
        'product'
    )]
    public function testRejectsProductWithRequiredCustomOption(): void
    {
        // Magento's quote requires a value for every required custom option; this flow never
        // asks the shopper for one, so such a product must stay unmatched rather than fail on add.
        $result = $this->productMatcher->match($this->lineItem(['sku' => 'requires-custom-option']));

        $this->assertFalse($result->isMatched());
        $this->assertNull($result->getProduct());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        [
            'sku' => 'out-of-stock-product',
            'name' => 'Out Of Stock Product',
            'extension_attributes' => ['stock_item' => ['is_in_stock' => false]],
        ],
        'product'
    )]
    public function testRejectsOutOfStockProduct(): void
    {
        $result = $this->productMatcher->match($this->lineItem(['sku' => 'out-of-stock-product']));

        $this->assertFalse($result->isMatched());
        $this->assertNull($result->getProduct());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'decoy-product', 'name' => '1005 Organic Cotton Blend'],
        'decoy'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'percent-cotton-shirt', 'name' => '100% Cotton T-Shirt'],
        'product'
    )]
    public function testEscapesLikeWildcardsInExtractedName(): void
    {
        // Unescaped, "100% Cotton" as a LIKE pattern reads as "100" + wildcard + " Cotton" + wildcard,
        // which also matches the unrelated decoy ("1005 Organic Cotton Blend"). The decoy is created
        // first (lower id) so an unescaped, unordered query would surface it ahead of the real match.
        $result = $this->productMatcher->match(
            $this->lineItem(['sku' => 'does-not-exist', 'name' => '100% Cotton T-Shirt'])
        );

        $this->assertTrue($result->isMatched());
        $this->assertSame('percent-cotton-shirt', $result->getProduct()->getSku());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Store\Test\Fixture\Website::class, as: 'secondWebsite')]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Store\Test\Fixture\Group::class,
        ['website_id' => '$secondWebsite.id$'],
        'secondGroup'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Store\Test\Fixture\Store::class,
        ['store_group_id' => '$secondGroup.id$'],
        'secondStore'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        [
            'sku' => 'other-website-product',
            'name' => 'Other Website Product',
            'extension_attributes' => ['website_ids' => ['$secondWebsite.id$']],
        ],
        'product'
    )]
    public function testRejectsProductAssignedToOtherWebsiteOnly(): void
    {
        // The product is assigned only to "secondWebsite", never to the default store's website,
        // so neither the SKU nor the name lookup path may present it while matching runs on the default store.
        $bySku = $this->productMatcher->match($this->lineItem(['sku' => 'other-website-product']));
        $byName = $this->productMatcher->match(
            $this->lineItem(['sku' => 'does-not-exist', 'name' => 'Other Website Product'])
        );

        $this->assertFalse($bySku->isMatched());
        $this->assertFalse($byName->isMatched());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        [
            'sku' => 'unavailable-exact-sku',
            'name' => 'Unavailable Product',
            'url_key' => 'unavailable-exact-sku',
            'extension_attributes' => ['stock_item' => ['is_in_stock' => false]],
        ],
        'unavailable'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'unrelated-product', 'name' => 'Unavailable Product', 'url_key' => 'unrelated-product'],
        'decoy'
    )]
    public function testDoesNotFallBackToNameWhenExactSkuIsUnavailable(): void
    {
        // Line item resolves to 'unavailable-exact-sku' by exact SKU, but that product is out of
        // stock. A decoy product with the same name exists; falling back to it would present the
        // wrong product on the review screen instead of correctly marking the SKU unavailable.
        $result = $this->productMatcher->match(
            $this->lineItem(['sku' => 'unavailable-exact-sku', 'name' => 'Unavailable Product'])
        );

        $this->assertFalse($result->isMatched());
        $this->assertNull($result->getProduct());
    }

    protected function lineItem(array $data): \MageSuite\SmartCart\Model\Data\LineItem
    {
        return $this->lineItemFactory->create(['data' => $data]);
    }
}
