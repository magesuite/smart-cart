<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Ai;

class OpenRouterExtractor extends \MageSuite\SmartCart\Model\Ai\AbstractChatCompletionsExtractor
{
    protected const API_URL = 'https://openrouter.ai/api/v1/chat/completions';

    protected function getProviderCode(): string
    {
        return 'openrouter';
    }

    protected function getApiUrl(): string
    {
        return self::API_URL;
    }

    protected function getApiKey(): string
    {
        return $this->configuration->getOpenRouterApiKey();
    }

    protected function getModel(): string
    {
        return $this->configuration->getOpenRouterModel();
    }
}
