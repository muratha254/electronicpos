<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Retail shop whose `produk` stock is reduced on marketplace Excel import.
    | Set to your Clickmart (or branch) shop id when Main Store is the main warehouse.
    | If empty, the app picks a non–main-warehouse shop (prefers name/code containing "clickmart").
    |--------------------------------------------------------------------------
    */
    'inventory_shop_id' => env('MARKETPLACE_INVENTORY_SHOP_ID'),

    /*
    |--------------------------------------------------------------------------
    | Heading row (1-based) in uploaded spreadsheets
    |--------------------------------------------------------------------------
    */
    'heading_row' => (int) env('MARKETPLACE_IMPORT_HEADING_ROW', 1),

    /*
    |--------------------------------------------------------------------------
    | Jumia seller statement (Excel): multiple rows per order line (Item Price,
    | Commission, Shipping). We group by Order No + Order Item ID.
    | Set to false to use header-name detection only.
    |--------------------------------------------------------------------------
    */
    'jumia_use_fixed_column_indexes' => env('MARKETPLACE_JUMIA_USE_FIXED_INDEXES', true),

    /*
    | 0-based column indexes for Jumia seller statement exports.
    |
    | Layout A (newer export): Transaction Date, Transaction Type, Transaction ID,
    | Transaction Status, Details, Seller SKU, Jumia SKU, Amount, … Order No.,
    | Order Item ID, Order Status (DELIVERED), …
    |
    | Layout B (older): no Transaction ID / Transaction Status columns — Details
    | starts one column earlier (see git history or set indexes manually).
    |
    | If imports fail, set MARKETPLACE_JUMIA_USE_FIXED_INDEXES=false or edit indexes below.
    |--------------------------------------------------------------------------
    */
    /*
    |--------------------------------------------------------------------------
    | Kilimall: worksheet names to try first (exact match, case-insensitive).
    | The importer also auto-detects a "bill details" style tab by headers.
    |--------------------------------------------------------------------------
    */
    'kilimall_preferred_sheet_names' => [
        'bill_details',
        'Bill_details',
        'bill details',
        'Bill details',
        'bill detail',
    ],

    'jumia_column_indexes' => [
        'transaction_date' => 0,
        'transaction_type' => 1,
        'transaction_reference' => 2,
        'transaction_status_col' => 3,
        'details' => 4,
        'seller_sku' => 5,
        'jumia_sku' => 6,
        'amount' => 7,
        'statement_start' => 8,
        'statement_end' => 9,
        'paid_status' => 10,
        'order_no' => 11,
        'order_item_id' => 12,
        'shipping_status' => 13,
    ],

    /*
    |--------------------------------------------------------------------------
    | Column aliases per marketplace — first match (case-insensitive trim) wins
    | (Used for Kilimall flat files and Jumia fallback when fixed indexes off.)
    |--------------------------------------------------------------------------
    */
    'marketplaces' => [
        'jumia' => [
            'order_date' => [
                'Transaction Date',
                'transaction date',
                'Order Date',
                'order date',
                'Sale date',
                'sale date',
                'Purchase date',
            ],
            'order_id' => ['Order No.', 'Order No', 'Order number', 'Order ID', 'Order Id', 'order_id', 'order no'],
            'product_name' => ['Details', 'Product Name', 'Product', 'Product title', 'item name', 'Product name'],
            'sku' => ['Seller SKU', 'SKU', 'seller_sku', 'Merchant SKU', 'Product SKU', 'sku'],
            'quantity' => ['Quantity', 'Qty', 'quantity', 'Items shipped', 'Units'],
            'price' => ['Amount', 'Unit Price', 'Price', 'Item price', 'Item Price', 'Selling Price', 'price'],
            'commission' => ['Commission', 'Fees', 'Marketplace fee', 'commission', 'Total fee'],
            'status' => ['Order Status', 'Shipping Status', 'Shipping I', 'Status', 'Order status', 'status', 'Delivery Status', 'State'],
        ],
        'kilimall' => [
            'order_date' => [
                'order_date',
                'Order date',
                'order date',
                'order_time',
                'Order Time',
                'created_at',
                'Created at',
                'pay_time',
                'Pay time',
                'transaction date',
                'Transaction Date',
            ],
            'order_id' => [
                'order_sn',
                'Order SN',
                'order_no',
                'Order No.',
                'Order No',
                'Order number',
                'Order ID',
                'order id',
                'der numb',
            ],
            'product_name' => [
                'goods_name',
                'goods_nam',
                'Goods name',
                'Product Name',
                'Product',
                'product_name',
            ],
            'sku' => [
                'SKU',
                'sku',
                'Seller SKU',
                'Product code',
            ],
            'goods_id' => [
                'goods_id',
                'Goods ID',
                'goods id',
            ],
            'quantity' => [
                'goods_num',
                'Quantity',
                'Qty',
                'qty',
                'quantity',
            ],
            'price' => [
                'goods_pric',
                'goods_price',
                'Goods Amount',
                'goods amount',
                'oods amou',
                'oods Amou',
                'piece unit',
                'Price',
                'Unit Price',
                'Item Price',
                'price',
            ],
            'commission' => [
                'commission',
                'Commission',
                'Commission fee',
                'Platform fee',
                'ommissio',
            ],
            'status' => [
                'order_stat',
                'order_status',
                'Order status',
                'Status',
                'order status',
                'status',
            ],
        ],
    ],
];
