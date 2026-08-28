<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Integration\Block\Html;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
#[\Magento\TestFramework\Fixture\AppArea('frontend')]
class SmartCartLinkTest extends \PHPUnit\Framework\TestCase
{
    protected \Magento\TestFramework\ObjectManager $objectManager;
    protected \Magento\Framework\View\LayoutInterface $layout;
    protected \Magento\Framework\App\Http\Context $httpContext;

    protected function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $this->layout = $this->objectManager->get(\Magento\Framework\View\LayoutInterface::class);
        $this->httpContext = $this->objectManager->get(\Magento\Framework\App\Http\Context::class);
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('smartcart/general/require_customer_login', '0', 'store', 'default')]
    public function testRendersWhenLoginIsNotRequired(): void
    {
        $this->assertNotSame('', $this->createBlock()->toHtml());
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('smartcart/general/require_customer_login', '1', 'store', 'default')]
    public function testIsAbsentForAGuestWhenLoginIsRequired(): void
    {
        $this->httpContext->setValue(\Magento\Customer\Model\Context::CONTEXT_AUTH, false, false);

        $this->assertSame('', $this->createBlock()->toHtml());
    }

    /**
     * Reproduces a depersonalized full-page-cache render: the customer is authenticated according to
     * the http context (used to vary the cache), even though the customer session itself carries no login.
     */
    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('smartcart/general/require_customer_login', '1', 'store', 'default')]
    public function testRendersForAnAuthenticatedHttpContextEvenWithADepersonalizedSession(): void
    {
        $this->httpContext->setValue(\Magento\Customer\Model\Context::CONTEXT_AUTH, true, false);

        $this->assertNotSame('', $this->createBlock()->toHtml());
    }

    protected function createBlock(): \MageSuite\SmartCart\Block\Html\SmartCartLink
    {
        return $this->layout->createBlock(
            \MageSuite\SmartCart\Block\Html\SmartCartLink::class,
            '',
            ['data' => ['label' => 'Smart Cart', 'path' => 'smartcart']]
        );
    }
}
