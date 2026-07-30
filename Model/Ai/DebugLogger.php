<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Ai;

class DebugLogger
{
    public const MAX_VALUE_LENGTH = 4096;
    public const REDACTED_KEYS = ['images', 'data'];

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
     * Replaces known image/document payload fields (regardless of size) and any other oversized
     * values with a short marker so the log stays readable and never persists uploaded file contents.
     */
    protected function redact(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && in_array($key, self::REDACTED_KEYS, true)) {
                $data[$key] = $this->redactValue($value);

                continue;
            }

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

    protected function redactValue(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(fn (mixed $item): mixed => $this->redactValue($item), $value);
        }

        if (is_string($value)) {
            return sprintf('[omitted %d chars]', strlen($value));
        }

        return $value;
    }
}
