<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class PembelianDetail extends Model
{
    use HasFactory;

    protected $table = 'pembelian_detail';
    protected $primaryKey = 'id_pembelian_detail';
    protected $guarded = [];
    protected $dates = ['purchasedate2'];
    
    protected $fillable = [
        'id_pembelian',
        'id_produk',
        'shop_id',
        'harga_beli',
        'jumlah',
        'subtotal',
        'amount_paid',
        'balance',
        'status'
    ];
    
    protected $casts = [
        'harga_beli' => 'decimal:2',
        'jumlah' => 'integer',
        'subtotal' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'balance' => 'decimal:2',
    ];

    public function produk()
    {
        return $this->belongsTo(Produk::class, 'id_produk', 'id_produk');
    }
    
    public function pembelian()
    {
        return $this->belongsTo(Pembelian::class, 'id_pembelian', 'id_pembelian');
    }
}
