<?php

/*
|--------------------------------------------------------------------------
| Order Import (paste / PDF) – no AI, rule + fuzzy matching with memory
|--------------------------------------------------------------------------
| Everything here can be tuned without touching code.
*/

return [

    // Your own TRN(s). They are printed on customer POs too, so they are
    // ignored when looking for the CUSTOMER's TRN.
    'own_trns' => ['100243119300003'],

    // Where the product barcode lives. Checked in order with data_get()
    // on each Product model (productDetail is eager-loaded).
    'barcode_paths' => [
        'base_unit_barcode',
        'barcode',
        'bar_code',
        'productDetail.barcode',
        'productDetail.bar_code',
        'productDetail.*.barcode',
        'productDetail.*.bar_code',
    ],

    // Product types offered on the SO screen (same as the create() query).
    'product_types' => ['Finished', 'Service'],

    // Customer columns that may hold the TRN (only existing ones are used).
    'customer_trn_columns' => ['trn', 'trn_no', 'vat_no', 'vat_number', 'tax_no', 'tax_number'],

    // Save learned matches for every customer (global) or per customer.
    // 'global' learns faster; 'customer' is safer when different customers
    // use the same words for different products.
    'alias_scope' => 'global',

    // Score thresholds (0..1)
    'thresholds' => [
        'suggest'      => 0.55, // below this: not preselected, only shown as "did you mean"
        'confident'    => 0.90, // fuzzy score treated as green if the gap to #2 is big enough
        'margin'       => 0.12,
        'customer'     => 0.60,
    ],

    'max_candidates' => 5,

    // Words that mean the same thing. Applied to BOTH the order text and your
    // product/customer names, so they meet in the middle. Add freely.
    'word_synonyms' => [
        'biriyani' => 'biryani', 'briyani' => 'biryani', 'biriani' => 'biryani',
        'achar' => 'pickle', 'achaar' => 'pickle', 'pickles' => 'pickle', 'pikle' => 'pickle',
        'imli' => 'tamarind', 'tamrind' => 'tamarind',
        'chilly' => 'chilli', 'chili' => 'chilli', 'chillies' => 'chilli', 'mirch' => 'chilli',
        'mayo' => 'mayonnaise', 'mayonaise' => 'mayonnaise',
        'chatni' => 'chutney', 'chatney' => 'chutney',
        'qorma' => 'korma', 'gorma' => 'korma', 'kurma' => 'korma',
        'vermicille' => 'vermicelli', 'vermiceli' => 'vermicelli', 'semiya' => 'vermicelli', 'seviyan' => 'vermicelli',
        'mixed' => 'mix',
        'sause' => 'sauce', 'sauses' => 'sauce', 'sauces' => 'sauce',
        'powder' => 'powder', 'pwd' => 'powder', 'podi' => 'powder',
        'pouch' => 'pouch', 'glass' => 'glass', 'jars' => 'jar',
        'super' => 'super', 'supermkt' => 'supermarket', 'smkt' => 'supermarket', 'spmt' => 'supermarket',
        'hypermarket' => 'hypermarket', 'hyper' => 'hypermarket',
        'trading' => 'trading', 'trdg' => 'trading', 'tradg' => 'trading',
        'llc' => '', 'l.l.c' => '', 'est' => '', 'co' => '', 'the' => '', 'of' => '', 'and' => '', 'with' => '', 'for' => '',
    ],

    // Units the ORDER quantity is written in. Left side = what people type,
    // right side = canonical. The canonical is compared with your unit names
    // (after the same mapping) to choose the unit on the SO row.
    'qty_units' => [
        'ctn' => 'ctn', 'ctns' => 'ctn', 'crtn' => 'ctn', 'carton' => 'ctn', 'cartons' => 'ctn',
        'car' => 'ctn', 'cs' => 'ctn', 'case' => 'ctn', 'cases' => 'ctn', 'outer' => 'ctn', 'otr' => 'ctn',
        'box' => 'box', 'boxes' => 'box', 'bx' => 'box',
        'pcs' => 'pcs', 'pc' => 'pcs', 'piece' => 'pcs', 'pieces' => 'pcs', 'nos' => 'pcs', 'no' => 'pcs',
        'ea' => 'pcs', 'each' => 'pcs', 'unit' => 'pcs', 'units' => 'pcs', 'pce' => 'pcs',
        'pkt' => 'pkt', 'pkts' => 'pkt', 'packet' => 'pkt', 'packets' => 'pkt', 'pack' => 'pkt', 'packs' => 'pkt', 'pk' => 'pkt',
        'doz' => 'doz', 'dozen' => 'doz', 'dz' => 'doz',
        'bag' => 'bag', 'bags' => 'bag',
        'tin' => 'tin', 'tins' => 'tin',
        'jar' => 'jar', 'btl' => 'btl', 'bottle' => 'btl', 'bottles' => 'btl',
        'tray' => 'tray', 'trays' => 'tray', 'bdl' => 'bdl', 'bundle' => 'bdl',
    ],

    // Weight / volume units. Used as the ORDER quantity only when clearly separated
    // ("almond, 100 kg") – otherwise they are part of the product name ("Mixed pickle 1kg").
    'measure_units' => [
        'kg' => 'kg', 'kgs' => 'kg', 'kilo' => 'kg', 'kilos' => 'kg', 'kilogram' => 'kg', 'kilograms' => 'kg',
        'g' => 'g', 'gm' => 'g', 'gms' => 'g', 'gram' => 'g', 'grams' => 'g', 'grm' => 'g',
        'ltr' => 'ltr', 'ltrs' => 'ltr', 'litre' => 'ltr', 'litres' => 'ltr', 'liter' => 'ltr', 'liters' => 'ltr', 'l' => 'ltr', 'lt' => 'ltr',
        'ml' => 'ml', 'mls' => 'ml',
    ],

    // Chain PO layouts. Only the header differs per chain; item lines are read
    // generically (any line with a barcode followed by a quantity).
    // customer_key identifies the branch so the customer match is remembered.
    'chains' => [
        'nesto' => [
            'detect'   => '/nestogroup|nesto\s+hyper/i',
            'site'     => '/\b(\d{3,5})\s+Nesto\s+Hyper/i',
            'name'     => '/\b\d{3,5}\s+(Nesto[^\n]*?)(?:\s{2,}|$)/mi',
            'address'  => '/Address:\s+(.+?)(?:\s{2,}|$)/m',
            'delivery_label' => 'Address',
        ],
        'lulu' => [
            'detect'   => '/lulu/i',
            'site'     => '/^\s*(\d{3,5})\s+Lulu\b/mi',
            'name'     => '/^\s*\d{3,5}\s+(Lulu.+?)(?:\s{2,}|$)/mi',
            'address'  => '/Delivery\s+To\s*:\s*(.+?)(?:\s{2,}|$)/mi',
            'delivery_label' => 'Delivery\s+To',
        ],
        'carrefour' => [
            'detect'   => '/carrefour|majid\s+al\s+futtaim|maf\s+retail/i',
            'site'     => '/(?:site|store)\s*(?:no\.?|code|#)?\s*:?\s*(\d{3,6})/i',
            'name'     => '/(Carrefour[^\n]*?)(?:\s{2,}|$)/i',
            'address'  => '/(?:Deliver(?:y)?\s+To|Ship\s+To)\s*:?\s*(.+?)(?:\s{2,}|$)/i',
        ],
    ],

    // Optional free OCR for scanned PRINTED POs (not handwriting).
    // Needs the tesseract + pdftoppm binaries on the server.
    'ocr' => [
        'enabled'   => env('ORDER_IMPORT_OCR', false),
        'tesseract' => env('ORDER_IMPORT_TESSERACT', 'tesseract'),
        'pdftoppm'  => env('ORDER_IMPORT_PDFTOPPM', 'pdftoppm'),
    ],

    // pdftotext gives the best layout. If the binary is missing, the PHP
    // library smalot/pdfparser is used instead (composer require smalot/pdfparser).
    'pdftotext' => env('ORDER_IMPORT_PDFTOTEXT', 'pdftotext'),

    'max_file_mb' => 10,
];
