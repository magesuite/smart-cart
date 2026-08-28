<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Integration\Controller\Ajax;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
#[\Magento\TestFramework\Fixture\AppArea('frontend')]
class AddToCartRecaptchaTest extends \Magento\TestFramework\TestCase\AbstractController
{
    protected const string PRODUCT_SKU = 'smart-order-recaptcha-widget';

    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('recaptcha_frontend/type_for/smart_cart', 'invisible', 'website', 'base')]
    #[\Magento\TestFramework\Fixture\Config('recaptcha_frontend/type_invisible/public_key', 'test_public_key', 'website', 'base')]
    #[\Magento\TestFramework\Fixture\Config('recaptcha_frontend/type_invisible/private_key', 'test_private_key', 'website', 'base')]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => self::PRODUCT_SKU, 'name' => 'Smart Cart Recaptcha Widget', 'price' => 20],
        'product'
    )]
    public function testRejectsRequestMissingRecaptchaTokenForTheExactActionUrl(): void
    {
        $this->assertRequestIsBlockedByRecaptcha('smartcart/ajax/addToCart');
    }

    /**
     * Regression guard: Magento resolves the controller case-insensitively while getFullActionName() (used
     * by the old events.xml-based enforcement) preserves whatever casing the request used, so an all-lowercase
     * URL used to dispatch the same controller without ever running the recaptcha-validating observer.
     */
    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('recaptcha_frontend/type_for/smart_cart', 'invisible', 'website', 'base')]
    #[\Magento\TestFramework\Fixture\Config('recaptcha_frontend/type_invisible/public_key', 'test_public_key', 'website', 'base')]
    #[\Magento\TestFramework\Fixture\Config('recaptcha_frontend/type_invisible/private_key', 'test_private_key', 'website', 'base')]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => self::PRODUCT_SKU, 'name' => 'Smart Cart Recaptcha Widget', 'price' => 20],
        'product'
    )]
    public function testRejectsRequestMissingRecaptchaTokenForAnAllLowercaseActionUrl(): void
    {
        $this->assertRequestIsBlockedByRecaptcha('smartcart/ajax/addtocart');
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('recaptcha_frontend/type_for/smart_cart', 'invisible', 'website', 'base')]
    #[\Magento\TestFramework\Fixture\Config('recaptcha_frontend/type_invisible/public_key', 'test_public_key', 'website', 'base')]
    #[\Magento\TestFramework\Fixture\Config('recaptcha_frontend/type_invisible/private_key', 'test_private_key', 'website', 'base')]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => self::PRODUCT_SKU, 'name' => 'Smart Cart Recaptcha Widget', 'price' => 20],
        'product'
    )]
    public function testRejectsRequestMissingRecaptchaTokenForAnAllUppercaseActionUrl(): void
    {
        $this->assertRequestIsBlockedByRecaptcha('smartcart/ajax/ADDTOCART');
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('recaptcha_frontend/type_for/smart_cart', 'invisible', 'website', 'base')]
    #[\Magento\TestFramework\Fixture\Config('recaptcha_frontend/type_invisible/public_key', 'test_public_key', 'website', 'base')]
    #[\Magento\TestFramework\Fixture\Config('recaptcha_frontend/type_invisible/private_key', 'test_private_key', 'website', 'base')]
    #[\Magento\TestFramework\Fixture\DataFixture(
        \Magento\Catalog\Test\Fixture\Product::class,
        ['sku' => self::PRODUCT_SKU, 'name' => 'Smart Cart Recaptcha Widget', 'price' => 20],
        'product'
    )]
    public function testAddsSelectedProductsWhenRecaptchaValidationPasses(): void
    {
        $validationResult = $this->createMock(\Magento\Framework\Validation\ValidationResult::class);
        $validationResult->method('isValid')->willReturn(true);

        $validator = $this->createMock(\Magento\ReCaptchaValidation\Model\Validator::class);
        $validator->method('isValid')->willReturn($validationResult);
        $this->_objectManager->addSharedInstance($validator, \Magento\ReCaptchaValidation\Model\Validator::class);

        $this->postSelection(
            'smartcart/ajax/addToCart',
            [['sku' => self::PRODUCT_SKU, 'qty' => 1]],
            ['g-recaptcha-response' => 'valid-token']
        );

        $response = $this->getJsonResponse();

        $this->assertTrue($response['success'] ?? false);
    }

    protected function assertRequestIsBlockedByRecaptcha(string $uri): void
    {
        $this->postSelection($uri, [['sku' => self::PRODUCT_SKU, 'qty' => 1]]);

        $response = $this->getJsonResponse();

        $this->assertFalse($response['success'] ?? true);
        $this->assertSame('Please confirm you are not a robot and try again.', $response['message'] ?? null);
    }

    protected function postSelection(string $uri, array $items, array $additionalPostValues = []): void
    {
        $formKey = $this->_objectManager->get(\Magento\Framework\Data\Form\FormKey::class)->getFormKey();

        $this->getRequest()->setMethod(\Magento\Framework\App\Request\Http::METHOD_POST);
        $this->getRequest()->setPostValue(array_replace(
            [
                'form_key' => $formKey,
                'items' => json_encode($items),
            ],
            $additionalPostValues
        ));

        $this->dispatch($uri);
    }

    protected function getJsonResponse(): array
    {
        return (array) json_decode($this->getResponse()->getBody(), true);
    }
}
