<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Integration\Controller\Adminhtml\Order\Create;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
#[\Magento\TestFramework\Fixture\AppArea('adminhtml')]
class LoadBlockTest extends \Magento\TestFramework\TestCase\AbstractBackendController
{
    /**
     * The button lives in the page-level toolbar (page.actions.toolbar), not inside the "items"/"data"
     * areas, specifically so that it survives every AJAX reload those areas go through during order
     * creation (adding products, changing quantities, picking a store, etc.) without needing to be
     * re-rendered by each individual reload handle.
     */
    #[\Magento\TestFramework\Fixture\Config('smartcart/general/enabled', '1')]
    public function testSmartCartButtonDoesNotAppearInTheItemsOrDataAjaxReloadResponse(): void
    {
        $this->getRequest()->setMethod(\Magento\Framework\App\Request\Http::METHOD_POST);
        $this->getRequest()->setParams(['block' => 'items,data,card_validation', 'store_id' => 'false']);

        $this->dispatch('backend/sales/order_create/loadBlock');

        $this->assertStringNotContainsString('data-role="open"', (string) $this->getResponse()->getBody());
    }
}
