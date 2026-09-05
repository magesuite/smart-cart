<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Integration\Model\Matching;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
class ProductNameLookupTest extends \PHPUnit\Framework\TestCase
{
    protected \Magento\TestFramework\ObjectManager $objectManager;
    protected ?\Magento\Store\Model\StoreManagerInterface $storeManager;

    protected function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $this->storeManager = $this->objectManager->get(\Magento\Store\Model\StoreManagerInterface::class);
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'gadget-alpha', 'name' => 'Gadget Alpha'],
        'alpha'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'gadget-beta', 'name' => 'Gadget Beta'],
        'beta'
    )]
    public function testAbstainsWhenCandidateCountExceedsMaxEvenIfVariantWouldDisambiguate(): void
    {
        $productId = $this->lookup(maxCandidates: 1)->findProductId('Gadget', 'Alpha', $this->getCurrentWebsiteId());

        $this->assertNull($productId);
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'gadget-alpha', 'name' => 'Gadget Alpha'],
        'alpha'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'gadget-beta', 'name' => 'Gadget Beta'],
        'beta'
    )]
    public function testDisambiguatesWithinMaxCandidates(): void
    {
        $productId = $this->lookup(maxCandidates: 20)->findProductId('Gadget', 'Alpha', $this->getCurrentWebsiteId());

        $this->assertNotNull($productId);
    }

    protected function lookup(int $maxCandidates): \MageSuite\SmartCart\Model\Matching\ProductNameLookup
    {
        return $this->objectManager->create(
            \MageSuite\SmartCart\Model\Matching\ProductNameLookup::class,
            ['maxCandidates' => $maxCandidates]
        );
    }

    protected function getCurrentWebsiteId(): int
    {
        return (int) $this->storeManager->getStore()->getWebsiteId();
    }
}
