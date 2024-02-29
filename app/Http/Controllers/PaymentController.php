<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Pembelian;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\PembelianDetail;
use App\Models\Produk;
use App\Models\Payment;
use App\Models\Supplier;
use PDF;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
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


       return view('payment.index', compact('supplier'));

   
    }
    
    public function data(Request $request)
    {

        $query = Pembelian::orderBy('id_pembelian', 'desc');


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
                ->editColumn('diskon', function ($pembelian) {
                    return $pembelian->diskon . '%';
                })
                ->addColumn('aksi', function ($pembelian) {
                    return '
                    <div class="btn-group">
                        <button onclick="showDetail(`'. route('pembelian.show', $pembelian->id_pembelian) .'`)" class="btn btn-xs btn-primary btn-flat"><i class="fa fa-eye"></i></button>
                        <button onclick="deleteData(`'. route('pembelian.destroy', $pembelian->id_pembelian) .'`)" class="btn btn-xs btn-danger btn-flat"><i class="fa fa-trash"></i></button>
                    </div>
                    ';
                })
                ->rawColumns(['aksi'])
                ->make(true);
    }

    public function create(Request $request, $id)
    {

        $id_pembelian = session('id_pembelian');
        $produk = Produk::orderBy('nama_produk')->get();
        $supplier = Supplier::where('id_supplier','=',$id)->first();
        $diskon = Pembelian::find($id_pembelian)->diskon ?? 0;

        $balance = InvoiceItem::select(
            DB::raw('SUM(COALESCE(invoice_items.amount, 0) - COALESCE(payments.amount, 0)) as amount')
        )
        ->leftJoin('payments', 'invoice_items.supplier_id', '=', 'payments.supplier_id')
        ->where('invoice_items.supplier_id','=',$id)
        ->get(); 

        return view('payment_detail.index', compact('id_pembelian', 'produk', 'supplier', 'diskon', 'balance'));
    }

    public function store(Request $request)
    {

        $pembelian = Pembelian::findOrFail($request->id_pembelian);
        $pembelian->total_item = $request->total_item;
        $pembelian->total_harga = $request->total;
        $pembelian->diskon = $request->diskon;
        $pembelian->bayar = $request->bayar;
        $pembelian->purchasedate2 = $request->purchasedate2;
        $pembelian->update();

        $invoice = Invoice::create([
            'id_supplier'=>$pembelian->id_supplier,
            'total'=>$request->total,
        ]);

        $detail = PembelianDetail::where('id_pembelian', $pembelian->id_pembelian)->get();
        foreach ($detail as $item) {

            $produk = Produk::find($item->id_produk);
            $produk->stok += $item->jumlah;
            $produk->update();

            $invoiceItem = InvoiceItem::create([
                'uniqid'=>1,
                'quantity'=>$item->jumlah,
                'amount'=>$item->harga_beli,
                'status'=>'Not paid',
                'produk_id'=>$item->id_produk,
                'supplier_id'=>$pembelian->id_supplier,
            ]);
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
