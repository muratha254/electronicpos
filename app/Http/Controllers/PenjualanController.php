<?php

namespace App\Http\Controllers;

use App\Models\Penjualan;
use App\Models\PenjualanDetail;
use App\Models\Produk;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Setting;
use Illuminate\Http\Request;
use PDF;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;


class PenjualanController extends Controller
{
    public function index(Request $request)
    {
        $query = Penjualan::query();

        if ($request->filled('start_date')) {
            $query->whereDate('saledate', '>=', $request->input('start_date'));
        }

        if ($request->filled('end_date')) {
            $query->whereDate('saledate', '<=', $request->input('end_date'));
        }

        $penjualans = $query->get();

        return view('penjualan.index', compact('penjualans'));
    }
        
   
public function data(Request $request)
{

  
    $query = Penjualan::with('member')->orderBy('id_penjualan', 'desc');

    // Date Filtering
    if ($request->filled('start_date')) {
        $query->whereDate('saledate', '>=', $request->input('start_date'));
    }

    if ($request->filled('end_date')) {
        $query->whereDate('saledate', '<=', $request->input('end_date'));
    }

    $penjualan = $query->get();

    return datatables()
        ->of($penjualan)
        ->addIndexColumn()
        ->addColumn('total_item', function ($penjualan) {
            return format_uang($penjualan->total_item);
        })
        ->addColumn('total_harga', function ($penjualan) {
            return 'Ksh ' . format_uang($penjualan->total_harga);
        })
        ->addColumn('bayar', function ($penjualan) {
            return 'Ksh ' . format_uang($penjualan->bayar);
        })
        ->addColumn('tanggal', function ($penjualan) {
            return tanggal_indonesia($penjualan->created_at, false);
        })
        ->addColumn('kode_member', function ($penjualan) {
            $member = $penjualan->member->kode_member ?? '';
            return '<span class="label label-success">' . $member . '</spa>';
        })
        ->editColumn('diskon', function ($penjualan) {
            return $penjualan->diskon . '%';
        })
        ->editColumn('kasir', function ($penjualan) {
            return $penjualan->user->name ?? '';
        })
        ->addColumn('aksi', function ($penjualan) {
            return '
            <div class="btn-group">
                <button onclick="showDetail(`' . route('penjualan.show', $penjualan->id_penjualan) . '`)" class="btn btn-xs btn-primary btn-flat"><i class="fa fa-eye"></i></button>
                <button onclick="deleteData(`' . route('penjualan.destroy', $penjualan->id_penjualan) . '`)" class="btn btn-xs btn-danger btn-flat"><i class="fa fa-trash"></i></button>
            </div>
            ';
        })


        ->rawColumns(['aksi', 'kode_member'])
        ->make(true);
}

   

    public function create()
    {
        $penjualan = new Penjualan();
       // $penjualan->id_member = null;
        $penjualan->total_item = 0;
        $penjualan->total_harga = 0;
        $penjualan->diskon = 0;
        $penjualan->bayar = 0;
        $penjualan->diterima = 0;
        $penjualan->receiptno=0;
        $penjualan->saledate = Carbon::now()->toDateString();
       // $penjualan->saledate = 2023-12-27;

        $penjualan->id_user = auth()->id();
        $penjualan->save();

        session(['id_penjualan' => $penjualan->id_penjualan]);
        return redirect()->route('transaksi.index');
    }

    public function store(Request $request)
    {
        $request->validate([
            'ReceiptNo' => 'required|string',
            // Add any additional validation rules as needed
        ]);

        $penjualan = Penjualan::findOrFail($request->id_penjualan);
        $penjualan->id_member = $request->id_member;
        $penjualan->total_item = $request->total_item;
        $penjualan->total_harga = $request->total;
        $penjualan->diskon = $request->diskon;
        $penjualan->bayar = $request->bayar;
        $penjualan->receiptno = $request->ReceiptNo;
        $penjualan->created_at = $request->saledate2;
        $penjualan->diterima = $request->diterima;
        $penjualan->update();
        
        $details = PenjualanDetail::where('id_penjualan', $penjualan->id_penjualan)
                    ->join('produk', 'penjualan_detail.id_produk', '=', 'produk.id_produk')
                    ->get()
                    ->groupBy('produk.id_supplier');            


        foreach ($details as $supplierId => $items) {
            // Create invoice for each supplier
            $invoice = new Invoice();
            $invoice->total = 0; // Initialize total
            $invoice->id_supplier = $supplierId;
            $invoice->save();

            foreach ($items as $item) {
                // Update PenjualanDetail
                $item->diskon = $request->diskon;
                $item->update();

                // Update Produk stok
                $produk = Produk::find($item->id_produk);
                $produk->stok -= $item->jumlah;
                $produk->update();

                // Create invoice item
                $invoiceItem = new InvoiceItem();
                $invoiceItem->produk_id = $item->id_produk;
                $invoiceItem->supplier_id = $supplierId;
                $invoiceItem->invoice_id = $invoice->id;
                $invoiceItem->quantity = $item->jumlah;
                // Calculate amount for the invoice item
                $amount = $item->jumlah * $produk->harga_jual;
                $invoiceItem->amount = $amount;
                $invoiceItem->save();

                // Update invoice total
                $invoice->total += $amount;
            }

            // Update invoice total
            $invoice->save();
        }
    

    
        return redirect()->route('transaksi.selesai');
    }
    

    public function show($id)
    {
        $detail = PenjualanDetail::with('produk')->where('id_penjualan', $id)->get();

        return datatables()
            ->of($detail)
            ->addIndexColumn()
            ->addColumn('kode_produk', function ($detail) {
                return '<span class="label label-success">'. $detail->produk->kode_produk .'</span>';
            })
            ->addColumn('nama_produk', function ($detail) {
                return $detail->produk->nama_produk;
            })
            ->addColumn('harga_jual', function ($detail) {
                return 'ksh '. format_uang($detail->harga_jual);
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
    // visit "codeastro" for more projects!
    public function destroy($id)
    {
        $penjualan = Penjualan::find($id);
        $detail    = PenjualanDetail::where('id_penjualan', $penjualan->id_penjualan)->get();
        foreach ($detail as $item) {
            $produk = Produk::find($item->id_produk);
            if ($produk) {
                $produk->stok += $item->jumlah;
                $produk->update();
            }

            $item->delete();
        }

        $penjualan->delete();

        return response(null, 204);
    }

    public function selesai()
    {
        $setting = Setting::first();

        return view('penjualan.selesai', compact('setting'));
    }

    public function notaKecil()
    {
        $setting = Setting::first();
        $penjualan = Penjualan::find(session('id_penjualan'));
        if (! $penjualan) {
            abort(404);
        }
        $detail = PenjualanDetail::with('produk')
            ->where('id_penjualan', session('id_penjualan'))
            ->get();
        
        return view('penjualan.nota_kecil', compact('setting', 'penjualan', 'detail'));
    }

    public function notaBesar()
    {
        $setting = Setting::first();
        $penjualan = Penjualan::find(session('id_penjualan'));
        if (! $penjualan) {
            abort(404);
        }
        $detail = PenjualanDetail::with('produk')
            ->where('id_penjualan', session('id_penjualan'))
            ->get();

        $pdf = PDF::loadView('penjualan.nota_besar', compact('setting', 'penjualan', 'detail'));
        $pdf->setPaper(0,0,609,440, 'potrait');
        return $pdf->stream('Transaction-'. date('Y-m-d-his') .'.pdf');
    }
}
// visit "codeastro" for more projects!