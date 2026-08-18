<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class KategoriController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        return view('kategori.index');
    }

    public function data()
    {
        $shopId = session('current_shop_id');
        $query = Kategori::orderBy('id_kategori', 'desc');
        
        if ($shopId) {
            $query->where('shop_id', $shopId);
        }
        
        $kategori = $query->get();

        return datatables()
            ->of($kategori)
            ->addIndexColumn()
            ->addColumn('aksi', function ($kategori) {
                $u = auth()->user();
                $buttons = '<div class="btn-group">';
                if ($u && ($u->inv_update ?? false)) {
                    $buttons .= '<button onclick="editForm(`'. route('kategori.update', $kategori->id_kategori) .'`)" class="btn btn-xs btn-primary btn-flat"><i class="fa fa-pencil"></i></button>';
                }
                if ($u && ($u->inv_delete ?? false)) {
                    $buttons .= '<button onclick="deleteData(`'. route('kategori.destroy', $kategori->id_kategori) .'`)" class="btn btn-xs btn-danger btn-flat"><i class="fa fa-trash"></i></button>';
                }
                $buttons .= '</div>';
                return $buttons;
            })
            ->rawColumns(['aksi'])
            ->make(true);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }
    // visit "codeastro" for more projects!
    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $request->validate([
            'nama_kategori' => 'required|string|max:255',
        ]);

        $nama = trim($request->nama_kategori);
        $shopId = session('current_shop_id');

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

        return response()->json('Data saved successfully', 200);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $kategori = Kategori::find($id);

        return response()->json($kategori);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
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

        return response()->json('Data saved successfully', 200);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $kategori = Kategori::find($id);
        if (! $kategori) {
            return response()->json(['message' => 'Category not found.'], 404);
        }
        $kategori->delete();

        return response(null, 204);
    }
}
