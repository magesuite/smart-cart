<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Helper;

class Configuration
{
    protected const string XML_PATH_ENABLED = 'smartcart/general/enabled';
    protected const string XML_PATH_REQUIRE_CUSTOMER_LOGIN = 'smartcart/general/require_customer_login';
    protected const string XML_PATH_ADMIN_ONLY = 'smartcart/general/admin_only';
    protected const string XML_PATH_CUSTOMER_GROUPS = 'smartcart/general/customer_groups';
    protected const string XML_PATH_PROVIDER = 'smartcart/general/provider';
    protected const string XML_PATH_MODEL = 'smartcart/general/model';
    protected const string XML_PATH_PROMPT = 'smartcart/extraction/prompt';
    protected const string XML_PATH_GTIN_ATTRIBUTE_CODE = 'smartcart/extraction/gtin_attribute_code';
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
    protected const string XML_PATH_BACKPRESSURE_ENABLED = 'smartcart/throttle/backpressure_enabled';
    protected const string XML_PATH_BACKPRESSURE_LIMIT = 'smartcart/throttle/backpressure_limit';
    protected const string XML_PATH_BACKPRESSURE_GUEST_LIMIT = 'smartcart/throttle/backpressure_guest_limit';
    protected const string XML_PATH_BACKPRESSURE_PERIOD = 'smartcart/throttle/backpressure_period';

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

    public function isFrontendEnabled(?int $storeId = null): bool
    {
        return $this->isEnabled($storeId) && !$this->isAdminOnlyModeEnabled($storeId);
    }

    public function isEnabledForAdmin(): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_ENABLED,
            \Magento\Framework\App\Config\ScopeConfigInterface::SCOPE_TYPE_DEFAULT
        );
    }

    public function isCustomerLoginRequired(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_REQUIRE_CUSTOMER_LOGIN,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function isAdminOnlyModeEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_ADMIN_ONLY,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function getAllowedCustomerGroupIds(?int $storeId = null): array
    {
        $value = (string) $this->getValue(self::XML_PATH_CUSTOMER_GROUPS, $storeId);

        $groupIds = array_filter(array_map('trim', explode(',', $value)), static fn (string $id): bool => $id !== '');

        return array_values(array_map('intval', $groupIds));
    }

    public function isAllowedForCustomerGroup(int $customerGroupId, ?int $storeId = null): bool
    {
        $allowedGroupIds = $this->getAllowedCustomerGroupIds($storeId);

        return empty($allowedGroupIds) || in_array($customerGroupId, $allowedGroupIds, true);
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

    public function getModel(string $providerModel, ?int $storeId = null): string
    {
        $model = trim((string) $this->getValue(self::XML_PATH_MODEL, $storeId));

        return $model !== '' ? $model : $providerModel;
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

    public function getGtinAttributeCode(?int $storeId = null): ?string
    {
        $attributeCode = trim((string) $this->getValue(self::XML_PATH_GTIN_ATTRIBUTE_CODE, $storeId));

        return $attributeCode !== '' ? $attributeCode : null;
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

    public function isBackpressureEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_BACKPRESSURE_ENABLED,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function getBackpressureLimit(?int $storeId = null): int
    {
        return (int) $this->getValue(self::XML_PATH_BACKPRESSURE_LIMIT, $storeId);
    }

    public function getBackpressureGuestLimit(?int $storeId = null): int
    {
        return (int) $this->getValue(self::XML_PATH_BACKPRESSURE_GUEST_LIMIT, $storeId);
    }

    public function getBackpressurePeriod(?int $storeId = null): int
    {
        return (int) $this->getValue(self::XML_PATH_BACKPRESSURE_PERIOD, $storeId);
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
