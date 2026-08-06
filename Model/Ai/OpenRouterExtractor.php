<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Ai;

class OpenRouterExtractor extends \MageSuite\SmartCart\Model\Ai\AbstractChatCompletionsExtractor
{
    protected const string API_URL = 'https://openrouter.ai/api/v1/chat/completions';

    protected function getProviderCode(): string
    {
        return 'openrouter';
    }

    protected function getApiUrl(): string
    {
        return self::API_URL;
    }
}
