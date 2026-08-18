<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketplaceOrder extends Model
{
    protected $table = 'marketplace_orders';

    protected $guarded = [];

    protected $casts = [
        'quantity' => 'float',
        'price' => 'float',
        'commission' => 'float',
        'total_sales' => 'float',
        'net_income' => 'float',
        'stock_units_committed' => 'float',
        'raw_row_json' => 'array',
        'imported_at' => 'datetime',
        'order_date' => 'date',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'product_id', 'id_produk');
    }

    public function scopeForSessionShop($query)
    {
        $shopId = session('current_shop_id');
        if ($shopId) {
            return $query->where(function ($q) use ($shopId) {
                $q->where('shop_id', $shopId)->orWhereNull('shop_id');
            });
        }

        return $query;
    }

    public function scopeForSessionVendor($query)
    {
        $user = auth()->user();
        if ($user && ! $user->isSuperAdmin() && $user->vendor_id) {
            return $query->where(function ($q) use ($user) {
                $q->where('vendor_id', $user->vendor_id)->orWhereNull('vendor_id');
            });
        }

        return $query;
    }
}
