<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Integration\Model;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
class ProductMatcherGtinMatchingTest extends \PHPUnit\Framework\TestCase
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

    #[\Magento\TestFramework\Fixture\Config('smartcart/extraction/gtin_attribute_code', 'gtin', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Attribute::class,
        ['attribute_code' => 'gtin'],
        'gtinAttribute'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'smart-order-gtin-widget', 'name' => 'Smart Cart Gtin Widget', 'gtin' => '5901234123457'],
        'product'
    )]
    public function testMatchesByGtinWhenSkuIsUnknown(): void
    {
        $result = $this->productMatcher->match(
            $this->lineItem(['sku' => 'does-not-exist', 'gtin' => '5901234123457'])
        );

        $this->assertTrue($result->isMatched());
        $this->assertSame('smart-order-gtin-widget', $result->getProduct()->getSku());
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/extraction/gtin_attribute_code', 'gtin', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Attribute::class,
        ['attribute_code' => 'gtin'],
        'gtinAttribute'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'sku-and-gtin-product', 'name' => 'Sku And Gtin Product', 'gtin' => '0000000000000'],
        'product'
    )]
    public function testSkuMatchTakesPriorityOverGtin(): void
    {
        $result = $this->productMatcher->match(
            $this->lineItem(['sku' => 'sku-and-gtin-product', 'gtin' => '9999999999999'])
        );

        $this->assertTrue($result->isMatched());
        $this->assertSame('sku-and-gtin-product', $result->getProduct()->getSku());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Attribute::class,
        ['attribute_code' => 'gtin'],
        'gtinAttribute'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'gtin-attribute-not-configured', 'name' => 'Gtin Attribute Not Configured', 'gtin' => '5901234123457'],
        'product'
    )]
    public function testDoesNotMatchByGtinWhenAttributeCodeIsNotConfigured(): void
    {
        $result = $this->productMatcher->match(
            $this->lineItem(['sku' => 'does-not-exist', 'gtin' => '5901234123457'])
        );

        $this->assertFalse($result->isMatched());
    }

    protected function lineItem(array $data): \MageSuite\SmartCart\Model\Data\LineItem
    {
        return $this->lineItemFactory->create(['data' => $data]);
    }
}
