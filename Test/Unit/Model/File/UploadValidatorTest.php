<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Unit\Model\File;

class UploadValidatorTest extends \PHPUnit\Framework\TestCase
{
    protected \MageSuite\SmartCart\Model\File\UploadValidator $validator;

    protected function setUp(): void
    {
        $configuration = $this->createMock(\MageSuite\SmartCart\Helper\Configuration::class);
        $configuration->method('getAllowedExtensions')->willReturn(['pdf', 'png', 'jpg']);
        $configuration->method('getMaxFileSizeBytes')->willReturn(1048576);

        $this->validator = new \MageSuite\SmartCart\Model\File\UploadValidator(
            $configuration,
            new \Magento\Framework\Filesystem\Io\File()
        );
    }

    public function testAcceptsValidFile(): void
    {
        $this->validator->validate($this->file(['name' => 'invoice.pdf', 'size' => 2048]));

        $this->addToAssertionCount(1);
    }

    public function testRejectsMissingFile(): void
    {
        $this->expectException(\Magento\Framework\Exception\LocalizedException::class);

        $this->validator->validate(['tmp_name' => '', 'error' => UPLOAD_ERR_NO_FILE]);
    }

    public function testReportsServerSizeLimitWhenPhpRejectsUpload(): void
    {
        $this->expectException(\Magento\Framework\Exception\LocalizedException::class);
        $this->expectExceptionMessageMatches('/exceeds the server upload limit/');

        $this->validator->validate([
            'name' => 'invoice.pdf',
            'tmp_name' => '',
            'error' => UPLOAD_ERR_INI_SIZE,
            'size' => 0,
        ]);
    }

    public function testRejectsDisallowedExtension(): void
    {
        $this->expectException(\Magento\Framework\Exception\LocalizedException::class);

        $this->validator->validate($this->file(['name' => 'malware.exe', 'size' => 2048]));
    }

    public function testRejectsOversizedFile(): void
    {
        $this->expectException(\Magento\Framework\Exception\LocalizedException::class);

        $this->validator->validate($this->file(['name' => 'invoice.pdf', 'size' => 2097152]));
    }

    protected function file(array $overrides): array
    {
        return array_merge(
            ['tmp_name' => '/tmp/php-upload', 'error' => UPLOAD_ERR_OK, 'name' => 'file.pdf', 'size' => 1024],
            $overrides
        );
    }
}
