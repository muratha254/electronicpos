<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Produk;
use App\Models\PurchaseOrderBatch;
use App\Models\PurchaseOrderBatchItem;
use App\Models\Supplier;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Schema;
use Illuminate\Http\JsonResponse;
use App\Models\GoodsReceived;
use App\Models\Setting;
use App\Models\Shop;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;
use Barryvdh\DomPDF\Facade as PDF;
use Carbon\Carbon;

class PurchaseOrderController extends Controller
{
    private function ensurePurchaseOrderAdmin(): void
    {
        $user = auth()->user();
        if (!$user || (!$user->hasRole('admin') && !$user->isSuperAdmin())) {
            abort(403, 'Only administrators can create or edit purchase orders.');
        }
    }

    public function index()
    {
        $user = auth()->user();
        $isAdminLike = $user && ($user->isSuperAdmin() || $user->hasRole('admin'));

        $branches = collect();
        if ($isAdminLike) {
            $branches = Shop::orderBy('shop_name')->get(['id', 'shop_name', 'shop_code']);
        }

        $suppliers = Supplier::orderBy('nama')->get(['id_supplier', 'nama']);

        return view('purchase_orders.index', compact('branches', 'isAdminLike', 'suppliers'));
    }

    public function createMulti(Request $request)
    {
        $this->ensurePurchaseOrderAdmin();

        $shopId = session('current_shop_id');

        // Show all suppliers so users can reuse the same vendor across branches (avoid duplicate supplier records)
        $suppliers = Supplier::orderBy('nama')->get(['id_supplier', 'nama']);

        $selectedProductId = $request->query('product_id');
        $prefillProductName = null;
        if ($selectedProductId) {
            $prefillProductName = Produk::where('id_produk', $selectedProductId)
                ->when($shopId, fn ($q) => $q->where('shop_id', $shopId))
                ->value('nama_produk');
        }

        $user = auth()->user();
        $isAdminLike = $user && ($user->isSuperAdmin() || $user->hasRole('admin'));

        return view('purchase_orders.create', [
            'suppliers' => $suppliers,
            'prefillProductName' => $prefillProductName,
            'isAdminLike' => $isAdminLike,
        ]);
    }

