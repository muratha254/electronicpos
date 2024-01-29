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
        'notes', 
        'bank_charges', 
        'user_id',
        'split_payment',
        'uniqid'
    ];

    public function paymentItems(){
        return $this->hasMany('App\Models\PaymentItem', 'payment_id', 'id');
    }

    public function supplier(){
        return $this->hasOne('App\Models\Supplier', 'id', 'supplier_id');
    }


    public function createdBy(){
        return $this->hasOne('App\Models\User', 'id', 'user_id');
    }
}
