# MageSuite_SmartCart

## Overview

- Module: `MageSuite_SmartCart`
- Namespace: `MageSuite\SmartCart`
- Package: `creativestyle/magesuite-smart-cart`
- GitLab repo: `magesuite/smart-cart`
- Project: reusable MageSuite module (AI-4)
- Depends on:
  - `MageSuite_AiCore`: AI provider clients (`ClientPool`, `RequestInterface`, `ContentPartBuilder`), provider source model; API keys and default models live there
  - `phpoffice/phpspreadsheet`: CSV/XLS/XLSX reading
  - `Magento_ReCaptchaUi` / `ReCaptchaValidationApi` / `ReCaptchaFrontendUi` / `ReCaptchaWebapiUi`: reCAPTCHA type `smart_cart`
  - `Magento_InventorySalesApi`, `Magento_InventoryConfigurationApi` (MSI): max purchasable qty
  - `Magento_Sales` (`AdminOrder\Create`), `Magento_Quote`, `Magento_Checkout`, `Magento_ConfigurableProduct`, `Magento_Widget`
  - `MageSuite_ThemeHelpers` (not declared anywhere): `MageSuite\ThemeHelpers\Block\Icon` for button icons
  - PHP Imagick + Ghostscript (optional): PDF rasterizing and image downscaling for non-Anthropic providers
- Admin config: MageSuite tab, section `smartcart` (groups `general`, `extraction`, `upload`, `throttle`); field `recaptcha_frontend/type_for/smart_cart`
- ACL: `MageSuite_SmartCart::config` (config section), `MageSuite_SmartCart::admin_order_upload` (under `Magento_Sales::create`, admin controllers and button)
- Config reader: `Helper/Configuration.php`
- Not covered in depth by this file: the JS widgets (`view/*/web/js/*.js`), templates and styles (skimmed for endpoints and config only); `SpreadsheetToTextConverter` / `CsvDelimiterDetector` internals (read for their limits only)

## Summary

Lets storefront customers and admins fill a cart from an uploaded order document: a PDF, image/photo, CSV, XLS or XLSX (invoice, quotation, shopping list) is sent to an AI model through MageSuite AI Core, which extracts line items (SKU, name, variant, quantity, GTIN) as JSON. Lines are matched to catalog products by SKU, then GTIN attribute, then tokenised name (with configurable variant resolution), shown for review with price, image and stock-limited quantity, and the selected ones are added to the quote. It is available as a storefront page (`/smartcart`), a header link, a CMS widget popup and a "Fill Items From File" button on the admin New Order page, protected by login/customer-group restrictions, reCAPTCHA, per-IP rate limiting, a store-wide concurrency cap and optional Magento backpressure.

## Features

### 1. Storefront entry points and access rules

- Entry:
  - `etc/frontend/routes.xml` front name `smartcart`: `Controller/Index/Index.php` (GET page, layout `smartcart_index_index.xml`, `form.phtml` + `ViewModel/FormConfig.php`, JS `upload-form.js`), `Controller/Ajax/Extract.php` and `Controller/Ajax/AddToCart.php` (POST JSON), `Controller/Upload/Index.php` (POST, extract + add without review)
  - header link `Block/Html/SmartCartLink.php` in `header.links` (`view/frontend/layout/default.xml`)
  - widget `magesuite_smartcart_upload` (`etc/widget.xml`, `Block/Widget/SmartCart.php`, `widget/smart-cart.phtml`, JS `smart-cart-modal.js`)
- Config: `smartcart/general/enabled` (`0`), `require_customer_login` (`0`), `admin_only` (`0`), `customer_groups` (empty = everyone incl. guests)
- Logic:
  - every controller checks `isFrontendEnabled()` (enabled and not admin-only) and the customer group -> 404; login requirement -> redirect to login (page) or JSON error (AJAX)
  - link and widget use `Magento\Framework\App\Http\Context` group/auth, so they vary correctly under full page cache
  - AJAX controllers validate the form key in `validateForCsrf()`; the JS prefers the `form_key` cookie (`preferCookieFormKey`) because the widget can be cached in CMS content
