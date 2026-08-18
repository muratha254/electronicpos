<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class MarketplaceReturn extends Model
{
    protected $table = 'marketplace_returns';

    protected $fillable = [
        'shop_id',
        'vendor_id',
        'id_penjualan',
        'id_penjualan_return',
        'marketplace_sale_item_id',
        'product_name',
        'id_produk',
        'platform',
        'quantity',
        'reason',
        'refund_amount',
        'notes',
        'status',
        'created_by',
        'processed_by',
        'processed_at',
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
        'refund_amount' => 'decimal:2',
        'processed_at' => 'datetime',
    ];

    public const PLATFORM_DIRECT = 'direct_sale';
    public const PLATFORM_JUMIA = 'jumia';
    public const PLATFORM_KILIMALL = 'kilimall';

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_REFUNDED = 'refunded';

    public const REASON_DAMAGED = 'damaged_item';
    public const REASON_WRONG = 'wrong_item';
    public const REASON_NOT_AS_DESCRIBED = 'not_as_described';
    public const REASON_CHANGED_MIND = 'customer_changed_mind';
    public const REASON_OTHER = 'other';

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'id_produk', 'id_produk');
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class, 'shop_id', 'id');
    }

    public function saleItem(): BelongsTo
    {
        return $this->belongsTo(MarketplaceSaleItem::class, 'marketplace_sale_item_id');
    }

    public function penjualanReturn(): BelongsTo
    {
        return $this->belongsTo(PenjualanReturn::class, 'id_penjualan_return');
    }

    /**
     * Net line refund for returned quantity (matches PosSaleReturnService value logic).
     */
    public static function refundFromDetailAndQty(PenjualanDetail $detail, float $qty): float
    {
        if ($qty <= 0) {
            return 0.0;
        }
        $jumlah = (float) ($detail->jumlah ?? 0);
        $subtotal = (float) ($detail->subtotal ?? 0);
        if ($jumlah > 0.00001 && $subtotal > 0) {
            return round($qty * ($subtotal / $jumlah), 2);
        }
        $hj = (float) ($detail->harga_jual ?? 0);
        $disc = (float) ($detail->diskon ?? 0);
        $netUnit = $hj * (1 - min(100.0, max(0.0, $disc)) / 100.0);

        return round($netUnit * $qty, 2);
    }

    /**
     * Stored refund, or amount derived from the linked POS return / sale line (for rows saved with refund 0).
     */
    public function resolvedRefundAmount(): float
    {
        $stored = (float) ($this->refund_amount ?? 0);
        if ($stored > 0.0001) {
            return round($stored, 2);
        }
        if ($this->id_penjualan_return) {
            $pr = $this->relationLoaded('penjualanReturn')
                ? $this->penjualanReturn
                : PenjualanReturn::query()->with('detail')->find($this->id_penjualan_return);
            if ($pr) {
                $loss = (float) ($pr->loss_amount ?? 0);
                if ($loss > 0.0001) {
                    return round($loss, 2);
                }
                $detail = $pr->relationLoaded('detail') ? $pr->detail : PenjualanDetail::find($pr->id_penjualan_detail);
                if ($detail) {
                    return self::refundFromDetailAndQty($detail, (float) ($pr->returned_quantity ?? 0));
                }
            }
        }
        if ($this->marketplace_sale_item_id && Schema::hasTable('marketplace_sale_items')) {
            $si = $this->relationLoaded('saleItem')
                ? $this->saleItem
                : MarketplaceSaleItem::query()->find($this->marketplace_sale_item_id);
            if ($si && $si->id_penjualan_detail) {
                $detail = $si->relationLoaded('penjualanDetail')
                    ? $si->penjualanDetail
                    : PenjualanDetail::find($si->id_penjualan_detail);
                if ($detail) {
                    return self::refundFromDetailAndQty($detail, (float) ($this->quantity ?? 0));
                }
            }
        }

        return 0.0;
    }
}
