<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Ai;

class CsvDelimiterDetector
{
    protected const array DELIMITER_CANDIDATES = [',', ';', "\t"];
    protected const int SAMPLE_BYTES = 64 * 1024;

    public function __construct(
        protected \Magento\Framework\Filesystem\Driver\File $file
    ) {
    }

    public function detect(string $csvPath): string
    {
        $counts = $this->countDelimitersOutsideQuotes($this->getFirstNonEmptyLine($this->readSample($csvPath)));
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

    protected function readSample(string $csvPath): string
    {
        $handle = $this->file->fileOpen($csvPath, 'rb');

        try {
            return (string) $this->file->fileRead($handle, self::SAMPLE_BYTES);
        } finally {
            $this->file->fileClose($handle);
        }
    }

    protected function getFirstNonEmptyLine(string $sample): string
    {
        foreach (explode("\n", $sample) as $line) {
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

        for ($index = 0, $length = strlen($line); $index < $length; $index++) {
            $char = $line[$index];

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
