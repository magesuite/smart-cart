<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Helper;

class Configuration
{
    protected const string XML_PATH_ENABLED = 'smartcart/general/enabled';
    protected const string XML_PATH_PROVIDER = 'smartcart/providers/provider';
    protected const string XML_PATH_PROMPT = 'smartcart/extraction/prompt';
    protected const string XML_PATH_PDF_RESOLUTION = 'smartcart/extraction/pdf_resolution';
    protected const string XML_PATH_IMAGE_MAX_DIMENSION = 'smartcart/extraction/image_max_dimension';
    protected const string XML_PATH_MAX_TOKENS = 'smartcart/extraction/max_tokens';
    protected const string XML_PATH_TIMEOUT = 'smartcart/extraction/timeout';
    protected const string XML_PATH_DEBUG = 'smartcart/extraction/debug';
    protected const string XML_PATH_MAX_FILE_SIZE = 'smartcart/upload/max_file_size';
    protected const string XML_PATH_ALLOWED_EXTENSIONS = 'smartcart/upload/allowed_extensions';
    protected const string XML_PATH_MAX_REQUESTS_PER_MINUTE = 'smartcart/throttle/max_requests_per_minute';
    protected const string XML_PATH_MAX_CONCURRENT = 'smartcart/throttle/max_concurrent';
    protected const string XML_PATH_MAX_ITEMS_PER_REQUEST = 'smartcart/throttle/max_items_per_request';

    public function __construct(
        protected \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig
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

    protected function getValue(string $path, ?int $storeId): mixed
    {
        return $this->scopeConfig->getValue(
            $path,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }
}
