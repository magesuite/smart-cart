<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Integration\Controller;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
#[\Magento\TestFramework\Fixture\AppArea('frontend')]
class RequireCustomerGroupTest extends \Magento\TestFramework\TestCase\AbstractController
{
    protected \Magento\Customer\Model\Session $customerSession;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customerSession = $this->_objectManager->get(\Magento\Customer\Model\Session::class);
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('smartcart/general/customer_groups', '1', 'store', 'default')]
    public function testIndexPageIsNotFoundForGuestWhenRestrictedToOtherGroups(): void
    {
        $this->dispatch('smartcart/index/index');

        $this->assert404NotFound();
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('smartcart/general/customer_groups', '0,1', 'store', 'default')]
    public function testIndexPageRendersForGuestWhenGuestGroupIsAllowed(): void
    {
        $this->dispatch('smartcart/index/index');

        $this->assertEquals(200, $this->getResponse()->getHttpResponseCode());
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('smartcart/general/customer_groups', '', 'store', 'default')]
    public function testIndexPageRendersForGuestWhenNoGroupsAreConfigured(): void
    {
        $this->dispatch('smartcart/index/index');

        $this->assertEquals(200, $this->getResponse()->getHttpResponseCode());
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('smartcart/general/customer_groups', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\DataFixture('Magento/Customer/_files/customer.php')]
    public function testIndexPageRendersForLoggedInCustomerInAllowedGroup(): void
    {
        $this->customerSession->loginById(1);

        $this->dispatch('smartcart/index/index');

        $this->assertEquals(200, $this->getResponse()->getHttpResponseCode());
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('smartcart/general/customer_groups', '3', 'store', 'default')]
    public function testExtractAjaxIsNotFoundForGuestWhenRestrictedToOtherGroups(): void
    {
        $this->getRequest()->setMethod(\Magento\Framework\App\Request\Http::METHOD_POST);
        $this->dispatch('smartcart/ajax/extract');

        $this->assert404NotFound();
    }
}
