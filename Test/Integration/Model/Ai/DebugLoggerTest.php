<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Integration\Model\Ai;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
class DebugLoggerTest extends \PHPUnit\Framework\TestCase
{
    protected \Magento\Framework\ObjectManagerInterface $objectManager;
    protected string $logFile;

    protected function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();

        // Magento\Framework\Logger\Handler\Base resolves the file against the BP constant, not DirectoryList.
        $this->logFile = BP . '/var/log/smartcart_ai.log';

        $this->removeLogFile();
    }

    protected function tearDown(): void
    {
        $this->removeLogFile();
    }

    protected function removeLogFile(): void
    {
        if (is_file($this->logFile)) {
            unlink($this->logFile);
        }
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/ai/debug', '1', 'store', 'default')]
    public function testLogsRedactedRequestWhenDebugEnabled(): void
    {
        $this->assertTrue(
            $this->objectManager->get(\MageSuite\SmartCart\Helper\Configuration::class)->isDebugEnabled(),
            'Debug flag did not resolve to true under store/default scope.'
        );

        $debugLogger = $this->objectManager->create(\MageSuite\SmartCart\Model\Ai\DebugLogger::class);
        $base64Image = str_repeat('A', \MageSuite\SmartCart\Model\Ai\DebugLogger::MAX_VALUE_LENGTH + 1);

        $debugLogger->logRequest('ollama', ['model' => 'llava', 'messages' => [['images' => [$base64Image]]]]);

        $contents = (string) file_get_contents($this->logFile);

        $this->assertStringContainsString('ollama request', $contents);
        $this->assertStringContainsString('[omitted', $contents);
        $this->assertStringNotContainsString($base64Image, $contents);
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/ai/debug', '1', 'store', 'default')]
    public function testRedactsSmallImagePayloadRegardlessOfLength(): void
    {
        $debugLogger = $this->objectManager->create(\MageSuite\SmartCart\Model\Ai\DebugLogger::class);
        $smallBase64Image = 'shortimagedata';

        $debugLogger->logRequest('ollama', ['model' => 'llava', 'messages' => [['images' => [$smallBase64Image]]]]);

        $contents = (string) file_get_contents($this->logFile);

        $this->assertStringContainsString('[omitted', $contents);
        $this->assertStringNotContainsString($smallBase64Image, $contents);
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/ai/debug', '1', 'store', 'default')]
    public function testRedactsSmallAnthropicDataFieldRegardlessOfLength(): void
    {
        $debugLogger = $this->objectManager->create(\MageSuite\SmartCart\Model\Ai\DebugLogger::class);
        $smallBase64Document = 'shortdocdata';

        $debugLogger->logRequest('anthropic', [
            'messages' => [['content' => [['type' => 'image', 'source' => ['data' => $smallBase64Document]]]]],
        ]);

        $contents = (string) file_get_contents($this->logFile);

        $this->assertStringContainsString('[omitted', $contents);
        $this->assertStringNotContainsString($smallBase64Document, $contents);
    }

    #[\Magento\TestFramework\Fixture\Config('smartcart/ai/debug', '1', 'store', 'default')]
    public function testLogsResponseIncludingNonSuccessStatus(): void
    {
        $debugLogger = $this->objectManager->create(\MageSuite\SmartCart\Model\Ai\DebugLogger::class);

        $debugLogger->logResponse('ollama', 500, '{"error":"model not found"}');

        $contents = (string) file_get_contents($this->logFile);

        $this->assertStringContainsString('ollama response (HTTP 500)', $contents);
        $this->assertStringContainsString('model not found', $contents);
    }

    public function testDoesNotLogWhenDebugDisabled(): void
    {
        $debugLogger = $this->objectManager->create(\MageSuite\SmartCart\Model\Ai\DebugLogger::class);

        $debugLogger->logResponse('ollama', 500, 'error body');

        $this->assertFileDoesNotExist($this->logFile);
    }
}
