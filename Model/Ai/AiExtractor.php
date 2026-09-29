<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Ai;

class AiExtractor implements \MageSuite\SmartCart\Api\AiExtractorInterface
{
    public function __construct(
        protected \MageSuite\AiCore\Model\Client\ClientProvider $clientProvider,
        protected \MageSuite\AiCore\Api\Data\RequestInterfaceFactory $requestFactory,
        protected \MageSuite\AiCore\Model\Request\ContentPartBuilder $contentPartBuilder,
        protected \MageSuite\SmartCart\Helper\Configuration $configuration,
        protected \MageSuite\SmartCart\Model\Ai\PromptBuilder $promptBuilder,
        protected \MageSuite\SmartCart\Model\Ai\DocumentContentBuilder $documentContentBuilder,
        protected \MageSuite\SmartCart\Model\Ai\LineItemJsonParser $lineItemJsonParser,
        protected \Psr\Log\LoggerInterface $debugLogger
    ) {
    }

    public function extract(\MageSuite\SmartCart\Model\Data\UploadedFile $file): array
    {
        $client = $this->clientProvider->getClient($this->configuration->getProvider());
        $response = $client->send($this->buildRequest($file, $client->supportsPdf()));

        return $this->lineItemJsonParser->parse($response->getText());
    }

    /**
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    protected function buildRequest(
        \MageSuite\SmartCart\Model\Data\UploadedFile $file,
        bool $isPdfSupported
    ): \MageSuite\AiCore\Api\Data\RequestInterface {
        $contentParts = $this->documentContentBuilder->buildContentParts($file, $isPdfSupported);
        $contentParts[] = $this->contentPartBuilder->buildText($this->promptBuilder->build());

        return $this->requestFactory->create(['data' => [
            \MageSuite\AiCore\Api\Data\RequestInterface::CONTENT_PARTS => $contentParts,
            \MageSuite\AiCore\Api\Data\RequestInterface::JSON_MODE => true,
            \MageSuite\AiCore\Api\Data\RequestInterface::MODEL => $this->configuration->getModel(),
            \MageSuite\AiCore\Api\Data\RequestInterface::MAX_TOKENS => $this->configuration->getMaxTokens(),
            \MageSuite\AiCore\Api\Data\RequestInterface::TIMEOUT => $this->configuration->getTimeout(),
            \MageSuite\AiCore\Api\Data\RequestInterface::DEBUG_LOGGER => $this->configuration->isDebugEnabled() ? $this->debugLogger : null,
        ]]);
    }
}
