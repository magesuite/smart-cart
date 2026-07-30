<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Helper;

class Configuration
{
    public const XML_PATH_ENABLED = 'smartcart/general/enabled';
    public const XML_PATH_PROVIDER = 'smartcart/ai/provider';
    public const XML_PATH_API_KEY = 'smartcart/ai/api_key';
    public const XML_PATH_MODEL = 'smartcart/ai/model';
    public const XML_PATH_SELF_HOSTED_ENDPOINT = 'smartcart/ai/self_hosted_endpoint';
    public const XML_PATH_SELF_HOSTED_MODEL = 'smartcart/ai/self_hosted_model';
    public const XML_PATH_PDF_RESOLUTION = 'smartcart/ai/pdf_resolution';
    public const XML_PATH_IMAGE_MAX_DIMENSION = 'smartcart/ai/image_max_dimension';
    public const XML_PATH_NUM_CTX = 'smartcart/ai/num_ctx';
    public const XML_PATH_KEEP_ALIVE = 'smartcart/ai/keep_alive';
    public const XML_PATH_MAX_TOKENS = 'smartcart/ai/max_tokens';
    public const XML_PATH_TIMEOUT = 'smartcart/ai/timeout';
    public const XML_PATH_DEBUG = 'smartcart/ai/debug';
    public const XML_PATH_MAX_FILE_SIZE = 'smartcart/upload/max_file_size';
    public const XML_PATH_ALLOWED_EXTENSIONS = 'smartcart/upload/allowed_extensions';
    public const XML_PATH_MAX_REQUESTS_PER_MINUTE = 'smartcart/throttle/max_requests_per_minute';
    public const XML_PATH_MAX_CONCURRENT = 'smartcart/throttle/max_concurrent';
    public const XML_PATH_MAX_ITEMS_PER_REQUEST = 'smartcart/throttle/max_items_per_request';

    public function __construct(
        protected \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
        protected \Magento\Framework\Encryption\EncryptorInterface $encryptor
    ) {
    }

    public function isEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_ENABLED,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function isDebugEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_DEBUG,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function getApiKey(?int $storeId = null): string
    {
        $value = (string) $this->getValue(self::XML_PATH_API_KEY, $storeId);

        if ($value === '') {
            return '';
        }

        return (string) $this->encryptor->decrypt($value);
    }

    public function getProvider(?int $storeId = null): string
    {
        return (string) $this->getValue(self::XML_PATH_PROVIDER, $storeId);
    }

    public function getModel(?int $storeId = null): string
    {
        return (string) $this->getValue(self::XML_PATH_MODEL, $storeId);
    }

    public function getSelfHostedEndpoint(?int $storeId = null): string
    {
        return rtrim((string) $this->getValue(self::XML_PATH_SELF_HOSTED_ENDPOINT, $storeId), '/');
    }

    public function getSelfHostedModel(?int $storeId = null): string
    {
        return (string) $this->getValue(self::XML_PATH_SELF_HOSTED_MODEL, $storeId);
    }

    public function getPdfResolution(?int $storeId = null): int
    {
        $resolution = (int) $this->getValue(self::XML_PATH_PDF_RESOLUTION, $storeId);

        return $resolution > 0 ? $resolution : 200;
    }

    public function getImageMaxDimension(?int $storeId = null): int
    {
        $maxDimension = (int) $this->getValue(self::XML_PATH_IMAGE_MAX_DIMENSION, $storeId);

        return $maxDimension > 0 ? $maxDimension : 2000;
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

    public function getMaxTokens(?int $storeId = null): int
    {
        return (int) $this->getValue(self::XML_PATH_MAX_TOKENS, $storeId);
    }

    public function getTimeout(?int $storeId = null): int
    {
        return (int) $this->getValue(self::XML_PATH_TIMEOUT, $storeId);
    }

    public function getMaxFileSizeBytes(?int $storeId = null): int
    {
        return (int) $this->getValue(self::XML_PATH_MAX_FILE_SIZE, $storeId) * 1024 * 1024;
    }

    /**
     * @return string[]
     */
    public function getAllowedExtensions(?int $storeId = null): array
    {
        $value = (string) $this->getValue(self::XML_PATH_ALLOWED_EXTENSIONS, $storeId);

        $extensions = array_filter(array_map(
            static fn (string $extension): string => strtolower(trim($extension)),
            explode(',', $value)
        ));

        return array_values($extensions);
    }

    public function getMaxRequestsPerMinute(?int $storeId = null): int
    {
        return (int) $this->getValue(self::XML_PATH_MAX_REQUESTS_PER_MINUTE, $storeId);
    }

    public function getMaxConcurrentExtractions(?int $storeId = null): int
    {
        $maxConcurrent = (int) $this->getValue(self::XML_PATH_MAX_CONCURRENT, $storeId);

        return $maxConcurrent > 0 ? $maxConcurrent : 2;
    }

    public function getMaxItemsPerRequest(?int $storeId = null): int
    {
        $maxItems = (int) $this->getValue(self::XML_PATH_MAX_ITEMS_PER_REQUEST, $storeId);

        return $maxItems > 0 ? $maxItems : 100;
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
