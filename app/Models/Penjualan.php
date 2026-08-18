<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Penjualan extends Model
{
    use HasFactory;

    protected $table = 'penjualan';
    protected $primaryKey = 'id_penjualan';
    //protected $table = 'shops';
   // protected $primaryKey = 'id';
    protected $guarded = [];
    
    protected $casts = [
        'sale_type' => 'string',
        'payment_breakdown' => 'array',
    ];
    

    public function member()
    {
        return $this->hasOne(Member::class, 'id_member', 'id_member');
    }
   

    public function user()
    {
        return $this->hasOne(User::class, 'id', 'id_user');
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class, 'shop_id', 'id');
    }

    /**
     * Scope sales to the current branch context.
     * POS saves under Shop::effectivePosShopId() (retail) even when the session is on the main warehouse;
     * include both IDs so totals and lists match recorded sales.
     */
    public function scopeForCurrentShop($query)
    {
        if (!Schema::hasColumn('penjualan', 'shop_id')) {
            return $query;
        }

        $ids = Shop::penjualanShopScopeIdsForSession();
        if (count($ids) === 1) {
            return $query->where('shop_id', $ids[0]);
        }
        if (count($ids) > 1) {
            return $query->whereIn('shop_id', $ids);
        }

        return $query;
    }

    /**
     * Jumia / Kilimall when selling through those channels (uses sales_channel when set, else legacy payment_method).
     */
    public function resolvedMarketplacePlatform(): ?string
    {
        $sc = strtolower(trim((string) ($this->sales_channel ?? '')));
        if ($sc !== '') {
            if ($sc === 'kilimall' || strpos($sc, 'kilimall') !== false) {
                return 'kilimall';
            }
            if ($sc === 'jumia' || strpos($sc, 'jumia') !== false) {
                return 'jumia';
            }
        }

        $pm = strtolower(trim((string) ($this->payment_method ?? '')));
        if (strpos($pm, 'kilimall') !== false) {
            return 'kilimall';
        }
        if (strpos($pm, 'jumia') !== false) {
            return 'jumia';
        }

        return null;
    }

    public function isMarketplaceChannelSale(): bool
    {
        return $this->resolvedMarketplacePlatform() !== null;
    }
}

