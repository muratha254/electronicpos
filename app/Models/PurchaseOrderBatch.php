<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrderBatch extends Model
{
    use HasFactory;

    public const STATUS_ON_TRANSIT = 'on_transit';
    public const STATUS_RECEIVED = 'received';

    /** Statuses where goods can still be received. */
    public const RECEIVABLE_STATUSES = [
        self::STATUS_ON_TRANSIT,
        'approved',
        'approved_with_edit',
        'partially_received',
    ];

    protected $fillable = [
        'po_number',
        'supplier_id',
        'shop_id',
        'order_date',
        'received_date',
        'reference_number',
        'notes',
        'status',
        'closed_at',
    ];

    protected $casts = [
        'order_date' => 'date',
        'received_date' => 'date',
        'closed_at' => 'datetime',
    ];

    public function getTotalAmountAttribute(): float
    {
        if ($this->relationLoaded('items')) {
            return (float) $this->items->sum('total_price');
        }

        return (float) $this->items()->sum('total_price');
    }

    public function getStatusLabelAttribute(): string
    {
        $labels = [
            self::STATUS_ON_TRANSIT => 'On Transit',
            self::STATUS_RECEIVED => 'Received',
            'pending' => 'On Transit',
            'approved' => 'On Transit',
            'approved_with_edit' => 'On Transit',
            'partially_received' => 'On Transit',
            'completed' => 'Received',
            'cancelled' => 'Cancelled',
            'rejected' => 'Rejected',
        ];

        return $labels[$this->status] ?? ucwords(str_replace('_', ' ', (string) $this->status));
    }

    public function isReceivable(): bool
    {
        return in_array($this->status, self::RECEIVABLE_STATUSES, true);
    }

    public function isEditable(): bool
    {
        return $this->status === self::STATUS_ON_TRANSIT
            && ! $this->goodsReceipts()->exists();
    }

    public function canBeDeleted(): bool
    {
        if ($this->goodsReceipts()->exists()) {
            return false;
        }

        return (int) $this->items()->sum('received_quantity') === 0;
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id', 'id_supplier');
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class, 'shop_id', 'id');
    }

    public function items()
    {
        return $this->hasMany(PurchaseOrderBatchItem::class, 'batch_id');
    }

    public function goodsReceipts()
    {
        return $this->hasMany(GoodsReceived::class, 'batch_id');
    }

    public function getIsFullyReceivedAttribute(): bool
    {
        return $this->items->every(function ($item) {
            $cap = $item->approved_quantity !== null ? (int) $item->approved_quantity : (int) $item->quantity;

            return (int) $item->received_quantity >= $cap;
        });
    }

    /**
     * Recalculate batch status from per-line approved_quantity.
     * Call after each line is approved/rejected while the PO is still being decided.
     */
    public function syncStatusFromItems(): void
    {
        $this->load('items');

        $hasUndecidedLine = $this->items->contains(fn ($i) => $i->approved_quantity === null);
        if ($hasUndecidedLine) {
            $this->status = 'pending';
            $this->closed_at = null;
            $this->save();

            return;
        }

        $allZero = $this->items->every(fn ($i) => (int) $i->approved_quantity === 0);
        if ($allZero) {
            $this->status = 'rejected';
            $this->closed_at = now();
            $this->save();

            return;
        }

        $allFull = $this->items->every(fn ($i) => (int) $i->approved_quantity === (int) $i->quantity);
        $this->status = $allFull ? 'approved' : 'approved_with_edit';
        $this->closed_at = null;
        $this->save();
    }

    public static function generateNumber(): string
    {
        do {
            $sequence = str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
            $number = sprintf('PO-%s-%s', now()->format('Ymd'), $sequence);
        } while (self::where('po_number', $number)->exists());

        return $number;
    }
}

