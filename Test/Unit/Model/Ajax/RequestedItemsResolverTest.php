<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Test\Unit\Model\Ajax;

class RequestedItemsResolverTest extends \PHPUnit\Framework\TestCase
{
    protected \MageSuite\SmartCart\Helper\Configuration $configuration;
    protected \MageSuite\SmartCart\Api\ProductMatcherInterface $productMatcher;
    protected \MageSuite\SmartCart\Model\Data\LineItemFactory $lineItemFactory;

    protected function setUp(): void
    {
        $this->configuration = $this->createMock(\MageSuite\SmartCart\Helper\Configuration::class);
        $this->productMatcher = $this->createMock(\MageSuite\SmartCart\Api\ProductMatcherInterface::class);

        $this->lineItemFactory = $this->createMock(\MageSuite\SmartCart\Model\Data\LineItemFactory::class);
        $this->lineItemFactory->method('create')->willReturnCallback(
            static function (array $arguments): \MageSuite\SmartCart\Model\Data\LineItem {
                $lineItem = new \MageSuite\SmartCart\Model\Data\LineItem();
                $lineItem->setData($arguments['data'] ?? []);

                return $lineItem;
            }
        );
    }

    public function testReturnsEmptyArrayWhenNoItemsParam(): void
    {
        $this->configuration->method('getMaxItemsPerRequest')->willReturn(100);

        $result = $this->resolver()->resolve($this->requestWithItemsParam(''));

        $this->assertSame([], $result);
    }

    public function testRejectsPayloadExceedingRawSizeLimit(): void
    {
        $this->configuration->method('getMaxItemsPerRequest')->willReturn(1);

        // 1 item * 512 byte budget = 512 bytes; this raw string is well over that,
        // and must be rejected before json_decode ever runs.
        $raw = json_encode(['items' => [['sku' => str_repeat('A', 1000), 'qty' => 1]]]);

        $this->expectException(\Magento\Framework\Exception\LocalizedException::class);

        $this->resolver()->resolve($this->requestWithItemsParam((string) $raw));
    }

    public function testRejectsWhenDecodedItemCountExceedsLimit(): void
    {
        $this->configuration->method('getMaxItemsPerRequest')->willReturn(1);

        $raw = json_encode([
            ['sku' => 'A', 'qty' => 1],
            ['sku' => 'B', 'qty' => 1],
        ]);

        $this->expectException(\Magento\Framework\Exception\LocalizedException::class);

        $this->resolver()->resolve($this->requestWithItemsParam((string) $raw));
    }

    public function testResolvesMatchedItemsWithinLimits(): void
    {
        $this->configuration->method('getMaxItemsPerRequest')->willReturn(100);

        $matchResults = [
            $this->createMock(\MageSuite\SmartCart\Model\Data\MatchResult::class),
            $this->createMock(\MageSuite\SmartCart\Model\Data\MatchResult::class),
        ];
        $this->productMatcher->method('match')->willReturnOnConsecutiveCalls(...$matchResults);

        $raw = json_encode([
            ['sku' => 'A', 'qty' => 2],
            ['sku' => 'B', 'qty' => 1],
        ]);

        $result = $this->resolver()->resolve($this->requestWithItemsParam((string) $raw));

        $this->assertSame($matchResults, $result);
    }

    public function testSkipsItemsWithoutSku(): void
    {
        $this->configuration->method('getMaxItemsPerRequest')->willReturn(100);
        $this->productMatcher->expects($this->once())->method('match');

        $raw = json_encode([
            ['qty' => 1],
            ['sku' => 'A', 'qty' => 1],
        ]);

        $this->resolver()->resolve($this->requestWithItemsParam((string) $raw));
    }

    protected function resolver(): \MageSuite\SmartCart\Model\Ajax\RequestedItemsResolver
    {
        return new \MageSuite\SmartCart\Model\Ajax\RequestedItemsResolver(
            new \Magento\Framework\Serialize\Serializer\Json(),
            $this->productMatcher,
            $this->lineItemFactory,
            $this->configuration
        );
    }

    protected function requestWithItemsParam(string $raw): \Magento\Framework\App\RequestInterface
    {
        $request = $this->createMock(\Magento\Framework\App\RequestInterface::class);
        $request->method('getParam')->with('items', '')->willReturn($raw);

        return $request;
    }
}
