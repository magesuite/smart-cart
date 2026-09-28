<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Ai;

class AnthropicExtractor implements \MageSuite\SmartCart\Api\AiExtractorInterface
{
    protected const string API_URL = 'https://api.anthropic.com/v1/messages';
    protected const string API_VERSION = '2023-06-01';

    public function __construct(
        protected \Magento\Framework\HTTP\Client\CurlFactory $curlFactory,
        protected \Magento\Framework\Serialize\Serializer\Json $json,
        protected \MageSuite\SmartCart\Helper\Configuration $configuration,
        protected \MageSuite\AiCore\Helper\Configuration\Providers\AnthropicConfiguration $providerConfiguration,
        protected \MageSuite\SmartCart\Model\Ai\PromptBuilder $promptBuilder,
        protected \MageSuite\SmartCart\Model\Ai\ResponseParser $responseParser,
        protected \MageSuite\SmartCart\Model\Ai\DocumentContentBuilder $documentContentBuilder,
        protected \MageSuite\SmartCart\Model\Ai\DebugLogger $debugLogger,
        protected \Psr\Log\LoggerInterface $logger
    ) {
    }

    public function extract(\MageSuite\SmartCart\Model\Data\UploadedFile $file): array
    {
        $apiKey = $this->providerConfiguration->getApiKey();

        if ($apiKey === '') {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('Smart Cart is not configured. Please set the AI API key.')
            );
        }

        $payload = $this->buildPayload($file);

        $this->debugLogger->logRequest('anthropic', $payload);

        $body = $this->json->serialize($payload);
        $curl = $this->curlFactory->create();
        $curl->setOption(CURLOPT_TIMEOUT, $this->configuration->getTimeout());
        $curl->addHeader('x-api-key', $apiKey);
        $curl->addHeader('anthropic-version', self::API_VERSION);
        $curl->addHeader('content-type', 'application/json');

        try {
            $curl->post(self::API_URL, $body);
        } catch (\Throwable $exception) {
            $this->logger->error('Smart Cart AI request failed: ' . $exception->getMessage(), ['exception' => $exception]);

            throw new \Magento\Framework\Exception\LocalizedException(
                __('The AI service could not be reached. Please try again later.'),
                $exception
            );
        }

        $this->debugLogger->logResponse('anthropic', $curl->getStatus(), $curl->getBody());

        if ($curl->getStatus() !== 200) {
            $this->logger->error('Smart Cart AI request returned status ' . $curl->getStatus(), ['body' => $curl->getBody()]);

            throw new \Magento\Framework\Exception\LocalizedException(
                __('The AI service returned an unexpected response. Please try again later.')
            );
        }

        return $this->responseParser->parse($curl->getBody());
    }

    protected function buildPayload(\MageSuite\SmartCart\Model\Data\UploadedFile $file): array
    {
        return [
            'model' => $this->configuration->getModel($this->providerConfiguration->getModel()),
            'max_tokens' => $this->configuration->getMaxTokens(),
            'messages' => [
                [
                    'role' => 'user',
                    'content' => [
                        $this->buildDocumentBlock($file),
                        ['type' => 'text', 'text' => $this->promptBuilder->build()],
                    ],
                ],
            ],
        ];
    }

    protected function buildDocumentBlock(\MageSuite\SmartCart\Model\Data\UploadedFile $file): array
    {
        if ($file->isSpreadsheet()) {
            return ['type' => 'text', 'text' => $this->documentContentBuilder->buildSpreadsheetText($file)];
        }

        return $this->buildFileBlock($file);
    }

    protected function buildFileBlock(\MageSuite\SmartCart\Model\Data\UploadedFile $file): array
    {
        $source = [
            'type' => 'base64',
            'media_type' => $file->getMimeType(),
            'data' => $file->getBase64Contents(),
        ];

        if ($file->isPdf()) {
            return ['type' => 'document', 'source' => $source];
        }

        return ['type' => 'image', 'source' => $source];
    }
}
