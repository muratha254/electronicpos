<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class Pembelian extends Model
{
    use HasFactory;

    protected $table = 'pembelian';
    protected $primaryKey = 'id_pembelian';
    protected $guarded = [];
    protected $dates = ['purchasedate2'];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'id_supplier', 'id_supplier');
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class, 'shop_id', 'id');
    }

    /**
     * Scope to filter by current shop
     */
    public function scopeForCurrentShop($query)
    {
        $shopId = session('current_shop_id');
        if ($shopId && Schema::hasColumn($this->getTable(), 'shop_id')) {
            return $query->where('shop_id', $shopId);
        }
        return $query;
    }
}
