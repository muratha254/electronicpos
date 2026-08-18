<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrderBatchItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'batch_id',
        'produk_id',
        'product_name',
        'supplier_id',
        'quantity',
        'approved_quantity',
        'received_quantity',
        'unit_price',
        'total_price',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'received_quantity' => 'integer',
    ];

    public function batch()
    {
        return $this->belongsTo(PurchaseOrderBatch::class, 'batch_id');
    }

    public function product()
    {
        return $this->belongsTo(Produk::class, 'produk_id', 'id_produk');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id', 'id_supplier');
    }

    /**
     * Quantity cap for receiving: after admin approval, cannot receive more than approved_quantity.
     */
    public function getApprovedCapAttribute(): int
    {
        if ($this->approved_quantity !== null) {
            return max(0, (int) $this->approved_quantity);
        }

        return max(0, (int) $this->quantity);
    }

    public function getRemainingAttribute(): int
    {
        $cap = $this->approved_cap;

        return max(0, $cap - (int) $this->received_quantity);
    }

    public function getLineApprovalLabelAttribute(): string
    {
        $requested = (int) $this->quantity;
        $received = (int) $this->received_quantity;

        if ($this->approved_quantity === null) {
            return 'Awaiting admin approval';
        }

        $approved = (int) $this->approved_quantity;

        if ($approved <= 0) {
            return 'Rejected (0 approved)';
        }

        if ($approved < $requested) {
            return 'Approved with edit — ' . $approved . ' of ' . $requested . ' approved';
        }

        if ($approved > $requested) {
            return 'Approved — ' . $approved . ' approved (requested ' . $requested . ')';
        }

        return 'Approved — ' . $approved . ' of ' . $requested;
    }
}

