<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Shop;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class CategoryPackTypeController extends Controller
{
    /**
     * Display category management.
     */
    public function index()
    {
        return view('category-pack-type.index');
    }

    /**
     * Category DataTables
     */
    public function categoryData()
    {
        $kategori = Kategori::orderBy('id_kategori', 'desc')->get();

        return datatables()
            ->of($kategori)
            ->addIndexColumn()
            ->addColumn('aksi', function ($kategori) {
                $u = auth()->user();
                $buttons = '<div class="btn-group">';
                if ($u && ($u->inv_update ?? false)) {
                    $buttons .= '<button onclick="editCategoryForm(`'. route('category-pack-type.category.update', $kategori->id_kategori) .'`)" class="btn btn-xs btn-primary btn-flat"><i class="fa fa-pencil"></i></button>';
                }
                if ($u && ($u->inv_delete ?? false)) {
                    $buttons .= '<button onclick="deleteCategoryData(`'. route('category-pack-type.category.destroy', $kategori->id_kategori) .'`)" class="btn btn-xs btn-danger btn-flat"><i class="fa fa-trash"></i></button>';
                }
                $buttons .= '</div>';
                return $buttons;
            })
            ->rawColumns(['aksi'])
            ->make(true);
    }

    /**
     * Store a newly created category.
     */
    public function storeCategory(Request $request)
    {
        $request->validate([
            'nama_kategori' => 'required|string|max:255',
        ]);

        $nama = trim($request->nama_kategori);
        $shopId = session('current_shop_id');
        if ($request->boolean('for_main_store')) {
            $mainId = Shop::mainWarehouseId();
            if ($mainId) {
                $shopId = $mainId;
            }
        }

        $dup = Kategori::query()
            ->where('nama_kategori', $nama)
            ->when($shopId, fn ($q) => $q->where('shop_id', $shopId))
            ->when(! $shopId, fn ($q) => $q->whereNull('shop_id'))
            ->exists();
        if ($dup) {
            return response()->json(['message' => 'A category with this name already exists for this location.'], 422);
        }

        $kategori = new Kategori();
        $kategori->nama_kategori = $nama;
        if ($shopId) {
            $kategori->shop_id = $shopId;
        }

        try {
            $kategori->save();
        } catch (QueryException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                return response()->json(['message' => 'A category with this name already exists for this location.'], 422);
            }
            throw $e;
        }

        return response()->json([
            'message' => 'Category saved successfully',
            'category' => [
                'id_kategori' => $kategori->id_kategori,
                'nama_kategori' => $kategori->nama_kategori,
            ],
        ], 200);
    }

    /**
     * Update the specified category.
     */
    public function updateCategory(Request $request, $id)
    {
        $request->validate([
            'nama_kategori' => 'required|string|max:255',
        ]);

        $kategori = Kategori::find($id);
        if (! $kategori) {
            return response()->json(['message' => 'Category not found.'], 404);
        }

        $nama = trim($request->nama_kategori);
        $shopId = $kategori->shop_id;

        $dup = Kategori::query()
            ->where('nama_kategori', $nama)
            ->where('id_kategori', '!=', $kategori->id_kategori)
            ->when($shopId, fn ($q) => $q->where('shop_id', $shopId))
            ->when(! $shopId, fn ($q) => $q->whereNull('shop_id'))
            ->exists();
        if ($dup) {
            return response()->json(['message' => 'A category with this name already exists for this location.'], 422);
        }

        $kategori->nama_kategori = $nama;

        try {
            $kategori->save();
        } catch (QueryException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                return response()->json(['message' => 'A category with this name already exists for this location.'], 422);
            }
            throw $e;
        }

        return response()->json('Category updated successfully', 200);
    }

    /**
     * Show the specified category.
     */
    public function showCategory($id)
    {
        $kategori = Kategori::find($id);
        return response()->json($kategori);
    }

    /**
     * Remove the specified category.
     */
    public function destroyCategory($id)
    {
        $kategori = Kategori::find($id);
        if (! $kategori) {
            return response()->json(['message' => 'Category not found.'], 404);
        }
        $kategori->delete();

        return response(null, 204);
    }
}
