<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Ai;

abstract class AbstractChatCompletionsExtractor implements \MageSuite\SmartCart\Api\AiExtractorInterface
{
    public function __construct(
        protected \Magento\Framework\HTTP\Client\CurlFactory $curlFactory,
        protected \Magento\Framework\Serialize\Serializer\Json $json,
        protected \MageSuite\SmartCart\Helper\Configuration $configuration,
        protected \MageSuite\SmartCart\Helper\Configuration\Providers\AbstractProviderConfiguration $providerConfiguration,
        protected \MageSuite\SmartCart\Model\Ai\PromptBuilder $promptBuilder,
        protected \MageSuite\SmartCart\Model\Ai\LineItemJsonParser $lineItemJsonParser,
        protected \MageSuite\SmartCart\Model\Ai\PdfRasterizer $pdfRasterizer,
        protected \MageSuite\SmartCart\Model\Ai\ImageResizer $imageResizer,
        protected \MageSuite\SmartCart\Model\Ai\DebugLogger $debugLogger,
        protected \Psr\Log\LoggerInterface $logger
    ) {
    }

    abstract protected function getProviderCode(): string;

    abstract protected function getApiUrl(): string;

    protected function getMaxTokensParameterName(): string
    {
        return 'max_tokens';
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

        $this->debugLogger->logRequest($this->getProviderCode(), $payload);

        $body = $this->json->serialize($payload);
        $curl = $this->curlFactory->create();
        $curl->setOption(CURLOPT_TIMEOUT, $this->configuration->getTimeout());
        $curl->addHeader('Authorization', 'Bearer ' . $apiKey);
        $curl->addHeader('content-type', 'application/json');

        try {
            $curl->post($this->getApiUrl(), $body);
        } catch (\Throwable $exception) {
            $this->logger->error(
                sprintf('Smart Cart %s AI request failed: %s', $this->getProviderCode(), $exception->getMessage()),
                ['exception' => $exception]
            );

            throw new \Magento\Framework\Exception\LocalizedException(
                __('The AI service could not be reached. Please try again later.'),
                $exception
            );
        }

        $this->debugLogger->logResponse($this->getProviderCode(), $curl->getStatus(), $curl->getBody());

        if ($curl->getStatus() !== 200) {
            $this->logger->error(
                sprintf('Smart Cart %s AI request returned status %d', $this->getProviderCode(), $curl->getStatus()),
                ['body' => $curl->getBody()]
            );

            throw new \Magento\Framework\Exception\LocalizedException(
                __('The AI service returned an unexpected response. Please try again later.')
            );
        }

        return $this->lineItemJsonParser->parse($this->extractText($curl->getBody()));
    }

    protected function buildPayload(\MageSuite\SmartCart\Model\Data\UploadedFile $file): array
    {
        $content = $this->buildImageContentBlocks($file);
        $content[] = ['type' => 'text', 'text' => $this->promptBuilder->build()];

        return [
            'model' => $this->providerConfiguration->getModel(),
            $this->getMaxTokensParameterName() => $this->configuration->getMaxTokens(),
            'messages' => [
                ['role' => 'user', 'content' => $content],
            ],
        ];
    }

    protected function buildImageContentBlocks(\MageSuite\SmartCart\Model\Data\UploadedFile $file): array
    {
        $maxDimension = $this->configuration->getImageMaxDimension();

        if ($file->isPdf()) {
            $images = $this->pdfRasterizer->rasterize(
                $file->getContents(),
                $this->configuration->getPdfResolution(),
                $maxDimension
            );

            return array_map(
                fn (string $image): array => $this->buildImageContentBlock('image/png', $image),
                $images
            );
        }

        $image = base64_encode($this->imageResizer->resize($file->getContents(), $maxDimension));

        return [$this->buildImageContentBlock($file->getMimeType(), $image)];
    }

    protected function buildImageContentBlock(string $mimeType, string $base64Image): array
    {
        return [
            'type' => 'image_url',
            'image_url' => ['url' => sprintf('data:%s;base64,%s', $mimeType, $base64Image)],
        ];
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
            $message = is_array($payload['error']) ? ($payload['error']['message'] ?? 'unknown') : (string) $payload['error'];

            throw new \Magento\Framework\Exception\LocalizedException(
                __('The AI provider returned an error: %1', $message)
            );
        }

        return (string) ($payload['choices'][0]['message']['content'] ?? '');
    }
}
