<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Upload;

class UploadedFileProcessor
{
    public function __construct(
        protected \MageSuite\SmartCart\Model\File\UploadedFileReader $uploadedFileReader,
        protected \MageSuite\SmartCart\Api\SmartCartProcessorInterface $smartCartProcessor,
        protected \MageSuite\SmartCart\Model\Cart\CartFiller $cartFiller
    ) {
    }

    public function process(array $files): \MageSuite\SmartCart\Model\Data\FillSummary
    {
        $file = $this->uploadedFileReader->read($files);
        $matchResults = $this->smartCartProcessor->process($file);

        return $this->cartFiller->fill($matchResults);
    }
}
