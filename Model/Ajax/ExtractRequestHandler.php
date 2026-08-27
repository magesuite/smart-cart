<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Ajax;

class ExtractRequestHandler
{
    public function __construct(
        protected \MageSuite\SmartCart\Model\Ajax\ExtractionResultBuilder $extractionResultBuilder,
        protected \MageSuite\SmartCart\Model\Backpressure\UploadBackpressureGuard $backpressureGuard,
        protected \Psr\Log\LoggerInterface $logger
    ) {
    }

    public function handle(
        \Magento\Framework\App\RequestInterface $request,
        \Magento\Framework\App\ActionInterface $action,
        \Magento\Framework\Controller\Result\Json $result
    ): \Magento\Framework\Controller\Result\Json {
        try {
            $this->backpressureGuard->guard($action);

            $payload = $this->extractionResultBuilder->build($request);
            $payload['success'] = true;

            if (empty($payload['items'])) {
                $payload['message'] = (string) __(
                    'We could not match any products from your file. Please try a clearer file.'
                );
            }

            return $result->setData($payload);
        } catch (\Magento\Framework\App\Backpressure\BackpressureExceededException $exception) {
            $result->setHttpResponseCode(429);

            return $result->setData([
                'success' => false,
                'message' => (string) __('Too many requests. Please wait a moment and try again.'),
            ]);
        } catch (\MageSuite\SmartCart\Model\Throttle\ThrottleLimitExceededException $exception) {
            $result->setHttpResponseCode(429);

            return $result->setData(['success' => false, 'message' => $exception->getMessage()]);
        } catch (\Magento\Framework\Exception\LocalizedException $exception) {
            return $result->setData(['success' => false, 'message' => $exception->getMessage()]);
        } catch (\Throwable $exception) {
            $this->logger->error('Smart Cart extract failed: ' . $exception->getMessage(), ['exception' => $exception]);

            return $result->setData([
                'success' => false,
                'message' => (string) __('Sorry, we could not process your file. Please try again.'),
            ]);
        }
    }
}
