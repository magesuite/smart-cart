<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Ai;

class OpenAiExtractor extends \MageSuite\SmartCart\Model\Ai\AbstractChatCompletionsExtractor
{
    protected const string API_URL = 'https://api.openai.com/v1/chat/completions';

    protected function getProviderCode(): string
    {
        return 'openai';
    }

    protected function getApiUrl(): string
    {
        return self::API_URL;
    }

    protected function getMaxTokensParameterName(): string
    {
        return 'max_completion_tokens';
    }
}
