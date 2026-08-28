<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Integration\Controller\Adminhtml\Order;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
#[\Magento\TestFramework\Fixture\AppArea('adminhtml')]
class AddItemsControllerTest extends \Magento\TestFramework\TestCase\AbstractBackendController
{
    protected $uri = 'backend/smartcart/order/addItems'; // phpcs:ignore
    protected $resource = \MageSuite\SmartCart\Controller\Adminhtml\Order\AddItems::ADMIN_RESOURCE; // phpcs:ignore
    protected $httpMethod = 'POST'; // phpcs:ignore

    protected \Magento\Backend\Model\Session\Quote $sessionQuote;
    protected \Magento\Quote\Api\CartRepositoryInterface $quoteRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sessionQuote = $this->_objectManager->get(\Magento\Backend\Model\Session\Quote::class);
        $this->quoteRepository = $this->_objectManager->get(\Magento\Quote\Api\CartRepositoryInterface::class);
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '1')]
    public function testAclHasAccess(): void // phpcs:ignore
    {
        parent::testAclHasAccess();
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '1')]
    public function testAclNoAccess(): void // phpcs:ignore
    {
        parent::testAclNoAccess();
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '1')]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'smart-order-admin-widget', 'name' => 'Smart Cart Admin Widget', 'price' => 15],
        'product'
    )]
    public function testAddsSelectedProductsToTheOrderCreateQuote(): void
    {
        $this->postSelection([['sku' => 'smart-order-admin-widget', 'qty' => 4]]);

        $response = $this->getJsonResponse();

        $this->assertTrue($response['success']);
        $this->assertSame(1, $response['added_count']);

        $quote = $this->quoteRepository->get((int) $this->sessionQuote->getQuoteId());
        $item = $quote->getItemByProduct($this->getProduct('smart-order-admin-widget'));

        $this->assertNotFalse($item);
        $this->assertSame(4.0, (float) $item->getQty());
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '1')]
    public function testReturnsFailureWhenNothingSelected(): void
    {
        $this->postSelection([]);

        $response = $this->getJsonResponse();

        $this->assertFalse($response['success'] ?? true);
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '0')]
    public function testFailsWithNotFoundWhenDisabled(): void
    {
        $this->postSelection([['sku' => 'anything', 'qty' => 1]]);

        $this->assertSame(404, $this->getResponse()->getHttpResponseCode());
    }

    protected function postSelection(array $items): void
    {
        $formKey = $this->_objectManager->get(\Magento\Framework\Data\Form\FormKey::class)->getFormKey();

        $this->getRequest()->setMethod(\Magento\Framework\App\Request\Http::METHOD_POST);
        $this->getRequest()->setPostValue([
            'form_key' => $formKey,
            'items' => json_encode($items),
        ]);

        $this->dispatch($this->uri);
    }

    protected function getJsonResponse(): array
    {
        return (array) json_decode($this->getResponse()->getBody(), true);
    }

    protected function getProduct(string $sku): \Magento\Catalog\Api\Data\ProductInterface
    {
        return $this->_objectManager->get(\Magento\Catalog\Api\ProductRepositoryInterface::class)->get($sku);
    }
}
