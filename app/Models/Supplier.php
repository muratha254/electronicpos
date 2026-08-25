<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Supplier extends Model
{
    use HasFactory;

    protected $table = 'supplier';
    protected $primaryKey = 'id_supplier';
    protected $guarded = [];
    
    protected $fillable = [
        'nama',
        'alamat',
        'telepon',
        'email',
        'mop',
        'opening_balance',
        'opening_balance_paid',
        'shop_id',
        'vendor_id'
    ];
    
    protected $casts = [
        'opening_balance' => 'decimal:2',
        'opening_balance_paid' => 'decimal:2',
    ];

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