- Gotchas:
  - `Controller/Upload/Index.php` is not called by any template or JS of the module (the page and widget use the AJAX flow); it adds matched products straight to the cart
  - `AddToCart` receives only `sku` + `qty` per item and re-matches each SKU through `ProductMatcher`, so it never trusts product IDs from the client

### 2. AI extraction

- Entry: `Model/Ajax/ExtractionResultBuilder.php` -> `Model/File/UploadedFileReader.php` -> `Api/SmartCartProcessorInterface` (preference `Model/Throttle/ThrottledSmartCartProcessor.php` wrapping `Model/SmartCartProcessor.php`) -> `Model/Ai/AiExtractor.php` -> `Model/Ai/LineItemJsonParser.php`
- Config: `general/provider` (`anthropic`), `general/model` (empty = AI Core default), `extraction/prompt` (default in `config.xml`, fallback `PromptBuilder::DEFAULT_PROMPT`), `max_tokens` (`4096`), `timeout` (`90`), `pdf_resolution` (`200`), `image_max_dimension` (`2000`), `debug` (`0`), `upload/max_file_size` (`10` MB), `upload/allowed_extensions` (`pdf,png,jpg,jpeg,webp,gif,csv,xls,xlsx`)
- Logic:
  - spreadsheets become a plain-text table (max 500 rows, 100 columns, 1 MB text); content signature must match the extension; XLSX zip limits in `XlsxArchiveGuard` (50 entries, 20 MB per entry, 50 MB total); CSV is decoded to UTF-8 and read with a string value binder
  - PDFs go as PDF to providers whose client `canProcessPdf()`, otherwise rasterized to PNG (max 15 pages) via Imagick; images are downscaled via `ImageResizer`
  - the request runs in JSON mode; the parser takes the outermost `{...}` from the answer and keeps items with at least SKU, name or GTIN; quantity <= 0 becomes 1
  - debug logging goes to `var/log/smartcart_ai.log` (virtual logger in `etc/di.xml`)
- Gotchas:
  - a custom prompt must keep the JSON shape `{"items":[{"sku","name","variant","quantity","gtin"}]}`, or every upload silently yields no items
  - the debug log contains the extracted document text and AI answers, i.e. customer order data; keep it off in production
  - only the file extension is validated against the allow-list; images and PDFs are not content-sniffed before being sent to the AI provider

### 3. Product matching

- Entry: `Model/ProductMatcher.php` (preference for `Api/ProductMatcherInterface`), `Model/Matching/ProductGtinLookup.php`, `ProductNameLookup.php`, `Tokenizer.php`, `Model/Configurable/ConfigurableResolver.php`
- Config: `extraction/gtin_attribute_code` (empty = GTIN matching off)
- Logic:
  - order: SKU (`ProductRepository::get`), then GTIN attribute (exactly one enabled product in the website), then name tokens with `LIKE` on `name`, then on `sku` (enabled, visible, max 20 candidates; several candidates are narrowed by the variant tokens)
  - a configurable parent is resolved to a child by matching option labels against the SKU + name + variant hint; a matched simple child gets its configurable parent and `super_attribute` so it is added as configurable
  - only simple and virtual products without required custom options, enabled, salable and in the current website are accepted
- Gotchas:
  - each line costs several repository loads and collection queries; `throttle/max_items_per_request` (`100`) caps add-to-cart payloads

### 4. Review list and cart filling

- Entry: `Model/Ajax/MatchResultPresenter.php`, `Model/Ajax/RequestedItemsResolver.php`, `Model/Cart/CartFiller.php`, `Model/Stock/AvailableQtyResolver.php`
- Logic:
  - the review list shows final price, thumbnail, URL, configurable options and qty capped at the MSI salable qty (only when stock is managed and backorders are off), rounded down to qty increments
  - `CartFiller` adds to the checkout session quote, reloading each product in the quote's store, collects totals and saves once; failed lines are reported as unmatched
  - `RequestedItemsResolver` rejects payloads over `max_items_per_request` items or `max_items_per_request * 512` bytes

### 5. Admin New Order integration

