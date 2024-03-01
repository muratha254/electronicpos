<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;


    protected $fillable=[
        'type', 
        'supplier_id', 
        'amount', 
        'date', 
        'mode', 
        'reference_number', 
        'uniqid'
    ];

    public function paymentItems(){
        return $this->hasMany('App\Models\PaymentItem', 'payment_id', 'id');
    }

    public function supplier(){
        return $this->hasOne('App\Models\Supplier', 'id_supplier', 'supplier_id');
    }

}
