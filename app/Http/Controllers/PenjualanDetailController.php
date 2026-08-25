<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Penjualan;
use App\Models\PenjualanDetail;
use App\Models\Produk;
use App\Models\Setting;
use App\Models\DailyCash;
use App\Models\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class PenjualanDetailController extends Controller
{
    /**
     * Resolve unit sale price from list price, optional agreed price, and product min/max bounds.
     *
     * @param  float|null  $agreedOverride  When set, use instead of request agreed_price (e.g. line edit).
     * @return array{price?: float, error?: string, code?: int}
     */
    protected function resolveSaleUnitPrice(Produk $produk, Request $request, ?float $agreedOverride = null): array
    {
        $listPrice = (float) ($produk->price_per_pack ?? 0);
        if ($listPrice <= 0) {
            $listPrice = (float) ($produk->harga_jual ?? 0);
        }

        $min = $produk->min_selling_price;
        $max = $produk->max_selling_price;
        $hasMin = $min !== null && $min !== '';
        $hasMax = $max !== null && $max !== '';

        if ($agreedOverride !== null) {
            $agreed = $agreedOverride;
        } else {
            $agreedRaw = $request->input('agreed_price');
            if (is_string($agreedRaw)) {
                $agreedRaw = str_replace([',', ' '], '', trim($agreedRaw));
            }
            $agreed = ($agreedRaw !== null && $agreedRaw !== '') ? (float) $agreedRaw : null;
        }

        // Without min/max: new sale lines use list price only (ignore request agreed_price).
        // Explicit override is used when updating a line price (e.g. staff correction).
        if (!$hasMin && !$hasMax) {
            if ($agreedOverride !== null) {
                if ($agreedOverride <= 0) {
                    return ['error' => 'Invalid sale price.', 'code' => 400];
                }

                return ['price' => $agreedOverride];
            }
            if ($listPrice <= 0) {
                return ['error' => 'Product does not have a valid price', 'code' => 400];
            }

            return ['price' => $listPrice];
        }

        $minF = $hasMin ? (float) $min : null;
        $maxF = $hasMax ? (float) $max : null;

        if ($minF !== null && $maxF !== null && $minF > $maxF) {
            return ['error' => 'This product has invalid min/max prices. Update it in Products.', 'code' => 500];
        }

        $candidate = $agreed !== null ? $agreed : $listPrice;

        if ($minF !== null && $candidate < $minF) {
            return [
                'error' => 'Sale price must be at least Ksh '.format_uang($minF).' (agreed price with customer).',
                'code' => 422,
            ];
        }
        if ($maxF !== null && $candidate > $maxF) {
            return [
                'error' => 'Sale price must not exceed Ksh '.format_uang($maxF).' (agreed price with customer).',
                'code' => 422,
            ];
        }
        if ($candidate <= 0) {
            return ['error' => 'Invalid sale price.', 'code' => 400];
        }

        return ['price' => $candidate];
    }

    public function index()
    {
        // Check if day is opened
        if (!DailyCash::isTodayOpened()) {
            return redirect()->route('daily-cash.open-form')
                ->withErrors(['error' => 'Cash on Hand must be entered before sales can be recorded.']);
        }

        // Check if day is closed
        if (DailyCash::isTodayClosed()) {
            return redirect()->route('dashboard')
                ->withErrors(['error' => 'Today has already been closed. Please open a new day.']);
        }

        // Only show products with stock > 0 at the retail POS location (not main warehouse)
        $shopId = Shop::effectivePosShopId();
        $query = Produk::where('stok', '>', 0)->orderBy('nama_produk');
        if (Schema::hasColumn('produk', 'shop_id')) {
            if ($shopId) {
                $query->where('shop_id', $shopId);
            } else {
                $query->whereRaw('0 = 1');
            }
        }
        $produk = $query->get();
        $creditService = app(\App\Services\CustomerCreditService::class);
        $walkIn = $creditService->ensureWalkInCustomer();
        $memberQuery = Member::query();
        if (Schema::hasColumn('member', 'status')) {
            $memberQuery->where(function ($q) {
                $q->where('status', 'active')->orWhereNull('status');
            });
        }
        $member = $memberQuery->orderByDesc('is_walk_in')->orderBy('nama')->get();
        $diskon = Setting::first()->diskon ?? 0;

        // Check whether there are any transactions in progress
        if ($id_penjualan = session('id_penjualan')) {
            $penjualan = Penjualan::find($id_penjualan);
            
            // If penjualan doesn't exist, clear session and create new
            if (!$penjualan) {
                session()->forget('id_penjualan');
                return redirect()->route('transaksi.baru');
            }
            
            // If sale is completed, redirect (only if status column exists)
            // Allow suspended sales to be worked on if they're in the current session
            if ($penjualan && \Illuminate\Support\Facades\Schema::hasColumn('penjualan', 'status')) {
                if ($penjualan->status === 'completed') {
                    session()->forget('id_penjualan');
                    return redirect()->route('transaksi.baru');
                }
                // If suspended, allow user to continue working on it (reactivate it)
                if ($penjualan->status === 'suspended') {
                    $penjualan->status = 'active';
                    $penjualan->update();
                }
            }
            
            $memberSelected = $penjualan->member;
            if (!$memberSelected) {
                $penjualan->id_member = $walkIn->id_member;
                $penjualan->save();
                $memberSelected = $walkIn;
            }
            $shops = Shop::orderBy('shop_code')->get();

            $defaultSalesChannel = 'direct';
            $defaultPaymentMode = 'Cash';
            if (Schema::hasColumn('penjualan', 'sales_channel') && ($penjualan->sales_channel ?? '') !== '') {
                $defaultSalesChannel = $penjualan->sales_channel;
                $defaultPaymentMode = in_array($penjualan->payment_method ?? '', ['Cash', 'Mpesa', 'Card'], true)
                    ? $penjualan->payment_method
                    : 'Cash';
            } else {
                $pm = strtolower((string) ($penjualan->payment_method ?? ''));
                if (strpos($pm, 'kilimall') !== false) {
                    $defaultSalesChannel = 'kilimall';
                    $defaultPaymentMode = in_array($penjualan->payment_method ?? '', ['Cash', 'Mpesa', 'Card'], true)
                        ? $penjualan->payment_method
                        : 'Cash';
                } elseif (strpos($pm, 'jumia') !== false) {
                    $defaultSalesChannel = 'jumia';
                    $defaultPaymentMode = in_array($penjualan->payment_method ?? '', ['Cash', 'Mpesa', 'Card'], true)
                        ? $penjualan->payment_method
                        : 'Cash';
                } else {
                    $defaultSalesChannel = 'direct';
                    $m = $penjualan->payment_method ?? 'Cash';
                    $defaultPaymentMode = in_array($m, ['Cash', 'Mpesa', 'Card'], true) ? $m : 'Cash';
                }
            }

            return view('penjualan_detail.index', compact(
                'produk',
                'member',
                'diskon',
                'id_penjualan',
                'penjualan',
                'memberSelected',
                'shops',
                'defaultSalesChannel',
                'defaultPaymentMode',
                'walkIn'
            ));
        }

        return redirect()->route('transaksi.baru');
    }

    public function data($id)
    {
        $detail = PenjualanDetail::with('produk.shop')
            ->where('id_penjualan', $id)
            ->get();

        $data = array();
        $total = 0;
        $total_item = 0;

        foreach ($detail as $item) {
            $row = array();
            $shopCode = optional(optional($item->produk)->shop)->shop_code ?? '—';
            $row['shop'] = '<span class="label label-default">' . e($shopCode) . '</span>';
            $productName = optional($item->produk)->nama_produk ?? '';
            $productCode = optional($item->produk)->kode_produk ?? '';
            $row['items'] = '<strong>' . e($productName) . '</strong>'
                . ($productCode !== '' ? '<br><small class="text-muted">' . e($productCode) . '</small>' : '');
            $row['harga_jual']  = 'ksh '. format_uang($item->harga_jual);
            $stockItems = (int) floor((float) (optional($item->produk)->stok ?? 0));
            $maxQty = max(0, $stockItems);
            $row['stok'] = $stockItems > 0
                ? '<span class="label label-info">' . number_format($stockItems) . ' <small>items</small></span>'
                : '<span class="label label-danger">Out of Stock</span>';

            $row['jumlah'] = '<input type="number" class="form-control input-sm quantity" data-id="'. $item->id_penjualan_detail .'" data-stock="'. $maxQty .'" data-sale-type="pack" data-product="'. e($productName) .'" value="'. $item->jumlah .'" min="1" max="'. $maxQty .'">';
            $row['diskon']      = $item->diskon . '%';
            $lineSubtotal = PenjualanDetail::computeLineSubtotal(
                (float) $item->harga_jual,
                (int) $item->jumlah,
                (float) $item->diskon
            );
            $row['subtotal']    = 'ksh '. format_uang($lineSubtotal);
            $row['aksi']        = '<div class="btn-group">
                                    <button onclick="deleteData(`'. route('transaksi.destroy', $item->id_penjualan_detail) .'`)" class="btn btn-xs btn-danger btn-flat"><i class="fa fa-trash"></i></button>
                                </div>';
            $data[] = $row;

            $total += $lineSubtotal;
            $total_item += $item->jumlah;
        }
        $data[] = [
            'shop' => '
                <div class="total hide">'. $total .'</div>
                <div class="total_item hide">'. $total_item .'</div>',
            'items' => '',
            'harga_jual'  => '',
            'stok'        => '',
            'jumlah'      => '',
            'diskon'      => '',
            'subtotal'    => '',
            'aksi'        => '',
        ];

        return datatables()
            ->of($data)
            ->addIndexColumn()
            ->rawColumns(['aksi', 'shop', 'items', 'jumlah', 'stok'])
            ->make(true);
    }

    /**
     * Apply one marketplace reference to all lines that have none yet (e.g. after switching sales channel to Jumia/Kilimall).
     */
    public function applyChannelRefs(Request $request)
    {
        if (!Schema::hasColumn('penjualan_detail', 'channel_order_reference')) {
            return response()->json(['message' => 'Line references are not available. Run migrations.'], 400);
        }

        $request->validate([
            'id_penjualan' => 'required|integer',
            'channel_order_reference' => 'required|string|max:128',
        ]);

        $idPenjualan = (int) $request->id_penjualan;
        $sessionId = (int) (session('id_penjualan') ?? 0);
        if ($sessionId !== $idPenjualan) {
            return response()->json(['message' => 'Invalid active sale.'], 403);
        }

        $ref = mb_substr(trim((string) $request->channel_order_reference), 0, 128);
        if ($ref === '') {
            return response()->json(['message' => 'Reference is required.'], 422);
        }

        $sale = Penjualan::where('id_penjualan', $idPenjualan)->first();
        if (!$sale) {
            return response()->json(['message' => 'Sale not found.'], 404);
        }

        $shopId = Shop::effectivePosShopId();
        if ($shopId && isset($sale->shop_id) && $sale->shop_id && (int) $sale->shop_id !== (int) $shopId) {
            return response()->json(['message' => 'This sale belongs to a different branch.'], 403);
        }

        PenjualanDetail::where('id_penjualan', $idPenjualan)
            ->where(function ($q) {
                $q->whereNull('channel_order_reference')->orWhere('channel_order_reference', '');
            })
            ->update(['channel_order_reference' => $ref]);

        return response()->json(['success' => true]);
    }

    public function store(Request $request)
    {
        // Check if day is opened
        if (!DailyCash::isTodayOpened()) {
            return response()->json([
                'message' => 'Cash on Hand must be entered before sales can be recorded.',
                'errors' => ['cash_on_hand' => ['Cash on Hand must be entered before sales can be recorded.']]
            ], 422);
        }

        // Check if day is closed
        if (DailyCash::isTodayClosed()) {
            return response()->json([
                'message' => 'Today has already been closed. Please open a new day.',
                'errors' => ['day_closed' => ['Today has already been closed.']]
            ], 422);
        }

        $shopId = Shop::effectivePosShopId();
        $produkQuery = Produk::where('id_produk', $request->id_produk);
        if (Schema::hasColumn('produk', 'shop_id')) {
            if ($shopId) {
                $produkQuery->where('shop_id', $shopId);
            } else {
                $produkQuery->whereRaw('0 = 1');
            }
        }
        $produk = $produkQuery->first();
        if (! $produk) {
            return response()->json(['message' => 'Product not found for this branch or not available at the retail shop.'], 400);
        }

        // Ensure sale itself belongs to the same branch
        if ($shopId) {
            $sale = Penjualan::where('id_penjualan', $request->id_penjualan)->first();
            if ($sale && isset($sale->shop_id) && $sale->shop_id && intval($sale->shop_id) !== intval($shopId)) {
                return response()->json(['message' => 'This sale belongs to a different branch'], 403);
            }
        }

        // Electronics mode: always sell as normal item line (pack semantics in existing schema).
        $saleType = 'pack';

        $refNorm = null;
        if (Schema::hasColumn('penjualan_detail', 'channel_order_reference')) {
            $salesChannel = strtolower(trim((string) $request->input('salesChannel', '')));
            $refRaw = trim((string) $request->input('channel_order_reference', ''));
            if (in_array($salesChannel, ['jumia', 'kilimall'], true)) {
                if ($refRaw === '') {
                    return response()->json([
                        'message' => 'Order reference is required for Jumia/Kilimall sales.',
                    ], 422);
                }
                $refNorm = mb_substr($refRaw, 0, 128);
            }
        }

        // Determine price (list / agreed-with-customer within optional min–max on product)
        $quantityToAdd = 1;

        $resolved = $this->resolveSaleUnitPrice($produk, $request);
        if (isset($resolved['error'])) {
            return response()->json(['message' => $resolved['error']], $resolved['code'] ?? 400);
        }
        $unitPrice = $resolved['price'];

        // Stock is stored as PACKS in the database
        // Convert to units for comparison when needed
        $unitsPerPack = intval($produk->units_per_pack ?? 1);
        $stockInPacks = floatval($produk->stok ?? 0);
        $stockInUnits = $stockInPacks * $unitsPerPack;
        
        // Check if product has stock
        if ($stockInPacks <= 0) {
            return response()->json(['message' => 'Product is out of stock. Available stock: 0 items'], 400);
        }

        // Check if product is already in the cart for this sale with the same sale type
        // For backward compatibility, also check for null sale_type (treat as 'pack')
        $existingQuery = PenjualanDetail::where('id_penjualan', $request->id_penjualan)
            ->where('id_produk', $request->id_produk)
            ->where(function ($query) use ($saleType) {
                $query->where('sale_type', $saleType)
                    ->orWhere(function ($q) use ($saleType) {
                        if ($saleType === 'pack') {
                            $q->whereNull('sale_type');
                        }
                    });
            });

        if (Schema::hasColumn('penjualan_detail', 'channel_order_reference')) {
            $existingQuery->where(function ($q) use ($refNorm) {
                if ($refNorm === null) {
                    $q->whereNull('channel_order_reference')->orWhere('channel_order_reference', '');
                } else {
                    $q->where('channel_order_reference', $refNorm);
                }
            });
        }

        $existingDetail = $existingQuery->first();

        // Calculate total quantity that will be in cart after adding
        $totalQuantityInCart = $existingDetail ? ($existingDetail->jumlah + $quantityToAdd) : $quantityToAdd;

        // Check if total quantity exceeds available stock
        if ($saleType === 'loose') {
            // Loose sale: quantity is in units, stock is in units
            if ($totalQuantityInCart > $stockInUnits) {
                $availableStock = $stockInUnits;
                $alreadyInCart = $existingDetail ? $existingDetail->jumlah : 0;
                return response()->json([
                    'message' => "Insufficient stock. Available: {$availableStock} items, Already in cart: {$alreadyInCart} items, Requested: {$totalQuantityInCart} items"
                ], 400);
            }
        } else {
            if ($totalQuantityInCart > $stockInPacks) {
                $availableStock = $stockInPacks;
                $alreadyInCart = $existingDetail ? $existingDetail->jumlah : 0;
                return response()->json([
                    'message' => "Insufficient stock. Available: {$availableStock} items, Already in cart: {$alreadyInCart} items, Requested: {$totalQuantityInCart} items"
                ], 400);
            }
        }

        // If product already exists in cart with same sale type, update quantity instead of creating new
        if ($existingDetail) {
            $existingDetail->jumlah += $quantityToAdd;
            $existingDetail->subtotal = PenjualanDetail::computeLineSubtotal(
                (float) $unitPrice,
                (int) $existingDetail->jumlah,
                (float) $existingDetail->diskon
            );
            $existingDetail->sale_type = $saleType; // Ensure sale_type is set
            $existingDetail->update();
            return response()->json('Data updated successfully', 200);
        }

        $detail = new PenjualanDetail();
        $detail->id_penjualan = $request->id_penjualan;
        $detail->id_produk = $produk->id_produk;
        $detail->harga_jual = $unitPrice;
        $detail->jumlah = $quantityToAdd;
        $detail->sale_type = $saleType; // Store sale type
        // Ensure discount is within 0-100 range for tinyInteger column
        $productDiskon = (float) ($produk->diskon ?? 0);
        $detail->diskon = min(100, max(0, (int) round($productDiskon)));
        $detail->subtotal = PenjualanDetail::computeLineSubtotal(
            (float) $unitPrice,
            (int) $detail->jumlah,
            (float) $detail->diskon
        );
        // Line items use the same retail POS shop as product lookup (not main warehouse)
        if ($shopId) {
            $detail->shop_id = $shopId;
        }
        if (Schema::hasColumn('penjualan_detail', 'channel_order_reference')) {
            $detail->channel_order_reference = $refNorm;
        }
        $detail->save();

        return response()->json('Data saved successfully', 200);
    }
    
    public function update(Request $request, $id)
    {
        try {
            $detail = PenjualanDetail::find($id);
            if (!$detail) {
                return response()->json(['message' => 'Detail not found'], 404);
            }

            // Get product to check stock
            $produk = Produk::find($detail->id_produk);
            if (!$produk) {
                return response()->json(['message' => 'Product not found'], 404);
            }

            // Update quantity if provided
            if ($request->has('jumlah')) {
                $newQuantity = (int) $request->jumlah;
                
                // Validate quantity is positive
                if ($newQuantity <= 0) {
                    return response()->json(['message' => 'Quantity must be greater than 0'], 400);
                }

                $availableStock = (int) floor((float) ($produk->stok ?? 0));
                if ($newQuantity > $availableStock) {
                    return response()->json([
                        'message' => "Insufficient stock for {$produk->nama_produk}. Available: {$availableStock} items, Requested: {$newQuantity} items",
                        'available_stock' => $availableStock,
                        'requested' => $newQuantity,
                    ], 400);
                }

                $detail->jumlah = $newQuantity;
            }

            // Update discount if provided
            // Note: diskon column is tinyInteger (0-100), so we need to ensure it's within range
            if ($request->has('diskon')) {
                $diskonInput = (float) str_replace(',', '', $request->diskon ?? 0);
                // Limit to 0-100 range for tinyInteger column
                $detail->diskon = min(100, max(0, (int) round($diskonInput)));
            }

            if ($request->has('harga_jual')) {
                $newPrice = (float) str_replace(',', '', (string) $request->harga_jual);
                $resolved = $this->resolveSaleUnitPrice($produk, $request, $newPrice);
                if (isset($resolved['error'])) {
                    return response()->json(['message' => $resolved['error']], $resolved['code'] ?? 400);
                }
                $detail->harga_jual = $resolved['price'];
            }

            $detail->subtotal = PenjualanDetail::computeLineSubtotal(
                (float) $detail->harga_jual,
                (int) $detail->jumlah,
                (float) $detail->diskon
            );
            $detail->update();

            return response()->json(['message' => 'Data updated successfully'], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error updating data: ' . $e->getMessage()], 500);
        }
    }

    public function destroy($id)
    {
        $detail = PenjualanDetail::find($id);
        if (! $detail) {
            return response()->json(['message' => 'Item not found.'], 404);
        }

        $detail->delete();

        return response(null, 204);
    }

    public function loadForm($diskon = 0, $total = 0, $diterima = 0)
    {
        $bayar = $total;
        // The frontend will now send the already calculated discount amount
        if ($diskon > 0) {
            $bayar = $total - $diskon;
        }

        // Calculate tax (16% inclusive)
        $tax = round($bayar * (16 / 116), 2); // 16/116 for inclusive tax
        $subtotalBeforeTax = $bayar - $tax;

        $kembali = ($diterima != 0) ? $diterima - $bayar : 0;
        $data    = [
            'totalrp' => format_uang($total),
            'bayar' => $bayar,
            'bayarrp' => format_uang($bayar),
            'tax' => $tax,
            'taxrp' => format_uang($tax),
            'subtotalBeforeTax' => $subtotalBeforeTax,
            'subtotalBeforeTaxrp' => format_uang($subtotalBeforeTax),
            'terbilang' => ucwords(terbilang($bayar). ' Shillings'),
            'kembalirp' => format_uang($kembali),
            'kembali_terbilang' => ucwords(terbilang($kembali). ' Shillings'),
        ];

        return response()->json($data);
    }
}
