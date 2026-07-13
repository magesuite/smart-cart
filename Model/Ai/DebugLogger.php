<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Ai;

class DebugLogger
{
    public const MAX_VALUE_LENGTH = 4096;

    public function __construct(
        protected \MageSuite\SmartCart\Helper\Configuration $configuration,
        protected \Psr\Log\LoggerInterface $logger
    ) {
    }

    public function logRequest(string $provider, array $payload): void
    {
        if (!$this->configuration->isDebugEnabled()) {
            return;
        }

        $this->logger->info(
            sprintf('%s request', $provider),
            ['payload' => $this->redact($payload)]
        );
    }

    public function logResponse(string $provider, int $status, string $body): void
    {
        if (!$this->configuration->isDebugEnabled()) {
            return;
        }

        $this->logger->info(
            sprintf('%s response (HTTP %d)', $provider, $status),
            ['body' => $body]
        );
    }

    /**
     * Replaces oversized values (base64 images/documents) with a short marker so the log stays readable.
     */
    protected function redact(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->redact($value);

                continue;
            }

            if (is_string($value) && strlen($value) > self::MAX_VALUE_LENGTH) {
                $data[$key] = sprintf('[omitted %d chars]', strlen($value));
            }
        }

        return $data;
    }
}
