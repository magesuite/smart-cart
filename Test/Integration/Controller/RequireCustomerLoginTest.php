<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Integration\Controller;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
#[\Magento\TestFramework\Fixture\AppArea('frontend')]
class RequireCustomerLoginTest extends \Magento\TestFramework\TestCase\AbstractController
{
    protected \Magento\Customer\Model\Session $customerSession;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customerSession = $this->_objectManager->get(\Magento\Customer\Model\Session::class);
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('smartcart/general/require_customer_login', '1', 'store', 'default')]
    public function testIndexPageRedirectsGuestToLogin(): void
    {
        $this->dispatch('smartcart/index/index');

        $this->assertRedirect($this->stringContains('customer/account/login'));
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('smartcart/general/require_customer_login', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\DataFixture('Magento/Customer/_files/customer.php')]
    public function testIndexPageRendersForLoggedInCustomer(): void
    {
        $this->customerSession->loginById(1);

        $this->dispatch('smartcart/index/index');

        $this->assertEquals(200, $this->getResponse()->getHttpResponseCode());
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('smartcart/general/require_customer_login', '0', 'store', 'default')]
    public function testIndexPageRendersForGuestWhenLoginNotRequired(): void
    {
        $this->dispatch('smartcart/index/index');

        $this->assertEquals(200, $this->getResponse()->getHttpResponseCode());
        $this->assertStringContainsString('smart-cart', $this->getResponse()->getBody());
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('smartcart/general/require_customer_login', '1', 'store', 'default')]
    public function testExtractAjaxRespondsWithFailureForGuest(): void
    {
        $this->getRequest()->setMethod(\Magento\Framework\App\Request\Http::METHOD_POST);
        $this->dispatch('smartcart/ajax/extract');

        $response = (array) json_decode((string) $this->getResponse()->getBody(), true);

        $this->assertFalse($response['success'] ?? true);
        $this->assertSame('Please log in to use Smart Cart.', $response['message'] ?? null);
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('smartcart/general/admin_only', '1', 'store', 'default')]
    public function testIndexPageIsNotFoundWhenAdminOnlyModeIsEnabled(): void
    {
        $this->dispatch('smartcart/index/index');

        $this->assert404NotFound();
    }
}
