<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Integration\Model\Cart;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
#[\Magento\TestFramework\Fixture\AppArea('frontend')]
class CartFillerTest extends \PHPUnit\Framework\TestCase
{
    protected \Magento\TestFramework\ObjectManager $objectManager;
    protected ?\MageSuite\SmartCart\Model\Cart\CartFiller $cartFiller;
    protected ?\Magento\Checkout\Model\Session $checkoutSession;
    protected ?\Magento\Quote\Api\CartRepositoryInterface $quoteRepository;
    protected ?\Magento\Catalog\Api\ProductRepositoryInterface $productRepository;
    protected ?\MageSuite\SmartCart\Model\Data\LineItemFactory $lineItemFactory;
    protected ?\MageSuite\SmartCart\Model\Data\MatchResultFactory $matchResultFactory;
    protected ?\MageSuite\SmartCart\Api\ProductMatcherInterface $productMatcher;
    protected ?\Magento\TestFramework\Fixture\DataFixtureStorage $fixtures;

    protected function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $this->cartFiller = $this->objectManager->get(\MageSuite\SmartCart\Model\Cart\CartFiller::class);
        $this->checkoutSession = $this->objectManager->get(\Magento\Checkout\Model\Session::class);
        $this->quoteRepository = $this->objectManager->get(\Magento\Quote\Api\CartRepositoryInterface::class);
        $this->productRepository = $this->objectManager->get(\Magento\Catalog\Api\ProductRepositoryInterface::class);
        $this->lineItemFactory = $this->objectManager->get(\MageSuite\SmartCart\Model\Data\LineItemFactory::class);
        $this->matchResultFactory = $this->objectManager->get(\MageSuite\SmartCart\Model\Data\MatchResultFactory::class);
        $this->productMatcher = $this->objectManager->get(\MageSuite\SmartCart\Api\ProductMatcherInterface::class);
        $this->fixtures = $this->objectManager
            ->get(\Magento\TestFramework\Fixture\DataFixtureStorageManager::class)
            ->getStorage();
    }

    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'smart-order-widget', 'name' => 'Smart Cart Widget', 'price' => 20],
        'product'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Quote\Test\Fixture\GuestCart::class, as: 'cart')]
    public function testAddsMatchedProductsToQuoteWithQuantity(): void
    {
        $quote = $this->quoteRepository->get((int) $this->fixtures->get('cart')->getId());
        $this->checkoutSession->replaceQuote($quote);

        $product = $this->productRepository->get('smart-order-widget');
        $matchResult = $this->matchResultFactory->create([
            'data' => [
                'line_item' => $this->lineItemFactory->create(['data' => ['sku' => 'smart-order-widget', 'quantity' => 3]]),
                'product' => $product,
            ],
        ]);

        $summary = $this->cartFiller->fill([$matchResult]);

        $this->assertSame(1, $summary->getAddedCount());
        $this->assertFalse($summary->hasUnmatched());

        $reloadedQuote = $this->quoteRepository->get((int) $quote->getId());
        $this->assertCount(1, $reloadedQuote->getAllVisibleItems());
        $item = $reloadedQuote->getItemByProduct($product);
        $this->assertNotFalse($item);
        $this->assertSame(3.0, (float) $item->getQty());
        $this->assertSame(20.0, (float) $item->getPrice());
        $this->assertSame(60.0, (float) $item->getRowTotal());
    }

    #[\Magento\TestFramework\Fixture\Config('catalog/price/scope', '1')]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'smart-order-scoped', 'name' => 'Smart Cart Scoped', 'price' => 20],
        'product'
    )]
    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Quote\Test\Fixture\GuestCart::class, as: 'cart')]
    public function testAddsProductWithPriceFromQuoteStoreScope(): void
    {
        // Product loaded without store scope (store 0) keeps the default price.
        $defaultStoreProduct = $this->productRepository->get('smart-order-scoped');
        $this->assertSame(20.0, (float) $defaultStoreProduct->getPrice());

        // Override the price for the default store view's website only.
        $websiteProduct = $this->productRepository->get('smart-order-scoped', false, 1);
        $websiteProduct->setPrice(99.0);
        $this->productRepository->save($websiteProduct);

        $quote = $this->quoteRepository->get((int) $this->fixtures->get('cart')->getId());
        $this->checkoutSession->replaceQuote($quote);

        $matchResult = $this->matchResultFactory->create([
            'data' => [
                'line_item' => $this->lineItemFactory->create(['data' => ['sku' => 'smart-order-scoped', 'quantity' => 2]]),
                'product' => $defaultStoreProduct,
            ],
        ]);

        $summary = $this->cartFiller->fill([$matchResult]);
        $this->assertSame(1, $summary->getAddedCount());

        $reloadedQuote = $this->quoteRepository->get((int) $quote->getId());
        $item = $reloadedQuote->getItemByProduct($websiteProduct);
        $this->assertNotFalse($item);
        $this->assertSame(99.0, (float) $item->getPrice());
        $this->assertSame(198.0, (float) $item->getRowTotal());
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
    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Quote\Test\Fixture\GuestCart::class, as: 'cart')]
    public function testAddsConfigurableVariantAsConfigurableItem(): void
    {
        $quote = $this->quoteRepository->get((int) $this->fixtures->get('cart')->getId());
        $this->checkoutSession->replaceQuote($quote);

        $matchResult = $this->productMatcher->match(
            $this->lineItemFactory->create(['data' => ['sku' => 'smart-order-variant', 'quantity' => 2]])
        );
        $this->assertTrue($matchResult->isConfigurable());

        $summary = $this->cartFiller->fill([$matchResult]);
        $this->assertSame(1, $summary->getAddedCount());

        $reloadedQuote = $this->quoteRepository->get((int) $quote->getId());
        $items = $reloadedQuote->getAllVisibleItems();
        $this->assertCount(1, $items);

        $item = array_shift($items);
        $this->assertSame('configurable', $item->getProductType());
        $this->assertSame(2.0, (float) $item->getQty());

        $childItem = $item->getChildren()[0] ?? null;
        $this->assertNotNull($childItem);
        $this->assertSame('smart-order-variant', $childItem->getSku());
    }

    #[\Magento\TestFramework\Fixture\DataFixture(\Magento\Quote\Test\Fixture\GuestCart::class, as: 'cart')]
    public function testReportsUnmatchedResults(): void
    {
        $quote = $this->quoteRepository->get((int) $this->fixtures->get('cart')->getId());
        $this->checkoutSession->replaceQuote($quote);

        $matchResult = $this->matchResultFactory->create([
            'data' => [
                'line_item' => $this->lineItemFactory->create(['data' => ['name' => 'Unknown Item', 'quantity' => 1]]),
                'product' => null,
            ],
        ]);

        $summary = $this->cartFiller->fill([$matchResult]);

        $this->assertSame(0, $summary->getAddedCount());
        $this->assertTrue($summary->hasUnmatched());
        $this->assertSame(['Unknown Item'], $summary->getUnmatchedLabels());
    }
}
