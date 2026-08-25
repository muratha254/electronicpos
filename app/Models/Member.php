<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Traits\BelongsToBranch;
use Illuminate\Support\Facades\Schema;

class Member extends Model
{
    use HasFactory, BelongsToBranch;

    protected $table = 'member';
    protected $primaryKey = 'id_member';
    protected $guarded = [];

    protected $casts = [
        'credit_limit' => 'decimal:2',
        'allow_credit' => 'boolean',
        'is_walk_in' => 'boolean',
    ];

    public function penjualan()
    {
        return $this->hasMany(Penjualan::class, 'id_member', 'id_member');
    }

    public function customerPayments()
    {
        return $this->hasMany(CustomerPayment::class, 'id_member', 'id_member');
    }

    public function isWalkIn(): bool
    {
        if (Schema::hasColumn('member', 'is_walk_in') && (bool) $this->is_walk_in) {
            return true;
        }

        return strcasecmp(trim((string) $this->nama), 'Walk-in Customer') === 0;
    }

    public function isActive(): bool
    {
        if (!Schema::hasColumn('member', 'status')) {
            return true;
        }

        return strtolower((string) ($this->status ?? 'active')) === 'active';
    }

    public function allowsCredit(): bool
    {
        if ($this->isWalkIn()) {
            return Schema::hasColumn('member', 'allow_credit') && (bool) $this->allow_credit;
        }

        if (!Schema::hasColumn('member', 'allow_credit')) {
            return true;
        }

        return (bool) $this->allow_credit;
    }
}
