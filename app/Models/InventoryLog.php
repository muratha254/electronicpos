<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryLog extends Model
{
    protected $table = 'inventory_logs';

    protected $guarded = [];

    protected $casts = [
        'stock_change' => 'float',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'product_id', 'id_produk');
    }

    public function marketplaceOrder(): BelongsTo
    {
        return $this->belongsTo(MarketplaceOrder::class, 'marketplace_order_id');
    }

    public function scopeForSessionShop($query)
    {
        return $query->whereHas('product', function ($q) {
            $shopId = session('current_shop_id');
            if ($shopId) {
                $q->where('shop_id', $shopId);
            }
        });
    }
}
