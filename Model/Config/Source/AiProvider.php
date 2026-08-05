<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Config\Source;

class AiProvider implements \Magento\Framework\Data\OptionSourceInterface
{
    public const PROVIDER_ANTHROPIC = 'anthropic';
    public const PROVIDER_OPENROUTER = 'openrouter';
    public const PROVIDER_OPENAI = 'openai';
    public const PROVIDER_OLLAMA = 'ollama';

    public function toOptionArray(): array
    {
        return [
            ['value' => self::PROVIDER_ANTHROPIC, 'label' => __('Anthropic Claude (cloud, paid)')],
            ['value' => self::PROVIDER_OPENROUTER, 'label' => __('OpenRouter (cloud, paid)')],
            ['value' => self::PROVIDER_OPENAI, 'label' => __('OpenAI (cloud, paid)')],
            ['value' => self::PROVIDER_OLLAMA, 'label' => __('Self-hosted (Ollama-compatible)')],
        ];
    }
}
