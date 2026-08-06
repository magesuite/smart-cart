<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Ai;

class PromptBuilder
{
    protected const string DEFAULT_PROMPT = <<<PROMPT
You are an order-entry assistant for an e-commerce shop.
The attached file is a document or photo of an order, invoice, quotation or shopping list.

Extract every orderable product line. For each line return:
- "sku": the product SKU / article number exactly as printed in the document, or null if no SKU is visible for that line;
- "name": the product name or description as printed;
- "quantity": the ordered quantity as a number (default 1 when not stated).

Strict rules:
- Read every value only from the attached document. Never invent, guess, auto-complete or normalise a SKU, name or quantity.
- Copy each SKU character-for-character as printed. Do not reformat it or replace it with an example value.
- If you cannot clearly read a SKU or name, use null for that field instead of making one up.
- Ignore non-product lines such as totals, taxes, shipping, discounts, addresses and payment terms.

Respond with STRICT JSON only, no markdown, no commentary, matching this schema.
The angle-bracket tokens below are placeholders describing the shape, not real values to copy:
{"items":[{"sku":"<sku-exactly-as-printed-or-null>","name":"<product-name>","quantity":<number>}]}
If you cannot find any product lines, respond with {"items":[]}.
PROMPT;

    public function __construct(
        protected \MageSuite\SmartCart\Helper\Configuration $configuration
    ) {
    }

    public function build(): string
    {
        $prompt = $this->configuration->getPrompt();

        return $prompt !== '' ? $prompt : self::DEFAULT_PROMPT;
    }
}
