<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PenjualanDetail extends Model
{
    use HasFactory;

    /**
     * Line total before sale-level discount: unit price × quantity, minus line %-discount.
     */
    public static function computeLineSubtotal(float $hargaJual, int $jumlah, $diskonPercent): float
    {
        $jumlah = max(0, $jumlah);
        $d = min(100.0, max(0.0, (float) $diskonPercent));

        return round($hargaJual * $jumlah * (1 - $d / 100), 2);
    }

    protected $table = 'penjualan_detail';
    protected $primaryKey = 'id_penjualan_detail';
    protected $guarded = [];
    
    protected $fillable = [
        'id_penjualan',
        'id_produk',
        'harga_jual',
        'jumlah',
        'diskon',
        'subtotal',
        'sale_type',
        'channel_order_reference',
    ];

    public function produk()
    {
        return $this->hasOne(Produk::class, 'id_produk', 'id_produk');
    }
    
    public function penjualan()
    {
        return $this->belongsTo(Penjualan::class, 'id_penjualan', 'id_penjualan');
    }
}
