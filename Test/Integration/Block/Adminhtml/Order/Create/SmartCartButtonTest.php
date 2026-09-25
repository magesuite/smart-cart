<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Integration\Block\Adminhtml\Order\Create;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
#[\Magento\TestFramework\Fixture\AppArea('adminhtml')]
class SmartCartButtonTest extends \Magento\TestFramework\TestCase\AbstractBackendController
{
    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '1')]
    public function testRendersTriggerAndModalWiringForAnAuthorizedAdmin(): void
    {
        $html = html_entity_decode($this->createBlock()->toHtml(), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $this->assertStringContainsString('data-role="open"', $html);
        $this->assertStringContainsString('data-role="upload-btn"', $html);
        $this->assertStringContainsString('data-role="add-btn"', $html);
        $this->assertStringContainsString('smartcart\/order\/extract', $html);
        $this->assertStringContainsString('smartcart\/order\/addItems', $html);
        $this->assertStringContainsString('MageSuite_SmartCart\/js\/smart-cart-modal', $html);
        $this->assertStringContainsString('"enableQtyStepper":false', $html);
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '0')]
    public function testRendersNothingWhenDisabled(): void
    {
        $this->assertSame('', $this->createBlock()->toHtml());
    }

    protected function createBlock(): \MageSuite\SmartCart\Block\Adminhtml\Order\Create\SmartCartButton
    {
        $layout = $this->_objectManager->get(\Magento\Framework\View\LayoutInterface::class);

        return $layout->createBlock(\MageSuite\SmartCart\Block\Adminhtml\Order\Create\SmartCartButton::class);
    }
}
