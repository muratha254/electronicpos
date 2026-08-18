<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Produk;
use App\Models\ProdukHistory;
use App\Models\Shop;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Yajra\DataTables\Facades\DataTables;

class WarehouseController extends Controller
{
    public function index()
    {
        $warehouse = Shop::mainWarehouse();
        if (!$warehouse) {
            return view('warehouse.setup_required');
        }

        $mainWhId = (int) $warehouse->id;
        $kategoriQuery = Kategori::query()->orderBy('nama_kategori');
        if (Schema::hasColumn('kategori', 'shop_id')) {
            $kategoriQuery->where(function ($q) use ($mainWhId) {
                $q->where('shop_id', $mainWhId)->orWhereNull('shop_id');
            });
        }
        $kategori = $kategoriQuery->get()->pluck('nama_kategori', 'id_kategori');
        if ($kategori->isEmpty()) {
            $kategori = Kategori::orderBy('nama_kategori')->get()->pluck('nama_kategori', 'id_kategori');
        }
        $shop = Shop::orderBy('shop_name')->get()->pluck('shop_name', 'id');
        $supplier = Supplier::orderBy('nama')->get()->pluck('nama', 'id_supplier');
        $productCreationShopId = $mainWhId;

        return view('warehouse.index', compact('warehouse', 'kategori', 'shop', 'supplier', 'productCreationShopId'));
    }

    public function stockData(Request $request)
    {
        $warehouse = Shop::mainWarehouse();
        if (!$warehouse) {
            return DataTables::of(collect())->make(true);
        }

        $query = Produk::query()
            ->with('shop')
            ->where('shop_id', $warehouse->id)
            ->when(Schema::hasColumn('produk', 'is_incomplete'), function ($q) {
                // Quick-added placeholders should stay out of main-store stock view
                // until staff complete the product details.
                $q->where(function ($w) {
                    $w->whereNull('is_incomplete')->orWhere('is_incomplete', false);
                });
            })
            ->orderBy('nama_produk');

        return DataTables::eloquent($query)
            ->addIndexColumn()
            ->addColumn('item_code', function (Produk $p) {
                return e($p->item_code ?? '—');
            })
            ->addColumn('kode_produk', function (Produk $p) {
                return e($p->kode_produk ?? '—');
            })
            ->addColumn('nama_produk', function (Produk $p) {
                return e($p->nama_produk);
            })
            ->addColumn('stok', function (Produk $p) {
                return number_format((float) ($p->stok ?? 0), 2);
            })
            ->addColumn('cost_price', function (Produk $p) {
                $buy = $p->harga_beli;
                $line = $buy !== null && $buy !== '' ? 'Ksh '.format_uang((float) $buy) : '—';
                if (Schema::hasColumn('produk', 'last_purchase_price_per_pack')) {
                    $last = $p->last_purchase_price_per_pack;
                    if ($last !== null && $last !== '' && (float) $last !== (float) ($buy ?? 0)) {
                        $line .= '<br><small class="text-muted">Last purchase: Ksh '.format_uang((float) $last).'</small>';
                    }
                }

                return $line;
            })
            ->addColumn('selling_prices', function (Produk $p) {
                $list = $p->price_per_pack ?: $p->harga_jual;
                $parts = [];
                if ($list !== null && $list !== '') {
                    $parts[] = '<strong>Ksh '.format_uang((float) $list).'</strong> <small class="text-muted">(list)</small>';
                }
                $hasMin = Schema::hasColumn('produk', 'min_selling_price');
                $hasMax = Schema::hasColumn('produk', 'max_selling_price');
                $min = $hasMin ? $p->min_selling_price : null;
                $max = $hasMax ? $p->max_selling_price : null;
                if ($min !== null && $min !== '') {
                    $parts[] = '<span class="text-info">Min Ksh '.format_uang((float) $min).'</span>';
                }
                if ($max !== null && $max !== '') {
                    $parts[] = '<span class="text-info">Max Ksh '.format_uang((float) $max).'</span>';
                }
                if (empty($parts)) {
                    return '—';
                }

                return implode('<br>', $parts);
            })
            ->addColumn('aksi', function (Produk $p) {
                $h = route('produk.history', $p->id_produk);
                $t = route('warehouse.transfer', ['prefill' => $p->id_produk]);
                $u = auth()->user();
                $canEdit = $u && (($u->inv_update ?? false) || $u->hasRole('admin')
                    || (method_exists($u, 'isSuperAdmin') && $u->isSuperAdmin()));

                $bin = route('produk.bin-card', $p->id_produk);
                $html = '<div class="btn-group">'
                    .'<a href="'.$h.'" class="btn btn-xs btn-default btn-flat" title="History"><i class="fa fa-history"></i></a> '
                    .'<a href="'.$bin.'" class="btn btn-xs btn-info btn-flat" title="Bin card"><i class="fa fa-clipboard"></i></a> ';
                if ($canEdit) {
                    $html .= '<button type="button" class="btn btn-xs btn-warning btn-flat btn-warehouse-edit" data-edit-url="'.e(route('produk.update', $p->id_produk)).'" title="Edit product details"><i class="fa fa-pencil"></i></button> ';
                    $html .= '<button type="button" class="btn btn-xs btn-success btn-flat btn-warehouse-restock" data-product-id="'.(int) $p->id_produk.'" data-product-name="'.e($p->nama_produk).'" title="Add stock (new delivery)"><i class="fa fa-plus-circle"></i></button> ';
                }
                $html .= '<a href="'.$t.'" class="btn btn-xs btn-primary btn-flat" title="Transfer"><i class="fa fa-exchange"></i></a>'
                    .'</div>';

                return $html;
            })
            ->rawColumns(['cost_price', 'selling_prices', 'aksi'])
            ->make(true);
    }

