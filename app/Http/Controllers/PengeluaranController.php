<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Pengeluaran;
use App\Models\Shop;

class PengeluaranController extends Controller
{
    public function index()
    {
        return view('pengeluaran.index');
    }

    public function data()
    {
        $pengeluaran = Pengeluaran::orderBy('id_pengeluaran', 'desc')->get();

        return datatables()
            ->of($pengeluaran)
            ->addIndexColumn()
            ->addColumn('created_at', function ($pengeluaran) {
                return tanggal_indonesia($pengeluaran->created_at, false);
            })
            ->addColumn('nominal', function ($pengeluaran) {
                return format_uang($pengeluaran->nominal);
            })
            ->addColumn('aksi', function ($pengeluaran) {
                return '
                <div class="btn-group">
                    <button type="button" onclick="editForm(`'. route('pengeluaran.update', $pengeluaran->id_pengeluaran) .'`)" class="btn btn-xs btn-primary btn-flat"><i class="fa fa-pencil"></i></button>
                    <button type="button" onclick="deleteData(`'. route('pengeluaran.destroy', $pengeluaran->id_pengeluaran) .'`)" class="btn btn-xs btn-danger btn-flat"><i class="fa fa-trash"></i></button>
                </div>
                ';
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

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'deskripsi' => 'required|string|max:500',
            'nominal' => 'required|numeric|min:1',
            'expense_date' => 'nullable|date',
        ]);

        $payload = [
            'deskripsi' => $data['deskripsi'],
            'nominal' => (int) round($data['nominal']),
        ];

        if (!empty($data['expense_date'])) {
            $payload['created_at'] = $data['expense_date'] . ' ' . now()->format('H:i:s');
            $payload['updated_at'] = now();
        }

        $shopId = Shop::preferredSessionShopId();
        if ($shopId) {
            $payload['shop_id'] = $shopId;
        }

        Pengeluaran::create($payload);

        return response()->json('Expense saved successfully', 200);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $pengeluaran = Pengeluaran::findOrFail($id);

        return response()->json([
            'deskripsi' => $pengeluaran->deskripsi,
            'nominal' => $pengeluaran->nominal,
            'expense_date' => $pengeluaran->created_at?->format('Y-m-d'),
        ]);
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
    // visit "codeastro" for more projects!
    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'deskripsi' => 'required|string|max:500',
            'nominal' => 'required|numeric|min:1',
            'expense_date' => 'nullable|date',
        ]);

        $pengeluaran = Pengeluaran::findOrFail($id);

        $payload = [
            'deskripsi' => $data['deskripsi'],
            'nominal' => (int) round($data['nominal']),
        ];

        if (!empty($data['expense_date'])) {
            $payload['created_at'] = $data['expense_date'] . ' ' . ($pengeluaran->created_at?->format('H:i:s') ?? now()->format('H:i:s'));
        }

        $pengeluaran->update($payload);

        return response()->json('Expense saved successfully', 200);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $pengeluaran = Pengeluaran::find($id)->delete();

        return response(null, 204);
    }
}
