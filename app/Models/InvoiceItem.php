<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    use HasFactory;
    protected $fillable=[ 
        'uniqid', 
        'produk_id', 
        'quantity', 
        'amount', 
        'status', 
        'user_id',
        'supplier_id',
        'invoice_id',
        'balance'
    ];

    public function produk()
    {
        return $this->belongsTo(Produk::class, 'produk_id', 'id_produk');
    }
    


    public function invoice(){
        return $this->hasOne('App\Models\Invoice', 'id', 'invoice_id');
    }
}