    public function transferForm(Request $request)
    {
        $warehouse = Shop::mainWarehouse();
        if (!$warehouse) {
            return redirect()->route('shop.index')
                ->withErrors(['warehouse' => 'No store location is set. Under Locations, edit the place that holds central stock and tick “This is the store (central stock)”.']);
        }
        $retailShops = Shop::orderBy('shop_name')
            ->get()
            ->filter(fn ($s) => (int) $s->id !== (int) $warehouse->id);
        $prefillId = $request->query('prefill');

        return view('warehouse.transfer', compact('warehouse', 'retailShops', 'prefillId'));
    }

    public function transferStore(Request $request)
    {
        $warehouse = Shop::mainWarehouse();
        if (!$warehouse) {
            return response()->json(['message' => 'No store location is configured. Mark which location is the store under Locations.'], 422);
        }

        $request->validate([
            'direction' => 'required|in:to_shop,to_store',
            'id_produk' => 'required|exists:produk,id_produk',
            'quantity' => 'required|numeric|min:0.0001',
            'target_shop_id' => 'nullable|exists:shops,id',
            'source_shop_id' => 'nullable|exists:shops,id',
            'notes' => 'nullable|string|max:500',
        ]);

        $qty = (float) $request->quantity;
        $notes = $request->notes;

        if ($request->direction === 'to_shop') {
            $request->validate(['target_shop_id' => 'required|exists:shops,id']);
            if ((int) $request->target_shop_id === (int) $warehouse->id) {
                return response()->json(['message' => 'Choose the shop (selling point), not the store.'], 422);
            }
            $product = Produk::where('id_produk', $request->id_produk)
                ->where('shop_id', $warehouse->id)
                ->first();
            if (!$product) {
                return response()->json(['message' => 'Product not found at the store.'], 404);
            }
            $sub = Request::create('/', 'POST', [
                'target_shop_id' => $request->target_shop_id,
                'transfer_quantity' => $qty,
                'notes' => $notes,
            ]);

            return app(ProductTransferController::class)->transfer($sub, $product->id_produk);
        }

        $request->validate(['source_shop_id' => 'required|exists:shops,id']);
        if ((int) $request->source_shop_id === (int) $warehouse->id) {
            return response()->json(['message' => 'Pick the shop you are moving stock from (not the store).'], 422);
        }
        $product = Produk::where('id_produk', $request->id_produk)
            ->where('shop_id', $request->source_shop_id)
            ->first();
        if (!$product) {
            return response()->json(['message' => 'Product not found at the selected location.'], 404);
        }

        $sub = Request::create('/', 'POST', [
            'target_shop_id' => $warehouse->id,
            'transfer_quantity' => $qty,
            'notes' => $notes,
        ]);

        return app(ProductTransferController::class)->transfer($sub, $product->id_produk);
    }

    public function searchWarehouseProducts(Request $request)
    {
        $warehouse = Shop::mainWarehouse();
        if (!$warehouse) {
            return response()->json([]);
        }
        $q = trim((string) $request->get('q', ''));
        if ($q === '') {
            return response()->json([]);
        }

        $products = Produk::query()
            ->where('shop_id', $warehouse->id)
            ->where(function ($q2) use ($q) {
                $q2->where('nama_produk', 'like', '%'.$q.'%')
                    ->orWhere('item_code', 'like', '%'.$q.'%')
                    ->orWhere('kode_produk', 'like', '%'.$q.'%');
            })
            ->orderBy('nama_produk')
            ->limit(40)
            ->get(['id_produk', 'item_code', 'kode_produk', 'nama_produk', 'stok']);

        return response()->json($products);
    }

