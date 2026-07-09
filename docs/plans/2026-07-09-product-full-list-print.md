# Task: Print the full product list (compact multi-column stock sheet)
Date: 2026-07-09
Status: done

## Goal
Add a button on the product list page that prints the **entire** product catalogue
(not just the current 10-row DataTable page) as a compact, multi-column sheet
showing only **Name, Code, and Qty** — so shop staff can print a physical stock
list instead of checking the system product-by-product.

## Current state (why the existing button prints only 10)
- The product table (`resources/views/product/index.blade.php:303`) is a
  **server-side** DataTable (`serverSide: true`, ajax → `products/product-data`,
  paginated 10/page in `ProductController@productData`).
- The toolbar print icon (`index.blade.php:420-427`) is the DataTables **Buttons
  `print` extension** with `exportOptions: { rows: ':visible' }`. Only the 10
  currently-rendered rows exist in the DOM, so only those print.
- With server-side processing the full dataset never lives client-side, so
  `rows: {page:'all'}` can't fix it. A separate data path is required.
- Precedent for a dedicated print view already exists:
  `printBarcode()` → route `products/print_barcode` (`product.printBarcode`) →
  `product/print_barcode.blade.php`.

## Approach (chosen: dedicated server-rendered print view)
Mirror the existing `print_barcode` pattern.

1. **Route** — add next to `index.blade.php`'s sibling routes (~`routes/web.php:100`):
   `Route::get('products/print_list', [ProductController::class, 'printProductList'])->name('product.printList');`
   (place **before** `Route::resource('products', ...)` at line 105 so it isn't
   shadowed by `products/{product}`).
2. **Controller** — `ProductController@printProductList()`, gated behind the
   `products-index` permission (same guard style as `index()`). Query is
   deliberately lightweight:
   `Product::where('is_active', true)->select('id','name','code','qty')->orderBy('name')->get();`
   Also load `GeneralSetting` (shop name) for the header.
   **Column count is a single configurable variable** — `$columns = 3;` in the
   method, passed to the view — so switching 3 ↔ 4 (or any value) is a one-line
   code change in one place, no template edits.
3. **View** — new `resources/views/product/print_list.blade.php`: a standalone
   printable page (not inside the admin shell), inline CSS only, that auto-fires
   `window.print()` on load. Once the print dialog is dismissed (print /
   save-as-PDF / cancel) it **cleans up**: if it is running inside the list
   page's hidden iframe (`window.frameElement`) it removes that iframe; if it was
   opened directly as a tab it calls `window.close()`. A `matchMedia('print')`
   listener is the fallback for browsers that don't fire `onafterprint`.
4. **Button** — add a custom entry to the DataTables `buttons: []` array
   (`index.blade.php:372`), sitting alongside the pdf/csv/print icons, title
   "Print full stock list". Its `action` injects a **hidden `<iframe>`** pointing
   at `route('product.printList')` into the current page (rather than
   `window.open`). This makes the print dialog overlay the product list and
   leaves **no separate tab** to close.

### Layout (compact, maximum products per page)
- A4 portrait, `@page { margin: 8mm }`, base font ~9–10px, tight line-height.
- CSS flow columns driven by the configurable `$columns` variable
  (`column-count: {{ $columns }}`, default **3**) so rows flow down then into the
  next column; change one variable to re-flow at 4+.
- Each row: `CODE · Name ……… QTY` with qty right-aligned; hairline separators only.
- Repeating header: shop name + print date + total product count.
- No images, no heavy borders. Est. ~150–180 products/A4 page at 3 columns.
- Demo DB currently has 21 active products (35 total); design scales to thousands.

## Files to Change
- `routes/web.php` — add the `products/print_list` route (before the resource route).
- `app/Http/Controllers/ProductController.php` — add `printProductList()`.
- `resources/views/product/print_list.blade.php` — **new** printable view.
- `resources/views/product/index.blade.php` — add the toolbar button to `buttons: []`.

No DB, migration, or asset-build changes required (pure Blade + inline CSS).

## Decisions
1. ✅ **Columns per page — configurable variable** (`$columns`, default 3).
   Resolved 2026-07-09: switchable 3 ↔ 4 by editing one variable in code.

## Open questions (defaults in brackets)
2. Variants — product-level total `qty` **[default]**, or break out per-variant
   lines (variant qty lives in `ProductVariant`)?
3. Filtering — print **[whole list, ignore current search/category filter]**;
   passing the active filter through is a possible later enhancement.
4. Button — in the DataTables toolbar group **[default]** vs a standalone button
   above the table.

## Risks
- **Large catalogues**: server-rendered handles thousands fine; browser print
  spooling is the only limit. Acceptable.
- **Route ordering**: must sit before `Route::resource('products', ...)` or
  `products/print_list` is captured by `products/{product}`.
- **`qty` semantics**: product `qty` is the rolled-up inventory figure; if the
  shop wants per-warehouse breakdown this layout won't show it (out of scope).

## Deviations
| Original Plan | What Happened | Why |
|---|---|---|
| Decisions 2–4 to be answered before coding | Implemented with the documented **defaults** (total qty / whole list / toolbar button) | User ended the review session and said "implement now" without changing defaults |
| Use `trans('file.*')` for all print-view labels | `Product List`, `products`, `No data available` written as **literals** (kept `Date`/`Code`/`name`/`Quantity` translated) | Those three keys don't exist in `resources/lang/en/file.php`; `trans()` would have printed raw keys |
| Single in-flow column header | Replaced with one full-width **legend line** (Code · Name · Qty) above the columns | CSS multi-column can't repeat a header per column; a legend is cleaner |
| Button opens the print page via `window.open` (new tab); tab auto-closes after print | Button injects a **hidden iframe** on the list page instead; print view removes the iframe (or closes the tab if opened standalone) on `afterprint` | A standalone tab often can't reliably `window.close()` itself (browser policy + flaky `afterprint`), so it stayed open after printing. Iframe overlay leaves no tab behind. |

## Verification
- `curl` on `/products/print_list` → **302 → /login** (route resolves; behind auth as expected).
- Rendered view with live data: **21 rows for 21 active products** (full list, not the paginated 10), `column-count: 3` present, `window.print()` auto-fires, shop title from `general_setting`.
