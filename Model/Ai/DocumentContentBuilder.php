<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Ai;

/**
 * Turns an uploaded file into the raw content an AI provider can read: base64-encoded, size-capped
 * images (rasterizing a PDF page-by-page first) or, for a spreadsheet, a text table. Shared by the
 * extractors so PDF/image handling isn't duplicated across each of them.
 */
class DocumentContentBuilder
{
    public function __construct(
        protected \MageSuite\SmartCart\Model\Ai\PdfRasterizer $pdfRasterizer,
        protected \MageSuite\SmartCart\Model\Ai\ImageResizer $imageResizer,
        protected \MageSuite\SmartCart\Model\Ai\SpreadsheetToTextConverter $spreadsheetToTextConverter,
        protected \MageSuite\SmartCart\Helper\Configuration $configuration
    ) {
    }

    public function buildSpreadsheetText(\MageSuite\SmartCart\Model\Data\UploadedFile $file): string
    {
        return $this->spreadsheetToTextConverter->convert($file);
    }

    public function buildBase64Images(\MageSuite\SmartCart\Model\Data\UploadedFile $file): array
    {
        $maxDimension = $this->configuration->getImageMaxDimension();

        if ($file->isPdf()) {
            return $this->pdfRasterizer->rasterize(
                $file->getContents(),
                $this->configuration->getPdfResolution(),
                $maxDimension
            );
        }

        return [base64_encode($this->imageResizer->resize($file->getContents(), $maxDimension))];
    }
}