- Entry: `etc/adminhtml/routes.xml` front name `smartcart`: `Controller/Adminhtml/Order/Extract.php`, `AddItems.php` (POST, `ADMIN_RESOURCE` `MageSuite_SmartCart::admin_order_upload`); button `Block/Adminhtml/Order/Create/SmartCartButton.php` in `after.body.start` of `sales_order_create_index`, JS `order-create-button.js` + `smart-cart-modal.js`
- Logic:
  - `Model/Admin/AdminOrderStoreEmulator.php` sets the current store to the order's store before matching
  - `Model/Admin/AdminOrderItemsFiller.php` adds items via `Magento\Sales\Model\AdminOrder\Create::addProducts()` in batches (same product with different `super_attribute` goes to separate batches), then detects rejected lines by comparing quote qty before/after
- Gotchas:
  - admin availability reads `smartcart/general/enabled` at default scope only and ignores `admin_only`
  - admin `validateForCsrf()` accepts any XHR request (`X-Requested-With`) without a form key
  - admin extraction shares the per-IP rate limit and the concurrency slots with the storefront; it has no reCAPTCHA and no backpressure

### 6. Abuse protection

- Entry: `Model/Throttle/RequestThrottle.php`; `Model/Backpressure/UploadBackpressureGuard.php` + `ExtractLimitConfigManager.php` (registered in `CompositeLimitConfigManager` as `smartcart_upload`, `etc/di.xml`); reCAPTCHA plugins `Plugin/Controller/*/EnforceRecaptcha.php` (`around` `execute`, `etc/frontend/di.xml`, sortOrder 10) via `Model/Recaptcha/RecaptchaGuard.php`
- Config: `throttle/max_requests_per_minute` (`6`, 0 = off), `max_concurrent` (`2`), `backpressure_enabled` (`0`), `backpressure_limit` (`10`), `backpressure_guest_limit` (`20`), `backpressure_period` (`60`); `recaptcha_frontend/type_for/smart_cart`
- Logic:
  - per-IP counter in the cache per minute bucket, guarded by a lock; concurrency via lock-manager slots `smartcart_extraction_slot_<n>`; both throw `ThrottleLimitExceededException` -> HTTP 429
  - backpressure uses Magento's sliding-window enforcer and needs a Redis backpressure logger in `env.php`
  - reCAPTCHA is enforced on extract, add-to-cart and upload; the JS resets the widget after each request because a token is single-use
- Gotchas:
  - the rate limit counts only extraction calls (throttled processor), not add-to-cart

## Known inaccuracies

- `etc/module.xml` sequences `Magento_CatalogSearch`, which no class uses, and misses modules the code relies on: `Magento_Checkout`, `Magento_Customer`, `Magento_Catalog`, `Magento_Widget`, `Magento_InventorySalesApi`, `Magento_InventoryConfigurationApi`, `Magento_ReCaptchaFrontendUi`, `Magento_ReCaptchaValidationApi`, `MageSuite_ThemeHelpers` (the last also missing in `composer.json`)
- `view/frontend/layout/smartcart_index_index.xml` loads `css/cms.css`, which must exist in the theme
- The `extraction/prompt` admin comment omits `gtin` from the required JSON shape

## Tests

- `Test/Unit/`: configuration helper, `AdminOrderItemsFiller`, `LineItemJsonParser`, `SpreadsheetSizeLimitFilter`, `RequestedItemsResolver`, `LineItem`, `UploadValidator`, `FormConfig`
- `Test/Integration/`: blocks (link, widget, admin button), admin controllers and order-create page, AJAX add-to-cart incl. reCAPTCHA, login and customer-group restrictions, `AiExtractor` with a mocked AI client, spreadsheet conversion, CSV delimiter, `MatchResultPresenter`, `CartFiller`, product matching (SKU, GTIN, name, configurable, variant disambiguation)
- `vendor/bin/phing tests:integration -Dfolder=vendor/creativestyle/magesuite-smart-cart/Test/Integration/` (run as in `mgs-cli`)
- Not covered: `RequestThrottle`, backpressure guard, PDF rasterizing and image resizing, `Controller/Upload/Index.php`, JS
