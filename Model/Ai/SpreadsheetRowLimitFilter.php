<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Ai;

class SpreadsheetRowLimitFilter implements \PhpOffice\PhpSpreadsheet\Reader\IReadFilter
{
    public function __construct(
        protected int $maxRow
    ) {
    }

    public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
    {
        return $row <= $this->maxRow;
    }
}
