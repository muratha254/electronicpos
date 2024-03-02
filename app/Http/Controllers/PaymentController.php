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

        $query = Payment::join('payment_items', 'payments.id', '=', 'payment_items.payment_id')
                        ->join('supplier', 'payments.supplier_id', '=', 'supplier.id_supplier')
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

        $left = InvoiceItem::where('supplier_id', '=', $id)->where('invoice_items.status', '=', null)
        ->orWhere('invoice_items.status', '!=', 'Full paid')->sum('amount');

        $right = InvoiceItem::join('payment_items', 'invoice_items.invoice_id', '=', 'payment_items.invoice_id')
        ->where('invoice_items.supplier_id','=',$id)
        ->where('invoice_items.status', '=', null)
        ->orWhere('invoice_items.status', '!=', 'Full paid')
        ->sum('payment_items.amount'); 

        $balance = $left - $right;

        $invoiceItems = InvoiceItem::join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
        ->join('produk', 'invoice_items.produk_id', '=', 'produk.id_produk')
        ->where('invoice_items.supplier_id','=',$id)
        ->where('invoice_items.status', '=', null)
        ->orWhere('invoice_items.status', '!=', 'Full paid')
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
            'date' => now()->toDateString(), // Using Laravel's helper function to get the current date
            'uniqid' => uniqid(), // Assuming this is a placeholder value
            'supplier_id' => $supplier_id,
            'invoice_id' => $invoiceId
        ]);
    
        // Iterate over invoice items and create/update PaymentItem records
        foreach ($invoiceData as $item) {
            // Check if the current item is an invoice item
            if (isset($item->invoice_id) && isset($item->amount_to_pay)) {
                // Get the total payment made on this invoice item
                $paymentTotal = PaymentItem::where('invoice_id', $item->invoice_id)->sum('amount');
    
                // Check if the total payment is less than or equal to totalPay
                if ($paymentTotal <= $totalPay) {
                    // Create payment item
                    PaymentItem::create([
                        'amount' => $item->amount_to_pay,
                        'payment_id' => $payment->id,
                        'invoice_id' => $item->invoice_id,
                    ]);
    
                    // Update status of invoice item to "Fully paid"
                    InvoiceItem::where('invoice_id', $item->invoice_id)->update(['status' => 'Fully paid']);
                } else {
                    // If payment exceeds invoice amount, mark invoice as partially paid
                    // You can handle this case based on your requirements
                    InvoiceItem::where('invoice_id', $item->invoice_id)->update(['status' => 'Partially paid']);

                    PaymentItem::create([
                        'amount' => $item->amount_to_pay,
                        'payment_id' => $payment->id,
                        'invoice_id' => $item->invoice_id,
                    ]);
                }
            }
        }
    
        return redirect()->route('payment.index');
    }
    
       
    
    
    

    public function show($id)
    {


        $detail = Payment::select(
            'payments.id as payment_id',
            'supplier.id_supplier',
            'supplier.nama',
            'produk.kode_produk',
            'produk.nama_produk',
            'supplier.mop',
            'payment_items.amount as debit',
            'invoice_items.amount as credit'
        )
        ->join('payment_items', 'payments.id', '=', 'payment_items.payment_id')
        ->join('invoice_items', 'payment_items.invoice_id', '=', 'invoice_items.invoice_id')
        ->join('supplier', 'payments.supplier_id', '=', 'supplier.id_supplier')
        ->rightJoin('produk', 'supplier.id_supplier', '=', 'produk.id_supplier')
        ->where('payments.id', '=', $id)
        ->groupBy('payments.id', 'supplier.id_supplier', 'supplier.nama', 'produk.kode_produk', 'produk.nama_produk', 'supplier.mop', 'debit', 'credit')
        ->get();
        


        return datatables()
            ->of($detail)
            ->addIndexColumn()
            ->addColumn('kode_produk', function ($detail) {
                return '<span class="label label-success">'. $detail->kode_produk .'</span>';
            })
            ->addColumn('nama_produk', function ($detail) {
                return $detail->nama_produk;
            })
            ->addColumn('mop', function ($detail) {
                return $detail->mop;
            })
            ->addColumn('nama', function ($detail) {
                return $detail->nama;
            })
            ->addColumn('total', function ($detail) {
                return 'ksh '. format_uang($detail->debit);
            })
            ->addColumn('status', function ($detail) {
                $status = '';
                $balance = $detail->debit - $detail->credit;
                if ($balance == 0) {
                    $status = 'Paid';
                } elseif ($balance > 0) {
                    $status = 'Partially Paid';
                } else {
                    $status = 'Unpaid';
                }

                return $status;
            })
            ->addColumn('balance', function ($detail) {
                $balance = $detail->debit - $detail->credit;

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
