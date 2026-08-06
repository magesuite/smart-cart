<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Integration\Controller\Ajax;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
#[\Magento\TestFramework\Fixture\AppArea('frontend')]
class AddToCartControllerTest extends \Magento\TestFramework\TestCase\AbstractController
{
    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => 'smart-order-widget', 'name' => 'Smart Cart Widget', 'price' => 20],
        'product'
    )]
    public function testAddsSelectedProductsAndReturnsCartRedirect(): void
    {
        $this->postSelection([['sku' => 'smart-order-widget', 'qty' => 2]]);

        $response = $this->getJsonResponse();

        $this->assertTrue($response['success']);
        $this->assertSame(1, $response['added_count']);
        $this->assertStringContainsString('checkout/cart', $response['redirect_url']);
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '1', 'store', 'default')]
    public function testReturnsFailureWhenNothingSelected(): void
    {
        $this->postSelection([]);

        $response = $this->getJsonResponse();

        $this->assertFalseOrMissingSuccess($response);
    }

    protected function postSelection(array $items): void
    {
        $formKey = $this->_objectManager->get(\Magento\Framework\Data\Form\FormKey::class)->getFormKey();

        $this->getRequest()->setMethod(\Magento\Framework\App\Request\Http::METHOD_POST);
        $this->getRequest()->setPostValue([
            'form_key' => $formKey,
            'items' => json_encode($items),
        ]);

        $this->dispatch('smartcart/ajax/addToCart');
    }

    protected function getJsonResponse(): array
    {
        return (array) json_decode($this->getResponse()->getBody(), true);
    }

    protected function assertFalseOrMissingSuccess(array $response): void
    {
        $this->assertFalse($response['success'] ?? false);
    }
}
