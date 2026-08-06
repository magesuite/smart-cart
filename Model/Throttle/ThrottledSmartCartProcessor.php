<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Throttle;

class ThrottledSmartCartProcessor implements \MageSuite\SmartCart\Api\SmartCartProcessorInterface
{
    public function __construct(
        protected \MageSuite\SmartCart\Model\SmartCartProcessor $processor,
        protected \MageSuite\SmartCart\Model\Throttle\RequestThrottle $requestThrottle
    ) {
    }

    public function process(\MageSuite\SmartCart\Model\Data\UploadedFile $file): array
    {
        $slot = $this->requestThrottle->acquire();

        try {
            return $this->processor->process($file);
        } finally {
            $this->requestThrottle->release($slot);
        }
    }
}
