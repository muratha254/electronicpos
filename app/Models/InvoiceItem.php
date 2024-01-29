<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    use HasFactory;
    protected $fillable=[
        'document', 
        'document_id', 
        'uniqid', 
        'produk_id', 
        'tax_amount', 
        'description', 
        'quantity', 
        'unit', 
        'amount', 
        'discount', 
        'status', 
        'user_id'
    ];

    public function product(){
        return $this->hasOne('App\Models\Produk', 'id', 'produk_id');
    }

    public function createdBy(){
        return $this->hasOne('App\Models\User', 'id', 'user_id');
    }
}
