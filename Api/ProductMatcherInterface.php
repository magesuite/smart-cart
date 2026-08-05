<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Api;

interface ProductMatcherInterface
{
    public function match(\MageSuite\SmartCart\Model\Data\LineItem $lineItem): \MageSuite\SmartCart\Model\Data\MatchResult;
}
