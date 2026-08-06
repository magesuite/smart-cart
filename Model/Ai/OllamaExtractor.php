<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Ai;

class OllamaExtractor implements \MageSuite\SmartCart\Api\AiExtractorInterface
{
    protected const string CHAT_PATH = '/api/chat';

    public function __construct(
        protected \Magento\Framework\HTTP\Client\CurlFactory $curlFactory,
        protected \Magento\Framework\Serialize\Serializer\Json $json,
        protected \MageSuite\SmartCart\Helper\Configuration $configuration,
        protected \MageSuite\SmartCart\Helper\Configuration\Providers\LocalConfiguration $providerConfiguration,
        protected \MageSuite\SmartCart\Model\Ai\PromptBuilder $promptBuilder,
        protected \MageSuite\SmartCart\Model\Ai\LineItemJsonParser $lineItemJsonParser,
        protected \MageSuite\SmartCart\Model\Ai\PdfRasterizer $pdfRasterizer,
        protected \MageSuite\SmartCart\Model\Ai\ImageResizer $imageResizer,
        protected \MageSuite\SmartCart\Model\Ai\DebugLogger $debugLogger,
        protected \Psr\Log\LoggerInterface $logger
    ) {
    }

    public function extract(\MageSuite\SmartCart\Model\Data\UploadedFile $file): array
    {
        $endpoint = $this->providerConfiguration->getEndpoint();
        $model = $this->providerConfiguration->getModel();

        if ($endpoint === '' || $model === '') {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('Smart Cart self-hosted AI is not configured. Please set the endpoint and model.')
            );
        }

        $images = $this->buildImages($file);
        $payload = $this->buildPayload($model, $images);

        $this->debugLogger->logRequest('ollama', $payload);

        $body = $this->json->serialize($payload);

        $curl = $this->curlFactory->create();
        $curl->setOption(CURLOPT_TIMEOUT, $this->configuration->getTimeout());
        $curl->addHeader('content-type', 'application/json');

        try {
            $curl->post($endpoint . self::CHAT_PATH, $body);
        } catch (\Throwable $exception) {
            $this->logger->error('Smart Cart self-hosted AI request failed: ' . $exception->getMessage(), ['exception' => $exception]);

            throw new \Magento\Framework\Exception\LocalizedException(
                __('The self-hosted AI service could not be reached. Please check the endpoint.'),
                $exception
            );
        }

        $this->debugLogger->logResponse('ollama', $curl->getStatus(), $curl->getBody());

        if ($curl->getStatus() !== 200) {
            $this->logger->error('Smart Cart self-hosted AI returned status ' . $curl->getStatus(), ['body' => $curl->getBody()]);

            throw new \Magento\Framework\Exception\LocalizedException(
                __('The self-hosted AI service returned an unexpected response.')
            );
        }

        return $this->lineItemJsonParser->parse($this->extractText($curl->getBody()));
    }

    protected function buildImages(\MageSuite\SmartCart\Model\Data\UploadedFile $file): array
    {
        $maxDimension = $this->configuration->getImageMaxDimension();

        if ($file->isPdf()) {
            return $this->pdfRasterizer->rasterize(
                $file->getContents(),
                $this->configuration->getPdfResolution(),
                $maxDimension
            );
        }

        return [base64_encode($this->imageResizer->resize($file->getContents(), $maxDimension))];
    }

    protected function buildPayload(string $model, array $images): array
    {
        return [
            'model' => $model,
            'stream' => false,
            'format' => 'json',
            'keep_alive' => $this->providerConfiguration->getKeepAlive(),
            'options' => ['num_ctx' => $this->providerConfiguration->getNumCtx()],
            'messages' => [
                [
                    'role' => 'user',
                    'content' => $this->promptBuilder->build(),
                    'images' => $images,
                ],
            ],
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
                __('The self-hosted AI returned an error: %1', $message)
            );
        }

        return (string) ($payload['message']['content'] ?? '');
    }
}