    public function searchRetailProducts(Request $request)
    {
        $warehouse = Shop::mainWarehouse();
        if (!$warehouse) {
            return response()->json([]);
        }
        $request->validate([
            'shop_id' => 'required|exists:shops,id',
            'q' => 'nullable|string|max:255',
        ]);
        if ((int) $request->shop_id === (int) $warehouse->id) {
            return response()->json([]);
        }
        $q = trim((string) $request->get('q', ''));
        $query = Produk::query()
            ->where('shop_id', $request->shop_id);
        if ($q !== '') {
            $query->where(function ($q2) use ($q) {
                $q2->where('nama_produk', 'like', '%'.$q.'%')
                    ->orWhere('item_code', 'like', '%'.$q.'%')
                    ->orWhere('kode_produk', 'like', '%'.$q.'%');
            });
        }
        $products = $query->orderBy('nama_produk')->limit(40)
            ->get(['id_produk', 'item_code', 'kode_produk', 'nama_produk', 'stok']);

        return response()->json($products);
    }

    public function trace()
    {
        return view('warehouse.trace');
    }

    public function traceLocations(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        if (strlen($q) < 1) {
            return response()->json(['data' => []]);
        }

        $products = Produk::with('shop')
            ->where(function ($q2) use ($q) {
                $q2->where('item_code', 'like', '%'.$q.'%')
                    ->orWhere('kode_produk', 'like', '%'.$q.'%')
                    ->orWhere('nama_produk', 'like', '%'.$q.'%');
            })
            ->orderBy('shop_id')
            ->orderBy('nama_produk')
            ->limit(250)
            ->get();

        $data = $products->map(function (Produk $p) {
            $code = $p->item_code ?: $p->kode_produk;

            return [
                'id_produk' => $p->id_produk,
                'item_code' => $p->item_code,
                'kode_produk' => $p->kode_produk,
                'trace_key' => $code,
                'nama_produk' => $p->nama_produk,
                'shop_name' => $p->shop?->shop_name ?? '—',
                'stok' => (float) ($p->stok ?? 0),
                'history_url' => route('produk.history', $p->id_produk),
            ];
        });

        return response()->json(['data' => $data]);
    }

    /**
     * JSON list of stock movements for an exact item_code or kode_produk (all locations).
     */
    public function traceMovementsJson(Request $request)
    {
        $key = trim((string) $request->get('item_code', ''));
        if ($key === '') {
            return response()->json([]);
        }

        $ids = Produk::query()
            ->where('item_code', $key)
            ->pluck('id_produk');
        if ($ids->isEmpty()) {
            $ids = Produk::query()
                ->where('kode_produk', $key)
                ->pluck('id_produk');
        }
        if ($ids->isEmpty()) {
            return response()->json([]);
        }

        $query = ProdukHistory::query()
            ->with(['produk.shop'])
            ->whereIn('id_produk', $ids);

        if (Schema::hasColumn('produk_history', 'created_at')) {
            $query->orderByDesc('created_at');
        } else {
            $query->orderByDesc('id');
        }

        $rows = $query->limit(500)->get()->map(function (ProdukHistory $h) {
            $n = (int) ($h->restock_amount ?? 0);

            return [
                'when' => $h->created_at ? $h->created_at->format('Y-m-d H:i') : '—',
                'location' => $h->produk?->shop?->shop_name ?? '—',
                'product' => $h->produk?->nama_produk ?? '—',
                'type' => $h->type,
                'change' => $n >= 0 ? '+'.$n : (string) $n,
                'previous_stock' => $h->previous_stock,
                'current_stock' => $h->current_stock,
                'notes' => $h->notes,
            ];
        });

        return response()->json($rows);
    }

    /**
     * Set active location to the store so new products / PO receipts target it.
     */
    public function workHere()
    {
        return $this->redirectToProdukWithStoreSession();
    }

    /**
     * Same as workHere — switches to the store, then Products, with wording focused on adding items before transfer.
     */
    public function addProductsToStore()
    {
        return $this->redirectToProdukWithStoreSession();
    }

    /**
     * Put the user on the store location and open Products so Add Product saves lines at the store.
     */
    protected function redirectToProdukWithStoreSession(): \Illuminate\Http\RedirectResponse
    {
        $warehouse = Shop::mainWarehouse();
        if (!$warehouse) {
            return redirect()->route('shop.index')
                ->withErrors(['warehouse' => 'Set which location is the store on the Locations screen first.']);
        }
        session(['current_shop_id' => $warehouse->id]);

        $msg = 'You are working at '.$warehouse->shop_name.' (store). On the next page, use Add Product — new lines are saved at the store. '
            .'When stock is ready, open Product Management → Move to / from shop to send quantities to your selling location.';

        return redirect()->route('produk.index')->with('success', $msg);
    }
}
