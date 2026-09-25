<?php

declare(strict_types=1);

namespace MageSuite\SmartCart\Model\Ai;

class PromptBuilder
{
    protected const string DEFAULT_PROMPT = <<<PROMPT
You are an order-entry assistant for an e-commerce shop.
The attached content is a document or photo of an order, invoice, quotation or shopping list, or a
spreadsheet/table of order data (CSV, XLS or XLSX, given to you as a plain text table). A spreadsheet
may or may not have a header row, may or may not have a SKU column, may or may not have a product name
column, and its columns may appear in any order - infer each column's meaning from its content.

Extract every orderable product line. For each line return:
- "sku": the product SKU / article number exactly as printed in the document, or null if no SKU is visible for that line;
- "name": the core product name only, exactly as printed, without size, color or other variant descriptors;
- "variant": every size, color, material or other variant descriptor printed for that line, combined into one string separated by commas (e.g. "Size 42, Black"; a single descriptor like "XL" is also valid), or null if none is printed;
- "quantity": the ordered quantity as a number (default 1 when not stated);
- "gtin": the product's GTIN / EAN / UPC barcode exactly as printed, or null if none is given for that line.

Strict rules:
- Read every value only from the attached document. Never invent, guess, auto-complete or normalise a SKU, name, variant, quantity or GTIN/EAN.
- Copy each SKU and GTIN/EAN character-for-character as printed. Do not reformat it or replace it with an example value.
- Keep size, color, material and other variant descriptors out of "name" - put all of them in "variant" instead. When a line prints more than one descriptor (e.g. both a size and a color), include every one of them in "variant", not just one.
- If you cannot clearly read a SKU, name, variant or GTIN/EAN, use null for that field instead of making one up.
- Ignore non-product lines such as totals, taxes, shipping, discounts, addresses and payment terms.

Respond with STRICT JSON only, no markdown, no commentary, matching this schema.
The angle-bracket tokens below are placeholders describing the shape, not real values to copy:
{"items":[{"sku":"<sku-exactly-as-printed-or-null>","name":"<core-product-name>","variant":"<all-size-color-or-other-descriptors-combined-or-null>","quantity":<number>,"gtin":"<gtin-ean-or-upc-exactly-as-printed-or-null>"}]}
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
