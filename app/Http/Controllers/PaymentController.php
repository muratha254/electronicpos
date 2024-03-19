<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Pembelian;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\PembelianDetail;
use App\Models\Produk;
use App\Models\Payment;
use App\Models\PaymentItem;
use App\Models\Supplier;
use App\Http\Resources\PaymentResource;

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

        $query = Payment::join('supplier', 'payments.supplier_id', '=', 'supplier.id_supplier')
                        ->orderBy('payments.id', 'desc');

    
        // Date Filtering
        if ($request->filled('start_date')) {
            $query->whereDate('payments.created_at', '>=', $request->input('start_date'));
        }
    
        if ($request->filled('end_date')) {
            $query->whereDate('payments.created_at', '<=', $request->input('end_date'));
        }
    
        $payments = $query->get();
    
        return datatables()
            ->of($payments)
            ->addIndexColumn()
            ->addColumn('type', function ($payment) {
                return $payment->mop;
            })
            ->addColumn('total_harga', function ($payment) {
                return $payment->amount; // Use 'amount' directly if it represents the total price
            })
            ->addColumn('date', function ($payment) {
                return $payment->date;
            })
            ->addColumn('telepon', function ($payment) {
                return $payment->telepon;
            })
            ->addColumn('reference_number', function ($payment) {
                return $payment->reference_number;
            })
            ->addColumn('uniqid', function ($payment) {
                return $payment->uniqid;
            })
            ->addColumn('supplier', function ($payment) {
                return $payment->nama;
            })
            ->addColumn('tanggal', function ($payment) {
                return tanggal_indonesia($payment->created_at, false);
            })
            ->addColumn('aksi', function ($payment) {
                return '
                    <div class="btn-group">
                        <button onclick="showDetail(`'. route('payment.show', $payment->id) .'`)" class="btn btn-xs btn-primary btn-flat"><i class="fa fa-eye"></i></button>
                        <button onclick="deleteData(`'. route('payment.destroy', $payment->id) .'`)" class="btn btn-xs btn-danger btn-flat"><i class="fa fa-trash"></i></button>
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

        $left = InvoiceItem::where('supplier_id', $id)
        ->where(function ($query) {
            $query->whereNull('invoice_items.status')
                ->orWhere('invoice_items.status', '!=', 'Full paid');
        })
        ->sum(DB::raw('amount * quantity'));

        $right = InvoiceItem::where('supplier_id', '=', $id)->where('invoice_items.status', '=', null)
        ->orWhere('invoice_items.balance', '!=', null)->sum('balance');

        $balance = $left - $right;

        $invoiceItems = InvoiceItem::join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
        ->join('produk', 'invoice_items.produk_id', '=', 'produk.id_produk')
        ->select('produk.*', 'invoices.*', 'invoice_items.*')
        ->selectRaw('invoice_items.amount * invoice_items.quantity - invoice_items.balance as real_balance')
        ->selectRaw('invoice_items.amount * invoice_items.quantity as amount_owed')
        ->where('invoice_items.supplier_id', $id)
        ->where(function ($query) {
            $query->whereNull('invoice_items.status')
                ->orWhere('invoice_items.status', '!=', 'Full paid');
        })
        ->get();
    
    
        return view('payment_detail.index', compact('id_pembelian', 'produk', 'supplier', 'diskon', 'balance', 'invoiceItems'));
    }


    public function store(Request $request)
    {
        $invoiceData = json_decode($request->invoice_data);

        // Extract totalPay and supplier_id from the last element of the array
        $totalPay = end($invoiceData)->totalPay;
        $supplier_id = prev($invoiceData)->supplier_id;
        $invoiceId = prev($invoiceData)->invoice_id;


        $payment = Payment::create([
            'amount' => $totalPay,
            'date' => now()->toDateString(),
            'uniqid' => uniqid(),
            'supplier_id' => $supplier_id,
        ]);


        foreach ($invoiceData as $item) {
            if (isset($item->invoice_id) && isset($item->amount_to_pay)) {
        
                $invoice = InvoiceItem::where('id', '=', $item->invoice_id)->first();
        
                if($item->amount_to_pay > 0) {
                    PaymentItem::create([
                        'amount' => $item->amount_to_pay,
                        'payment_id' => $payment->id,
                        'invoice_id' => $invoice->invoice_id,
                    ]);
                }
        
                // Check if amount_to_pay is less than or equal to the total amount
                $status = ($invoice->amount * $invoice->quantity - $invoice->balance > $item->amount_to_pay) ? 'Partially paid' : 'Fully paid';
        
                InvoiceItem::where('id', $item->invoice_id)
                    ->where('supplier_id', $supplier_id)
                    ->update([
                        'status' => $status,
                        'balance' => $item->amount_to_pay + $invoice->balance
                    ]);
            }
        }
        

        return redirect()->route('payment.index');
    }
        
        
    
    

    public function show($id)
    {



        $detail = PaymentItem::select(
            'payment_items.id',
            'payment_items.payment_id as rId',
            'invoice_items.*',
            'invoice_items.amount as credit',
            'payment_items.amount as paid',
            'invoice_items.balance as debit',
            'invoice_items.quantity as quantity',
        )
        ->join('invoice_items', 'payment_items.invoice_id', '=', 'invoice_items.invoice_id')
        ->where('payment_items.payment_id', $id)
        ->get();
        
                
        
        
        


        return datatables()
            ->of($detail)
            ->addIndexColumn()
            ->addColumn('kode_produk', function ($detail) {
                $name = Produk::where('id_produk', '=', $detail->produk_id)->first();
                return $name->kode_produk;
            })
            ->addColumn('price', function ($detail) {
                return $detail->credit * $detail->quantity;
            })
            ->addColumn('nama_produk', function ($detail) {
                $name = Produk::where('id_produk', '=', $detail->produk_id)->first();
                return $name->nama_produk;
            })
            ->addColumn('nama', function ($detail) {
                return $detail->amount;
            })
            ->addColumn('total', function ($detail) {
                return 'ksh '. format_uang($detail->paid);
            })
            ->addColumn('status', function ($detail) {
                $status = '';
                $balance = $detail->quantity * $detail->credit - $detail->paid;
                if ($balance == 0) {
                    $status = 'Fully Paid';
                } elseif ($balance > 0) {
                    $status = 'Partially Paid';
                } else {
                    $status = 'Unpaid';
                }

                return $status;
            })
            ->addColumn('balance', function ($detail) {
                $balance = $detail->quantity * $detail->credit - $detail->paid;

                return $balance;
            })
            ->rawColumns(['kode_produk'])
            ->make(true);
    }

    public function destroy($id)
    {
        $payment = Payment::find($id);
        $detail    = PaymentItem::where('payment_id', $payment->id)->get();
        foreach ($detail as $item) {
            $item->delete();
        }

        $payment->delete();

        return response(null, 204);
    }
}
