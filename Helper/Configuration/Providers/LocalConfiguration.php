<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Helper\Configuration\Providers;

class LocalConfiguration
{
    protected const string XML_PATH_ENDPOINT = 'smartcart/providers/local/endpoint';
    protected const string XML_PATH_MODEL = 'smartcart/providers/local/model';
    protected const string XML_PATH_NUM_CTX = 'smartcart/providers/local/num_ctx';
    protected const string XML_PATH_KEEP_ALIVE = 'smartcart/providers/local/keep_alive';

    public function __construct(
        protected \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig
    ) {
    }

    public function getEndpoint(?int $storeId = null): string
    {
        return rtrim((string) $this->getValue(self::XML_PATH_ENDPOINT, $storeId), '/');
    }

    public function getModel(?int $storeId = null): string
    {
        return (string) $this->getValue(self::XML_PATH_MODEL, $storeId);
    }

    public function getNumCtx(?int $storeId = null): int
    {
        $numCtx = (int) $this->getValue(self::XML_PATH_NUM_CTX, $storeId);

        return $numCtx > 0 ? $numCtx : 8192;
    }

    public function getKeepAlive(?int $storeId = null): string
    {
        $keepAlive = trim((string) $this->getValue(self::XML_PATH_KEEP_ALIVE, $storeId));

        return $keepAlive !== '' ? $keepAlive : '30m';
    }

    protected function getValue(string $path, ?int $storeId): mixed
    {
        return $this->scopeConfig->getValue(
            $path,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }
}
