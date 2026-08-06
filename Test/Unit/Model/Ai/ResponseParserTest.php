<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Unit\Model\Ai;

class ResponseParserTest extends \PHPUnit\Framework\TestCase
{
    protected \MageSuite\SmartCart\Model\Ai\ResponseParser $parser;

    protected function setUp(): void
    {
        $lineItemFactory = $this->createMock(\MageSuite\SmartCart\Model\Data\LineItemFactory::class);
        $lineItemFactory->method('create')->willReturnCallback(
            static fn (): \MageSuite\SmartCart\Model\Data\LineItem => new \MageSuite\SmartCart\Model\Data\LineItem()
        );

        $json = new \Magento\Framework\Serialize\Serializer\Json();
        $lineItemJsonParser = new \MageSuite\SmartCart\Model\Ai\LineItemJsonParser($json, $lineItemFactory);

        $this->parser = new \MageSuite\SmartCart\Model\Ai\ResponseParser($json, $lineItemJsonParser);
    }

    public function testParsesItemsFromResponse(): void
    {
        $items = $this->parser->parse($this->response(
            '{"items":[{"sku":"ABC-1","name":"Foo","quantity":2},{"sku":null,"name":"Bar","quantity":3}]}'
        ));

        $this->assertCount(2, $items);
        $this->assertSame('ABC-1', $items[0]->getSku());
        $this->assertSame('Foo', $items[0]->getName());
        $this->assertSame(2.0, $items[0]->getQuantity());
        $this->assertNull($items[1]->getSku());
        $this->assertSame(3.0, $items[1]->getQuantity());
    }

    public function testParsesJsonWrappedInMarkdownAndText(): void
    {
        $items = $this->parser->parse($this->response(
            "Sure, here is the order:\n```json\n{\"items\":[{\"name\":\"Widget\",\"quantity\":1}]}\n```"
        ));

        $this->assertCount(1, $items);
        $this->assertSame('Widget', $items[0]->getName());
    }

    public function testDefaultsQuantityToOneWhenMissingOrInvalid(): void
    {
        $items = $this->parser->parse($this->response('{"items":[{"name":"Widget"}]}'));

        $this->assertSame(1.0, $items[0]->getQuantity());
    }

    public function testSkipsItemsWithoutSkuAndName(): void
    {
        $items = $this->parser->parse($this->response('{"items":[{"quantity":5},{"sku":"X","quantity":1}]}'));

        $this->assertCount(1, $items);
        $this->assertSame('X', $items[0]->getSku());
    }

    public function testReturnsEmptyArrayWhenNoItems(): void
    {
        $this->assertSame([], $this->parser->parse($this->response('{"items":[]}')));
    }

    public function testThrowsOnProviderError(): void
    {
        $this->expectException(\Magento\Framework\Exception\LocalizedException::class);

        $this->parser->parse('{"error":{"message":"invalid api key"}}');
    }

    protected function response(string $text): string
    {
        return json_encode(['content' => [['type' => 'text', 'text' => $text]]]);
    }
}
