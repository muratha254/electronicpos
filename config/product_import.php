<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Header aliases (first row of worksheet)
    |--------------------------------------------------------------------------
    | Keys are the internal field names used by the importer. Each value list is
    | tried in order; matching is case-insensitive, then partial (substring) match.
    |
    | Order matters: put min_selling_price / max_selling_price before selling_price
    | so headers like min_selling_price are not matched by the generic "price" alias.
    |
    | Columns match the main “Add product” form (retail): name, SKU, prices, stock,
    | reorder, category. Supplier is taken from the main warehouse default supplier
    | when the file has no supplier column.
    */
    'column_aliases' => [
        'product_name' => [
            'product_name',
            'product name',
            'nama_produk',
            'nama produk',
            'name',
            'product',
            'description',
            'item',
        ],
        'item_code' => [
            'item_code',
            'item code',
            'kode_produk',
            'kode produk',
            'sku',
            'barcode',
            'code',
        ],
        'category_name' => [
            'category_name',
            'category name',
            'kategori',
            'category',
        ],
        'min_selling_price' => [
            'min_selling_price',
            'min selling price',
            'min sale price',
            'min_sale_price',
            'minimum selling price',
        ],
        'max_selling_price' => [
            'max_selling_price',
            'max selling price',
            'max sale price',
            'max_sale_price',
            'maximum selling price',
        ],
        'purchase_price' => [
            'purchase_price',
            'purchase price',
            'cost price',
            'harga_beli',
            'harga beli',
            'cost',
            'buy',
        ],
        'selling_price' => [
            'selling_price',
            'selling price',
            'harga_jual',
            'harga jual',
            'price',
            'sell',
        ],
        'stock' => [
            'stock',
            'stok',
            'qty',
            'quantity',
            'stock quantity',
        ],
        'reorder' => [
            'reorder',
            'reorder level',
            'reorder_level',
            're-order',
        ],
    ],
];
