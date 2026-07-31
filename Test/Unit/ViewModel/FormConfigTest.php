<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Unit\ViewModel;

class FormConfigTest extends \PHPUnit\Framework\TestCase
{
    protected \MageSuite\SmartCart\Helper\Configuration $configuration;
    protected \MageSuite\SmartCart\ViewModel\FormConfig $formConfig;

    protected function setUp(): void
    {
        $this->configuration = $this->createMock(\MageSuite\SmartCart\Helper\Configuration::class);

        $this->formConfig = new \MageSuite\SmartCart\ViewModel\FormConfig(
            $this->createMock(\Magento\Framework\Data\Form\FormKey::class),
            $this->createMock(\Magento\Framework\UrlInterface::class),
            $this->configuration,
            $this->createMock(\Magento\Framework\View\LayoutInterface::class)
        );
    }

    public function testCameraCaptureSupportedWhenJpegAllowed(): void
    {
        $this->configuration->method('getAllowedExtensions')->willReturn(['pdf', 'jpeg']);

        $this->assertTrue($this->formConfig->isCameraCaptureSupported());
        $this->assertSame('.jpeg', $this->formConfig->getCameraAcceptAttribute());
    }

    public function testCameraCaptureNotSupportedWhenOnlyNonCameraImageFormatsAllowed(): void
    {
        // "png" is an allowed upload format, but a phone camera always captures JPEG, so
        // offering "take a photo" here would hand the server a file type it will reject.
        $this->configuration->method('getAllowedExtensions')->willReturn(['pdf', 'png']);

        $this->assertFalse($this->formConfig->isCameraCaptureSupported());
        $this->assertSame('', $this->formConfig->getCameraAcceptAttribute());
    }

    public function testCameraAcceptAttributeIncludesBothJpgAndJpegWhenBothAllowed(): void
    {
        $this->configuration->method('getAllowedExtensions')->willReturn(['jpg', 'jpeg', 'png']);

        $this->assertSame('.jpg,.jpeg', $this->formConfig->getCameraAcceptAttribute());
    }
}
