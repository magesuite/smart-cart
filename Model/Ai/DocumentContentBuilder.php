<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Ai;

class DocumentContentBuilder
{
    protected const string RASTERIZED_PAGE_MIME_TYPE = 'image/png';

    public function __construct(
        protected \MageSuite\SmartCart\Model\Ai\PdfRasterizer $pdfRasterizer,
        protected \MageSuite\SmartCart\Model\Ai\ImageResizer $imageResizer,
        protected \MageSuite\SmartCart\Model\Ai\SpreadsheetToTextConverter $spreadsheetToTextConverter,
        protected \MageSuite\AiCore\Model\Request\ContentPartBuilder $contentPartBuilder,
        protected \MageSuite\SmartCart\Helper\Configuration $configuration
    ) {
    }

    /**
     * @return \MageSuite\AiCore\Model\Data\ContentPart[]
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function buildContentParts(\MageSuite\SmartCart\Model\Data\UploadedFile $file, bool $isPdfSupported): array
    {
        if ($file->isSpreadsheet()) {
            return [$this->contentPartBuilder->buildText($this->spreadsheetToTextConverter->convert($file))];
        }

        if ($file->isPdf()) {
            return $isPdfSupported
                ? [$this->contentPartBuilder->buildPdf($file->getBase64Contents())]
                : $this->buildRasterizedPdfParts($file);
        }

        $resizedImage = $this->imageResizer->resize($file->getContents(), $this->configuration->getImageMaxDimension());

        return [$this->contentPartBuilder->buildImage($file->getMimeType(), base64_encode($resizedImage))];
    }

    /**
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    protected function buildRasterizedPdfParts(\MageSuite\SmartCart\Model\Data\UploadedFile $file): array
    {
        $pages = $this->pdfRasterizer->rasterize(
            $file->getContents(),
            $this->configuration->getPdfResolution(),
            $this->configuration->getImageMaxDimension()
        );

        return array_map(
            fn (string $base64Page): \MageSuite\AiCore\Model\Data\ContentPart
                => $this->contentPartBuilder->buildImage(self::RASTERIZED_PAGE_MIME_TYPE, $base64Page),
            $pages
        );
    }
}
