<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use HasFactory;
    protected $fillable=[
        'uniqid', 
        'number', 
        'date', 
        'due_date', 
        'terms', 
        'subtotal', 
        'discount', 
        'tax', 
        'total', 
        'status', 
        'notes', 
        'supplier_id', 
        'user_id'
    ];

    public function invoiceItems(){
        return $this->hasMany('App\Models\InvoiceItem', 'document_id', 'id')->where('document','=','Invoice');
    }


    public function paymentItems(){
        return $this->hasMany('App\Models\PaymentItem', 'document_id', 'id')->where('document','=','Invoice');
    }

    public function createdBy(){
        return $this->hasOne('App\Models\User', 'id', 'user_id');
    }

    public function getBalanceAttribute()
    {
        $invoiceTotal = $this->total;
        $totalPayments = $this->paymentItems()->sum('amount');
        $balance = $invoiceTotal - $totalPayments;
    
        return round($balance,2);
    } 
}
