<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Data;

class FillSummary extends \Magento\Framework\DataObject
{
    public function getAddedCount(): int
    {
        return (int) $this->getData('added_count');
    }

    public function getAddedResults(): array
    {
        return (array) $this->getData('added_results');
    }

    public function getUnmatchedLabels(): array
    {
        return (array) $this->getData('unmatched_labels');
    }

    public function hasUnmatched(): bool
    {
        return !empty($this->getUnmatchedLabels());
    }
}
