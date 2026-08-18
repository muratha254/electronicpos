<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sale extends Model
{
    public const SOURCE_MARKETPLACE = 'marketplace';

    protected $table = 'sales';

    protected $guarded = [];

    protected $casts = [
        'quantity' => 'float',
        'commission' => 'float',
        'total_sales' => 'float',
        'net_income' => 'float',
        'imported_at' => 'datetime',
    ];

    public function marketplaceOrder(): BelongsTo
    {
        return $this->belongsTo(MarketplaceOrder::class, 'marketplace_order_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'product_id', 'id_produk');
    }

    public function scopeMarketplace($query)
    {
        return $query->where('source_type', self::SOURCE_MARKETPLACE);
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
