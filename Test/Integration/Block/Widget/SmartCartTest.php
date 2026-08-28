<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Integration\Block\Widget;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
#[\Magento\TestFramework\Fixture\AppArea('frontend')]
class SmartCartTest extends \PHPUnit\Framework\TestCase
{
    protected \Magento\TestFramework\ObjectManager $objectManager;
    protected ?\Magento\Framework\View\LayoutInterface $layout;
    protected \Magento\Framework\App\Http\Context $httpContext;

    protected function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $this->layout = $this->objectManager->get(\Magento\Framework\View\LayoutInterface::class);
        $this->httpContext = $this->objectManager->get(\Magento\Framework\App\Http\Context::class);
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '1', 'store', 'default')]
    public function testRendersTriggerAndModalWiring(): void
    {
        $html = $this->createBlock('Cart from PDF')->toHtml();

        $this->assertStringContainsString('Cart from PDF', $html);
        $this->assertStringContainsString('data-role="open"', $html);
        $this->assertStringContainsString('data-role="upload-btn"', $html);
        $this->assertStringContainsString('data-role="add-btn"', $html);
        $this->assertStringContainsString('smartcart\/ajax\/extract', $html);
        $this->assertStringContainsString('smartcart\/ajax\/addToCart', $html);
        $this->assertStringContainsString('MageSuite_SmartCart\/js\/smart-cart-modal', $html);
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '1', 'store', 'default')]
    public function testEscapesScriptClosingTagInModalTitle(): void
    {
        $block = $this->layout->createBlock(
            \MageSuite\SmartCart\Block\Widget\SmartCart::class,
            '',
            ['data' => ['button_label' => 'Test', 'modal_title' => '</script><img src=x onerror=alert(1)>']]
        );

        $html = $block->toHtml();

        $this->assertStringNotContainsString('</script><img', $html);
        $this->assertStringContainsString('<\/script><img src=x onerror=alert(1)>', $html);
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '0', 'store', 'default')]
    public function testRendersNothingWhenDisabled(): void
    {
        $this->assertSame('', $this->createBlock('Cart from PDF')->toHtml());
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

        $this->assertNotSame('', $this->createBlock('Cart from PDF')->toHtml());
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '1', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('smartcart/general/require_customer_login', '1', 'store', 'default')]
    public function testIsAbsentForAGuestWhenLoginIsRequired(): void
    {
        $this->httpContext->setValue(\Magento\Customer\Model\Context::CONTEXT_AUTH, false, false);

        $this->assertSame('', $this->createBlock('Cart from PDF')->toHtml());
    }

    protected function createBlock(string $buttonLabel): \MageSuite\SmartCart\Block\Widget\SmartCart
    {
        $block = $this->layout->createBlock(
            \MageSuite\SmartCart\Block\Widget\SmartCart::class,
            '',
            ['data' => ['button_label' => $buttonLabel]]
        );

        return $block;
    }
}
