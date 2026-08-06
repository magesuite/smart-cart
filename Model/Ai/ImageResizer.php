<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Ai;

class ImageResizer
{
    public function __construct(
        protected \Psr\Log\LoggerInterface $logger
    ) {
    }

    public function resize(string $imageContents, int $maxDimension): string
    {
        if ($maxDimension <= 0 || !class_exists(\Imagick::class)) {
            return $imageContents;
        }

        try {
            $image = new \Imagick();
            $image->readImageBlob($imageContents);

            if ($image->getImageWidth() <= $maxDimension && $image->getImageHeight() <= $maxDimension) {
                $image->clear();

                return $imageContents;
            }

            $image->resizeImage($maxDimension, $maxDimension, \Imagick::FILTER_LANCZOS, 1, true);
            $image->setImageCompressionQuality(85);

            $resized = $image->getImageBlob();
            $image->clear();

            return $resized;
        } catch (\Throwable $exception) {
            $this->logger->warning(
                'Smart Cart image resize failed, sending original image: ' . $exception->getMessage(),
                ['exception' => $exception]
            );

            return $imageContents;
        }
    }
}
