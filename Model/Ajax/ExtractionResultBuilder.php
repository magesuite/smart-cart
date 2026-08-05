<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Ajax;

class ExtractionResultBuilder
{
    public function __construct(
        protected \MageSuite\SmartCart\Model\File\UploadedFileReader $uploadedFileReader,
        protected \MageSuite\SmartCart\Api\SmartCartProcessorInterface $smartCartProcessor,
        protected \MageSuite\SmartCart\Model\Ajax\MatchResultPresenter $matchResultPresenter
    ) {
    }

    public function build(\Magento\Framework\App\RequestInterface $request): array
    {
        $file = $this->uploadedFileReader->read(
            (array) $request->getFiles(\MageSuite\SmartCart\Controller\Upload\Index::FILE_FIELD)
        );

        return $this->matchResultPresenter->present($this->smartCartProcessor->process($file));
    }
}
