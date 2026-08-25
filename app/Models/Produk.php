<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Shop;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Produk extends Model
{
    use HasFactory;

    protected $table = 'produk';
    protected $primaryKey = 'id_produk';
    protected $guarded = [];
    protected $fillable = [
        'shop_id',
        'id_supplier',
        'id_kategori',
        'mop',
        'item_code',
        'kode_produk',
        'nama_produk',
        'generic_name',
        'dosage_strength',
        'units_per_pack',
        'allow_loose_sale',
        'price_per_unit',
        'price_per_pack',
        'last_purchase_price_per_pack',
        'manufacturer_name',
        'batch_number',
        'expiry_date',
        'status',
        'product_image',
        'harga_beli',
        'harga_jual',
        'min_selling_price',
        'max_selling_price',
        'diskon',
        'stok',
        'reorder',
        'date_in',
        'is_incomplete',
    ];

    public function shop()
    {
        return $this->belongsTo(Shop::class, 'shop_id', 'id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'id_supplier', 'id_supplier');
    }

    public function kategori()
    {
        return $this->belongsTo(Kategori::class, 'id_kategori', 'id_kategori');
    }

    /**
     * Scope to filter by current shop
     */
    public function scopeForCurrentShop($query)
    {
        $shopId = session('current_shop_id');
        if ($shopId && Schema::hasColumn($this->getTable(), 'shop_id')) {
            return $query->where('shop_id', $shopId);
        }
        return $query;
    }

    /**
     * SQL expression grouping rows that share the same SKU (item_code), else one group per id.
     */
    public static function stockGroupKeySql(): string
    {
        return "COALESCE(NULLIF(TRIM(item_code), ''), CONCAT('__id__', id_produk))";
    }

    /**
     * Distinct SKUs where combined stock across all shops is at or below max(reorder) among those rows (reorder &gt; 0).
     * Per-location rows are not counted separately — restocking one location can clear the alert when total is above reorder.
     */
    public static function countSkusLowStockAcrossLocations(): int
    {
        if (! Schema::hasTable('produk') || ! Schema::hasColumn('produk', 'reorder')) {
            return 0;
        }

        $g = static::stockGroupKeySql();
        $sub = DB::table('produk')
            ->selectRaw('1')
            ->groupByRaw($g)
            ->havingRaw('
                MAX(CAST(COALESCE(reorder, 0) AS DECIMAL(20,4))) > 0
                AND SUM(CAST(COALESCE(stok, 0) AS DECIMAL(20,4))) <= MAX(CAST(COALESCE(reorder, 0) AS DECIMAL(20,4)))
            ');

        return (int) DB::query()->fromSub($sub, 'agg')->count();
    }

    /**
     * Distinct SKUs where combined stock across all shops is zero or negative.
     */
    public static function countSkusOutOfStockAcrossLocations(): int
    {
        if (! Schema::hasTable('produk')) {
            return 0;
        }

        $g = static::stockGroupKeySql();
        $sub = DB::table('produk')
            ->selectRaw('1')
            ->groupByRaw($g)
            ->havingRaw('SUM(CAST(COALESCE(stok, 0) AS DECIMAL(20,4))) <= 0');

        return (int) DB::query()->fromSub($sub, 'agg')->count();
    }
}
