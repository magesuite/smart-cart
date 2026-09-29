<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Ai;

class SpreadsheetSizeLimitFilter implements \PhpOffice\PhpSpreadsheet\Reader\IReadFilter
{
    public function __construct(
        protected int $maxRow,
        protected int $maxColumn
    ) {
    }

    public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
    {
        if ($row > $this->maxRow) {
            return false;
        }

        return \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($columnAddress) <= $this->maxColumn;
    }
}
