<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Ai;

class AiExtractorProvider implements \MageSuite\SmartCart\Api\AiExtractorInterface
{
    /**
     * @param \MageSuite\SmartCart\Helper\Configuration $configuration
     * @param \MageSuite\SmartCart\Api\AiExtractorInterface[] $extractors Keyed by provider code.
     */
    public function __construct(
        protected \MageSuite\SmartCart\Helper\Configuration $configuration,
        protected array $extractors = []
    ) {
    }

    public function extract(\MageSuite\SmartCart\Model\Data\UploadedFile $file): array
    {
        return $this->resolveExtractor()->extract($file);
    }

    protected function resolveExtractor(): \MageSuite\SmartCart\Api\AiExtractorInterface
    {
        $provider = $this->configuration->getProvider();
        $extractor = $this->extractors[$provider] ?? null;

        if (!$extractor instanceof \MageSuite\SmartCart\Api\AiExtractorInterface) {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('The configured Smart Cart AI provider "%1" is not available.', $provider)
            );
        }

        return $extractor;
    }
}
