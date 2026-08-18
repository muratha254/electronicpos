<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Pembelian;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\PembelianDetail;
use App\Models\Produk;
use App\Models\Supplier;
use PDF;
use Carbon\Carbon;

class PembelianController extends Controller
{
    public function index(Request $request)
    {
        $query = Pembelian::query();

        if ($request->filled('start_date')) {
            $query->whereDate('purchasedate2', '>=', $request->input('start_date'));
        }

        if ($request->filled('end_date')) {
            $query->whereDate('purchasedate2', '<=', $request->input('end_date'));
        }

         $supplier = Supplier::orderBy('nama')->get();

       return view('pembelian.index', compact('supplier'));

   
    }
    
    public function data(Request $request)
    {

        $query = Pembelian::orderBy('id_pembelian', 'desc');

        // Filter by current shop
        $shopId = session('current_shop_id');
        if ($shopId) {
            $query->where('shop_id', $shopId);
        }

        // Date Filtering
        if ($request->filled('start_date')) {
            $query->whereDate('purchasedate2', '>=', $request->input('start_date'));
        }

        if ($request->filled('end_date')) {
            $query->whereDate('purchasedate2', '<=', $request->input('end_date'));
        }

        $pembelian = $query->get();

            return datatables()
                ->of($pembelian)
                ->addIndexColumn()
                ->addColumn('total_item', function ($pembelian) {
                    return format_uang($pembelian->total_item);
                })
                ->addColumn('total_harga', function ($pembelian) {
                    return 'Ksh '. format_uang($pembelian->total_harga);
                })
                ->addColumn('bayar', function ($pembelian) {
                    return 'Ksh '. format_uang($pembelian->bayar);
                })
                ->addColumn('tanggal', function ($pembelian) {
                    return tanggal_indonesia($pembelian->created_at, false);
                })
                ->addColumn('supplier', function ($pembelian) {
                    return $pembelian->supplier->nama;
                })
                ->editColumn('reorder', function ($pembelian) {
                    return $pembelian->reorder . '%';
                })
                ->addColumn('aksi', function ($pembelian) {
                    $u = auth()->user();
                    $buttons = '<div class="btn-group">';
                    if ($u && ($u->inv_read ?? true)) {
                        $buttons .= '<button onclick="showDetail(`'. route('pembelian.show', $pembelian->id_pembelian) .'`)" class="btn btn-xs btn-primary btn-flat"><i class="fa fa-eye"></i></button>';
                    }
                    if ($u && ($u->inv_delete ?? false)) {
                        $buttons .= '<button onclick="deleteData(`'. route('pembelian.destroy', $pembelian->id_pembelian) .'`)" class="btn btn-xs btn-danger btn-flat"><i class="fa fa-trash"></i></button>';
                    }
                    $buttons .= '</div>';
                    return $buttons;
                })
                ->rawColumns(['aksi'])
                ->make(true);
    }

    public function create($id)
    {
        $purchasedate2 = Carbon::parse(request('purchasedate2'));

        $pembelian = new Pembelian();
        $pembelian->id_supplier = $id;
        $pembelian->total_item  = 0;
        $pembelian->total_harga = 0;
        $pembelian->reorder      = 0;
        $pembelian->bayar       = 0;
        $pembelian->purchasedate2 = $purchasedate2;
        $shopId = session('current_shop_id');
        if ($shopId) {
            $pembelian->shop_id = $shopId;
        }
        $pembelian->save();

        session(['id_pembelian' => $pembelian->id_pembelian]);
        session(['id_supplier' => $pembelian->id_supplier]);

        return redirect()->route('pembelian_detail.index');
    }

    public function store(Request $request)
    {

        $pembelian = Pembelian::findOrFail($request->id_pembelian);
        $pembelian->total_item = $request->total_item;
        $pembelian->total_harga = $request->total;
        $pembelian->reorder = $request->reorder;
        $pembelian->bayar = $request->bayar;
        $pembelian->purchasedate2 = $request->purchasedate2;
        $pembelian->update();


        $detail = PembelianDetail::where('id_pembelian', $pembelian->id_pembelian)->get();

        foreach ($detail as $item) {

            $produk = Produk::find($item->id_produk);
            $produk->stok += $item->jumlah;
            $produk->update();
        }


        return redirect()->route('pembelian.index');
    }

    public function show($id)
    {
        $detail = PembelianDetail::with('produk')->where('id_pembelian', $id)->get();

        return datatables()
            ->of($detail)
            ->addIndexColumn()
            ->addColumn('kode_produk', function ($detail) {
                return '<span class="label label-success">'. $detail->produk->kode_produk .'</span>';
            })
            ->addColumn('nama_produk', function ($detail) {
                return $detail->produk->nama_produk;
            })
            ->addColumn('harga_beli', function ($detail) {
                return 'ksh '. format_uang($detail->harga_beli);
            })
            ->addColumn('jumlah', function ($detail) {
                return format_uang($detail->jumlah);
            })
            ->addColumn('subtotal', function ($detail) {
                return 'ksh '. format_uang($detail->subtotal);
            })
            ->rawColumns(['kode_produk'])
            ->make(true);
    }

    public function destroy($id)
    {
        $pembelian = Pembelian::find($id);
        $detail    = PembelianDetail::where('id_pembelian', $pembelian->id_pembelian)->get();
        foreach ($detail as $item) {
            $produk = Produk::find($item->id_produk);
            if ($produk) {
                $produk->stok -= $item->jumlah;
                $produk->update();
            }
            $item->delete();
        }

        $pembelian->delete();

        return response(null, 204);
    }
}
