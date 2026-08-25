<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Kategori extends Model
{
    use HasFactory;

    protected $table = 'kategori';
    protected $primaryKey = 'id_kategori';
    protected $guarded = [];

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
