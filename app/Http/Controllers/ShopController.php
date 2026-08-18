<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Shop;
use App\Models\Setting;
use App\Models\Produk;
use App\Models\ProdukHistory;
use PDF;

class ShopController extends Controller
{
    //
    public function index()
    {
        return view('shop.index');
    }

    public function data()
    {
        $shop = Shop::orderBy('id')->get();

        return datatables()
            ->of($shop)
            ->addIndexColumn()
            ->addColumn('select_all', function ($shop) {
                return '
                    <input type="checkbox" name="id_shop[]" value="'. $shop->id.'">
                ';
            })
            ->addColumn('shop_code', function ($shop) {
                return '<span class="label label-success">'. $shop->shop_code .'<span>';
            })
            ->editColumn('shop_name', function ($shop) {
                $name = e($shop->shop_name);
                if (! empty($shop->is_main_warehouse)) {
                    $name .= ' <span class="label label-primary" title="Central stock (store)">Store</span>';
                }

                return $name;
            })
            ->addColumn('action', function ($shop) {
                return '
                <div class="btn-group">
                    <a href="'. route('shop.products', $shop->id) .'" class="btn btn-xs btn-info btn-flat" title="View Products"><i class="fa fa-eye"></i></a>
                    <button type="button" onclick="editForm(`'. route('shop.update', $shop->id) .'`)" class="btn btn-xs btn-primary btn-flat" title="Edit"><i class="fa fa-pencil"></i></button>
                    <button type="button" onclick="deleteData(`'. route('shop.destroy', $shop->id) .'`)" class="btn btn-xs btn-danger btn-flat" title="Delete"><i class="fa fa-trash"></i></button>
                </div>
                ';
            })
            ->rawColumns(['action', 'select_all', 'shop_code', 'shop_name'])
            ->make(true);
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasRole('admin') && !auth()->user()->isSuperAdmin()) {
            return response()->json(['message' => 'Only administrators can create locations.'], 403);
        }
        $request->validate([
            'shop_code' => 'required|string|max:50',
            'shop_name' => 'required|string|max:255',
            'address' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'is_main_warehouse' => 'nullable|boolean',
        ]);

        $payload = $request->only(['shop_code', 'shop_name', 'address', 'phone', 'email']);
        $payload['is_main_warehouse'] = $request->boolean('is_main_warehouse');
        if ($payload['is_main_warehouse']) {
            Shop::query()->update(['is_main_warehouse' => false]);
        }

        Shop::create($payload);
        return response()->json('Data saved successfully', 200);
    }

     public function show($id)
    {
        $shop = Shop::find($id);

        return response()->json($shop);
    }

    public function update(Request $request, $id)
    {
        if (!auth()->user()->hasRole('admin') && !auth()->user()->isSuperAdmin()) {
            return response()->json(['message' => 'Only administrators can edit locations.'], 403);
        }
        $request->validate([
            'shop_code' => 'required|string|max:50',
            'shop_name' => 'required|string|max:255',
            'address' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'is_main_warehouse' => 'nullable|boolean',
        ]);

        $payload = $request->only(['shop_code', 'shop_name', 'address', 'phone', 'email']);
        $payload['is_main_warehouse'] = $request->boolean('is_main_warehouse');
        if ($payload['is_main_warehouse']) {
            Shop::query()->where('id', '!=', $id)->update(['is_main_warehouse' => false]);
        }

        Shop::findOrFail($id)->update($payload);
        return response()->json('Data saved successfully', 200);
    }

    public function destroy($id)
    {
        if (!auth()->user()->hasRole('admin') && !auth()->user()->isSuperAdmin()) {
            return response()->json(['message' => 'Only administrators can delete locations.'], 403);
        }
        $shop = Shop::findOrFail($id);
        $shop->delete();

        return response(null, 204);
    }

    public function products(Shop $shop)
    {
        return view('shop.products', compact('shop'));
    }

    public function productsData(Shop $shop)
    {
        $products = $shop->products()
            ->select([
                'id_produk',
                'item_code',
                'kode_produk',
                'nama_produk',
                'harga_beli',
                'harga_jual',
                'stok',
                'created_at',
            ])
            ->orderBy('nama_produk');

        return datatables()
            ->of($products)
            ->addIndexColumn()
            ->addColumn('harga_beli', function ($product) {
                return 'KES ' . number_format($product->harga_beli, 2);
            })
            ->addColumn('harga_jual', function ($product) {
                return 'KES ' . number_format($product->harga_jual, 2);
            })
            ->addColumn('aksi', function ($product) use ($shop) {
                $historyUrl = route('shop.products.history', [$shop->id, $product->id_produk]);
                return '
                    <button type="button" class="btn btn-xs btn-info btn-flat" onclick="viewHistory('.$product->id_produk.')">
                        <i class="fa fa-history"></i> View History
                    </button>
                    <a href="'. route('purchase-orders.create', ['product_id' => $product->id_produk]) .'" class="btn btn-xs btn-success btn-flat">
                        <i class="fa fa-plus"></i> Create PO
                    </a>
                ';
            })
            ->rawColumns(['aksi'])
            ->make(true);
    }

    public function productHistory(Shop $shop, $productId)
    {
        $product = Produk::findOrFail($productId);
        
        if ($product->shop_id !== $shop->id) {
            abort(404);
        }

        $history = ProdukHistory::where('id_produk', $product->id_produk)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($entry) {
                return [
                    'previous_stock' => $entry->previous_stock ?? 0,
                    'restock_amount' => $entry->restock_amount ?? 0,
                    'current_stock' => $entry->current_stock ?? 0,
                    'type' => ucfirst(str_replace('_', ' ', $entry->type ?? 'unknown')),
                    'notes' => $entry->notes ?? '',
                    'created_at' => optional($entry->created_at)->format('Y-m-d H:i'),
                ];
            });

        // If no history exists, create an initial entry from product creation
        if ($history->isEmpty()) {
            $history->push([
                'previous_stock' => 0,
                'restock_amount' => $product->stok ?? 0,
                'current_stock' => $product->stok ?? 0,
                'type' => 'Initial',
                'notes' => 'Product created',
                'created_at' => optional($product->created_at)->format('Y-m-d H:i') ?? date('Y-m-d H:i'),
            ]);
        }

        return response()->json([
            'product' => [
                'id' => $product->id_produk,
                'name' => $product->nama_produk,
                'item_code' => $product->item_code,
                'supplier' => optional($product->supplier)->nama ?? 'N/A',
            ],
            'history' => $history,
        ]);
    }

    public function productHistoryPrint(Shop $shop, $productId)
    {
        $product = Produk::findOrFail($productId);
        
        if ($product->shop_id !== $shop->id) {
            abort(404);
        }

        $history = ProdukHistory::where('id_produk', $product->id_produk)
            ->orderBy('created_at', 'desc')
            ->get();

        // If no history exists, create an initial entry
        if ($history->isEmpty()) {
            $history = collect([(object)[
                'previous_stock' => 0,
                'restock_amount' => $product->stok ?? 0,
                'current_stock' => $product->stok ?? 0,
                'type' => 'Initial',
                'notes' => 'Product created',
                'created_at' => $product->created_at ?? now(),
            ]]);
        }

        $pdf = PDF::loadView('shop.product_history_pdf', [
            'shop' => $shop,
            'product' => $product,
            'history' => $history,
        ]);

        return $pdf->download('product-history-' . $product->kode_produk . '.pdf');
    }
}
