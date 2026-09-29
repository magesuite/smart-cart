<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Unit\Model\Ai;

class LineItemJsonParserTest extends \PHPUnit\Framework\TestCase
{
    protected \MageSuite\SmartCart\Model\Ai\LineItemJsonParser $parser;

    protected function setUp(): void
    {
        $lineItemFactory = $this->createMock(\MageSuite\SmartCart\Model\Data\LineItemFactory::class);
        $lineItemFactory->method('create')->willReturnCallback(
            static fn (): \MageSuite\SmartCart\Model\Data\LineItem => new \MageSuite\SmartCart\Model\Data\LineItem()
        );

        $this->parser = new \MageSuite\SmartCart\Model\Ai\LineItemJsonParser(
            new \Magento\Framework\Serialize\Serializer\Json(),
            $lineItemFactory
        );
    }

    public function testParsesItems(): void
    {
        $items = $this->parser->parse(
            '{"items":[{"sku":"ABC-1","name":"Foo","quantity":2},{"sku":null,"name":"Bar","quantity":3}]}'
        );

        $this->assertCount(2, $items);
        $this->assertSame('ABC-1', $items[0]->getSku());
        $this->assertSame('Foo', $items[0]->getName());
        $this->assertSame(2.0, $items[0]->getQuantity());
        $this->assertNull($items[1]->getSku());
        $this->assertSame(3.0, $items[1]->getQuantity());
    }

    public function testParsesJsonWrappedInMarkdownAndText(): void
    {
        $items = $this->parser->parse(
            "Sure, here is the order:\n```json\n{\"items\":[{\"name\":\"Widget\",\"quantity\":1}]}\n```"
        );

        $this->assertCount(1, $items);
        $this->assertSame('Widget', $items[0]->getName());
    }

    public function testDefaultsQuantityToOneWhenMissing(): void
    {
        $items = $this->parser->parse('{"items":[{"name":"Widget"}]}');

        $this->assertSame(1.0, $items[0]->getQuantity());
    }

    public function testSkipsItemsWithoutAnyIdentifier(): void
    {
        $items = $this->parser->parse('{"items":[{"quantity":5},{"sku":"X","quantity":1}]}');

        $this->assertCount(1, $items);
        $this->assertSame('X', $items[0]->getSku());
    }

    public function testTruncatedOrMissingJsonYieldsNoItems(): void
    {
        $this->assertSame([], $this->parser->parse('{"items":[{"sku":"ABC-1","name":"Fo'));
        $this->assertSame([], $this->parser->parse('I could not read the document.'));
    }
}
