<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Produk;
use App\Models\Shop;
use App\Models\ProdukHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class ProductTransferController extends Controller
{
    /**
     * Show transfer form
     */
    public function showTransferForm($productId)
    {
        try {
            $product = Produk::with('shop')->findOrFail($productId);
            $shops = Shop::orderBy('shop_name')->get();
            
            return response()->json([
                'product' => [
                    'id' => $product->id_produk,
                    'name' => $product->nama_produk,
                    'item_code' => $product->item_code,
                    'image_url' => !empty($product->product_image) ? Storage::url($product->product_image) : null,
                    'current_shop' => $product->shop ? [
                        'id' => $product->shop->id,
                        'name' => $product->shop->shop_name,
                        'code' => $product->shop->shop_code
                    ] : null,
                    'stock' => $product->stok
                ],
                'shops' => $shops->map(function ($shop) {
                    return [
                        'id' => $shop->id,
                        'name' => $shop->shop_name,
                        'code' => $shop->shop_code
                    ];
                })
            ]);
        } catch (\Exception $e) {
            \Log::error('Error loading transfer form: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to load transfer form: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Reduce stock at the source product row and add (or merge) stock at the target shop.
     * Source row keeps the same shop_id — moving "all" stock leaves quantity 0 at the source.
     */
    protected function transferStockToShop(Produk $product, Shop $targetShop, float $transferQuantity, ?string $notes): Produk
    {
        $sourceShop = $product->shop;
        $currentStock = floatval($product->stok);

        $product->stok = $currentStock - $transferQuantity;
        $product->save();

        ProdukHistory::create([
            'id_produk' => $product->id_produk,
            'type' => 'transfer_out',
            'restock_amount' => (int) round(-$transferQuantity),
            'previous_stock' => (int) round($currentStock),
            'current_stock' => (int) round($product->stok),
            'notes' => 'Transferred ' . $transferQuantity . ' to ' . $targetShop->shop_name .
                ($notes ? '. Notes: ' . $notes : ''),
        ]);

        $targetProduct = Produk::where('shop_id', $targetShop->id)
            ->where(function ($query) use ($product) {
                if ($product->item_code) {
                    $query->where('item_code', $product->item_code);
                } else {
                    $query->where('nama_produk', $product->nama_produk);
                }
            })
            ->first();

        if ($targetProduct) {
            $targetProduct->stok += $transferQuantity;
            if (Schema::hasColumn('produk', 'product_image')) {
                // Keep destination row visually in sync with source item.
                $targetProduct->product_image = $product->product_image;
            }
            if (Schema::hasColumn('produk', 'min_selling_price')) {
                $targetProduct->min_selling_price = $product->min_selling_price;
            }
            if (Schema::hasColumn('produk', 'max_selling_price')) {
                $targetProduct->max_selling_price = $product->max_selling_price;
            }
            $targetProduct->save();

            $targetPreviousStock = $targetProduct->stok - $transferQuantity;
            ProdukHistory::create([
                'id_produk' => $targetProduct->id_produk,
                'type' => 'transfer_in',
                'restock_amount' => (int) round($transferQuantity),
                'previous_stock' => (int) round($targetPreviousStock),
                'current_stock' => (int) round($targetProduct->stok),
                'notes' => 'Received ' . $transferQuantity . ' from ' . ($sourceShop ? $sourceShop->shop_name : 'Unassigned') .
                    ($notes ? '. Notes: ' . $notes : ''),
            ]);
            return $targetProduct;
        } else {
            $nameTakenAtTarget = Produk::where('shop_id', $targetShop->id)
                ->where('nama_produk', $product->nama_produk)
                ->exists();

            $newProductName = $nameTakenAtTarget
                ? $product->nama_produk . ' (' . $targetShop->shop_code . ')'
                : $product->nama_produk;

            $lastProduct = Produk::orderBy('id_produk', 'desc')->first();
            $newKodeNumber = $lastProduct ? ((int) substr($lastProduct->kode_produk, -3) + 1) : 1;
            $newKodeProduk = 'PRD' . str_pad($newKodeNumber, 6, '0', STR_PAD_LEFT);

            while (Produk::where('kode_produk', $newKodeProduk)->exists()) {
                $newKodeNumber++;
                $newKodeProduk = 'PRD' . str_pad($newKodeNumber, 6, '0', STR_PAD_LEFT);
            }

            $newProduct = new Produk();
            $newProduct->shop_id = $targetShop->id;
            $newProduct->id_supplier = $product->id_supplier;
            $newProduct->id_kategori = $product->id_kategori;
            $newProduct->mop = $product->mop;
            $newProduct->item_code = $product->item_code;
            $newProduct->kode_produk = $newKodeProduk;
            $newProduct->nama_produk = $newProductName;
            $newProduct->generic_name = $product->generic_name;
            $newProduct->dosage_strength = $product->dosage_strength;
            $newProduct->units_per_pack = $product->units_per_pack;
            $newProduct->allow_loose_sale = $product->allow_loose_sale;
            $newProduct->price_per_unit = $product->price_per_unit;
            $newProduct->price_per_pack = $product->price_per_pack;
            $newProduct->last_purchase_price_per_pack = $product->last_purchase_price_per_pack;
            $newProduct->manufacturer_name = $product->manufacturer_name;
            $newProduct->batch_number = $product->batch_number;
            $newProduct->expiry_date = $product->expiry_date;
            $newProduct->status = $product->status;
            if (Schema::hasColumn('produk', 'product_image')) {
                $newProduct->product_image = $product->product_image;
            }
            $newProduct->harga_beli = $product->harga_beli;
            $newProduct->harga_jual = $product->harga_jual;
            if (Schema::hasColumn('produk', 'min_selling_price')) {
                $newProduct->min_selling_price = $product->min_selling_price;
            }
            if (Schema::hasColumn('produk', 'max_selling_price')) {
                $newProduct->max_selling_price = $product->max_selling_price;
            }
            if (Schema::hasColumn('produk', 'diskon')) {
                $newProduct->diskon = $product->diskon ?? 0;
            }
            $newProduct->stok = $transferQuantity;
            $newProduct->reorder = $product->reorder;
            $newProduct->date_in = $product->date_in ?? now()->toDateString();
            $newProduct->is_incomplete = $product->is_incomplete;
            $newProduct->save();

            ProdukHistory::create([
                'id_produk' => $newProduct->id_produk,
                'type' => 'transfer_in',
                'restock_amount' => (int) round($transferQuantity),
                'previous_stock' => 0,
                'current_stock' => (int) round($transferQuantity),
                'notes' => 'Created from transfer of ' . $transferQuantity . ' from ' .
                    ($sourceShop ? $sourceShop->shop_name : 'Unassigned') .
                    ($notes ? '. Notes: ' . $notes : ''),
            ]);
            return $newProduct;
        }
    }

    /**
     * Transfer product to another shop
     */
    public function transfer(Request $request, $productId)
    {
        try {
            $validator = Validator::make($request->all(), [
                'target_shop_id' => 'required|exists:shops,id',
                'transfer_quantity' => 'required|numeric|min:0.001',
                'notes' => 'nullable|string|max:500'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $product = Produk::with('shop')->findOrFail($productId);
            $targetShop = Shop::findOrFail($request->target_shop_id);
            $transferQuantity = floatval($request->transfer_quantity);
            $currentStock = floatval($product->stok);

            // Validate transfer quantity
            if ($transferQuantity > $currentStock) {
                return response()->json([
                    'success' => false,
                    'message' => "Insufficient stock. Available: {$currentStock}, Requested: {$transferQuantity}"
                ], 422);
            }

            // Cannot move stock to the same location
            if ((int) $product->shop_id === (int) $targetShop->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Choose a different shop than the product\'s current location.',
                ], 422);
            }

            $sourceShop = $product->shop;
            $movedAll = ($transferQuantity == $currentStock);

            $targetProduct = null;
            DB::transaction(function () use ($product, $targetShop, $request, $transferQuantity, &$targetProduct) {
                $targetProduct = $this->transferStockToShop($product, $targetShop, $transferQuantity, $request->input('notes'));
            });

            $product->refresh();

            $message = $movedAll
                ? 'All stock moved to ' . $targetShop->shop_name . '. This location now shows 0 quantity; the product row stays here.'
                : "Transferred {$transferQuantity} units from " . ($sourceShop ? $sourceShop->shop_name : 'Unassigned') . " to {$targetShop->shop_name}";

            return response()->json([
                'success' => true,
                'message' => $message,
                'view_url' => $targetProduct ? route('produk.bin-card', $targetProduct->id_produk) : null,
                'target_shop_name' => $targetShop->shop_name,
                'product' => [
                    'id' => $product->id_produk,
                    'name' => $product->nama_produk,
                    'shop' => [
                        'id' => $product->shop_id,
                        'name' => $sourceShop ? $sourceShop->shop_name : 'Unassigned',
                    ],
                    'remaining_stock' => (float) $product->stok,
                ],
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            \Log::error('Product or shop not found: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Product or shop not found.'
            ], 404);
        } catch (\Exception $e) {
            \Log::error('Error transferring product: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json([
                'success' => false,
                'message' => 'Failed to transfer product: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk transfer multiple products
     */
    public function bulkTransfer(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_ids' => 'required|array|min:1',
            'product_ids.*' => 'required|exists:produk,id_produk',
            'target_shop_id' => 'required|exists:shops,id',
            'notes' => 'nullable|string|max:500'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $productIds = $request->product_ids;
        $targetShop = Shop::findOrFail($request->target_shop_id);
        $transferred = 0;
        $skipped = 0;

        DB::transaction(function () use ($productIds, $targetShop, $request, &$transferred, &$skipped) {
            foreach ($productIds as $productId) {
                $product = Produk::find($productId);

                if (! $product) {
                    $skipped++;

                    continue;
                }

                if ((int) $product->shop_id === (int) $targetShop->id) {
                    $skipped++;

                    continue;
                }

                $qty = floatval($product->stok);
                if ($qty <= 0) {
                    $skipped++;

                    continue;
                }

                $this->transferStockToShop($product, $targetShop, $qty, $request->input('notes'));
                $transferred++;
            }
        });

        return response()->json([
            'success' => true,
            'message' => "Moved stock for {$transferred} product(s) to {$targetShop->shop_name}. Each source row stays open with remaining quantity (0 if all stock was moved)." .
                ($skipped > 0 ? " {$skipped} row(s) skipped (wrong shop, no stock, or not found)." : ''),
            'transferred' => $transferred,
            'skipped' => $skipped,
        ]);
    }
}

