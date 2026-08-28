<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Admin;

class AdminOrderStoreEmulator
{
    public function __construct(
        protected \Magento\Backend\Model\Session\Quote $sessionQuote,
        protected \Magento\Store\Model\StoreManagerInterface $storeManager
    ) {
    }

    public function emulateSelectedOrderStore(): void
    {
        $this->storeManager->setCurrentStore($this->sessionQuote->getStore());
    }
}
