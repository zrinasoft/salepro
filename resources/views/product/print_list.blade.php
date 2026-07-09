<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $general_setting->site_title }} — Product List</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #111;
            margin: 0;
            padding: 8mm;
            font-size: 10px;
            line-height: 1.35;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #111;
            padding-bottom: 6px;
            margin-bottom: 8px;
        }
        .header .shop { font-size: 16px; font-weight: bold; letter-spacing: .3px; }
        .header .meta { font-size: 10px; color: #555; margin-top: 3px; }
        .legend {
            font-size: 8.5px;
            text-transform: uppercase;
            color: #888;
            letter-spacing: .5px;
            margin-bottom: 6px;
        }
        /* $columns is set in the controller; change it there to re-flow the sheet. */
        .cols { column-count: {{ $columns }}; column-gap: 16px; }
        .row {
            display: grid;
            grid-template-columns: auto 1fr auto;
            gap: 6px;
            align-items: baseline;
            padding: 2px 0;
            border-bottom: .5px dotted #bbb;
            break-inside: avoid;
        }
        .row .c { font-family: 'Courier New', monospace; color: #444; font-size: 9px; }
        .row .n { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .row .q { font-weight: bold; text-align: right; font-variant-numeric: tabular-nums; }
        .empty { color: #888; padding: 10px 0; }
        @page { size: portrait; margin: 8mm; }
        @media print {
            body { padding: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="shop">{{ $general_setting->site_title }}</div>
        <div class="meta">
            Product List
            &middot; {{ trans('file.Date') }}: {{ date(config('date_format')) }}
            &middot; {{ count($products) }} products
        </div>
    </div>

    <div class="legend">{{ trans('file.Code') }} &middot; {{ trans('file.name') }} &middot; {{ trans('file.Quantity') }}</div>

    <div class="cols">
        @forelse($products as $product)
            <div class="row">
                <span class="c">{{ $product->code }}</span>
                <span class="n">{{ $product->name }}</span>
                <span class="q">{{ $product->qty + 0 }}</span>
            </div>
        @empty
            <div class="empty">No products found.</div>
        @endforelse
    </div>

    <script>
        // Clean up once the print dialog is dismissed (print, save-as-PDF, or cancel).
        // - Rendered inside the product list's hidden iframe -> remove the iframe,
        //   leaving the user on the product list page (no leftover raw page).
        // - Opened directly as a standalone tab -> close the tab.
        var cleanedUp = false;
        function cleanup() {
            if (cleanedUp) {
                return;
            }
            cleanedUp = true;
            if (window.frameElement) {
                window.frameElement.remove();
            } else {
                window.close();
            }
        }

        window.onload = function () {
            window.focus();
            window.print();
        };

        window.onafterprint = cleanup;

        // Fallback for browsers that don't fire onafterprint: close/remove when the
        // print media state ends (only after it actually started).
        if (window.matchMedia) {
            var mediaQueryList = window.matchMedia('print');
            var started = false;
            var handler = function (mql) {
                if (mql.matches) {
                    started = true;
                } else if (started) {
                    cleanup();
                }
            };
            if (mediaQueryList.addEventListener) {
                mediaQueryList.addEventListener('change', handler);
            } else if (mediaQueryList.addListener) {
                mediaQueryList.addListener(handler);
            }
        }
    </script>
</body>
</html>
