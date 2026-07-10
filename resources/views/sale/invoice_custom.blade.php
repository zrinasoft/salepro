<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="icon" type="image/png" href="{{url('public/logo', $general_setting->site_logo)}}"/>
    <title>{{$general_setting->site_title}}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    @php
        $cfg     = config('invoice.custom');
        $paperW  = $cfg['paper']['width_mm'];
        $paperH  = $cfg['paper']['height_mm'];
        $bgImage = url('public/' . $cfg['background']);
        $printBg = $cfg['print_background'];

        // Build the item rows once (same product-name logic as the classic invoice).
        $rows = [];
        foreach ($lims_product_sale_data as $product_sale_data) {
            $product = \App\Models\Product::find($product_sale_data->product_id);
            if ($product_sale_data->variant_id) {
                $variant = \App\Models\Variant::find($product_sale_data->variant_id);
                $name = $product->name . ' [' . $variant->name . ']';
            } elseif ($product_sale_data->product_batch_id) {
                $batch = \App\Models\ProductBatch::select('batch_no')->find($product_sale_data->product_batch_id);
                $name = $product->name . ' [' . trans('file.Batch No') . ':' . $batch->batch_no . ']';
            } else {
                $name = $product->name;
            }
            $rows[] = [
                'qty'    => $product_sale_data->qty + 0,
                'name'   => $name,
                'rate'   => number_format((float)($product_sale_data->total / $product_sale_data->qty), 2, '.', ''),
                'amount' => number_format((float)$product_sale_data->total, 2, '.', ''),
            ];
        }
    @endphp

    <style type="text/css">
        /* ====================================================================
           ALIGNMENT TUNING  —  edit these to line text up with the physical
           pre-printed paper. All values are % of the sheet (so they scale to
           any print size). Increase top -> lower; increase left -> rightward.
           ==================================================================== */
        :root {
            /* Items grid */
            --tbl-top:    46%;   /* top of the first item row            */
            --row-h:      4.4cqh;/* height of each item row              */
            --total-top:  83.5%; /* top of the TOTAL amount              */

            /* Items table box (the red-bordered grid) */
            --grid-left:  2.8%;  /* left edge of the grid                */
            --grid-width: 95.7%; /* width of the grid                    */

            /* Column widths (RTL: right-to-left = Qty, Desc, Rate, Amount)
               as % of the grid width above. Must total 100%.            */
            --col-qty:    16.7%;
            --col-desc:   49.0%;
            --col-rate:   12.2%;
            --col-amount: 22.1%;

            /* Meta fields (date / customer name) */
            --date-top:   32%;  --date-left: 27%;  --date-width: 30%;
            --name-top:   36.5%; --name-left: 6%;  --name-width: 62%;

            /* Type sizes (cqw = 1% of sheet width -> scales on screen & print) */
            --fs-item:  2.5cqw;
            --fs-total: 3cqw;
            --fs-meta:  3cqw;

            --paper-w: {{ $paperW }}mm;
            --paper-h: {{ $paperH }}mm;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #e9e9e9; font-family: 'Ubuntu', Arial, sans-serif; }

        .toolbar { max-width: 400px; margin: 12px auto; display: flex; gap: 8px; }
        .toolbar a, .toolbar button {
            flex: 1; padding: 9px 10px; border: none; border-radius: 4px;
            text-align: center; text-decoration: none; cursor: pointer;
            color: #fff; font-size: 14px;
        }
        .toolbar a { background: #999; }
        .toolbar button { background: #6449e7; }

        /* The sheet = one physical page. Overlay coords are % of this box. */
        .sheet {
            position: relative;
            width: 400px;
            aspect-ratio: {{ $paperW }} / {{ $paperH }};
            margin: 0 auto 24px;
            background: #fff center/100% 100% no-repeat;
            background-image: url('{{ $bgImage }}');
            container-type: size;              /* enables cqw / cqh units */
            -webkit-print-color-adjust: exact; print-color-adjust: exact;
            box-shadow: 0 1px 6px rgba(0,0,0,.25);
            color: #111;
        }

        .overlay-field {
            position: absolute;
            font-size: var(--fs-meta);
            line-height: 1.1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .f-date { top: var(--date-top); left: var(--date-left); width: var(--date-width); }
        .f-name { top: var(--name-top); left: var(--name-left); width: var(--name-width); }

        .items {
            position: absolute;
            left: var(--grid-left);
            width: var(--grid-width);
            top: var(--tbl-top);
        }
        .items table {
            width: 100%;
            direction: rtl;                    /* first cell = rightmost column */
            border-collapse: collapse;
            table-layout: fixed;
        }
        .items td {
            height: var(--row-h);
            font-size: var(--fs-item);
            line-height: 1.05;
            vertical-align: middle;
            overflow: hidden;
            white-space: nowrap;
        }
        .c-qty    { text-align: center; }
        .c-desc   { text-align: left; direction: ltr; padding: 0 1.5%;
                    text-overflow: ellipsis; }
        .c-rate   { text-align: right; padding-left: 1%; }
        .c-amount { text-align: right; padding-left: 2%; }

        .f-total {
            position: absolute;
            top: var(--total-top);
            left: var(--grid-left);
            width: calc(var(--grid-width) * 0.221);   /* amount column share of grid */
            text-align: right;
            padding-left: 1%;
            font-size: var(--fs-total);
            font-weight: 700;
        }

        @media print {
            body { background: #fff; }
            .toolbar { display: none !important; }
            @page { size: {{ $paperW }}mm {{ $paperH }}mm; margin: 0; }
            .sheet {
                width: {{ $paperW }}mm;
                height: {{ $paperH }}mm;
                margin: 0;
                box-shadow: none;
                @if(!$printBg)
                    background-image: none !important;   /* overprint pre-printed paper */
                    background-color: transparent !important;
                @endif
            }
        }
    </style>
</head>
<body>

    <div class="toolbar">
        <a href="{{ url('sales') }}">&larr; {{ trans('file.Back') }}</a>
        <button onclick="window.print();">{{ trans('file.Print') }}</button>
    </div>

    <div class="sheet">
        {{-- Meta: only fields that exist on the pre-printed paper --}}
        <div class="overlay-field f-date">{{ \Carbon\Carbon::parse($lims_sale_data->created_at)->format('d-m-Y') }}</div>
        <div class="overlay-field f-name">{{ $lims_customer_data->name }}</div>

        {{-- Items grid (RTL columns: Qty | Description | Rate | Amount) --}}
        <div class="items">
            <table>
                <colgroup>
                    <col style="width: var(--col-qty)">
                    <col style="width: var(--col-desc)">
                    <col style="width: var(--col-rate)">
                    <col style="width: var(--col-amount)">
                </colgroup>
                <tbody>
                @foreach($rows as $row)
                    <tr>
                        <td class="c-qty">{{ $row['qty'] }}</td>
                        <td class="c-desc">{{ $row['name'] }}</td>
                        <td class="c-rate">{{ $row['rate'] }}</td>
                        <td class="c-amount">{{ $row['amount'] }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        {{-- Total: value only (the "ٹوٹل" label is pre-printed) --}}
        <div class="f-total">{{ number_format((float)$lims_sale_data->grand_total, 2, '.', '') }}</div>
    </div>

    @if($cfg['auto_print'])
        <script>window.onload = function () { setTimeout(function () { window.print(); }, 800); };</script>
    @endif

</body>
</html>
