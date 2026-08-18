<?php

namespace App\Http\Controllers;

use App\Models\MarketplaceSaleItem;
use App\Models\Produk;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class MarketplaceSaleItemController extends Controller
{
    protected function isAdminLike(): bool
    {
        $u = auth()->user();
        return (bool) ($u && ($u->isSuperAdmin() || $u->hasRole(User::ROLE_ADMIN)));
    }

    protected function baseQuery()
    {
        $q = MarketplaceSaleItem::query()->orderByDesc('created_at');

        $user = auth()->user();
        // POS-synced rows may have vendor_id null; include them for vendor-scoped users.
        if ($user && !$user->isSuperAdmin() && $user->vendor_id) {
            $q->where(function ($w) use ($user) {
                $w->where('vendor_id', $user->vendor_id)->orWhereNull('vendor_id');
            });
        }

        $shopId = session('current_shop_id');
        if ($shopId) {
            $q->where(function ($w) use ($shopId) {
                $w->where('shop_id', $shopId)->orWhereNull('shop_id');
            });
        }

        // Non-admin users can only see rows they personally recorded.
        if ($user && !$this->isAdminLike()) {
            $q->where('created_by', (int) $user->id);
        }

        return $q;
    }

    protected function findScoped($id): ?MarketplaceSaleItem
    {
        if (!Schema::hasTable('marketplace_sale_items')) {
            return null;
        }

        $q = MarketplaceSaleItem::query()->where('id', $id);
        $user = auth()->user();
        if ($user && !$user->isSuperAdmin() && $user->vendor_id) {
            $q->where(function ($w) use ($user) {
                $w->where('vendor_id', $user->vendor_id)->orWhereNull('vendor_id');
            });
        }
        $shopId = session('current_shop_id');
        if ($shopId) {
            $q->where(function ($w) use ($shopId) {
                $w->where('shop_id', $shopId)->orWhereNull('shop_id');
            });
        }
        if ($user && !$this->isAdminLike()) {
            $q->where('created_by', (int) $user->id);
        }

        return $q->first();
    }

    protected function canModify(): bool
    {
        $u = auth()->user();
        if (!$u) {
            return false;
        }
        if ($u->hasRole(User::ROLE_ADMIN)) {
            return true;
        }
        if ($u->isSuperAdmin()) {
            return true;
        }

        if (($u->sal_create ?? false) || ($u->sal_update ?? false) || ($u->inv_update ?? false)) {
            return true;
        }

        // Marketplace sales page is already gated by read permission;
        // allow those users to record/manage their own marketplace entries.
        return $u->hasModulePermission('sales', 'read')
            || $u->hasModulePermission('inventory', 'read');
    }

    /**
     * Deduct marketplace sale quantity from produk.stok (stock is stored in packs).
     */
    private function applyMarketplaceStockDeduction(Produk $produk, float $quantityPacks): void
    {
        $qty = max(0, $quantityPacks);
        if ($qty <= 0) {
            return;
        }

        $stockPacks = (float) ($produk->stok ?? 0);
        if ($stockPacks < $qty) {
            throw ValidationException::withMessages([
                'quantity' => 'Insufficient stock for "' . ($produk->nama_produk ?? 'Product') . '": '
                    . $stockPacks . ' pack(s) available, ' . $qty . ' pack(s) required.',
            ]);
        }

        $produk->stok = max(0, $stockPacks - $qty);
        $produk->save();
    }

    public function index(Request $request)
    {
        if (!Schema::hasTable('marketplace_sale_items')) {
            return view('marketplace-sales.index', [
                'items' => collect(),
                'stats' => ['total' => 0, 'pending' => 0, 'delivered' => 0, 'with_issue' => 0],
                'filters' => ['q' => '', 'platform' => '', 'delivery_status' => '', 'issue' => ''],
                'migrationMissing' => true,
                'canModify' => $this->canModify(),
                'products' => collect(),
            ]);
        }

        $q = $this->baseQuery();

        if ($request->filled('q')) {
            $term = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $request->q) . '%';
            $q->where(function ($w) use ($term) {
                $w->where('product_name', 'like', $term)
                    ->orWhere('order_reference', 'like', $term)
                    ->orWhere('notes', 'like', $term)
                    ->orWhere('issue_notes', 'like', $term);
            });
        }

        if ($request->filled('platform')) {
            $q->where('platform', $request->platform);
        }

        if ($request->filled('delivery_status')) {
            $q->where('delivery_status', $request->delivery_status);
        }

        if ($request->get('issue') === '1') {
            $q->whereNotNull('issue_reported_at');
        } elseif ($request->get('issue') === '0') {
            $q->whereNull('issue_reported_at');
        }

        $items = $q->paginate(25)->withQueryString();

        $statsBase = $this->baseQuery();
        $stats = [
            'total' => (clone $statsBase)->count(),
            'pending' => (clone $statsBase)->where('delivery_status', MarketplaceSaleItem::DELIVERY_PENDING)->count(),
            'delivered' => (clone $statsBase)->where('delivery_status', MarketplaceSaleItem::DELIVERY_DELIVERED)->count(),
            'with_issue' => (clone $statsBase)->whereNotNull('issue_reported_at')->count(),
        ];

        $products = collect();
        if ($this->canModify()) {
            // Dropdown for manual marketplace entry (up to a reasonable number for performance).
            $products = Produk::query()
                ->forCurrentShop()
                ->where('stok', '>', 0)
                ->orderBy('nama_produk')
                ->limit(500)
                ->get(['id_produk', 'nama_produk', 'stok']);
        }

        return view('marketplace-sales.index', [
            'items' => $items,
            'stats' => $stats,
            'filters' => [
                'q' => $request->get('q', ''),
                'platform' => $request->get('platform', ''),
                'delivery_status' => $request->get('delivery_status', ''),
                'issue' => $request->get('issue', ''),
            ],
            'migrationMissing' => false,
            'canModify' => $this->canModify(),
            'products' => $products,
        ]);
    }

    public function store(Request $request)
    {
        if (!$this->canModify()) {
            abort(403);
        }

        if (!Schema::hasTable('marketplace_sale_items')) {
            return redirect()->back()->with('error', 'Run migrations to enable this feature.');
        }

        $validated = $request->validate([
            'id_produk' => 'required|integer|exists:produk,id_produk',
            'product_name' => 'nullable|string|max:255',
            'platform' => 'required|string|in:jumia,kilimall',
            'quantity' => 'required|numeric|min:0.001',
            'order_reference' => 'nullable|string|max:128',
            'notes' => 'nullable|string|max:2000',
        ]);

        $user = auth()->user();
        $inventoryShopId = Shop::marketplaceInventoryShopId();
        $idProduk = (int) $validated['id_produk'];

        $row = null;
        DB::transaction(function () use ($validated, $user, $inventoryShopId, $idProduk, &$row) {
            $prod = Produk::query()->where('id_produk', $idProduk)->lockForUpdate()->firstOrFail();

            if ($inventoryShopId && $prod->shop_id !== null && (int) $prod->shop_id !== (int) $inventoryShopId) {
                throw ValidationException::withMessages([
                    'id_produk' => 'This product is not in the marketplace retail inventory (e.g. Clickmart). Transfer stock from Main Store first.',
                ]);
            }

            $availableStock = (float) ($prod->stok ?? 0);
            $requestedQty = (float) $validated['quantity'];
            if ($requestedQty > $availableStock) {
                throw ValidationException::withMessages([
                    'quantity' => 'Quantity exceeds available shop stock for "' . ($prod->nama_produk ?? 'Product') . '". '
                        . 'Available: ' . rtrim(rtrim(number_format($availableStock, 3, '.', ''), '0'), '.') . ' pack(s).',
                ]);
            }

            $productName = trim((string) ($validated['product_name'] ?? ''));
            if ($productName === '') {
                $productName = (string) $prod->nama_produk;
            }

            $this->applyMarketplaceStockDeduction($prod, $requestedQty);

            $row = new MarketplaceSaleItem();
            $row->shop_id = $inventoryShopId;
            $row->vendor_id = $user && !$user->isSuperAdmin() ? $user->vendor_id : null;
            $row->id_produk = $idProduk;
            $row->product_name = $productName;
            $row->platform = $validated['platform'];
            $row->quantity = $validated['quantity'];
            $row->order_reference = $validated['order_reference'] ?? null;
            $row->notes = $validated['notes'] ?? null;
            $row->delivery_status = MarketplaceSaleItem::DELIVERY_PENDING;
            $row->created_by = $user?->id;
            $row->save();
        });

        return redirect()->route('marketplace-sales.index')->with(
            'success',
            'Sale recorded and inventory updated (packs deducted). Delivery stays Pending until you mark delivered.'
        );
    }

    public function markDelivered(Request $request, $id)
    {
        if (!$this->canModify()) {
            abort(403);
        }

        $row = $this->findScoped($id);
        if (!$row || $row->delivery_status !== MarketplaceSaleItem::DELIVERY_PENDING) {
            return redirect()->back()->with('error', 'Only items pending delivery can be marked delivered.');
        }

        $row->delivery_status = MarketplaceSaleItem::DELIVERY_DELIVERED;
        $row->delivered_at = now();
        $row->save();

        return redirect()->back()->with('success', 'Marked as delivered.');
    }

    public function reportIssue(Request $request, $id)
    {
        if (!$this->canModify()) {
            abort(403);
        }

        $row = $this->findScoped($id);
        if (!$row) {
            return redirect()->back()->with('error', 'Sale item not found.');
        }

        if ($row->delivery_status !== MarketplaceSaleItem::DELIVERY_DELIVERED) {
            return redirect()->back()->with('error', 'Mark the item as delivered first, then record customer-reported damage or defects.');
        }

        if ($row->issue_reported_at) {
            return redirect()->back()->with('error', 'A customer issue is already recorded for this item.');
        }

        $v = \Validator::make($request->all(), [
            'issue_type' => 'required|string|in:damaged,defect,not_as_described,wrong_item,other',
            'issue_notes' => 'nullable|string|max:5000',
        ]);
        if ($v->fails()) {
            return redirect()->route('marketplace-sales.index', $request->query())
                ->withErrors($v, 'issue')
                ->withInput()
                ->with('open_issue_modal', (int) $id);
        }
        $validated = $v->validated();

        $row->issue_type = $validated['issue_type'];
        $row->issue_notes = $validated['issue_notes'] ?? null;
        $row->issue_reported_at = now();
        $row->save();

        return redirect()->back()->with('success', 'Customer issue recorded. You can log a return/refund on the Returns page if needed.');
    }
}
