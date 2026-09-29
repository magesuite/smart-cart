<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Ai;

class CsvDelimiterDetector
{
    protected const array DELIMITER_CANDIDATES = [',', ';', "\t"];

    public function __construct(
        protected \Magento\Framework\Filesystem\Driver\File $file
    ) {
    }

    public function detect(string $csvPath): string
    {
        $counts = $this->countDelimitersOutsideQuotes($this->readFirstNonEmptyLine($csvPath));
        $bestDelimiter = self::DELIMITER_CANDIDATES[0];
        $bestCount = 0;

        foreach (self::DELIMITER_CANDIDATES as $delimiter) {
            if ($counts[$delimiter] > $bestCount) {
                $bestDelimiter = $delimiter;
                $bestCount = $counts[$delimiter];
            }
        }

        return $bestDelimiter;
    }

    protected function readFirstNonEmptyLine(string $csvPath): string
    {
        foreach (explode("\n", (string) $this->file->fileGetContents($csvPath)) as $line) {
            if (trim($line) !== '') {
                return $line;
            }
        }

        return '';
    }

    protected function countDelimitersOutsideQuotes(string $line): array
    {
        $counts = array_fill_keys(self::DELIMITER_CANDIDATES, 0);
        $insideQuotes = false;

        foreach (str_split($line) as $char) {
            if ($char === '"') {
                $insideQuotes = !$insideQuotes;

                continue;
            }

            if (!$insideQuotes && isset($counts[$char])) {
                $counts[$char]++;
            }
        }

        return $counts;
    }
}
