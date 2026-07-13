<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Ai;

class ResponseParser
{
    public function __construct(
        protected \Magento\Framework\Serialize\Serializer\Json $json,
        protected \MageSuite\SmartCart\Model\Ai\LineItemJsonParser $lineItemJsonParser
    ) {
    }

    /**
     * Parses the Anthropic Messages API response body into line items.
     *
     * @param string $responseBody
     * @return \MageSuite\SmartCart\Model\Data\LineItem[]
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function parse(string $responseBody): array
    {
        return $this->lineItemJsonParser->parse($this->extractText($responseBody));
    }

    protected function extractText(string $responseBody): string
    {
        try {
            $payload = $this->json->unserialize($responseBody);
        } catch (\InvalidArgumentException $exception) {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('The AI response could not be read.'),
                $exception
            );
        }

        if (isset($payload['error'])) {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('The AI provider returned an error: %1', $payload['error']['message'] ?? 'unknown')
            );
        }

        $text = '';
        foreach ($payload['content'] ?? [] as $block) {
            if (($block['type'] ?? '') === 'text') {
                $text .= $block['text'] ?? '';
            }
        }

        return $text;
    }
}