    public function storeMulti(Request $request)
    {
        $this->ensurePurchaseOrderAdmin();

        $rawItems = collect($request->input('items', []));
        $filteredItems = $rawItems->filter(function ($row) {
            if (! is_array($row)) {
                return false;
            }
            $name = trim((string) ($row['product_name'] ?? ''));
            $pid = $row['product_id'] ?? null;
            $qty = (int) ($row['quantity'] ?? 0);

            if ($qty < 1) {
                return false;
            }

            return $name !== '' || ($pid !== null && $pid !== '');
        })->values();

        $request->merge(['items' => $filteredItems->all()]);

        $validated = $request->validate([
            'order_date' => 'required|date',
            'po_number' => 'required|string|max:100',
            'supplier_id' => 'required|exists:supplier,id_supplier',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_name' => 'nullable|string|max:255',
            'items.*.product_id' => 'nullable|exists:produk,id_produk',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'nullable|numeric|min:0',
        ]);

        $shopId = session('current_shop_id');
        if (! $shopId) {
            return response()->json(['message' => 'No branch selected.'], 422);
        }

        $supplierId = (int) $validated['supplier_id'];

        $items = collect($validated['items'])
            ->map(function ($item) use ($shopId, $supplierId) {
                $qty = (int) ($item['quantity'] ?? 0);
                $price = (float) ($item['unit_price'] ?? 0);
                $productName = trim((string) ($item['product_name'] ?? ''));

                if ($productName === '' && ! empty($item['product_id'])) {
                    $existing = Produk::find($item['product_id']);
                    $productName = trim((string) ($existing->nama_produk ?? ''));
                }

                if ($productName === '') {
                    return null;
                }

                $product = $this->resolveProductByName($productName, $shopId, $supplierId, $price);

                return [
                    'product_id' => $product->id_produk,
                    'product_name' => $productName,
                    'supplier_id' => $supplierId,
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'total_price' => round($qty * $price, 2),
                ];
            })
            ->filter()
            ->values();

        if ($items->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'Add at least one item with a product name and quantity.',
            ]);
        }

        $batch = DB::transaction(function () use ($validated, $items, $shopId, $supplierId) {
            $poNumber = trim($validated['po_number']);

            if (PurchaseOrderBatch::where('po_number', $poNumber)->exists()) {
                throw ValidationException::withMessages([
                    'po_number' => 'This purchase order number already exists.',
                ]);
            }

            $batch = PurchaseOrderBatch::create([
                'po_number' => $poNumber,
                'supplier_id' => $supplierId,
                'shop_id' => $shopId,
                'order_date' => $validated['order_date'],
                'notes' => $validated['notes'] ?? null,
                'status' => PurchaseOrderBatch::STATUS_ON_TRANSIT,
            ]);

            $items->each(function ($item) use ($batch) {
                PurchaseOrderBatchItem::create([
                    'batch_id' => $batch->id,
                    'produk_id' => $item['product_id'],
                    'product_name' => $item['product_name'],
                    'supplier_id' => $item['supplier_id'],
                    'quantity' => $item['quantity'],
                    'approved_quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_price' => $item['total_price'],
                ]);
            });

            return $batch;
        });

        $batch->load(['items.product']);

        if ($request->ajax()) {
            $user = auth()->user();
            $isAdminLike = $user && ($user->isSuperAdmin() || $user->hasRole('admin'));

            $payload = [
                'message' => 'Purchase order saved. Status: On Transit.',
                'batch_id' => $batch->id,
                'po_number' => $batch->po_number,
                'show_supplier_share' => $isAdminLike,
            ];

            if ($isAdminLike) {
                $payload['pdf_url'] = route('purchase-orders.batches.supplier-slip-pdf', $batch);
                $payload['share_text'] = $this->buildSupplierNeutralShareText($batch);
                $payload['share_subject'] = 'Order request — ' . $batch->po_number;
            }

            return response()->json($payload);
        }

        return redirect()
            ->route('purchase-orders.index')
            ->with('success', 'Purchase order created. Status: On Transit.');
    }

    public function editMulti(PurchaseOrderBatch $batch)
    {
        $this->ensurePurchaseOrderAdmin();

        $user = auth()->user();
        $isAdminLike = true;
        $shopId = session('current_shop_id');

        if (! $batch->isEditable()) {
            return redirect()
                ->route('purchase-orders.index')
                ->with('error', 'Only purchase orders that are On Transit and not yet received can be edited.');
        }

        $batch->load(['items.product', 'items.supplier', 'supplier']);

        $suppliers = Supplier::orderBy('nama')->get(['id_supplier', 'nama']);
        $productsQuery = Produk::with('supplier')->orderBy('nama_produk');
        if ($shopId) {
            $productsQuery->where('shop_id', $shopId);
        }
        $products = $productsQuery->get(['id_produk', 'nama_produk', 'stok', 'harga_beli', 'id_supplier', 'manufacturer_name']);
        $productOptions = $products->map(function ($product) {
            return [
                'id' => $product->id_produk,
                'name' => $product->nama_produk,
                'stock' => $product->stok,
                'price' => $product->harga_beli,
                'supplier_id' => $product->id_supplier,
                'manufacturer' => $product->manufacturer_name ?? '',
            ];
        });

        $existingItems = $batch->items->map(function ($item) {
            return [
                'product_id' => $item->produk_id,
                'supplier_id' => $item->supplier_id,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
            ];
        })->values();

        return view('purchase_orders.edit', [
            'batch' => $batch,
            'suppliers' => $suppliers,
            'products' => $products,
            'productOptions' => $productOptions,
            'existingItems' => $existingItems,
            'isAdminLike' => $isAdminLike,
        ]);
    }

    public function updateMulti(Request $request, PurchaseOrderBatch $batch)
    {
        $this->ensurePurchaseOrderAdmin();

        $shopId = session('current_shop_id');

        if (! $batch->isEditable()) {
            return response()->json(['message' => 'This purchase order cannot be edited.'], 422);
        }

        $rawItems = collect($request->input('items', []));
        $filteredItems = $rawItems->filter(function ($row) {
            if (! is_array($row)) {
                return false;
            }
            $pid = $row['product_id'] ?? null;
            $sid = $row['supplier_id'] ?? null;
            $qty = (int) ($row['quantity'] ?? 0);

            return $qty >= 1 && $pid !== null && $pid !== '' && $sid !== null && $sid !== '';
        })->values();

        $request->merge(['items' => $filteredItems->all()]);

        $validated = $request->validate([
            'order_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:produk,id_produk',
            'items.*.supplier_id' => 'required|exists:supplier,id_supplier',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'nullable|numeric|min:0',
        ]);

        $items = collect($validated['items'])
            ->map(function ($item) {
                $qty = (int) ($item['quantity'] ?? 0);
                $price = (float) ($item['unit_price'] ?? 0);

                return [
                    'product_id' => $item['product_id'],
                    'supplier_id' => $item['supplier_id'],
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'total_price' => round($qty * $price, 2),
                ];
            })
            ->values();

        DB::transaction(function () use ($batch, $validated, $items, $shopId) {
            $productIds = $items->pluck('product_id')->unique()->values()->all();
            $productShops = Produk::whereIn('id_produk', $productIds)->select('id_produk', 'shop_id')->get();

            if ($productShops->isEmpty() || $productShops->pluck('shop_id')->unique()->count() !== 1 || $productShops->first()->shop_id != $shopId) {
                throw ValidationException::withMessages([
                    'items' => 'All selected products must belong to the current branch.',
                ]);
            }

            $batch->update([
                'order_date' => $validated['order_date'],
                'notes' => $validated['notes'] ?? null,
                'supplier_id' => $items->first()['supplier_id'],
            ]);

            $batch->items()->delete();

            $items->each(function ($item) use ($batch) {
                PurchaseOrderBatchItem::create([
                    'batch_id' => $batch->id,
                    'produk_id' => $item['product_id'],
                    'supplier_id' => $item['supplier_id'],
                    'quantity' => $item['quantity'],
                    'approved_quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_price' => $item['total_price'],
                ]);
            });
        });

        if ($request->ajax()) {
            return response()->json([
                'message' => 'Purchase order updated.',
                'batch_id' => $batch->id,
            ]);
        }

        return redirect()
            ->route('purchase-orders.index')
            ->with('success', 'Purchase order updated.');
    }

    /**
     * PDF for suppliers: product name, manufacturer, quantity only (no supplier names or prices).
     */
    public function supplierSlipPdf(PurchaseOrderBatch $batch)
    {
        $user = auth()->user();
        $isAdminLike = $user && ($user->isSuperAdmin() || $user->hasRole('admin'));
        if (! $isAdminLike) {
            abort(403, 'Only administrators can download or share the supplier item list.');
        }

        $batch->load(['items.product']);
        $setting = Setting::first();
        $lineRows = $this->supplierSlipLineRows($batch);

        $pdf = PDF::loadView('purchase_orders.supplier_slip_pdf', [
            'batch' => $batch,
            'lineRows' => $lineRows,
            'setting' => $setting,
        ]);

        $safePo = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $batch->po_number);

        return $pdf->download('order_items_' . $safePo . '.pdf');
    }

    /**
     * JSON for admin "Send order to supplier" after PO is approved (PDF URL + share text).
     */
    public function supplierSharePayload(PurchaseOrderBatch $batch): JsonResponse
    {
        $user = auth()->user();
        $isAdminLike = $user && ($user->isSuperAdmin() || $user->hasRole('admin'));
        if (! $isAdminLike) {
            abort(403, 'Only administrators can share the supplier item list.');
        }

        $allowedStatuses = array_merge(
            PurchaseOrderBatch::RECEIVABLE_STATUSES,
            [PurchaseOrderBatch::STATUS_RECEIVED, 'completed']
        );
        if (! in_array($batch->status, $allowedStatuses, true)) {
            return response()->json([
                'message' => 'This purchase order cannot be shared in its current status.',
            ], 422);
        }

        $batch->load(['items.product']);

        return response()->json([
            'message' => 'Purchase order saved. You can download or share the supplier item list.',
            'pdf_url' => route('purchase-orders.batches.supplier-slip-pdf', $batch),
            'share_text' => $this->buildSupplierNeutralShareText($batch),
            'share_subject' => 'Order request — ' . $batch->po_number,
        ]);
    }

    /**
     * Merge approved lines from multiple PO batches (any branch) into one supplier-neutral list.
     * Quantities for the same product name + manufacturer are summed.
     */
    public function combinedSupplierSharePayload(Request $request): JsonResponse
    {
        $this->ensureAdminForSupplierCombine();

        $validated = $request->validate([
            'batch_ids' => 'required|array|min:1|max:50',
            'batch_ids.*' => 'integer|exists:purchase_order_batches,id',
        ]);

        try {
            $batches = $this->loadBatchesForCombinedSupplierList($validated['batch_ids']);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => collect($e->errors())->flatten()->first(),
            ], 422);
        }

        $lineRows = $this->mergedSupplierLineRowsFromBatches($batches);
        if ($lineRows->isEmpty()) {
            return response()->json([
                'message' => 'The selected purchase orders have no items to include on a supplier list.',
            ], 422);
        }

        $shareText = $this->buildShareTextFromMergedRows($lineRows);
        $count = $batches->count();

        return response()->json([
            'message' => 'Combined list from ' . $count . ' purchase order(s). Download the PDF or share via WhatsApp / email with the supplier you choose.',
            'share_text' => $shareText,
            'share_subject' => 'Combined order request — ' . $count . ' PO(s)',
            'po_numbers' => $batches->pluck('po_number')->implode(', '),
            'line_count' => $lineRows->count(),
        ]);
    }

    /**
     * PDF: merged supplier-neutral lines from multiple batches (POST batch_ids[]).
     */
    public function combinedSupplierSlipPdf(Request $request)
    {
        $this->ensureAdminForSupplierCombine();

        $validated = $request->validate([
            'batch_ids' => 'required|array|min:1|max:50',
            'batch_ids.*' => 'integer|exists:purchase_order_batches,id',
        ]);

        try {
            $batches = $this->loadBatchesForCombinedSupplierList($validated['batch_ids']);
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first();

            return response($msg, 422)->header('Content-Type', 'text/plain; charset=UTF-8');
        }

        $lineRows = $this->mergedSupplierLineRowsFromBatches($batches);
        if ($lineRows->isEmpty()) {
            return response('The selected purchase orders have no items to include on a supplier list.', 422)
                ->header('Content-Type', 'text/plain; charset=UTF-8');
        }

        $setting = Setting::first();
        $pdf = PDF::loadView('purchase_orders.combined_supplier_slip_pdf', [
            'lineRows' => $lineRows,
            'setting' => $setting,
            'batches' => $batches,
            'generatedAt' => Carbon::now(),
        ]);

        $safe = preg_replace('/[^a-zA-Z0-9_-]+/', '_', 'combined_' . now()->format('Y-m-d_His'));

        return $pdf->download('combined_order_items_' . $safe . '.pdf');
    }

    protected function ensureAdminForSupplierCombine(): void
    {
        $user = auth()->user();
        if (! $user || (! $user->isSuperAdmin() && ! $user->hasRole('admin'))) {
            abort(403, 'Only administrators can combine purchase orders for suppliers.');
        }
    }

    /**
     * @param  array<int, int>  $batchIds
     * @return Collection<int, PurchaseOrderBatch>
     *
     * @throws ValidationException
     */
    protected function loadBatchesForCombinedSupplierList(array $batchIds): Collection
    {
        $allowedStatuses = array_merge(
            PurchaseOrderBatch::RECEIVABLE_STATUSES,
            [PurchaseOrderBatch::STATUS_RECEIVED, 'completed']
        );
        $ids = array_values(array_unique(array_filter(array_map('intval', $batchIds))));

        if ($ids === []) {
            throw ValidationException::withMessages([
                'batch_ids' => 'Select at least one purchase order.',
            ]);
        }

        if (count($ids) > 50) {
            throw ValidationException::withMessages([
                'batch_ids' => 'You can combine at most 50 purchase orders at once.',
            ]);
        }

        $batches = PurchaseOrderBatch::query()
            ->whereIn('id', $ids)
            ->with(['items.product', 'shop:id,shop_name,shop_code'])
            ->get();

        if ($batches->count() !== count($ids)) {
            throw ValidationException::withMessages([
                'batch_ids' => 'One or more purchase orders were not found.',
            ]);
        }

        foreach ($batches as $batch) {
            if (! in_array($batch->status, $allowedStatuses, true)) {
                throw ValidationException::withMessages([
                    'batch_ids' => 'Only approved purchase orders can be included. PO ' . $batch->po_number . ' is not eligible.',
                ]);
            }
        }

        return $batches;
    }

    /**
     * @param  Collection<int, PurchaseOrderBatch>  $batches
     * @return Collection<int, array{product_name: string, manufacturer: string, quantity: int}>
     */
    protected function mergedSupplierLineRowsFromBatches(Collection $batches): Collection
    {
        $aggregates = [];

        foreach ($batches as $batch) {
            foreach ($this->supplierSlipLineItems($batch) as $item) {
                $qty = $this->effectiveSlipQuantity($item);
                if ($qty === null || $qty < 1) {
                    continue;
                }

                $name = trim((string) ($item->product->nama_produk ?? ''));
                $mfr = trim((string) ($item->product->manufacturer_name ?? ''));
                if ($name === '') {
                    continue;
                }

                $key = mb_strtolower($name, 'UTF-8') . "\0" . mb_strtolower($mfr, 'UTF-8');

                if (! isset($aggregates[$key])) {
                    $aggregates[$key] = [
                        'product_name' => $name,
                        'manufacturer' => $mfr !== '' ? $mfr : '—',
                        'quantity' => 0,
                    ];
                }

                $aggregates[$key]['quantity'] += $qty;
            }
        }

        $rows = array_values($aggregates);
        usort($rows, fn ($a, $b) => strcasecmp($a['product_name'], $b['product_name']));

        return collect($rows)->values();
    }

    /**
     * @param  Collection<int, array{product_name: string, manufacturer: string, quantity: int}>  $lineRows
     */
    protected function buildShareTextFromMergedRows(Collection $lineRows): string
    {
        if ($lineRows->isEmpty()) {
            return 'Please supply the following items: (no line items)';
        }

        $lines = [];
        $n = 1;

        foreach ($lineRows as $row) {
            $name = trim((string) ($row['product_name'] ?? ''));
            $mfr = trim((string) ($row['manufacturer'] ?? ''));
            if ($mfr === '—') {
                $mfr = '';
            }
            $qty = (int) ($row['quantity'] ?? 0);
            if ($name === '') {
                continue;
            }

            $line = "{$n}. {$name}";
            if ($mfr !== '') {
                $line .= " | {$mfr}";
            }
            $line .= " | Qty: {$qty}";
            $lines[] = $line;
            $n++;
        }

        if ($lines === []) {
            return 'Please supply the following items: (no line items)';
        }

        return "Please supply the following items:\n\n" . implode("\n", $lines);
    }

    /**
     * Quantity to show on supplier slip: approved amount when set, otherwise requested quantity.
     */
    protected function effectiveSlipQuantity(PurchaseOrderBatchItem $item): ?int
    {
        if ($item->approved_quantity !== null) {
            $q = (int) $item->approved_quantity;

            return $q > 0 ? $q : null;
        }
        $q = (int) $item->quantity;

        return $q >= 1 ? $q : null;
    }

    /**
     * PO lines safe to show on supplier slip / WhatsApp (real product + name + qty).
     *
     * @return \Illuminate\Support\Collection<int, PurchaseOrderBatchItem>
     */
    protected function supplierSlipLineItems(PurchaseOrderBatch $batch): \Illuminate\Support\Collection
    {
        $batch->loadMissing(['items.product']);

        return $batch->items->filter(function (PurchaseOrderBatchItem $item) {
            if (! $item->produk_id) {
                return false;
            }
            $p = $item->product;
            if (! $p) {
                return false;
            }
            $name = trim((string) ($p->nama_produk ?? ''));
            if ($name === '') {
                return false;
            }

            return $this->effectiveSlipQuantity($item) !== null;
        })->values();
    }

    /**
     * @return \Illuminate\Support\Collection<int, array{product_name: string, manufacturer: string, quantity: int}>
     */
    protected function supplierSlipLineRows(PurchaseOrderBatch $batch): \Illuminate\Support\Collection
    {
        return $this->supplierSlipLineItems($batch)->map(function (PurchaseOrderBatchItem $item) {
            $qty = $this->effectiveSlipQuantity($item);

            return [
                'product_name' => $item->product->nama_produk ?? '—',
                'manufacturer' => $item->product->manufacturer_name ?? '—',
                'quantity' => $qty ?? 0,
            ];
        })->values();
    }

    protected function buildSupplierNeutralShareText(PurchaseOrderBatch $batch): string
    {
        return $this->buildShareTextFromMergedRows($this->supplierSlipLineRows($batch));
    }

    public function destroy(PurchaseOrderBatch $batch)
    {
        $this->ensurePurchaseOrderAdmin();

        if (! $batch->canBeDeleted()) {
            return response()->json([
                'message' => 'This purchase order cannot be deleted because goods have already been received.',
            ], 422);
        }

        DB::transaction(function () use ($batch) {
            $batch->items()->delete();
            $batch->delete();
        });

        return response()->json(['message' => 'Purchase order deleted successfully.']);
    }

    public function exportFilteredPdf(Request $request)
    {
        $purchaseOrders = $this->buildFilteredBatchesQuery($request)
            ->with(['supplier', 'shop', 'items.product', 'items.supplier'])
            ->orderByDesc('purchase_order_batches.created_at')
            ->orderByDesc('purchase_order_batches.id')
            ->get();

        $filterSummary = $this->buildFilterSummary($request);
        $setting = Setting::first();
        $grandTotal = $purchaseOrders->sum(fn ($order) => (float) $order->total_amount);

        $pdf = PDF::loadView('purchase_orders.list_pdf', compact(
            'purchaseOrders',
            'filterSummary',
            'setting',
            'grandTotal'
        ));
        $pdf->setPaper('a4', 'landscape');

        $filename = 'purchase_orders';
        if ($request->filled('date_from') || $request->filled('date_to')) {
            $filename .= '_' . ($request->input('date_from', 'all') . '_to_' . $request->input('date_to', 'all'));
        }
        $filename .= '_' . date('Y-m-d_His') . '.pdf';

        return $pdf->download($filename);
    }

    private function buildFilteredBatchesQuery(Request $request): Builder
    {
        $user = auth()->user();
        $isAdminLike = $user && ($user->isSuperAdmin() || $user->hasRole('admin'));
        $shopId = session('current_shop_id');
        $filterShopId = $request->input('shop_id');
        $filterSupplierId = $request->input('supplier_id');
        $filterPoNumber = $request->input('po_number');
        $filterStatus = $request->input('status');
        $filterDateFrom = $request->input('date_from');
        $filterDateTo = $request->input('date_to');

        return PurchaseOrderBatch::query()
            ->when(! $isAdminLike && $shopId, function ($q) use ($shopId) {
                $q->where('shop_id', $shopId);
            })
            ->when($isAdminLike && $filterShopId, function ($q) use ($filterShopId) {
                $q->where('shop_id', $filterShopId);
            })
            ->when($filterSupplierId, function ($q) use ($filterSupplierId) {
                $q->where(function ($sub) use ($filterSupplierId) {
                    $sub->where('supplier_id', $filterSupplierId)
                        ->orWhereHas('items', fn ($iq) => $iq->where('supplier_id', $filterSupplierId));
                });
            })
            ->when($filterPoNumber, function ($q) use ($filterPoNumber) {
                $q->where('po_number', 'like', '%' . $filterPoNumber . '%');
            })
            ->when($filterStatus === 'on_transit', function ($q) {
                $q->whereIn('status', PurchaseOrderBatch::RECEIVABLE_STATUSES);
            })
            ->when($filterStatus === 'received', function ($q) {
                $q->whereIn('status', [PurchaseOrderBatch::STATUS_RECEIVED, 'completed']);
            })
            ->when($filterDateFrom, function ($q) use ($filterDateFrom) {
                $q->whereDate('order_date', '>=', $filterDateFrom);
            })
            ->when($filterDateTo, function ($q) use ($filterDateTo) {
                $q->whereDate('order_date', '<=', $filterDateTo);
            });
    }

    private function buildFilterSummary(Request $request): array
    {
        $user = auth()->user();
        $isAdminLike = $user && ($user->isSuperAdmin() || $user->hasRole('admin'));
        $summary = [];

        if ($isAdminLike && $request->filled('shop_id')) {
            $shop = Shop::find($request->input('shop_id'));
            $summary['Branch'] = $shop ? $shop->shop_name : 'Selected branch';
        } elseif (! $isAdminLike) {
            $shopId = session('current_shop_id');
            if ($shopId) {
                $shop = Shop::find($shopId);
                $summary['Branch'] = $shop ? $shop->shop_name : 'Current branch';
            }
        } else {
            $summary['Branch'] = 'All branches';
        }

        if ($request->filled('supplier_id')) {
            $supplier = Supplier::find($request->input('supplier_id'));
            $summary['Supplier'] = $supplier ? $supplier->nama : 'Selected supplier';
        } else {
            $summary['Supplier'] = 'All suppliers';
        }

        $summary['PO number'] = $request->filled('po_number') ? $request->input('po_number') : 'Any';
        $statusLabels = [
            'on_transit' => 'On Transit',
            'received' => 'Received',
        ];
        $summary['Status'] = $statusLabels[$request->input('status')] ?? 'All statuses';
        $summary['Order date from'] = $request->input('date_from') ?: 'Any';
        $summary['Order date to'] = $request->input('date_to') ?: 'Any';

        return $summary;
    }

    public function batchData(Request $request)
    {
        $user = auth()->user();
        $isAdminLike = $user && ($user->isSuperAdmin() || $user->hasRole('admin'));

        $query = $this->buildFilteredBatchesQuery($request)
            ->with('supplier:id_supplier,nama')
            ->with('shop:id,shop_name,shop_code')
            ->with(['items' => function ($q) {
                $q->with(['supplier:id_supplier,nama', 'product' => function ($pq) {
                    $pq->with('supplier:id_supplier,nama');
                }]);
            }])
            ->withCount('items as items_count')
            ->withSum('items as total_quantity', 'quantity')
            ->withSum('items as total_received_quantity', 'received_quantity')
            ->withSum('items as total_amount', 'total_price')
            ->orderByDesc('purchase_order_batches.created_at')
            ->orderByDesc('purchase_order_batches.id');

        return DataTables::eloquent($query)
            ->orderColumn('created_at', 'purchase_order_batches.created_at $1, purchase_order_batches.id desc')
            ->orderColumn('order_date', 'purchase_order_batches.order_date $1, purchase_order_batches.id desc')
            ->addIndexColumn()
            ->addColumn('batch_select', function (PurchaseOrderBatch $batch) use ($isAdminLike) {
                if (! $isAdminLike) {
                    return '';
                }

                return '<input type="checkbox" class="po-batch-select" value="' . (int) $batch->id . '" title="Include in combined supplier list">';
            })
            ->addColumn('branch_name', function (PurchaseOrderBatch $batch) {
                if ($batch->shop) {
                    $code = e($batch->shop->shop_code ?? '');
                    $name = e($batch->shop->shop_name ?? '');

                    // Rotate branch label colors based on shop_id so each branch has a stable color
                    $classes = [
                        'label-primary',
                        'label-success',
                        'label-info',
                        'label-warning',
                        'label-danger',
                    ];
                    $index = $batch->shop_id ? ($batch->shop_id % count($classes)) : 0;
                    $class = $classes[$index];

                    return '<span class="label ' . $class . '" title="' . $code . '">' . $name . '</span>';
                }
                return '<span class="label label-default">N/A</span>';
            })
            ->addColumn('po_number_display', function (PurchaseOrderBatch $batch) {
                $reference = $batch->reference_number ? '<br><small class="text-muted">Ref: ' . e($batch->reference_number) . '</small>' : '';
                return '<strong>' . e($batch->po_number) . '</strong>' . $reference;
            })
            ->editColumn('order_date', function (PurchaseOrderBatch $batch) {
                return optional($batch->order_date)->format('Y-m-d');
            })
            ->addColumn('supplier_name', function (PurchaseOrderBatch $batch) {
                // Check if items have multiple suppliers
                $uniqueSuppliers = collect();
                
                foreach ($batch->items as $item) {
                    // Get supplier from item, product, or batch
                    $supplierId = null;
                    $supplierName = null;
                    
                    if ($item->supplier_id && $item->supplier) {
                        $supplierId = $item->supplier_id;
                        $supplierName = $item->supplier->nama;
                    } elseif ($item->product && $item->product->id_supplier) {
                        $supplierId = $item->product->id_supplier;
                        $supplierName = $item->product->supplier->nama ?? null;
                    } elseif ($batch->supplier_id) {
                        $supplierId = $batch->supplier_id;
                        $supplierName = $batch->supplier->nama ?? null;
                    }
                    
                    if ($supplierId && $supplierName) {
                        $uniqueSuppliers->put($supplierId, $supplierName);
                    }
                }
                
                // If multiple unique suppliers, show "Multiple Suppliers"
                if ($uniqueSuppliers->count() > 1) {
                    return '<span class="text-info"><i class="fa fa-info-circle"></i> Multiple Suppliers</span>';
                }
                
                // Otherwise, show the single supplier name
                return e($uniqueSuppliers->first() ?? $batch->supplier->nama ?? 'N/A');
            })
            ->addColumn('product_names', function (PurchaseOrderBatch $batch) {
                $batch->loadMissing(['items.product']);
                $lines = $batch->items
                    ->map(function ($item) {
                        $name = trim((string) ($item->product_name ?: optional($item->product)->nama_produk ?? ''));
                        if ($name === '') {
                            return null;
                        }
                        $qty = (int) ($item->quantity ?? 0);

                        return $qty > 0 ? $name . ' × ' . number_format($qty) : $name;
                    })
                    ->filter()
                    ->values();
                if ($lines->isEmpty()) {
                    return '<span class="text-muted">—</span>';
                }
                $fullTitle = e($lines->implode(', '));
                if ($lines->count() === 1) {
                    return '<small>' . e($lines->first()) . '</small>';
                }
                if ($lines->count() === 2) {
                    return '<small>' . $lines->map(fn ($n) => e($n))->implode('<br>') . '</small>';
                }
                $shown = $lines->take(3)->map(fn ($n) => e($n))->implode('<br>');
                $more = $lines->count() - 3;

                return '<small title="' . $fullTitle . '">' . $shown
                    . ($more > 0 ? '<br><span class="text-muted">(+' . $more . ' more)</span>' : '')
                    . '</small>';
            })
            ->addColumn('total_quantity', function (PurchaseOrderBatch $batch) {
                return number_format((int) ($batch->total_quantity ?? 0));
            })
            ->addColumn('total_received', function (PurchaseOrderBatch $batch) {
                return number_format((int) ($batch->total_received_quantity ?? 0));
            })
            ->addColumn('remaining_quantity', function (PurchaseOrderBatch $batch) {
                $batch->loadMissing('items');
                $remaining = (int) $batch->items->sum(fn ($i) => $i->remaining);

                return number_format(max(0, $remaining));
            })
            ->addColumn('requested_approved', function (PurchaseOrderBatch $batch) {
                $batch->loadMissing('items');
                $requested = (int) $batch->items->sum('quantity');
                $approvedSum = (int) $batch->items->sum(fn ($i) => (int) ($i->approved_quantity ?? 0));
                $undecided = $batch->items->filter(fn ($i) => $i->approved_quantity === null)->count();

                if ($batch->status === 'pending') {
                    $html = '<small>Requested: <strong>' . number_format($requested) . '</strong><br>'
                        . 'Approved so far: <strong>' . number_format($approvedSum) . '</strong>';
                    if ($undecided > 0) {
                        $html .= '<br><span class="text-warning">' . $undecided . ' line(s) awaiting</span>';
                    }
                    return $html . '</small>';
                }

                return '<small>Requested: <strong>' . number_format($requested) . '</strong><br>'
                    . 'Approved: <strong>' . number_format($approvedSum) . '</strong></small>';
            })
            ->addColumn('created_at_display', function (PurchaseOrderBatch $batch) {
                return optional($batch->created_at)->format('Y-m-d H:i');
            })
            ->addColumn('total_amount_display', function (PurchaseOrderBatch $batch) {
                $amount = (float) ($batch->total_amount ?? 0);

                return 'KES ' . number_format($amount, 2);
            })
            ->addColumn('status_badge', function (PurchaseOrderBatch $batch) {
                $isReceived = in_array($batch->status, [PurchaseOrderBatch::STATUS_RECEIVED, 'completed'], true);
                $class = $isReceived ? 'label-success' : 'label-warning';
                if (in_array($batch->status, ['cancelled', 'rejected'], true)) {
                    $class = 'label-danger';
                }

                return '<span class="label ' . $class . '">' . e($batch->status_label) . '</span>';
            })
            ->addColumn('actions', function (PurchaseOrderBatch $batch) {
                $user = auth()->user();
                $isAdminLike = $user && ($user->isSuperAdmin() || $user->hasRole('admin'));

                $html = '<button type="button" class="btn btn-xs btn-info btn-flat btn-view-batch" data-id="' . $batch->id . '">'
                    . '<i class="fa fa-eye"></i> View</button>';

                if ($isAdminLike && $batch->isEditable()) {
                    $editUrl = route('purchase-orders.edit', $batch);
                    $html .= ' <a href="' . e($editUrl) . '" class="btn btn-xs btn-warning btn-flat">'
                        . '<i class="fa fa-edit"></i> Edit</a>';
                }

                if ($batch->isReceivable()) {
                    $receiveUrl = route('purchase-orders.receive-page') . '?batch=' . $batch->id;
                    $html .= ' <a href="' . e($receiveUrl) . '" class="btn btn-xs btn-success btn-flat">'
                        . '<i class="fa fa-truck"></i> Receive</a>';
                }

                if ($isAdminLike && $batch->canBeDeleted()) {
                    $deleteUrl = route('purchase-orders.destroy', $batch);
                    $html .= ' <button type="button" class="btn btn-xs btn-danger btn-flat btn-delete-batch" data-url="' . e($deleteUrl) . '" data-po="' . e($batch->po_number) . '" title="Delete">'
                        . '<i class="fa fa-trash"></i></button>';
                }

                return $html;
            })
            ->rawColumns(['po_number_display', 'status_badge', 'actions', 'supplier_name', 'branch_name', 'requested_approved', 'product_names', 'batch_select'])
            ->toJson();
    }

    /**
     * Reject entire purchase order at once (all lines set to 0).
     * Per-line approve / reject / partial uses updateBatchItemApproval.
     */
    public function updateBatchStatus(Request $request, PurchaseOrderBatch $batch)
    {
        $user = auth()->user();
        $isAdminLike = $user && ($user->isSuperAdmin() || $user->hasRole('admin'));
        if (!$isAdminLike) {
            return response()->json(['message' => 'Unauthorized. Admin approval is required.'], 403);
        }

        // Admins may approve/reject POs for any branch (same as list "All branches"); do not scope by session shop.

        $validated = $request->validate([
            'status' => 'required|in:rejected',
            'reason' => 'nullable|string|max:500',
        ]);

        if ($batch->status !== 'pending') {
            return response()->json([
                'message' => 'Only pending purchase orders can be rejected in bulk.',
            ], 422);
        }

        $hasReceipts = $batch->items()->where('received_quantity', '>', 0)->exists();
        if ($hasReceipts) {
            return response()->json([
                'message' => 'This purchase order already has received items and cannot be rejected.',
            ], 422);
        }

        $batch->load('items');

        foreach ($batch->items as $item) {
            $item->approved_quantity = 0;
            $item->total_price = 0;
            $item->save();
        }
        $batch->status = 'rejected';
        if (!empty($validated['reason'])) {
            $existingNotes = trim((string) $batch->notes);
            $note = 'Rejected: ' . $validated['reason'];
            $batch->notes = $existingNotes ? $existingNotes . PHP_EOL . $note : $note;
        }
        $batch->closed_at = now();
        $batch->save();

        return response()->json([
            'message' => 'Entire purchase order rejected.',
            'status' => $batch->status,
        ]);
    }

    public function updateBatchItemApproval(Request $request, PurchaseOrderBatch $batch, PurchaseOrderBatchItem $item): JsonResponse
    {
        $user = auth()->user();
        $isAdminLike = $user && ($user->isSuperAdmin() || $user->hasRole('admin'));
        if (!$isAdminLike) {
            return response()->json(['message' => 'Unauthorized. Admin approval is required.'], 403);
        }

        // Admins may act on POs for any branch; session current_shop_id may differ when viewing "All branches".

        if ((int) $item->batch_id !== (int) $batch->id) {
            return response()->json(['message' => 'Item does not belong to this purchase order.'], 404);
        }

        if ($batch->status !== 'pending') {
            return response()->json([
                'message' => 'Lines can only be changed while the purchase order is pending.',
            ], 422);
        }

        if ((int) $item->received_quantity > 0) {
            return response()->json([
                'message' => 'This line already has received stock and cannot be changed.',
            ], 422);
        }

        $validated = $request->validate([
            'action' => 'required|in:approve,reject,approve_quantity',
            'approved_quantity' => 'required_if:action,approve_quantity|integer|min:0',
        ]);

        $requested = (int) $item->quantity;
        $unit = (float) ($item->unit_price ?? 0);

        if ($validated['action'] === 'approve_quantity') {
            $approved = max(0, (int) $validated['approved_quantity']);
            $item->approved_quantity = $approved;
            $item->total_price = round($unit * $approved, 2);
        } elseif ($validated['action'] === 'approve') {
            $item->approved_quantity = $requested;
            $item->total_price = round($unit * $requested, 2);
        } else {
            $item->approved_quantity = 0;
            $item->total_price = 0;
        }

        DB::transaction(function () use ($batch, $item) {
            $item->save();
            $batch->refresh();
            $batch->syncStatusFromItems();
        });

        $batch->refresh()->load(['supplier', 'items.product', 'items.supplier']);

        return response()->json(array_merge(
            $this->batchDetailPayload($batch),
            ['message' => 'Line updated.']
        ));
    }

    /**
     * Same shape as GoodsReceivedController::show JSON (for modal refresh).
     */
    protected function batchDetailPayload(PurchaseOrderBatch $batch): array
    {
        $items = $batch->items->map(function (PurchaseOrderBatchItem $item) use ($batch) {
            $supplierName = 'N/A';
            if ($item->supplier_id && $item->supplier) {
                $supplierName = $item->supplier->nama;
            } elseif ($item->product && $item->product->supplier) {
                $supplierName = $item->product->supplier->nama;
            } elseif ($batch->supplier) {
                $supplierName = $batch->supplier->nama;
            }

            return [
                'id' => $item->id,
                'product_id' => $item->produk_id,
                'product_name' => $item->product->nama_produk ?? 'N/A',
                'supplier_id' => $item->supplier_id,
                'supplier_name' => $supplierName,
                'quantity' => (int) $item->quantity,
                'approved_quantity' => $item->approved_quantity !== null ? (int) $item->approved_quantity : null,
                'received_quantity' => (int) $item->received_quantity,
                'remaining_quantity' => $item->remaining,
                'line_approval_label' => $item->line_approval_label,
                'line_actions_allowed' => $batch->status === 'pending' && (int) $item->received_quantity === 0,
            ];
        });

        return [
            'batch' => [
                'id' => $batch->id,
                'po_number' => $batch->po_number,
                'reference_number' => $batch->reference_number,
                'status' => $batch->status,
                'supplier' => $batch->supplier->nama ?? 'N/A',
                'order_date' => optional($batch->order_date)->format('Y-m-d'),
                'notes' => $batch->notes,
            ],
            'items' => $items,
        ];
    }

    public function report(Request $request)
    {
        $startDate = $request->get('start_date', date('Y-m-01'));
        $endDate = $request->get('end_date', date('Y-m-d'));
        $supplierId = $request->get('supplier_id');
        $reportType = $request->get('report_type', 'purchase_orders'); // 'purchase_orders' or 'received_orders'

        $suppliers = Supplier::orderBy('nama')->get();
        $shopId = session('current_shop_id');

        if ($reportType === 'received_orders') {
            // Get received orders
            $query = GoodsReceived::with(['batch.supplier', 'items.product', 'items.batchItem'])
                ->whereBetween('received_date', [$startDate, $endDate])
                ->orderBy('received_date', 'desc');

            if ($shopId) {
                $query->where('shop_id', $shopId);
            }

            if ($supplierId) {
                $query->whereHas('batch', function ($q) use ($supplierId) {
                    $q->where('supplier_id', $supplierId);
                });
            }

            $receivedOrders = $query->get();
            $purchaseOrders = collect();
        } else {
            // Get purchase orders
            $query = PurchaseOrderBatch::with(['supplier', 'items.product', 'items.supplier'])
                ->whereBetween('order_date', [$startDate, $endDate])
                ->orderBy('order_date', 'desc');

            if ($shopId) {
                $query->where('shop_id', $shopId);
            }

            if ($supplierId) {
                $query->where('supplier_id', $supplierId);
            }

            $purchaseOrders = $query->get();
            $receivedOrders = collect();
        }

        return view('reports.purchase_orders', compact(
            'purchaseOrders',
            'receivedOrders',
            'suppliers',
            'startDate',
            'endDate',
            'supplierId',
            'reportType'
        ));
    }

    public function exportPdf(Request $request)
    {
        $startDate = $request->get('start_date', date('Y-m-01'));
        $endDate = $request->get('end_date', date('Y-m-d'));
        $supplierId = $request->get('supplier_id');
        $reportType = $request->get('report_type', 'purchase_orders');

        $supplier = null;
        if ($supplierId) {
            $supplier = Supplier::find($supplierId);
        }

        if ($reportType === 'received_orders') {
            // Get received orders
            $query = GoodsReceived::with(['batch.supplier', 'items.product', 'items.batchItem'])
                ->whereBetween('received_date', [$startDate, $endDate])
                ->orderBy('received_date', 'desc');

            if ($supplierId) {
                $query->whereHas('batch', function ($q) use ($supplierId) {
                    $q->where('supplier_id', $supplierId);
                });
            }

            $receivedOrders = $query->get();
            $purchaseOrders = collect();
        } else {
            // Get purchase orders
            $query = PurchaseOrderBatch::with(['supplier', 'items.product', 'items.supplier'])
                ->whereBetween('order_date', [$startDate, $endDate])
                ->orderBy('order_date', 'desc');

            if ($supplierId) {
                $query->where('supplier_id', $supplierId);
            }

            $purchaseOrders = $query->get();
            $receivedOrders = collect();
        }

        $pdf = PDF::loadView('reports.purchase_orders_pdf', compact(
            'purchaseOrders',
            'receivedOrders',
            'startDate',
            'endDate',
            'supplier',
            'reportType'
        ));

        $filename = $reportType === 'received_orders' 
            ? 'received_orders_report_' . $startDate . '_to_' . $endDate . '.pdf'
            : 'purchase_orders_report_' . $startDate . '_to_' . $endDate . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Find product by name in current shop, or create a catalog entry (not marked incomplete).
     */
    protected function resolveProductByName(string $name, int $shopId, int $supplierId, float $unitPrice = 0): Produk
    {
        $name = trim($name);
        $normalized = mb_strtolower($name, 'UTF-8');

        $existing = Produk::where('shop_id', $shopId)
            ->whereRaw('LOWER(TRIM(nama_produk)) = ?', [$normalized])
            ->first();

        if ($existing) {
            return $existing;
        }

        $defaultCategory = null;
        if (Schema::hasColumn('kategori', 'shop_id')) {
            $defaultCategory = Kategori::where('shop_id', $shopId)->orderBy('id_kategori')->first();
        }
        $defaultCategory = $defaultCategory ?? Kategori::orderBy('id_kategori')->first();

        if (! $defaultCategory) {
            throw ValidationException::withMessages([
                'items' => 'No category found. Create at least one category before adding new product names.',
            ]);
        }

        do {
            $initialCode = 'TMP-' . strtoupper(Str::random(10));
            $exists = DB::table('produk')
                ->where(function ($q) use ($initialCode) {
                    $q->where('item_code', $initialCode)->orWhere('kode_produk', $initialCode);
                })
                ->exists();
        } while ($exists);

        $produk = new Produk();
        $produk->shop_id = $shopId;
        $produk->id_supplier = $supplierId;
        $produk->id_kategori = $defaultCategory->id_kategori;
        $produk->mop = 'Cash';
        $produk->nama_produk = $name;
        $produk->harga_beli = $unitPrice;
        $produk->harga_jual = 0;
        $produk->stok = 0;
        $produk->reorder = 0;
        $produk->diskon = 0;
        $produk->date_in = Carbon::now()->toDateString();
        $produk->is_incomplete = false;
        $produk->status = 'active';
        $produk->units_per_pack = 1;
        $produk->allow_loose_sale = 0;
        $produk->item_code = $initialCode;
        $produk->kode_produk = $initialCode;
        $produk->save();

        $itemCode = ProdukController::autoGeneratedProductCode((int) $produk->id_produk);
        $produk->item_code = $itemCode;
        $produk->kode_produk = $itemCode;
        $produk->save();

        return $produk->fresh();
    }
}

