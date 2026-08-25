<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class CustomerPayment extends Model
{
    protected $table = 'customer_payments';

    protected $fillable = [
        'id_penjualan',
        'id_member',
        'amount',
        'payment_method',
        'reference',
        'notes',
        'payment_date',
        'received_by',
        'idempotency_key',
        'is_initial',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'datetime',
        'is_initial' => 'boolean',
    ];

    public function sale()
    {
        return $this->belongsTo(Penjualan::class, 'id_penjualan', 'id_penjualan');
    }

    public function customer()
    {
        return $this->belongsTo(Member::class, 'id_member', 'id_member');
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public static function tableReady(): bool
    {
        return Schema::hasTable('customer_payments');
    }
}
