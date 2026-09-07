<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Matching;

class Tokenizer
{
    public function tokenize(string $text): array
    {
        return $this->splitIntoTokens(mb_strtolower($text));
    }

    public function tokenizeMergingApostrophes(string $text): array
    {
        return $this->splitIntoTokens(str_replace('\'', '', mb_strtolower($text)));
    }

    protected function splitIntoTokens(string $normalized): array
    {
        $parts = preg_split('/[^\p{L}\p{N}]+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY);

        return $parts === false ? [] : array_values(array_unique($parts));
    }
}
