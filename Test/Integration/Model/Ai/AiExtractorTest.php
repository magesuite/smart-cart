<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Integration\Model\Ai;

class AiExtractorTest extends \PHPUnit\Framework\TestCase
{
    protected const string ITEMS_OUTPUT = '{"items":[{"sku":"ABC-1","name":"Widget","quantity":2}]}';

    protected \Magento\Framework\ObjectManagerInterface $objectManager;
    protected ?\MageSuite\AiCore\Api\Data\RequestInterface $sentRequest = null;

    protected function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/general/provider', 'anthropic', 'store', 'default')]
    public function testPdfIsSentAsDocumentWhenProviderReadsPdf(): void
    {
        $items = $this->createExtractor($this->createClient(true))
            ->extract($this->createFile('%PDF-1.4', 'application/pdf', 'pdf'));

        $contentParts = $this->sentRequest->getContentParts();
        $this->assertCount(2, $contentParts);
        $this->assertTrue($contentParts[0]->isPdf());
        $this->assertSame(base64_encode('%PDF-1.4'), $contentParts[0]->getBase64Data());
        $this->assertTrue($contentParts[1]->isText());
        $this->assertTrue($this->sentRequest->isJsonMode());
        $this->assertSame('ABC-1', $items[0]->getSku());
        $this->assertSame(2.0, $items[0]->getQuantity());
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/general/provider', 'openai', 'store', 'default')]
    public function testPdfIsSentAsPageImagesWhenProviderCannotReadPdf(): void
    {
        $pdfRasterizer = $this->createMock(\MageSuite\SmartCart\Model\Ai\PdfRasterizer::class);
        $pdfRasterizer->method('rasterize')->willReturn(['cGFnZTE=', 'cGFnZTI=']);
        $documentContentBuilder = $this->objectManager->create(\MageSuite\SmartCart\Model\Ai\DocumentContentBuilder::class, [
            'pdfRasterizer' => $pdfRasterizer,
        ]);

        $this->createExtractor($this->createClient(false), ['documentContentBuilder' => $documentContentBuilder])
            ->extract($this->createFile('%PDF-1.4', 'application/pdf', 'pdf'));

        $contentParts = $this->sentRequest->getContentParts();
        $this->assertCount(3, $contentParts);
        $this->assertTrue($contentParts[0]->isImage());
        $this->assertSame('image/png', $contentParts[0]->getMimeType());
        $this->assertSame('cGFnZTI=', $contentParts[1]->getBase64Data());
        $this->assertTrue($contentParts[2]->isText());
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/general/provider', 'local', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('smartcart/general/model', 'qwen2.5vl:32b', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('smartcart/extraction/max_tokens', '2048', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('smartcart/extraction/timeout', '45', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('smartcart/extraction/debug', '0', 'store', 'default')]
    public function testSpreadsheetIsSentAsTextBeforePromptWithSmartCartSettings(): void
    {
        $this->createExtractor($this->createClient(false))
            ->extract($this->createFile("sku,qty\nABC-1,2\n", 'text/csv', 'csv'));

        $contentParts = $this->sentRequest->getContentParts();
        $this->assertCount(2, $contentParts);
        $this->assertStringContainsString('ABC-1', $contentParts[0]->getText());
        $this->assertStringContainsString('order-entry assistant', $contentParts[1]->getText());
        $this->assertSame('qwen2.5vl:32b', $this->sentRequest->getModel());
        $this->assertSame(2048, $this->sentRequest->getMaxTokens());
        $this->assertSame(45, $this->sentRequest->getTimeout());
        $this->assertNull($this->sentRequest->getDebugLogger());
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/general/provider', 'anthropic', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('smartcart/extraction/debug', '1', 'store', 'default')]
    public function testSmartCartDebugLoggerIsPassedWhenDebugIsEnabled(): void
    {
        $debugLogger = $this->createMock(\Psr\Log\LoggerInterface::class);

        $this->createExtractor($this->createClient(true), ['debugLogger' => $debugLogger])
            ->extract($this->createFile('%PDF-1.4', 'application/pdf', 'pdf'));

        $this->assertSame($debugLogger, $this->sentRequest->getDebugLogger());
    }

    protected function createClient(bool $isPdfSupported): \MageSuite\AiCore\Api\ClientInterface
    {
        $client = $this->createMock(\MageSuite\AiCore\Api\ClientInterface::class);
        $client->method('supportsPdf')->willReturn($isPdfSupported);
        $client->method('send')->willReturnCallback(
            function (\MageSuite\AiCore\Api\Data\RequestInterface $request): \MageSuite\AiCore\Model\Data\Response {
                $this->sentRequest = $request;

                return $this->objectManager->create(\MageSuite\AiCore\Model\Data\Response::class, ['data' => [
                    \MageSuite\AiCore\Model\Data\Response::TEXT => self::ITEMS_OUTPUT,
                ]]);
            }
        );

        return $client;
    }

    protected function createExtractor(
        \MageSuite\AiCore\Api\ClientInterface $client,
        array $arguments = []
    ): \MageSuite\SmartCart\Model\Ai\AiExtractor {
        $clientProvider = $this->createMock(\MageSuite\AiCore\Model\Client\ClientProvider::class);
        $clientProvider->method('getClient')->willReturn($client);

        return $this->objectManager->create(
            \MageSuite\SmartCart\Model\Ai\AiExtractor::class,
            array_merge(['clientProvider' => $clientProvider], $arguments)
        );
    }

    protected function createFile(string $contents, string $mimeType, string $extension): \MageSuite\SmartCart\Model\Data\UploadedFile
    {
        return new \MageSuite\SmartCart\Model\Data\UploadedFile($contents, $mimeType, $extension, sprintf('order.%s', $extension));
    }
}
