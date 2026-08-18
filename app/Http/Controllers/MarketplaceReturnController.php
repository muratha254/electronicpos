<?php

namespace App\Http\Controllers;

use App\Models\MarketplaceReturn;
use App\Models\MarketplaceSaleItem;
use App\Models\Penjualan;
use App\Models\PenjualanDetail;
use App\Models\PenjualanReturn;
use App\Models\Produk;
use App\Models\User;
use App\Services\PosSaleReturnService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MarketplaceReturnController extends Controller
{
    protected function baseQuery()
    {
        $q = MarketplaceReturn::query()->orderByDesc('created_at');

        $user = auth()->user();
        if ($user && !$user->isSuperAdmin() && $user->vendor_id) {
            $q->where('vendor_id', $user->vendor_id);
        }

        $shopId = session('current_shop_id');
        if ($shopId) {
            $q->where('shop_id', $shopId);
        }

        return $q;
    }

    public function index(Request $request)
    {
        if (!Schema::hasTable('marketplace_returns')) {
            $user = auth()->user();

            return view('marketplace-returns.index', [
                'returns' => collect(),
                'stats' => [
                    'total' => 0,
                    'pending' => 0,
                    'damaged' => 0,
                    'total_refunded' => 0,
                ],
                'filters' => [
                    'q' => '',
                    'platform' => '',
                    'status' => '',
                ],
                'migrationMissing' => true,
                'canProcess' => $user && ($user->hasRole(User::ROLE_ADMIN) || $user->isSuperAdmin()),
                'returnPrefill' => null,
            ]);
        }

        $q = $this->baseQuery();

        if ($request->filled('q')) {
            $term = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $request->q) . '%';
            $q->where(function ($w) use ($term) {
                $w->where('product_name', 'like', $term)
                    ->orWhere('notes', 'like', $term);
            });
        }

        if ($request->filled('platform')) {
            $q->where('platform', $request->platform);
        }

        if ($request->filled('status')) {
            $q->where('status', $request->status);
        }

        $returns = $q->with(['penjualanReturn.detail', 'saleItem.penjualanDetail'])->paginate(25)->withQueryString();

        $statsBase = $this->baseQuery();
        $stats = [
            'total' => (clone $statsBase)->count(),
            'pending' => (clone $statsBase)->where('status', MarketplaceReturn::STATUS_PENDING)->count(),
            'damaged' => (clone $statsBase)->where('reason', MarketplaceReturn::REASON_DAMAGED)->count(),
            'total_refunded' => (clone $statsBase)->where('status', MarketplaceReturn::STATUS_REFUNDED)->sum('refund_amount'),
        ];

        $user = auth()->user();

        $returnPrefill = null;
        if (Schema::hasTable('marketplace_sale_items') && $request->filled('from_sale')) {
            $sale = $this->findSaleItemScoped((int) $request->from_sale);
            if ($sale) {
                $issueSummary = '';
                if ($sale->issue_type) {
                    $labels = [
                        'damaged' => 'Damaged',
                        'defect' => 'Defect',
                        'not_as_described' => 'Not as described',
                        'wrong_item' => 'Wrong item',
                        'other' => 'Other',
                    ];
                    $issueSummary = ($labels[$sale->issue_type] ?? $sale->issue_type);
                    if ($sale->issue_notes) {
                        $issueSummary .= ': ' . $sale->issue_notes;
                    }
                }
                $returnPrefill = [
                    'product_name' => $sale->product_name,
                    'platform' => $sale->platform,
                    'quantity' => $sale->quantity,
                    'sale_item_id' => $sale->id,
                    'notes_seed' => trim('Jumia/Kilimall sale #' . $sale->id . ($issueSummary !== '' ? ' — Customer report: ' . $issueSummary : '')),
                ];
            }
        }

        return view('marketplace-returns.index', [
            'returns' => $returns,
            'stats' => $stats,
            'filters' => [
                'q' => $request->get('q', ''),
                'platform' => $request->get('platform', ''),
                'status' => $request->get('status', ''),
            ],
            'migrationMissing' => false,
            'canProcess' => $user && ($user->hasRole(User::ROLE_ADMIN) || $user->isSuperAdmin()),
            'returnPrefill' => $returnPrefill,
        ]);
    }

    public function store(Request $request)
    {
        if (!Schema::hasTable('marketplace_returns')) {
            return redirect()->back()->with('error', 'Database table missing. Run migrations.');
        }

        $validated = $request->validate([
            'product_name' => 'required|string|max:255',
            'platform' => 'required|string|in:direct_sale,jumia,kilimall',
            'quantity' => 'required|numeric|min:0.001',
            'reason' => 'required|string|in:damaged_item,wrong_item,not_as_described,customer_changed_mind,other',
            'refund_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:5000',
            'marketplace_sale_item_id' => 'nullable|integer',
        ]);

        $user = auth()->user();

        $saleItemId = null;
        if (!empty($validated['marketplace_sale_item_id']) && Schema::hasTable('marketplace_sale_items')) {
            $linked = $this->findSaleItemScoped((int) $validated['marketplace_sale_item_id']);
            if (!$linked) {
                return redirect()->back()->withInput()->with('error', 'Linked sale item is invalid or not in your branch.');
            }
            $saleItemId = $linked->id;
        }

        $row = new MarketplaceReturn();
        $row->shop_id = session('current_shop_id');
        $row->vendor_id = $user && !$user->isSuperAdmin() ? $user->vendor_id : null;
        $row->marketplace_sale_item_id = $saleItemId;
        $row->product_name = $validated['product_name'];
        $row->platform = $validated['platform'];
        $row->quantity = $validated['quantity'];
        $row->reason = $validated['reason'];
        $row->refund_amount = $validated['refund_amount'] ?? 0;
        $row->notes = $validated['notes'] ?? null;
        $row->status = MarketplaceReturn::STATUS_PENDING;
        $row->created_by = $user?->id;
        $row->save();

        return redirect()->route('marketplace-returns.index')->with('success', 'Return logged successfully.');
    }

    public function approve(Request $request, $id)
    {
        $this->authorizeAction();

        $row = $this->findScoped($id);
        if (!$row || $row->status !== MarketplaceReturn::STATUS_PENDING) {
            return redirect()->back()->with('error', 'Return cannot be approved.');
        }

        $appliedPosReturn = false;
        try {
            DB::transaction(function () use ($row, &$appliedPosReturn) {
                if (Schema::hasColumn('marketplace_returns', 'id_penjualan_return') && $row->id_penjualan_return) {
                    $pr = PenjualanReturn::find($row->id_penjualan_return);
                    if ($pr) {
                        app(PosSaleReturnService::class)->approveReturn($pr, (int) auth()->id());
                        $appliedPosReturn = true;

                        return;
                    }
                }

                $reasonCode = (string) ($row->reason ?? PosSaleReturnService::REASON_OTHER);
                $restocks = PosSaleReturnService::reasonRestocksInventory($reasonCode);
                if ($restocks) {
                    $shopId = (int) ($row->shop_id ?? 0);
                    $product = Produk::query()
                        ->when($shopId > 0 && Schema::hasColumn('produk', 'shop_id'), function ($q) use ($shopId) {
                            $q->where('shop_id', $shopId);
                        })
                        ->where('id_produk', (int) $row->id_produk)
                        ->lockForUpdate()
                        ->first();
                    if ($product) {
                        $product->stok = (float) ($product->stok ?? 0) + (float) ($row->quantity ?? 0);
                        $product->save();
                    }
                }

                $row->status = MarketplaceReturn::STATUS_APPROVED;
                $row->processed_by = auth()->id();
                $row->processed_at = now();
                $row->save();
            });
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        $msg = $appliedPosReturn
            ? 'Return approved. Stock was increased when the return reason restocks inventory; only damaged items skip restocking.'
            : 'Return approved.';

        return redirect()->back()->with('success', $msg);
    }

    public function reject(Request $request, $id)
    {
        $this->authorizeAction();

        $row = $this->findScoped($id);
        if (!$row || $row->status !== MarketplaceReturn::STATUS_PENDING) {
            return redirect()->back()->with('error', 'Return cannot be rejected.');
        }

        try {
            DB::transaction(function () use ($row) {
                if (Schema::hasColumn('marketplace_returns', 'id_penjualan_return') && $row->id_penjualan_return) {
                    $pr = PenjualanReturn::find($row->id_penjualan_return);
                    if ($pr) {
                        app(PosSaleReturnService::class)->rejectReturn($pr, (int) auth()->id());

                        return;
                    }
                }

                $row->status = MarketplaceReturn::STATUS_REJECTED;
                $row->processed_by = auth()->id();
                $row->processed_at = now();
                $row->save();
            });
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Return rejected.');
    }

    public function markRefunded(Request $request, $id)
    {
        $this->authorizeAction();

        $row = $this->findScoped($id);
        if (!$row || $row->status !== MarketplaceReturn::STATUS_APPROVED) {
            return redirect()->back()->with('error', 'Only approved returns can be marked as refunded.');
        }

        $row->status = MarketplaceReturn::STATUS_REFUNDED;
        $row->processed_by = auth()->id();
        $row->processed_at = now();
        $row->save();

        return redirect()->back()->with('success', 'Marked as refunded.');
    }

    protected function authorizeAction(): void
    {
        $u = auth()->user();
        if (!$u) {
            abort(403);
        }
        if ($u->hasRole(User::ROLE_ADMIN) || $u->isSuperAdmin()) {
            return;
        }
        abort(403, 'Only administrators can approve, reject, or mark marketplace returns as refunded.');
    }

    protected function findScoped($id): ?MarketplaceReturn
    {
        if (!Schema::hasTable('marketplace_returns')) {
            return null;
        }

        $q = MarketplaceReturn::query()->where('id', $id);
        $user = auth()->user();
        if ($user && !$user->isSuperAdmin() && $user->vendor_id) {
            $q->where('vendor_id', $user->vendor_id);
        }
        $shopId = session('current_shop_id');
        if ($shopId) {
            $q->where('shop_id', $shopId);
        }

        return $q->first();
    }

    protected function findSaleItemScoped(int $id): ?MarketplaceSaleItem
    {
        if (!Schema::hasTable('marketplace_sale_items') || $id < 1) {
            return null;
        }

        $q = MarketplaceSaleItem::query()->where('id', $id);
        $user = auth()->user();
        if ($user && !$user->isSuperAdmin() && $user->vendor_id) {
            $q->where('vendor_id', $user->vendor_id);
        }
        $shopId = session('current_shop_id');
        if ($shopId) {
            $q->where('shop_id', $shopId);
        }

        return $q->first();
    }

    /**
     * Find a completed POS sale by receipt number or marketplace reference (order ref / line ref).
     */
    public function lookupSale(Request $request)
    {
        $term = trim((string) $request->get('q', ''));
        if (mb_strlen($term) < 2) {
            return response()->json(['message' => 'Enter at least 2 characters.'], 422);
        }

        $shopId = session('current_shop_id');

        $saleQuery = Penjualan::query()
            ->when(Schema::hasColumn('penjualan', 'status'), function ($q) {
                $q->where(function ($w) {
                    $w->whereNull('status')->orWhere('status', 'completed');
                });
            })
            ->when(Schema::hasColumn('penjualan', 'sale_type'), function ($q) {
                $q->where(function ($w) {
                    $w->where('sale_type', 'normal')->orWhereNull('sale_type');
                });
            });

        if ($shopId && Schema::hasColumn('penjualan', 'shop_id')) {
            $saleQuery->where('shop_id', $shopId);
        }

        $saleQuery->where(function ($q) use ($term) {
            $q->where('receiptno', $term);
            if (Schema::hasColumn('penjualan', 'marketplace_order_ref')) {
                $q->orWhere('marketplace_order_ref', $term);
            }
            if (Schema::hasColumn('penjualan_detail', 'channel_order_reference')) {
                $q->orWhereExists(function ($sub) use ($term) {
                    $sub->select(DB::raw(1))
                        ->from('penjualan_detail')
                        ->whereColumn('penjualan_detail.id_penjualan', 'penjualan.id_penjualan')
                        ->where('penjualan_detail.channel_order_reference', $term);
                });
            }
        });

        $sale = $saleQuery->orderByDesc('id_penjualan')->first();

        if (!$sale && Schema::hasTable('marketplace_sale_items')) {
            $msQuery = MarketplaceSaleItem::query();
            $user = auth()->user();
            if ($user && !$user->isSuperAdmin() && $user->vendor_id) {
                $msQuery->where('vendor_id', $user->vendor_id);
            }
            if ($shopId && Schema::hasColumn('marketplace_sale_items', 'shop_id')) {
                $msQuery->where('shop_id', $shopId);
            }
            $msRows = $msQuery
                ->where(function ($q) use ($term) {
                    $q->where('order_reference', $term);
                    if (is_numeric($term)) {
                        $q->orWhere('id', (int) $term);
                    }
                })
                ->orderByDesc('id')
                ->get();

            if ($msRows->isNotEmpty()) {
                $items = $msRows->map(function (MarketplaceSaleItem $row) {
                    $rq = MarketplaceReturn::query()->where('marketplace_sale_item_id', $row->id);
                    if (Schema::hasColumn('marketplace_returns', 'status')) {
                        $rq->whereIn('status', [
                            MarketplaceReturn::STATUS_PENDING,
                            MarketplaceReturn::STATUS_APPROVED,
                            MarketplaceReturn::STATUS_REFUNDED,
                        ]);
                    }
                    $alreadyReturned = (float) $rq->sum('quantity');
                    $soldQty = (float) ($row->quantity ?? 0);
                    $remainingQty = max(0, $soldQty - $alreadyReturned);

                    return [
                        'id_penjualan_detail' => null,
                        'marketplace_sale_item_id' => (int) $row->id,
                        'id_produk' => $row->id_produk,
                        'product_name' => $row->product_name ?: 'Unknown',
                        'sale_type' => 'pack',
                        'sold_qty' => $soldQty,
                        'already_returned_qty' => $alreadyReturned,
                        'returnable_qty' => $remainingQty,
                    ];
                })->values();

                $firstPlatform = strtolower((string) ($msRows->first()->platform ?? ''));
                $platformLabel = $firstPlatform === 'kilimall'
                    ? 'Kilimall'
                    : ($firstPlatform === 'jumia' ? 'Jumia' : 'Marketplace');

                return response()->json([
                    'sale' => [
                        'id_penjualan' => null,
                        'receiptno' => $term,
                        'platform' => $platformLabel,
                    ],
                    'items' => $items,
                ]);
            }
        }

        if (!$sale) {
            return response()->json(['message' => 'No matching sale found for this receipt or reference.'], 404);
        }

        $details = PenjualanDetail::with('produk')
            ->where('id_penjualan', $sale->id_penjualan)
            ->get();

        $items = $details->map(function ($detail) {
            $rq = PenjualanReturn::where('id_penjualan_detail', $detail->id_penjualan_detail);
            if (Schema::hasColumn('penjualan_returns', 'status')) {
                $rq->whereIn('status', PosSaleReturnService::statusesThatReserveReturnQuantity());
            }
            $alreadyReturned = $rq->sum('returned_quantity');
            $soldQty = (float) $detail->jumlah;
            $remainingQty = max(0, $soldQty - (float) $alreadyReturned);

            return [
                'id_penjualan_detail' => $detail->id_penjualan_detail,
                'id_produk' => $detail->id_produk,
                'product_name' => $detail->produk->nama_produk ?? 'Unknown',
                'sale_type' => $detail->sale_type ?? 'pack',
                'sold_qty' => $soldQty,
                'already_returned_qty' => (float) $alreadyReturned,
                'returnable_qty' => $remainingQty,
            ];
        });

        $mp = $sale->resolvedMarketplacePlatform();

        return response()->json([
            'sale' => [
                'id_penjualan' => $sale->id_penjualan,
                'receiptno' => $sale->receiptno,
                'platform' => $mp === 'kilimall' ? 'Kilimall' : ($mp === 'jumia' ? 'Jumia' : 'Direct Sale'),
            ],
            'items' => $items,
        ]);
    }

    /**
     * Log return against a POS sale (stock restock vs loss by reason).
     */
    public function storeFromPosSale(Request $request)
    {
        if (!Schema::hasTable('marketplace_returns')) {
            return redirect()->back()->with('error', 'Database table missing. Run migrations.');
        }

        $validReasons = implode(',', [
            PosSaleReturnService::REASON_DAMAGED,
            PosSaleReturnService::REASON_WRONG,
            PosSaleReturnService::REASON_NOT_AS_DESCRIBED,
            PosSaleReturnService::REASON_CHANGED_MIND,
            PosSaleReturnService::REASON_OTHER,
        ]);

        $validated = $request->validate([
            'id_penjualan' => 'nullable|integer|exists:penjualan,id_penjualan',
            'items' => 'required|array|min:1',
            'items.*.id_penjualan_detail' => 'nullable|integer|exists:penjualan_detail,id_penjualan_detail',
            'items.*.marketplace_sale_item_id' => 'nullable|integer|exists:marketplace_sale_items,id',
            'items.*.qty' => 'required|numeric|min:0',
            'items.*.reason' => 'required|string|in:' . $validReasons,
            'notes' => 'nullable|string|max:5000',
        ]);

        $marketOnly = empty($validated['id_penjualan']);
        if ($marketOnly) {
            $user = auth()->user();
            $created = 0;
            foreach ($validated['items'] as $row) {
                $qty = (float) ($row['qty'] ?? 0);
                $saleItemId = (int) ($row['marketplace_sale_item_id'] ?? 0);
                if ($qty <= 0 || $saleItemId <= 0) {
                    continue;
                }
                $saleItem = $this->findSaleItemScoped($saleItemId);
                if (!$saleItem) {
                    continue;
                }
                $alreadyReturned = (float) MarketplaceReturn::query()
                    ->where('marketplace_sale_item_id', $saleItem->id)
                    ->when(Schema::hasColumn('marketplace_returns', 'status'), function ($q) {
                        $q->whereIn('status', [
                            MarketplaceReturn::STATUS_PENDING,
                            MarketplaceReturn::STATUS_APPROVED,
                            MarketplaceReturn::STATUS_REFUNDED,
                        ]);
                    })
                    ->sum('quantity');
                $maxReturnable = max(0, (float) $saleItem->quantity - $alreadyReturned);
                if ($qty > $maxReturnable) {
                    return redirect()->back()->withInput()->with('error', 'Return qty exceeds remaining returnable amount for '.$saleItem->product_name.'.');
                }

                $mr = new MarketplaceReturn();
                $mr->shop_id = session('current_shop_id');
                $mr->vendor_id = $user && !$user->isSuperAdmin() ? $user->vendor_id : null;
                $mr->marketplace_sale_item_id = $saleItem->id;
                $mr->product_name = $saleItem->product_name ?: 'Product';
                $mr->id_produk = $saleItem->id_produk;
                $mr->platform = in_array($saleItem->platform, ['jumia', 'kilimall'], true) ? $saleItem->platform : 'direct_sale';
                $mr->quantity = $qty;
                $mr->reason = $row['reason'];
                $mr->refund_amount = 0;
                $mr->notes = $validated['notes'] ?? null;
                $mr->status = MarketplaceReturn::STATUS_PENDING;
                $mr->created_by = $user ? $user->id : null;
                $mr->save();
                $created++;
            }
            if ($created === 0) {
                return redirect()->back()->withInput()->with('error', 'No valid marketplace sale lines were selected for return.');
            }

            return redirect()->route('marketplace-returns.index')->with('success', 'Return submitted for administrator approval.');
        }

        $sale = Penjualan::findOrFail($validated['id_penjualan']);
        $shopId = session('current_shop_id');
        if ($shopId && Schema::hasColumn('penjualan', 'shop_id') && $sale->shop_id && (int) $sale->shop_id !== (int) $shopId) {
            return redirect()->back()->with('error', 'This sale belongs to a different branch.');
        }

        $itemsPayload = [];
        foreach ($validated['items'] as $row) {
            $qty = (float) ($row['qty'] ?? 0);
            if ($qty <= 0) {
                continue;
            }
            $itemsPayload[] = [
                'id_penjualan_detail' => (int) $row['id_penjualan_detail'],
                'qty' => $qty,
                'reason' => $row['reason'],
            ];
        }

        if (count($itemsPayload) === 0) {
            return redirect()->back()->with('error', 'Enter at least one quantity to return.');
        }

        foreach ($itemsPayload as $row) {
            $belongs = PenjualanDetail::where('id_penjualan', $sale->id_penjualan)
                ->where('id_penjualan_detail', $row['id_penjualan_detail'])
                ->exists();
            if (!$belongs) {
                return redirect()->back()->with('error', 'One or more lines do not belong to this sale.');
            }
        }

        try {
            $createdReturns = app(PosSaleReturnService::class)->processReturnLines($sale, $itemsPayload, null, (int) auth()->id());
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        $user = auth()->user();
        $mp = $sale->resolvedMarketplacePlatform();
        $platformKey = $mp === 'kilimall' ? 'kilimall' : ($mp === 'jumia' ? 'jumia' : 'direct_sale');

        foreach ($itemsPayload as $row) {
            $detail = PenjualanDetail::with('produk')->where('id_penjualan_detail', $row['id_penjualan_detail'])->first();
            if (!$detail) {
                continue;
            }
            $saleItem = null;
            if (Schema::hasTable('marketplace_sale_items') && Schema::hasColumn('marketplace_sale_items', 'id_penjualan_detail')) {
                $saleItem = MarketplaceSaleItem::where('id_penjualan_detail', $detail->id_penjualan_detail)->first();
            }

            $prModel = $createdReturns->get((int) $row['id_penjualan_detail']);

            $mr = new MarketplaceReturn();
            $mr->shop_id = session('current_shop_id');
            $mr->vendor_id = $user && !$user->isSuperAdmin() ? $user->vendor_id : null;
            if (Schema::hasColumn('marketplace_returns', 'id_penjualan')) {
                $mr->id_penjualan = $sale->id_penjualan;
            }
            if (Schema::hasColumn('marketplace_returns', 'id_penjualan_return') && $prModel) {
                $mr->id_penjualan_return = $prModel->id;
            }
            $mr->marketplace_sale_item_id = $saleItem ? $saleItem->id : null;
            $mr->product_name = $detail->produk->nama_produk ?? 'Product';
            $mr->id_produk = $detail->id_produk;
            $mr->platform = $platformKey;
            $mr->quantity = $row['qty'];
            $mr->reason = $row['reason'];
            $mr->refund_amount = MarketplaceReturn::refundFromDetailAndQty($detail, (float) $row['qty']);
            $mr->notes = $validated['notes'] ?? null;
            $mr->status = MarketplaceReturn::STATUS_PENDING;
            $mr->created_by = $user ? $user->id : null;
            $mr->processed_by = null;
            $mr->processed_at = null;
            $mr->save();
        }

        return redirect()->route('marketplace-returns.index')->with('success', 'Return submitted for administrator approval. Inventory and sales totals update when approved.');
    }
}
