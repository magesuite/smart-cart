<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Api;

interface ProductMatcherInterface
{
    /**
     * Resolves a single extracted line item to a catalog product.
     *
     * Always returns a result; when nothing suitable is found the result is not matched.
     *
     * @param \MageSuite\SmartCart\Model\Data\LineItem $lineItem
     * @return \MageSuite\SmartCart\Model\Data\MatchResult
     */
    public function match(\MageSuite\SmartCart\Model\Data\LineItem $lineItem): \MageSuite\SmartCart\Model\Data\MatchResult;
}
