<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Helper;

class Configuration
{
    protected const XML_PATH_ENABLED = 'smartcart/general/enabled';
    protected const XML_PATH_PROVIDER = 'smartcart/providers/provider';
    protected const XML_PATH_ANTHROPIC_API_KEY = 'smartcart/providers/anthropic/api_key';
    protected const XML_PATH_ANTHROPIC_MODEL = 'smartcart/providers/anthropic/model';
    protected const XML_PATH_OPENROUTER_API_KEY = 'smartcart/providers/openrouter/api_key';
    protected const XML_PATH_OPENROUTER_MODEL = 'smartcart/providers/openrouter/model';
    protected const XML_PATH_OPENAI_API_KEY = 'smartcart/providers/openai/api_key';
    protected const XML_PATH_OPENAI_MODEL = 'smartcart/providers/openai/model';
    protected const XML_PATH_LOCAL_ENDPOINT = 'smartcart/providers/local/endpoint';
    protected const XML_PATH_LOCAL_MODEL = 'smartcart/providers/local/model';
    protected const XML_PATH_LOCAL_NUM_CTX = 'smartcart/providers/local/num_ctx';
    protected const XML_PATH_LOCAL_KEEP_ALIVE = 'smartcart/providers/local/keep_alive';
    protected const XML_PATH_PROMPT = 'smartcart/extraction/prompt';
    protected const XML_PATH_PDF_RESOLUTION = 'smartcart/extraction/pdf_resolution';
    protected const XML_PATH_IMAGE_MAX_DIMENSION = 'smartcart/extraction/image_max_dimension';
    protected const XML_PATH_MAX_TOKENS = 'smartcart/extraction/max_tokens';
    protected const XML_PATH_TIMEOUT = 'smartcart/extraction/timeout';
    protected const XML_PATH_DEBUG = 'smartcart/extraction/debug';
    protected const XML_PATH_MAX_FILE_SIZE = 'smartcart/upload/max_file_size';
    protected const XML_PATH_ALLOWED_EXTENSIONS = 'smartcart/upload/allowed_extensions';
    protected const XML_PATH_MAX_REQUESTS_PER_MINUTE = 'smartcart/throttle/max_requests_per_minute';
    protected const XML_PATH_MAX_CONCURRENT = 'smartcart/throttle/max_concurrent';
    protected const XML_PATH_MAX_ITEMS_PER_REQUEST = 'smartcart/throttle/max_items_per_request';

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

    public function getProvider(?int $storeId = null): string
    {
        return (string) $this->getValue(self::XML_PATH_PROVIDER, $storeId);
    }

    public function getAnthropicApiKey(?int $storeId = null): string
    {
        return $this->getDecryptedValue(self::XML_PATH_ANTHROPIC_API_KEY, $storeId);
    }

    public function getAnthropicModel(?int $storeId = null): string
    {
        return (string) $this->getValue(self::XML_PATH_ANTHROPIC_MODEL, $storeId);
    }

    public function getOpenRouterApiKey(?int $storeId = null): string
    {
        return $this->getDecryptedValue(self::XML_PATH_OPENROUTER_API_KEY, $storeId);
    }

    public function getOpenRouterModel(?int $storeId = null): string
    {
        return (string) $this->getValue(self::XML_PATH_OPENROUTER_MODEL, $storeId);
    }

    public function getOpenAiApiKey(?int $storeId = null): string
    {
        return $this->getDecryptedValue(self::XML_PATH_OPENAI_API_KEY, $storeId);
    }

    public function getOpenAiModel(?int $storeId = null): string
    {
        return (string) $this->getValue(self::XML_PATH_OPENAI_MODEL, $storeId);
    }

    public function getLocalEndpoint(?int $storeId = null): string
    {
        return rtrim((string) $this->getValue(self::XML_PATH_LOCAL_ENDPOINT, $storeId), '/');
    }

    public function getLocalModel(?int $storeId = null): string
    {
        return (string) $this->getValue(self::XML_PATH_LOCAL_MODEL, $storeId);
    }

    public function getLocalNumCtx(?int $storeId = null): int
    {
        $numCtx = (int) $this->getValue(self::XML_PATH_LOCAL_NUM_CTX, $storeId);

        return $numCtx > 0 ? $numCtx : 8192;
    }

    public function getLocalKeepAlive(?int $storeId = null): string
    {
        $keepAlive = trim((string) $this->getValue(self::XML_PATH_LOCAL_KEEP_ALIVE, $storeId));

        return $keepAlive !== '' ? $keepAlive : '30m';
    }

    public function getPrompt(?int $storeId = null): string
    {
        return trim((string) $this->getValue(self::XML_PATH_PROMPT, $storeId));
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

    protected function getDecryptedValue(string $path, ?int $storeId): string
    {
        $value = (string) $this->getValue($path, $storeId);

        if ($value === '') {
            return '';
        }

        return (string) $this->encryptor->decrypt($value);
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
