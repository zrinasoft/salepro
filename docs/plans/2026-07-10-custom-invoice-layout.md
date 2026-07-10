# Task: Custom pre-printed invoice layout (overprint) for gen_invoice
Date: 2026-07-10
Status: done

## Goal
On `sales/gen_invoice/{id}`, render the shop's pre-printed bill (public/invoice-layout.jpeg)
as an on-screen background and overlay ONLY the data that exists on that paper
(items: qty / description / rate / amount, plus total, date, customer name). Printing
outputs the text ONLY (no background) so it lands in the cells of the physical pre-printed
paper. A single config variable switches between the classic receipt and this custom layout,
so old receipts can be restored instantly.

## Approach
- Add `config/invoice.php` with `layout => env('INVOICE_LAYOUT','default')` plus custom-layout
  tuning (background file, paper size in mm, print_background flag).
- Controller `SaleController@genInvoice` picks the view from config:
  `custom` -> `sale.invoice_custom`, else -> `sale.invoice` (unchanged).
- New view `resources/views/sale/invoice_custom.blade.php`:
  - `.sheet` sized by paper aspect ratio, bg = layout image (screen only).
  - Absolutely-positioned overlay, all coordinates as % of paper (scale to any print size).
  - Items table (RTL) matching columns: تعداد(Qty) / تفصیل(Desc) / ریٹ(Rate) / روپے(Amount).
  - Overlay fields: date, customer name, item rows, total. NO number (pre-printed),
    NO payment/paid-by, NO barcode/QR, NO footer/dealer/note.
  - `@media print`: `@page size = paper mm`, remove bg image (overprint), hide toolbar.
  - Print via a button (no auto-print) so the user can preview/align first.
  - A clearly-commented CSS-variable TUNING block for pixel alignment against real prints.

## Files to Change
- `config/invoice.php` - new: layout switch + custom tuning
- `app/Http/Controllers/SaleController.php` - genInvoice: choose view by config
- `resources/views/sale/invoice_custom.blade.php` - new overlay view
- `CHANGELOG.md` - entry

## Risks
- Pixel alignment to the physical paper needs real-print tuning; mitigated by %-based coords
  and a prominent CSS-variable tuning block.
- Paper size assumed A6 (matches scan aspect 0.71); configurable if wrong.
- Config caching: switching env requires `php artisan config:clear`.

## Deviations
| Original Plan | What Happened | Why |
|---|---|---|
