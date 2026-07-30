<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Ai;

class PdfRasterizer
{
    public const MAX_PAGES = 15;

    public function __construct(
        protected \MageSuite\SmartCart\Model\Ai\ImageResizer $imageResizer,
        protected \Magento\Framework\Filesystem\Driver\File $file
    ) {
    }

    /**
     * Rasterizes a PDF into base64-encoded PNG images, one per page.
     * Requires the Imagick extension with a working Ghostscript delegate.
     *
     * @param string $pdfContents Raw PDF bytes.
     * @param int $resolution Rasterization DPI.
     * @param int $maxDimension Downscale each page so neither side exceeds this many pixels.
     * @return string[] Base64-encoded PNG images.
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function rasterize(string $pdfContents, int $resolution, int $maxDimension): array
    {
        if (!class_exists(\Imagick::class)) {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('PDF support requires the PHP Imagick extension with Ghostscript.')
            );
        }

        $tempFile = sys_get_temp_dir() . '/smartcart_' . bin2hex(random_bytes(16)) . '.pdf';
        $this->file->filePutContents($tempFile, $pdfContents);

        try {
            return $this->rasterizePages($tempFile, $resolution, $maxDimension);
        } finally {
            $this->file->deleteFile($tempFile);
        }
    }

    /**
     * Reads only the first self::MAX_PAGES pages via Imagick's page-range syntax, so Ghostscript
     * rasterizes at most that many pages instead of the whole document before the limit is enforced.
     */
    protected function rasterizePages(string $tempFile, int $resolution, int $maxDimension): array
    {
        $document = new \Imagick();
        $document->setResolution($resolution, $resolution);

        try {
            $document->readImage($tempFile . '[0-' . (self::MAX_PAGES - 1) . ']');
        } catch (\ImagickException $exception) {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('The PDF could not be read. Please ensure Ghostscript is installed, or upload an image instead.'),
                $exception
            );
        }

        $images = [];
        $pageNumber = 0;

        foreach ($document as $page) {
            if ($pageNumber >= self::MAX_PAGES) {
                break;
            }

            $page->setImageBackgroundColor('white');
            $page->setImageAlphaChannel(\Imagick::ALPHACHANNEL_REMOVE);
            $page->setImageFormat('png');
            $images[] = base64_encode($this->imageResizer->resize($page->getImageBlob(), $maxDimension));
            $pageNumber++;
        }

        $document->clear();

        if (empty($images)) {
            throw new \Magento\Framework\Exception\LocalizedException(__('The PDF appears to be empty.'));
        }

        return $images;
    }
}
