<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Helper\Configuration\Providers;

class AnthropicConfiguration extends \MageSuite\SmartCart\Helper\Configuration\Providers\AbstractProviderConfiguration
{
    protected const string XML_PATH_API_KEY = 'smartcart/providers/anthropic/api_key';
    protected const string XML_PATH_MODEL = 'smartcart/providers/anthropic/model';

    protected function getApiKeyPath(): string
    {
        return self::XML_PATH_API_KEY;
    }

    protected function getModelPath(): string
    {
        return self::XML_PATH_MODEL;
    }
}
