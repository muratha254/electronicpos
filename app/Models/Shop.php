<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Produk;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class Shop extends Model
{
    use HasFactory;

    protected $table = 'shops';
    protected $primaryKey = 'id';
    protected $fillable = [
        'shop_code',
        'shop_name',
        'address',
        'phone',
        'email',
        'is_main_warehouse',
    ];

    protected $casts = [
        'is_main_warehouse' => 'boolean',
    ];

    public static function mainWarehouse(): ?self
    {
        return static::query()->where('is_main_warehouse', true)->first();
    }

    public static function mainWarehouseId(): ?int
    {
        $m = static::mainWarehouse();

        return $m ? (int) $m->id : null;
    }

    /**
     * Default shop for new products, imports, and inventory — current session/user shop, else the only shop.
     */
    public static function defaultInventoryShopId(): ?int
    {
        if (! Schema::hasTable('shops')) {
            return null;
        }

        $sessionId = session('current_shop_id');
        if ($sessionId && static::query()->whereKey((int) $sessionId)->exists()) {
            return (int) $sessionId;
        }

        $user = auth()->user();
        if ($user && ! empty($user->shop_id) && static::query()->whereKey((int) $user->shop_id)->exists()) {
            return (int) $user->shop_id;
        }

        $preferred = static::preferredSessionShopId();
        if ($preferred !== null) {
            return $preferred;
        }

        $shop = static::ensureDefaultShop();

        return $shop ? (int) $shop->id : null;
    }

    /**
     * Create the default single-shop record when none exists (e.g. after a fresh DB reset).
     */
    public static function ensureDefaultShop(): ?self
    {
        if (! Schema::hasTable('shops')) {
            return null;
        }

        $existing = static::query()->orderBy('id')->first();
        if ($existing) {
            return $existing;
        }

        $shopName = 'Clickmart';
        if (Schema::hasTable('setting')) {
            $companyName = DB::table('setting')->value('nama_perusahaan');
            if (is_string($companyName) && trim($companyName) !== '') {
                $shopName = trim($companyName);
            }
        }

        $attrs = [
            'shop_code' => 'SHOP',
            'shop_name' => $shopName,
            'address' => null,
            'phone' => null,
            'email' => null,
        ];

        if (Schema::hasColumn('shops', 'is_main_warehouse')) {
            $attrs['is_main_warehouse'] = true;
        }

        return static::query()->create($attrs);
    }

    /**
     * Main warehouse + multi-shop transfer workflow (hidden for single-shop setups).
     */
    public static function usesWarehouseTransferWorkflow(): bool
    {
        if (! Schema::hasTable('shops')) {
            return false;
        }

        if (static::query()->count() <= 1) {
            return false;
        }

        return static::mainWarehouseId() !== null;
    }

    /**
     * Preferred shop for session defaults — retail shop when main warehouse exists, else the only shop.
     */
    public static function preferredSessionShopId(): ?int
    {
        if (! Schema::hasTable('shops')) {
            return null;
        }

        if (static::query()->count() === 0) {
            $created = static::ensureDefaultShop();

            return $created ? (int) $created->id : null;
        }

        if (static::query()->count() === 1) {
            $onlyId = static::query()->orderBy('id')->value('id');

            return $onlyId !== null ? (int) $onlyId : null;
        }

        if (Schema::hasColumn('shops', 'is_main_warehouse')) {
            $retailId = static::query()
                ->where(function ($q) {
                    $q->whereNull('is_main_warehouse')
                        ->orWhere('is_main_warehouse', false)
                        ->orWhere('is_main_warehouse', 0);
                })
                ->orderBy('id')
                ->value('id');

            if ($retailId !== null) {
                return (int) $retailId;
            }
        }

        $firstId = static::query()->orderBy('id')->value('id');

        return $firstId !== null ? (int) $firstId : null;
    }

    /**
     * Show header branch switcher only when multiple retail branches exist.
     */
    public static function showBranchSwitcher(): bool
    {
        if (! Schema::hasTable('shops') || static::query()->count() <= 1) {
            return false;
        }

        if (! static::usesWarehouseTransferWorkflow()) {
            return false;
        }

        if (! Schema::hasColumn('shops', 'is_main_warehouse')) {
            return static::query()->count() > 1;
        }

        $retailCount = static::query()
            ->where(function ($q) {
                $q->whereNull('is_main_warehouse')
                    ->orWhere('is_main_warehouse', false)
                    ->orWhere('is_main_warehouse', 0);
            })
            ->count();

        return $retailCount > 1;
    }

    /**
     * Shop whose inventory is reduced for marketplace Excel import and marketplace-sales
     * manual entries — retail (e.g. Clickmart), never the main warehouse when a branch holds sellable stock.
     *
     * Priority: config marketplace_import.inventory_shop_id → non-main session shop →
     * non-main shop named like "clickmart" → effectivePosShopId() → session → first shop.
     */
    public static function marketplaceInventoryShopId(): ?int
    {
        if (! Schema::hasTable('shops')) {
            return null;
        }

        if (static::query()->count() === 1) {
            return static::defaultInventoryShopId();
        }

        $configured = config('marketplace_import.inventory_shop_id');
        if ($configured !== null && $configured !== '') {
            $cid = (int) $configured;
            if (static::query()->whereKey($cid)->exists()) {
                return $cid;
            }
        }

        $sessionId = session('current_shop_id');
        if ($sessionId && Schema::hasColumn('shops', 'is_main_warehouse')) {
            $shop = static::query()->find((int) $sessionId);
            if ($shop && ! ($shop->is_main_warehouse ?? false)) {
                return (int) $sessionId;
            }
        }

        $q = static::query();
        if (Schema::hasColumn('shops', 'is_main_warehouse')) {
            $q->where(function ($w) {
                $w->whereNull('is_main_warehouse')
                    ->orWhere('is_main_warehouse', false)
                    ->orWhere('is_main_warehouse', 0);
            });
        }

        $clickmart = (clone $q)->where(function ($w) {
            $w->whereRaw('LOWER(shop_name) LIKE ?', ['%clickmart%'])
                ->orWhereRaw('LOWER(COALESCE(shop_code, "")) LIKE ?', ['%clickmart%']);
        })->orderBy('id')->first();

        if ($clickmart) {
            return (int) $clickmart->id;
        }

        $fallback = static::effectivePosShopId($sessionId ? (int) $sessionId : null);
        if ($fallback !== null) {
            return $fallback;
        }

        if ($sessionId) {
            return (int) $sessionId;
        }

        return static::query()->orderBy('id')->value('id');
    }

    /**
     * Shop used for POS: retail floor only. If the session is on the main warehouse,
     * returns the first non–main-warehouse shop so sales and stock never use central-store inventory.
     */
    public static function effectivePosShopId(?int $sessionShopId = null): ?int
    {
        if (! Schema::hasTable('shops')) {
            return null;
        }

        if (static::query()->count() === 1) {
            $onlyId = static::query()->orderBy('id')->value('id');

            return $onlyId !== null ? (int) $onlyId : null;
        }

        $sessionShopId = $sessionShopId ?? (session('current_shop_id') ? (int) session('current_shop_id') : null);

        if (! Schema::hasColumn('shops', 'is_main_warehouse')) {
            return $sessionShopId;
        }

        $firstRetailId = static::query()
            ->where(function ($q) {
                $q->whereNull('is_main_warehouse')
                    ->orWhere('is_main_warehouse', false)
                    ->orWhere('is_main_warehouse', 0);
            })
            ->orderBy('id')
            ->value('id');

        if (!$sessionShopId) {
            return $firstRetailId ? (int) $firstRetailId : null;
        }

        $shop = static::query()->find($sessionShopId);
        if (!$shop) {
            return $firstRetailId ? (int) $firstRetailId : null;
        }

        $isMain = (bool) ($shop->is_main_warehouse ?? false);
        if (!$isMain) {
            return (int) $sessionShopId;
        }

        return $firstRetailId ? (int) $firstRetailId : null;
    }

    /**
     * Branch IDs for filtering penjualan in lists and dashboard when a branch is selected in session.
     * POS stores sales under effectivePosShopId(); session may still be the main warehouse — include both.
     * Empty array: caller should not filter by shop (no branch in session; show all branches).
     *
     * @return int[]
     */
    public static function penjualanShopScopeIdsForSession(): array
    {
        if (!Schema::hasColumn('penjualan', 'shop_id')) {
            return [];
        }

        $sessionShopId = session('current_shop_id');
        if ($sessionShopId === null || $sessionShopId === '') {
            return [];
        }

        $sessionShopId = (int) $sessionShopId;
        $posShopId = static::effectivePosShopId($sessionShopId);

        return array_values(array_unique(array_filter(
            [$sessionShopId, $posShopId],
            static function ($id) {
                return $id !== null && $id !== 0;
            }
        )));
    }

    public function products()
    {
        return $this->hasMany(Produk::class, 'shop_id', 'id');
    }
}
