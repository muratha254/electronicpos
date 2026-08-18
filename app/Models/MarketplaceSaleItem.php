<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MarketplaceSaleItem extends Model
{
    protected $table = 'marketplace_sale_items';

    protected $fillable = [
        'shop_id',
        'vendor_id',
        'product_name',
        'id_produk',
        'platform',
        'quantity',
        'order_reference',
        'notes',
        'delivery_status',
        'delivered_at',
        'issue_type',
        'issue_notes',
        'issue_reported_at',
        'created_by',
        'id_penjualan',
        'id_penjualan_detail',
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
        'delivered_at' => 'datetime',
        'issue_reported_at' => 'datetime',
    ];

    public const PLATFORM_JUMIA = 'jumia';
    public const PLATFORM_KILIMALL = 'kilimall';

    public const DELIVERY_PENDING = 'pending';
    public const DELIVERY_DELIVERED = 'delivered';

    public const ISSUE_DAMAGED = 'damaged';
    public const ISSUE_DEFECT = 'defect';
    public const ISSUE_NOT_AS_DESCRIBED = 'not_as_described';
    public const ISSUE_WRONG_ITEM = 'wrong_item';
    public const ISSUE_OTHER = 'other';

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'id_produk', 'id_produk');
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class, 'shop_id', 'id');
    }

    public function penjualan(): BelongsTo
    {
        return $this->belongsTo(Penjualan::class, 'id_penjualan', 'id_penjualan');
    }

    public function penjualanDetail(): BelongsTo
    {
        return $this->belongsTo(PenjualanDetail::class, 'id_penjualan_detail', 'id_penjualan_detail');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(MarketplaceReturn::class, 'marketplace_sale_item_id');
    }

    public function hasIssue(): bool
    {
        return $this->issue_reported_at !== null && $this->issue_type !== null;
    }
}
