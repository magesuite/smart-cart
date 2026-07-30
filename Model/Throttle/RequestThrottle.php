<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Throttle;

class RequestThrottle
{
    protected const CACHE_TAG = 'smartcart_throttle';

    public function __construct(
        protected \Magento\Framework\App\CacheInterface $cache,
        protected \Magento\Framework\Lock\LockManagerInterface $lockManager,
        protected \Magento\Framework\HTTP\PhpEnvironment\RemoteAddress $remoteAddress,
        protected \MageSuite\SmartCart\Helper\Configuration $configuration
    ) {
    }

    /**
     * Enforces a per-IP request rate limit and a store-wide concurrency cap, so anonymous
     * visitors cannot exhaust AI provider budgets or PHP/rasterization workers by spamming
     * requests from one source or by fanning out across many guest sessions at once.
     *
     * @throws ThrottleLimitExceededException
     */
    public function acquire(): string
    {
        $this->assertRateLimitNotExceeded();

        return $this->acquireConcurrencySlot();
    }

    public function release(string $slot): void
    {
        $this->lockManager->unlock($slot);
    }

    protected function assertRateLimitNotExceeded(): void
    {
        $maxRequests = $this->configuration->getMaxRequestsPerMinute();

        if ($maxRequests <= 0) {
            return;
        }

        $identityHash = sha1((string) $this->remoteAddress->getRemoteAddress());
        $lockName = 'smartcart_throttle_lock_' . $identityHash;

        if (!$this->lockManager->lock($lockName, 5)) {
            throw new ThrottleLimitExceededException(__('Too many requests. Please wait a moment and try again.'));
        }

        try {
            $this->registerRequest($identityHash, $maxRequests);
        } finally {
            $this->lockManager->unlock($lockName);
        }
    }

    protected function registerRequest(string $identityHash, int $maxRequests): void
    {
        $cacheKey = 'smartcart_throttle_count_' . $identityHash . '_' . intdiv(time(), 60);
        $count = (int) $this->cache->load($cacheKey);

        if ($count >= $maxRequests) {
            throw new ThrottleLimitExceededException(__('Too many requests. Please wait a moment and try again.'));
        }

        $this->cache->save((string) ($count + 1), $cacheKey, [self::CACHE_TAG], 60);
    }

    protected function acquireConcurrencySlot(): string
    {
        $maxConcurrent = $this->configuration->getMaxConcurrentExtractions();

        for ($slot = 0; $slot < $maxConcurrent; $slot++) {
            $lockName = 'smartcart_extraction_slot_' . $slot;

            if ($this->lockManager->lock($lockName, 0)) {
                return $lockName;
            }
        }

        throw new ThrottleLimitExceededException(
            __('Our file processing is currently busy. Please try again in a moment.')
        );
    }
}
