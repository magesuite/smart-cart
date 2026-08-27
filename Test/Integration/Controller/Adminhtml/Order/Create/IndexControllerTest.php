<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Integration\Controller\Adminhtml\Order\Create;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
#[\Magento\TestFramework\Fixture\AppArea('adminhtml')]
class IndexControllerTest extends \Magento\TestFramework\TestCase\AbstractBackendController
{
    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '1')]
    public function testSmartCartButtonAppearsInThePageActionsToolbarOnTheFullPageLoad(): void
    {
        $this->dispatch('backend/sales/order_create/index');

        $body = html_entity_decode((string) $this->getResponse()->getBody(), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $this->assertStringContainsString('data-role="open"', $body);
        $this->assertStringContainsString('smartcart\/order\/extract', $body);
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '0')]
    public function testSmartCartButtonIsAbsentWhenDisabled(): void
    {
        $this->dispatch('backend/sales/order_create/index');

        $this->assertStringNotContainsString('data-role="open"', (string) $this->getResponse()->getBody());
    }
}
