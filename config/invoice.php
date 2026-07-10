<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Invoice layout switch
    |--------------------------------------------------------------------------
    | 'default' -> classic thermal receipt (resources/views/sale/invoice.blade.php)
    | 'custom'  -> pre-printed shop layout overlay (resources/views/sale/invoice_custom.blade.php)
    |
    | Flip this in one place. Either set INVOICE_LAYOUT=custom in .env
    | (then run `php artisan config:clear`), or change the fallback below.
    */
    'layout' => env('INVOICE_LAYOUT', 'default'),

    /*
    |--------------------------------------------------------------------------
    | Custom pre-printed layout settings (only used when layout = custom)
    |--------------------------------------------------------------------------
    */
    'custom' => [

        // Background scan of the physical bill, in /public
        'background' => 'invoice-layout.jpeg',

        // Physical paper size of the pre-printed bill book (portrait).
        // Default A6 (matches the scan's ~0.71 aspect). Measure & adjust if needed.
        'paper' => [
            'width_mm'  => 105,
            'height_mm' => 148,
        ],

        // false = overprint: print text ONLY onto the pre-printed paper (no background).
        // true  = print the background image + data together (blank paper).
        'print_background' => false,

        // Auto-open the print dialog on load. Keep false so the user can preview/align first.
        'auto_print' => false,
    ],
];
