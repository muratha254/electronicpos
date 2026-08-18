<?php

namespace App\Http\Controllers;

use App\Models\GoodsReceived;
use App\Models\GoodsReceivedItem;
use App\Models\PurchaseOrderBatch;
use App\Models\PurchaseOrderBatchItem;
use App\Models\Pembelian;
use App\Models\PembelianDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GoodsReceivedController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $isAdminLike = $user && ($user->isSuperAdmin() || $user->hasRole('admin'));
        $shopId = session('current_shop_id');
        $selectedBatchId = $request->query('batch');

        $openBatches = PurchaseOrderBatch::whereIn('status', PurchaseOrderBatch::RECEIVABLE_STATUSES)
            ->when(!$isAdminLike && $shopId, function ($q) use ($shopId) {
                $q->where('shop_id', $shopId);
            })
            ->with('shop:id,shop_name,shop_code')
            ->orderByDesc('created_at')
            ->get(['id', 'po_number', 'reference_number', 'shop_id']);

        return view('purchase_orders.receive', compact('openBatches', 'selectedBatchId', 'isAdminLike'));
    }

    public function history(Request $request)
    {
        $user = auth()->user();
        $isAdminLike = $user && ($user->isSuperAdmin() || $user->hasRole('admin'));
        $shopId = session('current_shop_id');
        $filterShopId = $request->input('shop_id');
        $query = GoodsReceived::with(['batch.supplier', 'items.product', 'shop']);

        // Search functionality
        if ($request->has('search') && !empty($request->search)) {
            $searchTerm = $request->search;
            $query->where(function($q) use ($searchTerm) {
                // Search by GRN reference number
                $q->where('reference_number', 'like', '%' . $searchTerm . '%')
                  // Search by PO number
                  ->orWhereHas('batch', function($batchQuery) use ($searchTerm) {
                      $batchQuery->where('po_number', 'like', '%' . $searchTerm . '%');
                  })
                  // Search by supplier name
                  ->orWhereHas('batch.supplier', function($supplierQuery) use ($searchTerm) {
                      $supplierQuery->where('nama', 'like', '%' . $searchTerm . '%');
                  })
                  // Search by product name in items
                  ->orWhereHas('items.product', function($productQuery) use ($searchTerm) {
                      $productQuery->where('nama_produk', 'like', '%' . $searchTerm . '%');
                  });
            });
        }

        // Filter by date range if provided
        if ($request->has('date_from') && !empty($request->date_from)) {
            $query->where('received_date', '>=', $request->date_from);
        }
        if ($request->has('date_to') && !empty($request->date_to)) {
            $query->where('received_date', '<=', $request->date_to);
        }

        // Enforce branch isolation for non-admin users only
        if (!$isAdminLike && $shopId) {
            $query->where('shop_id', $shopId);
        }

        // Admins: allow explicit branch filter
        if ($isAdminLike && $filterShopId) {
            $query->where('shop_id', $filterShopId);
        }

        $receipts = $query->latest('received_date')->paginate(20)->appends($request->query());

        // For admins, pass branches for dropdown
        $branches = collect();
        if ($isAdminLike) {
            $branches = \App\Models\Shop::orderBy('shop_name')->get(['id', 'shop_name', 'shop_code']);
        }

        return view('purchase_orders.received_index', compact('receipts', 'branches', 'isAdminLike'));
    }

    public function showReceipt(GoodsReceived $receipt)
    {
        $user = auth()->user();
        $isAdminLike = $user && ($user->isSuperAdmin() || $user->hasRole('admin'));
        $shopId = session('current_shop_id');
        if (!$isAdminLike && $shopId && $receipt->shop_id != $shopId) {
            abort(404, 'Receipt not found in this branch.');
        }

        $receipt->load(['batch.supplier', 'batch.items.product', 'items.product', 'items.batchItem']);

        return response()->json([
            'receipt' => [
                'id' => $receipt->id,
                'reference_number' => $receipt->reference_number,
                'received_date' => optional($receipt->received_date)->format('Y-m-d'),
                'notes' => $receipt->notes,
                'supplier' => optional($receipt->batch->supplier)->nama,
                'po_number' => $receipt->batch->po_number ?? null,
            ],
            'items' => $receipt->items->map(function (GoodsReceivedItem $item) {
                return [
                    'product' => $item->product->nama_produk ?? 'N/A',
                    'ordered_quantity' => (int) optional($item->batchItem)->quantity,
                    'received_quantity' => (int) $item->quantity,
                    'unit_price' => $item->unit_price,
                ];
            }),
        ]);
    }

    public function show(PurchaseOrderBatch $batch)
    {
        $user = auth()->user();
        $isAdminLike = $user && ($user->isSuperAdmin() || $user->hasRole('admin'));
        $shopId = session('current_shop_id');
        if (!$isAdminLike && $shopId && $batch->shop_id != $shopId) {
            abort(404, 'Purchase order not found in this branch.');
        }

        $batch->load(['supplier', 'items.product', 'items.supplier']);

        $items = $batch->items->map(function (PurchaseOrderBatchItem $item) use ($batch) {
            // Get supplier name - prefer item's supplier, fallback to product's supplier, then batch supplier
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
                'line_actions_allowed' => false,
            ];
        });

        return response()->json([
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
        ]);
    }

    public function store(Request $request, PurchaseOrderBatch $batch)
    {
        $user = auth()->user();
        $isAdminLike = $user && ($user->isSuperAdmin() || $user->hasRole('admin'));
        $shopId = session('current_shop_id');
        if (!$isAdminLike && $shopId && $batch->shop_id != $shopId) {
            return response()->json(['message' => 'Purchase order not found in this branch.'], 404);
        }

        if (! $batch->isReceivable()) {
            return response()->json(['message' => 'This purchase order is not open for receiving.'], 422);
        }

        $validated = $request->validate([
            'received_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
            'update_stock' => 'nullable|boolean',
            'items' => 'required|array|min:1',
            'items.*.batch_item_id' => 'required|exists:purchase_order_batch_items,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.confirmed' => 'nullable|boolean',
        ]);

        $updateStock = $request->boolean('update_stock', true);

        $items = collect($validated['items'])
            ->filter(fn ($item) => !empty($item['confirmed']))
            ->map(function ($item) {
                return [
                    'batch_item_id' => $item['batch_item_id'],
                    'quantity' => (int) $item['quantity'],
                ];
            })
            ->filter(fn ($item) => $item['quantity'] > 0)
            ->values();

        if ($items->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'Select at least one item to receive.',
            ]);
        }

        DB::transaction(function () use ($batch, $validated, $items, $updateStock) {
            $shopId = session('current_shop_id');
            $receipt = GoodsReceived::create([
                'batch_id' => $batch->id,
                'shop_id' => $shopId,
                'reference_number' => $this->generateReceiptNumber($batch),
                'received_date' => $validated['received_date'],
                'notes' => $validated['notes'] ?? null,
                'received_by' => auth()->id(),
            ]);

            // Create Pembelian record for this receipt
            // Each receipt becomes a separate purchase that can be paid
            $pembelian = Pembelian::create([
                'id_supplier' => $batch->supplier_id,
                'shop_id' => $shopId,
                'purchasedate2' => $validated['received_date'],
                'total_item' => 0,
                'total_harga' => 0,
                'reorder' => 0,
                'bayar' => 0,
            ]);

            foreach ($items as $itemData) {
                /** @var PurchaseOrderBatchItem $batchItem */
                $batchItem = PurchaseOrderBatchItem::where('batch_id', $batch->id)
                    ->where('id', $itemData['batch_item_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $remaining = $batchItem->remaining;
                if ($itemData['quantity'] > $remaining) {
                    throw ValidationException::withMessages([
                        'items' => "Requested quantity exceeds remaining quantity for {$batchItem->product->nama_produk}.",
                    ]);
                }

                GoodsReceivedItem::create([
                    'goods_received_id' => $receipt->id,
                    'batch_item_id' => $batchItem->id,
                    'produk_id' => $batchItem->produk_id,
                    'quantity' => $itemData['quantity'],
                    'unit_price' => $batchItem->unit_price ?? 0,
                ]);

                $batchItem->increment('received_quantity', $itemData['quantity']);

                if ($updateStock) {
                    $batchItem->product()->increment('stok', $itemData['quantity']);
                }

                // Create PembelianDetail record for payment tracking
                $unitPrice = floatval($batchItem->unit_price ?? 0);
                $quantity = intval($itemData['quantity']);
                $subtotal = $unitPrice * $quantity;

                PembelianDetail::create([
                    'id_pembelian' => $pembelian->id_pembelian,
                    'id_produk' => $batchItem->produk_id,
                    // Ensure purchase details are also branch-isolated
                    'shop_id' => $shopId,
                    'harga_beli' => $unitPrice,
                    'jumlah' => $quantity,
                    'subtotal' => $subtotal,
                    'amount_paid' => 0, // Initialize amount paid
                    'balance' => $subtotal, // Initialize balance to subtotal
                    'status' => 'Unpaid', // Initialize status
                ]);

                // Update pembelian totals
                $pembelian->total_item += $quantity;
                $pembelian->total_harga += $subtotal;
            }

            $pembelian->save();

            $batch->refresh();

            if ($batch->is_fully_received) {
                $batch->update([
                    'status' => PurchaseOrderBatch::STATUS_RECEIVED,
                    'received_date' => $validated['received_date'],
                    'closed_at' => now(),
                ]);
            } else {
                $batch->update([
                    'status' => PurchaseOrderBatch::STATUS_ON_TRANSIT,
                ]);
            }
        });

        $batch->refresh();
        $message = $batch->status === PurchaseOrderBatch::STATUS_RECEIVED
            ? 'Purchase order marked as Received.'
            : 'Partial receipt saved. Order remains On Transit until fully received.';

        return response()->json([
            'message' => $message,
            'status' => $batch->status,
        ]);
    }

    protected function generateReceiptNumber(PurchaseOrderBatch $batch): string
    {
        $sequence = GoodsReceived::where('batch_id', $batch->id)->count() + 1;

        return $batch->po_number . '-GRN' . str_pad($sequence, 2, '0', STR_PAD_LEFT);
    }
}

