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
use Illuminate\Support\Facades\Log;
use App\Models\InvoicePayment;
use App\Models\Setting;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class PaymentController extends Controller
{
    public function exportPaymentsPdf(Request $request)
    {
        $startDate = $request->get('start_date', date('Y-m-01'));
        $endDate = $request->get('end_date', date('Y-m-d'));

        $payments = Payment::with('supplier')
            ->when($startDate, function ($q) use ($startDate) {
                $q->whereDate('date', '>=', $startDate);
            })
            ->when($endDate, function ($q) use ($endDate) {
                $q->whereDate('date', '<=', $endDate);
            })
            ->orderBy('date', 'desc')
            ->get();

        $totalAmount = $payments->sum('amount');
        $setting = Setting::first();

        $pdf = PDF::loadView('payment.payments_pdf', [
            'payments' => $payments,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'totalAmount' => $totalAmount,
            'setting' => $setting,
        ]);

        return $pdf->download('payments_'. $startDate .'_to_'. $endDate .'.pdf');
    }
    public function index(Request $request)
    {
        $query = Pembelian::query();

        if ($request->filled('start_date')) {
            $query->whereDate('purchasedate2', '>=', $request->input('start_date'));
        }

        if ($request->filled('end_date')) {
            $query->whereDate('purchasedate2', '<=', $request->input('end_date'));
        }

        // Get all suppliers for the filter dropdown
        $suppliers = Supplier::orderBy('nama')->get();

        return view('payment.index', compact('suppliers'));
    }
    
    public function suppliersWithPendingPayments(Request $request)
    {
        // Get suppliers with their pending payment amounts for AJAX
        // Based on purchases (PembelianDetail) for supplier payments
        $suppliers = Supplier::orderBy('nama')->get()->map(function($supplier) {
            // Calculate total pending payment from purchases
            $pendingResult = PembelianDetail::join('pembelian', 'pembelian_detail.id_pembelian', '=', 'pembelian.id_pembelian')
                ->where('pembelian.id_supplier', $supplier->id_supplier)
                ->select(DB::raw('COALESCE(SUM(pembelian_detail.subtotal - COALESCE(pembelian_detail.amount_paid, 0)), 0) as pending'))
                ->first();
            
            $pendingAmount = $pendingResult && isset($pendingResult->pending) ? floatval($pendingResult->pending) : 0;
            
            return [
                'id_supplier' => $supplier->id_supplier,
                'nama' => $supplier->nama,
                'telepon' => $supplier->telepon,
                'alamat' => $supplier->alamat,
                'pending_amount' => $pendingAmount,
            ];
        })->sortByDesc(function($supplier) {
            return $supplier['pending_amount'];
        })->values();

        return response()->json([
            'success' => true,
            'data' => $suppliers
        ]);
    }

    public function data(Request $request)
    {
        $query = Payment::join('supplier', 'payments.supplier_id', '=', 'supplier.id_supplier')
                    ->select('payments.*', 'supplier.nama', 'supplier.telepon')
                    ->orderBy('payments.id', 'desc');

        if ($request->filled('reference_number')) {
            $query->where('payments.reference_number', 'like', '%' . $request->input('reference_number') . '%');
        }

        if ($request->filled('supplier_id')) {
            $query->where('payments.supplier_id', $request->input('supplier_id'));
        }

        if ($request->filled('start_date')) {
            $query->whereDate('payments.date', '>=', $request->input('start_date'));
        }

        if ($request->filled('end_date')) {
            $query->whereDate('payments.date', '<=', $request->input('end_date'));
        }

        $payments = $query->get();

        return datatables()
            ->of($payments)
            ->addIndexColumn()
            // Expose explicit payment_method column for DataTables
            ->addColumn('payment_method', function ($payment) {
                $method = $payment->payment_method ?? null;
                if (!$method || strtolower($method) === 'supplier_payment') {
                    return 'Cash';
                }
                return $method;
            })
            ->addColumn('total_harga', function ($payment) {
                return $payment->amount;
            })
            ->addColumn('date', function ($payment) {
                return date('Y-m-d', strtotime($payment->date));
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
                return date('Y-m-d', strtotime($payment->date));
            })
            ->addColumn('aksi', function ($payment) {
                $u = auth()->user();
                $buttons = '<div class="btn-group">';
                if (!$u || $u->can_read || $u->hasModulePermission('consignment', 'read') || $u->hasRole('admin')) {
                    $buttons .= '<button onclick="viewPaymentDetails('.$payment->id.')" class="btn btn-xs btn-info btn-flat"><i class="fa fa-eye"></i> View</button>';
                }
                if ($u && $u->can_update) {
                    $buttons .= '<button onclick="deletePayment(`'. route('payment.undo', $payment->id) .'`)" class="btn btn-xs btn-warning btn-flat"><i class="fa fa-undo"></i> Undo</button>';
                }
                if ($u && $u->can_delete) {
                    $buttons .= '<button onclick="deleteData(`'. route('payment.destroy', $payment->id) .'`)" class="btn btn-xs btn-danger btn-flat"><i class="fa fa-trash"></i></button>';
                }
                $buttons .= '</div>';
                return $buttons;
            })
            ->rawColumns(['aksi'])
            ->make(true);
    }

    public function create(Request $request, $id)
    {
        // Optional: allow preselecting payment mode via query param and persist in session
        // Example: /payment/{id}/create?mode=Mpesa
        $modeFromQuery = $request->query('mode');
        if (!empty($modeFromQuery)) {
            session(['forced_payment_mode' => $modeFromQuery]);
        }

        $id_pembelian = session('id_pembelian');
        $produk = Produk::orderBy('nama_produk')->get();
        $supplier = Supplier::where('id_supplier', '=', $id)->first();
        $diskon = Pembelian::find($id_pembelian)->diskon ?? 0;

        // Calculate total outstanding balance from purchases (PembelianDetail)
        $purchaseDetails = PembelianDetail::join('pembelian', 'pembelian_detail.id_pembelian', '=', 'pembelian.id_pembelian')
            ->join('produk', 'pembelian_detail.id_produk', '=', 'produk.id_produk')
            ->leftJoin('shops', 'produk.shop_id', '=', 'shops.id')
            ->select(
                'produk.*', 
                'pembelian.*', 
                'pembelian_detail.*',
                'shops.shop_name',
                DB::raw('COALESCE(pembelian_detail.amount_paid, 0) as paid_amount'),
                DB::raw('pembelian_detail.subtotal - COALESCE(pembelian_detail.amount_paid, 0) as outstanding_balance')
            )
            ->where('pembelian.id_supplier', $id)
            ->having('outstanding_balance', '>', 0)
            ->orderBy('pembelian_detail.created_at', 'desc')
            ->get();

        // Calculate total outstanding balance from purchase details
        $totalOutstanding = $purchaseDetails->sum('outstanding_balance');
        
        // Get supplier opening balance (if not already paid)
        $openingBalance = floatval($supplier->opening_balance ?? 0);
        $openingBalancePaid = floatval($supplier->opening_balance_paid ?? 0);
        $openingBalanceOutstanding = max(0, $openingBalance - $openingBalancePaid);
        
        // Total outstanding including opening balance
        $totalOutstandingWithOpening = $totalOutstanding + $openingBalanceOutstanding;

        return view('payment_detail.index', compact(
            'id_pembelian', 
            'produk', 
            'supplier', 
            'diskon', 
            'purchaseDetails',
            'totalOutstanding',
            'openingBalance',
            'openingBalancePaid',
            'openingBalanceOutstanding',
            'totalOutstandingWithOpening'
        ));
    }

    public function store(Request $request)
    {
        try {
            DB::beginTransaction();

            \Log::info('Raw request data:', $request->all());

            // Decode payment data
            $paymentData = json_decode($request->invoice_data);
            \Log::info('Decoded payment data:', ['data' => $paymentData]);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \Exception('Invalid JSON data received: ' . json_last_error_msg());
            }

            // Validate required data
            if (empty($paymentData->supplier_id)) {
                \Log::error('Missing supplier_id in payment data', ['data' => $paymentData]);
                throw new \Exception('Supplier ID is required');
            }

            if (empty($paymentData->totalPay) || $paymentData->totalPay <= 0) {
                throw new \Exception('Invalid payment amount');
            }

            // Allow payment even if only opening balance is being paid
            $openingBalancePayment = floatval($paymentData->opening_balance_payment ?? 0);
            if ((empty($paymentData->invoices) || !is_array($paymentData->invoices) || count($paymentData->invoices) === 0) && $openingBalancePayment <= 0) {
                throw new \Exception('No purchase items or opening balance payment provided');
            }

            $supplierId = intval($paymentData->supplier_id);
            \Log::info('Parsed supplier ID:', ['id' => $supplierId]);
            
            // Debug: Log all payment method sources
            \Log::info('Payment method sources:', [
                'request_payment_method' => $request->input('payment_method'),
                'request_paymentMode' => $request->input('paymentMode'),
                'paymentData_payment_method' => $paymentData->payment_method ?? 'not set',
                'all_request_data' => $request->all()
            ]);

            // Create payment record
            $payment = new Payment();
            // Note: 'type' field removed as it's not in the Payment model fillable array
            // $payment->type = 'supplier_payment';
            $payment->amount = $paymentData->totalPay;
            $payment->date = $request->payment_date ?? now()->format('Y-m-d'); // Use payment_date from request, fallback to today
            $payment->payment_date = $request->payment_date ?? now()->format('Y-m-d'); // Also set payment_date field
            $payment->reference_number = 'PAY-' . date('Ymd') . '-' . rand(1000, 9999);
            $payment->uniqid = uniqid();
            $payment->supplier_id = $supplierId;
            
            \Log::info('Creating payment record', [
                'amount' => $payment->amount,
                'date' => $payment->date,
                'supplier_id' => $payment->supplier_id
            ]);
            
            // Resolve payment method - check multiple sources
            $resolvedMethod = null;
            
            // First check direct request parameter (most reliable)
            if ($request->has('payment_method') && !empty($request->input('payment_method'))) {
                $resolvedMethod = $request->input('payment_method');
            }
            // Then check paymentMode (from form field name)
            elseif ($request->has('paymentMode') && !empty($request->input('paymentMode'))) {
                $resolvedMethod = $request->input('paymentMode');
            }
            // Then check in JSON data
            elseif (isset($paymentData->payment_method) && !empty($paymentData->payment_method)) {
                $resolvedMethod = $paymentData->payment_method;
            }
            // Finally check session value set on create() via query param (?mode=Mpesa)
            elseif (session()->has('forced_payment_mode')) {
                $resolvedMethod = session('forced_payment_mode');
            }
            
            // Normalize the payment method
            if ($resolvedMethod) {
                $normalized = trim($resolvedMethod);
                // Keep the original case but ensure it matches allowed values
                // The dropdown sends: "Cash", "Mpesa", "Cheque" (exact case)
                $allowed = ['Cash', 'Mpesa', 'Cheque'];
                // If it doesn't match exactly, try case-insensitive match
                $found = false;
                foreach ($allowed as $allowedValue) {
                    if (strcasecmp($normalized, $allowedValue) === 0) {
                        $normalized = $allowedValue; // Use the exact allowed value
                        $found = true;
                        break;
                    }
                }
                if (!$found) {
                    $normalized = 'Cash'; // Default if not found
                }
            } else {
                $normalized = 'Cash'; // Default if nothing found
            }
            
            \Log::info('Final payment method:', ['method' => $normalized]);
            $payment->payment_method = $normalized;
            $payment->save();

            $totalPaid = 0;
            
            // Process opening balance payment if any
            if ($openingBalancePayment > 0) {
                $supplier = Supplier::findOrFail($supplierId);
                $currentPaid = floatval($supplier->opening_balance_paid ?? 0);
                $newPaid = $currentPaid + $openingBalancePayment;
                $openingBalance = floatval($supplier->opening_balance ?? 0);
                
                // Don't allow paying more than outstanding opening balance
                if ($newPaid > $openingBalance) {
                    throw new \Exception('Opening balance payment exceeds outstanding amount');
                }
                
                $supplier->opening_balance_paid = $newPaid;
                $supplier->save();
                
                $totalPaid += $openingBalancePayment;
                
                \Log::info('Opening balance payment processed', [
                    'supplier_id' => $supplierId,
                    'amount' => $openingBalancePayment,
                    'total_paid' => $newPaid,
                    'opening_balance' => $openingBalance
                ]);
            }

            foreach ($paymentData->invoices as $item) {
                // Support both item_id and pembelian_detail_id for backward compatibility
                $purchaseDetailId = $item->pembelian_detail_id ?? $item->item_id ?? null;
                
                if (empty($purchaseDetailId)) {
                    \Log::error('Missing purchase detail ID in payment item', [
                        'item' => $item,
                        'all_items' => $paymentData->invoices
                    ]);
                    throw new \Exception('Invalid purchase detail ID: item_id or pembelian_detail_id is required');
                }

                \Log::info('Processing payment for purchase detail', [
                    'purchase_detail_id' => $purchaseDetailId,
                    'amount_to_pay' => $item->amount_to_pay ?? 0
                ]);

                try {
                    $purchaseDetail = PembelianDetail::findOrFail($purchaseDetailId);
                } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
                    \Log::error('Purchase detail not found', [
                        'purchase_detail_id' => $purchaseDetailId,
                        'error' => $e->getMessage()
                    ]);
                    throw new \Exception('Purchase detail not found: ' . $purchaseDetailId);
                }
                
                // Get the pembelian to verify supplier
                $pembelian = Pembelian::findOrFail($purchaseDetail->id_pembelian);
                
                // Verify purchase belongs to supplier
                if ($pembelian->id_supplier != $supplierId) {
                    throw new \Exception('Purchase does not belong to the specified supplier');
                }

                $amountToPay = floatval($item->amount_to_pay);
                if ($amountToPay <= 0) {
                    continue;
                }

                // Create payment item record
                $paymentItem = new PaymentItem();
                $paymentItem->payment_id = $payment->id;
                $paymentItem->pembelian_detail_id = $purchaseDetail->id_pembelian_detail;
                $paymentItem->amount = $amountToPay;
                $paymentItem->narrative = "Payment for purchase #{$pembelian->id_pembelian} - Product ID: {$purchaseDetail->id_produk}";
                $paymentItem->save();

                // Update purchase detail balance and amount_paid
                $currentAmountPaid = floatval($purchaseDetail->amount_paid ?? 0);
                $purchaseDetail->amount_paid = $currentAmountPaid + $amountToPay;
                $purchaseDetail->balance = floatval($purchaseDetail->subtotal) - floatval($purchaseDetail->amount_paid);
                
                // Update status
                if ($purchaseDetail->balance <= 0) {
                    $purchaseDetail->status = 'Paid';
                } elseif ($purchaseDetail->amount_paid > 0) {
                    $purchaseDetail->status = 'Partially Paid';
                } else {
                    $purchaseDetail->status = 'Unpaid';
                }
                
                $purchaseDetail->save();

                $totalPaid += $amountToPay;
            }

            // Verify total amount matches sum of payment items (including opening balance)
            if (abs($totalPaid - floatval($paymentData->totalPay)) > 0.01) {
                throw new \Exception('Total payment amount does not match sum of payment items. Expected: ' . $paymentData->totalPay . ', Calculated: ' . $totalPaid);
            }

            DB::commit();
            return response()->json([
                'success' => true, 
                'message' => 'Payment processed successfully',
                'payment_id' => $payment->id,
                'redirect' => route('payment.view', $payment->id)
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            \Log::error('Payment processing failed: ' . $e->getMessage());
            \Log::error($e->getTraceAsString());
            return response()->json(['success' => false, 'message' => 'Payment processing failed: ' . $e->getMessage()], 500);
        }
    }

    public function show($id)
    {
        $detail = PaymentItem::select(
            'payment_items.id',
            'payment_items.payment_id as rId',
            'pembelian_detail.*',
            'pembelian_detail.subtotal as credit',
            'payment_items.amount as paid',
            'pembelian_detail.balance as debit',
            'pembelian_detail.jumlah as quantity'
        )
        ->join('pembelian_detail', 'payment_items.pembelian_detail_id', '=', 'pembelian_detail.id_pembelian_detail')
        ->where('payment_items.payment_id', $id)
        ->get();

        return datatables()
            ->of($detail)
            ->addIndexColumn()
            ->addColumn('kode_produk', function ($detail) {
                $name = Produk::where('id_produk', '=', $detail->id_produk)->first();
                return $name ? $name->kode_produk : 'N/A';
            })
            ->addColumn('price', function ($detail) {
                return $detail->credit;
            })
            ->addColumn('nama_produk', function ($detail) {
                $name = Produk::where('id_produk', '=', $detail->id_produk)->first();
                return $name ? $name->nama_produk : 'N/A';
            })
            ->addColumn('nama', function ($detail) {
                return $detail->amount;
            })
            ->addColumn('total', function ($detail) {
                return 'ksh ' . format_uang($detail->paid);
            })
            ->addColumn('balance', function ($detail) {
                return $detail->credit - $detail->paid;
            })
            ->rawColumns(['kode_produk'])
            ->make(true);
    }

    public function paymentDetails($id)
    {
        $payment = Payment::with(['supplier'])->findOrFail($id);
        
        // Get payment items - now linked to pembelian_detail instead of invoice_items
        $paymentItems = PaymentItem::where('payment_id', $id)
            ->whereNotNull('pembelian_detail_id')
            ->with(['pembelianDetail.produk', 'pembelianDetail.pembelian'])
            ->get();
        
        // Format payment items with product and purchase details
        $items = $paymentItems->map(function($paymentItem) {
            $purchaseDetail = $paymentItem->pembelianDetail;
            $produk = $purchaseDetail ? $purchaseDetail->produk : null;
            $pembelian = $purchaseDetail ? $purchaseDetail->pembelian : null;
            
            return [
                'id' => $paymentItem->id,
                'product_code' => $produk ? ($produk->item_code ?? $produk->kode_produk ?? 'N/A') : 'N/A',
                'product_name' => $produk ? $produk->nama_produk : 'N/A',
                'quantity' => $purchaseDetail ? $purchaseDetail->jumlah : 0,
                'purchase_amount' => $purchaseDetail ? floatval($purchaseDetail->subtotal) : 0,
                'amount_paid' => floatval($paymentItem->amount),
                'balance' => $purchaseDetail ? floatval($purchaseDetail->balance ?? 0) : 0,
                'purchase_number' => $pembelian ? 'PUR-' . str_pad($pembelian->id_pembelian, 6, '0', STR_PAD_LEFT) : 'N/A',
                'payment_date' => $paymentItem->created_at ? date('Y-m-d', strtotime($paymentItem->created_at)) : null,
            ];
        });
        
        // Get total purchase items for this supplier
        $totalPurchaseItems = PembelianDetail::join('pembelian', 'pembelian_detail.id_pembelian', '=', 'pembelian.id_pembelian')
            ->where('pembelian.id_supplier', $payment->supplier_id)
            ->count();
        
        return response()->json([
            'payment' => [
                'id' => $payment->id,
                'reference_number' => $payment->reference_number,
                'amount' => floatval($payment->amount),
                'date' => $payment->date ? date('Y-m-d', strtotime($payment->date)) : null,
                'created_at' => $payment->created_at ? $payment->created_at->format('Y-m-d H:i:s') : null,
                'type' => $payment->type ?? 'Cash',
                'payment_method' => $payment->payment_method ?? 'Cash',
            ],
            'supplier' => [
                'id' => $payment->supplier->id_supplier ?? null,
                'name' => $payment->supplier->nama ?? 'N/A',
                'phone' => $payment->supplier->telepon ?? 'N/A',
                'address' => $payment->supplier->alamat ?? 'N/A',
            ],
            'items' => $items,
            'total_items_paid' => $paymentItems->count(),
            'total_purchase_items' => $totalPurchaseItems,
        ]);
    }

    public function viewPayment($id)
    {
        try {
            \Log::info('viewPayment called', ['payment_id' => $id]);
            
            $payment = Payment::with(['supplier'])->findOrFail($id);
            \Log::info('Payment found', ['payment_id' => $payment->id, 'has_supplier' => $payment->supplier ? true : false]);
            
            // Check if supplier relationship exists
            if (!$payment->supplier) {
                \Log::error('Payment has no supplier', ['payment_id' => $id, 'supplier_id' => $payment->supplier_id]);
                return redirect()->route('payment.index')
                    ->with('error', 'Payment supplier not found.');
            }
            
            // Get payment items - now linked to pembelian_detail
            // Also include items without pembelian_detail_id for backward compatibility
            $paymentItems = PaymentItem::where('payment_id', $id)
                ->with(['pembelianDetail.produk', 'pembelianDetail.pembelian'])
                ->get();
            
            // Format payment items with product and purchase details
            // Convert to collection to ensure we have proper collection methods
            $items = collect($paymentItems->map(function($paymentItem) {
                try {
                    $purchaseDetail = $paymentItem->pembelianDetail;
                    
                    // Handle null purchase detail
                    if (!$purchaseDetail) {
                        \Log::warning('Payment item has no pembelian_detail', [
                            'payment_item_id' => $paymentItem->id,
                            'pembelian_detail_id' => $paymentItem->pembelian_detail_id
                        ]);
                        return [
                            'id' => $paymentItem->id,
                            'product_code' => 'N/A',
                            'product_name' => 'N/A',
                            'quantity' => 0,
                            'purchase_amount' => 0,
                            'invoice_amount' => 0, // Alias for backward compatibility with view
                            'amount_paid' => floatval($paymentItem->amount),
                            'balance' => 0,
                            'purchase_number' => 'N/A',
                            'invoice_number' => 'N/A', // Alias for backward compatibility with view
                            'payment_date' => $paymentItem->created_at ? date('Y-m-d', strtotime($paymentItem->created_at)) : null,
                        ];
                    }
                    
                    $produk = $purchaseDetail->produk;
                    $pembelian = $purchaseDetail->pembelian;
                    
                    $purchaseNumber = $pembelian ? 'PUR-' . str_pad($pembelian->id_pembelian, 6, '0', STR_PAD_LEFT) : 'N/A';
                    $invoiceAmount = floatval($purchaseDetail->subtotal ?? 0);
                    
                    return [
                        'id' => $paymentItem->id,
                        'product_code' => $produk ? ($produk->item_code ?? $produk->kode_produk ?? 'N/A') : 'N/A',
                        'product_name' => $produk ? $produk->nama_produk : 'N/A',
                        'quantity' => $purchaseDetail->jumlah ?? 0,
                        'purchase_amount' => $invoiceAmount,
                        'invoice_amount' => $invoiceAmount, // Alias for backward compatibility with view
                        'amount_paid' => floatval($paymentItem->amount),
                        'balance' => floatval($purchaseDetail->balance ?? 0),
                        'purchase_number' => $purchaseNumber,
                        'invoice_number' => $purchaseNumber, // Alias for backward compatibility with view
                        'payment_date' => $paymentItem->created_at ? date('Y-m-d', strtotime($paymentItem->created_at)) : null,
                    ];
                } catch (\Exception $e) {
                    \Log::error('Error mapping payment item', [
                        'payment_item_id' => $paymentItem->id,
                        'error' => $e->getMessage()
                    ]);
                    return [
                        'id' => $paymentItem->id,
                        'product_code' => 'Error',
                        'product_name' => 'Error loading item',
                        'quantity' => 0,
                        'purchase_amount' => 0,
                        'invoice_amount' => 0, // Alias for backward compatibility with view
                        'amount_paid' => floatval($paymentItem->amount),
                        'balance' => 0,
                        'purchase_number' => 'N/A',
                        'invoice_number' => 'N/A', // Alias for backward compatibility with view
                        'payment_date' => $paymentItem->created_at ? date('Y-m-d', strtotime($paymentItem->created_at)) : null,
                    ];
                }
            }));
            
            \Log::info('Items formatted', ['count' => $items->count()]);
            
            // Get total purchase items for this supplier
            try {
                $totalPurchaseItems = PembelianDetail::join('pembelian', 'pembelian_detail.id_pembelian', '=', 'pembelian.id_pembelian')
                    ->where('pembelian.id_supplier', $payment->supplier_id)
                    ->count();
            } catch (\Exception $e) {
                \Log::error('Error counting purchase items', [
                    'supplier_id' => $payment->supplier_id,
                    'error' => $e->getMessage()
                ]);
                $totalPurchaseItems = 0;
            }
            
            // Ensure items is a collection with proper structure
            if (!is_object($items) || !method_exists($items, 'sum')) {
                \Log::warning('Items is not a proper collection, converting...', ['items_type' => gettype($items)]);
                $items = collect($items);
            }
            
            \Log::info('About to return view', [
                'payment_id' => $payment->id,
                'items_count' => $items->count(),
                'totalPurchaseItems' => $totalPurchaseItems
            ]);
            
            return view('payment.view', compact('payment', 'items', 'totalPurchaseItems'));
            
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            \Log::error('Payment not found', ['payment_id' => $id]);
            return redirect()->route('payment.index')
                ->with('error', 'Payment not found.');
        } catch (\Exception $e) {
            \Log::error('Error in viewPayment', [
                'payment_id' => $id,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            
            // In development, show the actual error
            if (config('app.debug')) {
                throw $e;
            }
            
            return redirect()->route('payment.index')
                ->with('error', 'Error loading payment details. Please check the logs.');
        }
    }

    public function exportPaymentPdf($id)
    {
        try {
            $payment = Payment::with(['supplier'])->findOrFail($id);
            
            if (!$payment->supplier) {
                \Log::error('Payment supplier not found', ['payment_id' => $id]);
                abort(404, 'Payment supplier not found');
            }
            
            $paymentItems = PaymentItem::where('payment_id', $id)
                ->whereNotNull('pembelian_detail_id')
                ->with(['pembelianDetail.produk.shop', 'pembelianDetail.pembelian'])
                ->get();
            
            $totalPurchaseItems = PembelianDetail::join('pembelian', 'pembelian_detail.id_pembelian', '=', 'pembelian.id_pembelian')
                ->where('pembelian.id_supplier', $payment->supplier_id)
                ->count();
        
        $items = $paymentItems->map(function($paymentItem) {
            try {
                $purchaseDetail = $paymentItem->pembelianDetail;
                $produk = $purchaseDetail ? $purchaseDetail->produk : null;
                
                return [
                    'product_code' => $produk ? ($produk->item_code ?? $produk->kode_produk ?? 'N/A') : 'N/A',
                    'product_name' => $produk ? $produk->nama_produk : 'N/A',
                    'shop_name' => optional($produk ? $produk->shop : null)->shop_name ?? 'N/A',
                    'quantity' => $purchaseDetail ? $purchaseDetail->jumlah : 0,
                    'purchase_amount' => $purchaseDetail ? floatval($purchaseDetail->subtotal) : 0,
                    'invoice_amount' => $purchaseDetail ? floatval($purchaseDetail->subtotal) : 0, // Alias for backward compatibility
                    'amount_paid' => floatval($paymentItem->amount ?? 0),
                    'balance' => $purchaseDetail ? floatval($purchaseDetail->balance ?? 0) : 0,
                ];
            } catch (\Exception $e) {
                \Log::error('Error mapping payment item in exportPaymentPdf', [
                    'payment_item_id' => $paymentItem->id ?? 'unknown',
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                
                return [
                    'product_code' => 'Error',
                    'product_name' => 'Error loading item',
                    'shop_name' => 'N/A',
                    'quantity' => 0,
                    'purchase_amount' => 0,
                    'invoice_amount' => 0,
                    'amount_paid' => floatval($paymentItem->amount ?? 0),
                    'balance' => 0,
                ];
            }
        });
        
            $setting = Setting::first();
            
            if (!$setting) {
                \Log::error('Setting not found for PDF export');
                abort(500, 'System settings not found');
            }
            
            $pdf = PDF::loadView('payment.export-pdf', compact('payment', 'items', 'totalPurchaseItems', 'setting'));
            $pdf->setPaper('a4', 'landscape');
            return $pdf->download('payment-' . ($payment->reference_number ?? $payment->id) . '.pdf');
        } catch (\Exception $e) {
            \Log::error('Error exporting payment PDF', [
                'payment_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            abort(500, 'Error generating PDF: ' . $e->getMessage());
        }
    }

    public function exportPaymentExcel($id)
    {
        $payment = Payment::with(['supplier'])->findOrFail($id);
        
        $paymentItems = PaymentItem::where('payment_id', $id)
            ->whereNotNull('pembelian_detail_id')
            ->with(['pembelianDetail.produk', 'pembelianDetail.pembelian'])
            ->get();
        
        $totalPurchaseItems = PembelianDetail::join('pembelian', 'pembelian_detail.id_pembelian', '=', 'pembelian.id_pembelian')
            ->where('pembelian.id_supplier', $payment->supplier_id)
            ->count();
        
        $items = $paymentItems->map(function($paymentItem) {
            $purchaseDetail = $paymentItem->pembelianDetail;
            $produk = $purchaseDetail ? $purchaseDetail->produk : null;
            
            return [
                'product_code' => $produk ? ($produk->item_code ?? $produk->kode_produk ?? 'N/A') : 'N/A',
                'product_name' => $produk ? $produk->nama_produk : 'N/A',
                'quantity' => $purchaseDetail ? $purchaseDetail->jumlah : 0,
                'purchase_amount' => $purchaseDetail ? floatval($purchaseDetail->subtotal) : 0,
                'amount_paid' => floatval($paymentItem->amount),
                'balance' => $purchaseDetail ? floatval($purchaseDetail->balance ?? 0) : 0,
            ];
        });
        
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        // Header
        $sheet->setCellValue('A1', 'Payment Details');
        $sheet->mergeCells('A1:F1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        
        // Payment Information
        $row = 3;
        $sheet->setCellValue('A' . $row, 'Reference Number:');
        $sheet->setCellValue('B' . $row, $payment->reference_number);
        $row++;
        $sheet->setCellValue('A' . $row, 'Supplier:');
        $sheet->setCellValue('B' . $row, $payment->supplier->nama ?? 'N/A');
        $row++;
        $sheet->setCellValue('A' . $row, 'Payment Date:');
        $sheet->setCellValue('B' . $row, $payment->date ? date('Y-m-d', strtotime($payment->date)) : 'N/A');
        $row++;
        $sheet->setCellValue('A' . $row, 'Payment Amount:');
        $sheet->setCellValue('B' . $row, 'Ksh ' . number_format($payment->amount, 2));
        $row++;
        $sheet->setCellValue('A' . $row, 'Items Paid:');
        $sheet->setCellValue('B' . $row, $paymentItems->count());
        $row++;
        $sheet->setCellValue('A' . $row, 'Total Purchase Items:');
        $sheet->setCellValue('B' . $row, $totalPurchaseItems);
        
        // Items Table
        $row += 2;
        $sheet->setCellValue('A' . $row, '#');
        $sheet->setCellValue('B' . $row, 'Product Code');
        $sheet->setCellValue('C' . $row, 'Product Name');
        $sheet->setCellValue('D' . $row, 'Quantity');
        $sheet->setCellValue('E' . $row, 'Purchase Amount');
        $sheet->setCellValue('F' . $row, 'Amount Paid');
        $sheet->setCellValue('G' . $row, 'Balance');
        
        $headerStyle = $sheet->getStyle('A' . $row . ':G' . $row);
        $headerStyle->getFont()->setBold(true);
        $headerStyle->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE0E0E0');
        
        $row++;
        foreach ($items as $index => $item) {
            $sheet->setCellValue('A' . $row, $index + 1);
            $sheet->setCellValue('B' . $row, $item['product_code']);
            $sheet->setCellValue('C' . $row, $item['product_name']);
            $sheet->setCellValue('D' . $row, $item['quantity']);
            $sheet->setCellValue('E' . $row, 'Ksh ' . number_format($item['purchase_amount'], 2));
            $sheet->setCellValue('F' . $row, 'Ksh ' . number_format($item['amount_paid'], 2));
            $sheet->setCellValue('G' . $row, 'Ksh ' . number_format($item['balance'], 2));
            $row++;
        }
        
        // Auto-size columns
        foreach (range('A', 'G') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $filename = 'payment-' . $payment->reference_number . '.xlsx';
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        
        $writer->save('php://output');
        exit;
    }

    public function destroy($id)
    {
        try {
            DB::beginTransaction();

            $payment = Payment::findOrFail($id);
            
            // Reverse the payment items
            $paymentItems = PaymentItem::where('payment_id', $payment->id)->get();
            
            foreach ($paymentItems as $item) {
                $invoiceItem = InvoiceItem::where('invoice_id', $item->invoice_id)->first();
                
                if ($invoiceItem) {
                    // Reverse the balance and payment
                    $newBalance = ($invoiceItem->balance ?? 0) - $item->amount;
                    $newAmountPaid = ($invoiceItem->amount_paid ?? 0) - $item->amount;
                    
                    $invoiceItem->update([
                        'balance' => $newBalance,
                        'amount_paid' => $newAmountPaid,
                        'status' => $newBalance >= $invoiceItem->amount ? 'Full paid' : 'Partially paid'
                    ]);
                }
                
                $item->delete();
            }

            $payment->delete();
            
            DB::commit();
            return response(null, 204);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Payment deletion failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['error' => 'Payment deletion failed'], 500);
        }
    }

    public function redo($id)
    {
        try {
            DB::beginTransaction();

            // Find the original payment with all related data
            $originalPayment = Payment::with(['paymentItems.pembelianDetail'])->findOrFail($id);
            \Log::info('Original payment found:', ['id' => $id, 'amount' => $originalPayment->amount]);
            
            // Create a new payment record
            $newPayment = new Payment();
            $newPayment->type = $originalPayment->type;
            $newPayment->amount = $originalPayment->amount;
            $newPayment->date = now()->format('Y-m-d');
            $newPayment->reference_number = 'REDO-' . date('Ymd') . '-' . rand(1000, 9999);
            $newPayment->uniqid = uniqid();
            $newPayment->supplier_id = $originalPayment->supplier_id;
            $newPayment->save();
            \Log::info('New payment created:', ['id' => $newPayment->id, 'amount' => $newPayment->amount]);

            // For each payment item in the original payment
            foreach ($originalPayment->paymentItems as $item) {
                if (!$item->pembelian_detail_id) {
                    \Log::warning('Payment item has no pembelian_detail_id, skipping');
                    continue;
                }
                
                \Log::info('Processing payment item:', ['pembelian_detail_id' => $item->pembelian_detail_id, 'amount' => $item->amount]);
                
                // Create new payment item
                $newPaymentItem = new PaymentItem();
                $newPaymentItem->payment_id = $newPayment->id;
                $newPaymentItem->pembelian_detail_id = $item->pembelian_detail_id;
                $newPaymentItem->amount = $item->amount;
                $pembelian = PembelianDetail::find($item->pembelian_detail_id);
                $pembelianId = $pembelian ? $pembelian->id_pembelian : 'N/A';
                $newPaymentItem->narrative = "Redo payment for purchase #{$pembelianId}";
                $newPaymentItem->save();
                \Log::info('New payment item created:', ['id' => $newPaymentItem->id]);

                // Update purchase detail
                $purchaseDetail = PembelianDetail::find($item->pembelian_detail_id);
                if ($purchaseDetail) {
                    $oldAmountPaid = floatval($purchaseDetail->amount_paid ?? 0);
                    $purchaseDetail->amount_paid = $oldAmountPaid + floatval($item->amount);
                    $purchaseDetail->balance = floatval($purchaseDetail->subtotal) - floatval($purchaseDetail->amount_paid);
                    
                    // Update status
                    if ($purchaseDetail->balance <= 0) {
                        $purchaseDetail->status = 'Paid';
                    } elseif ($purchaseDetail->amount_paid > 0) {
                        $purchaseDetail->status = 'Partially Paid';
                    } else {
                        $purchaseDetail->status = 'Unpaid';
                    }
                    
                    $purchaseDetail->save();
                    \Log::info('Purchase detail updated:', [
                        'id' => $purchaseDetail->id_pembelian_detail,
                        'old_amount_paid' => $oldAmountPaid,
                        'new_amount_paid' => $purchaseDetail->amount_paid,
                        'new_balance' => $purchaseDetail->balance
                    ]);
                } else {
                    \Log::warning('No purchase detail found for pembelian_detail_id: ' . $item->pembelian_detail_id);
                }
            }

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Payment redone successfully']);

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Error redoing payment: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error redoing payment: ' . $e->getMessage()], 500);
        }
    }

    public function undo($id)
    {
        try {
            DB::beginTransaction();

            // Find the payment to undo with all related items
            $payment = Payment::with(['paymentItems.invoiceItem'])->findOrFail($id);
            \Log::info('Undoing payment:', ['id' => $id, 'amount' => $payment->amount]);
            
            // For each payment item, restore the original state
            foreach ($payment->paymentItems as $paymentItem) {
                \Log::info('Processing payment item:', [
                    'pembelian_detail_id' => $paymentItem->pembelian_detail_id, 
                    'amount' => $paymentItem->amount
                ]);
                
                // Find the purchase detail and update its balance
                if ($paymentItem->pembelian_detail_id) {
                    $purchaseDetail = PembelianDetail::find($paymentItem->pembelian_detail_id);
                    
                    if ($purchaseDetail) {
                        // Store old values for logging
                        $oldAmountPaid = $purchaseDetail->amount_paid ?? 0;
                        $oldBalance = $purchaseDetail->balance ?? 0;
                        
                        // Calculate new values using BC Math for precision
                        $newAmountPaid = bcsub($oldAmountPaid, $paymentItem->amount, 2);
                        $newBalance = bcsub($purchaseDetail->subtotal, $newAmountPaid, 2);
                        
                        // Update purchase detail
                        $purchaseDetail->amount_paid = $newAmountPaid;
                        $purchaseDetail->balance = $newBalance;
                        
                        // Update status based on new balance
                        if (bccomp($newBalance, '0.00', 2) == 0) {
                            $purchaseDetail->status = 'Paid';
                        } elseif (bccomp($newBalance, $purchaseDetail->subtotal, 2) == 0) {
                            $purchaseDetail->status = 'Unpaid';
                        } else {
                            $purchaseDetail->status = 'Partially Paid';
                        }
                        
                        $purchaseDetail->save();
                        
                        \Log::info('Purchase detail updated:', [
                            'id' => $purchaseDetail->id_pembelian_detail,
                            'old_amount_paid' => $oldAmountPaid,
                            'new_amount_paid' => $newAmountPaid,
                            'old_balance' => $oldBalance,
                            'new_balance' => $newBalance,
                            'new_status' => $purchaseDetail->status
                        ]);
                    } else {
                        \Log::warning('No purchase detail found for pembelian_detail_id: ' . $paymentItem->pembelian_detail_id);
                    }
                }
                
                // Delete the payment item
                $paymentItem->delete();
            }
            
            // Delete the payment record
            $payment->delete();
            
            DB::commit();
            return response()->json([
                'success' => true, 
                'message' => 'Payment undone successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Error undoing payment: ' . $e->getMessage());
            \Log::error($e->getTraceAsString());
            return response()->json([
                'success' => false, 
                'message' => 'Error undoing payment: ' . $e->getMessage()
            ], 500);
        }
    }

    public function paymentHistory($invoice_id)
    {
        $payments = PaymentItem::with(['payment'])
            ->where('invoice_id', $invoice_id)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function($item) {
                return [
                    'payment_date' => $item->created_at,
                    'payment_reference' => $item->payment->reference_number,
                    'amount_paid' => $item->amount,
                    'remaining_balance' => $item->invoice->real_balance - $item->invoice->amount_paid,
                    'payment_status' => $item->invoice->status
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $payments
        ]);
    }

    public function pendingConsignments()
    {
        $suppliers = Supplier::orderBy('nama')->get(['id_supplier', 'nama']);
        return view('payment.pending', compact('suppliers'));
    }

    protected function buildConsignmentQuery(Request $request)
    {
        $query = PembelianDetail::with(['produk.shop', 'pembelian.supplier'])
            ->orderBy('pembelian_detail.created_at', 'desc');

        return $this->applyConsignmentFilters($request, $query);
    }

    protected function applyConsignmentFilters(Request $request, $query)
    {
        if ($request->filled('supplier_id')) {
            $query->whereHas('pembelian', function($q) use ($request) {
                $q->where('id_supplier', $request->input('supplier_id'));
            });
        }

        if ($request->filled('status')) {
            $status = strtolower($request->input('status'));
            if ($status === 'paid') {
                $query->whereRaw('COALESCE(pembelian_detail.amount_paid, 0) >= pembelian_detail.subtotal');
            } elseif ($status === 'pending') {
                $query->whereRaw('COALESCE(pembelian_detail.amount_paid, 0) < pembelian_detail.subtotal');
            }
        }

        if ($request->filled('start_date')) {
            $query->whereDate('pembelian_detail.created_at', '>=', $request->input('start_date'));
        }

        if ($request->filled('end_date')) {
            $query->whereDate('pembelian_detail.created_at', '<=', $request->input('end_date'));
        }

        return $query;
    }

    public function pendingConsignmentsData(Request $request)
    {
        // Get all purchase details with outstanding balance
        $pendingItems = PembelianDetail::with(['produk', 'pembelian.supplier'])
            ->whereRaw('pembelian_detail.subtotal - COALESCE(pembelian_detail.amount_paid, 0) > 0');
        
        // Apply supplier filter
        if ($request->filled('supplier_ids')) {
            $supplierIds = is_array($request->input('supplier_ids')) 
                ? $request->input('supplier_ids') 
                : explode(',', $request->input('supplier_ids'));
            $pendingItems->whereHas('pembelian', function($q) use ($supplierIds) {
                $q->whereIn('id_supplier', array_filter($supplierIds));
            });
        }
        
        // Apply date filters
        if ($request->filled('start_date')) {
            $pendingItems->whereDate('pembelian_detail.created_at', '>=', $request->input('start_date'));
        }
        if ($request->filled('end_date')) {
            $pendingItems->whereDate('pembelian_detail.created_at', '<=', $request->input('end_date'));
        }
        
        $pendingItems = $pendingItems->orderBy('pembelian_detail.created_at', 'desc')
            ->get()
            ->filter(function($item) {
                $outstanding = floatval($item->subtotal ?? 0) - floatval($item->amount_paid ?? 0);
                return $outstanding > 0;
            });

        // Group by supplier
        $groupedBySupplier = $pendingItems->groupBy(function($item) {
            return $item->pembelian->id_supplier ?? 0;
        })->map(function($items, $supplierId) {
            $supplier = $items->first()->pembelian->supplier ?? null;
            $totalPending = $items->sum(function($item) {
                return floatval($item->subtotal ?? 0) - floatval($item->amount_paid ?? 0);
            });
            
            return [
                'supplier_id' => $supplierId,
                'supplier_name' => $supplier->nama ?? 'Unknown',
                'supplier_phone' => $supplier->telepon ?? '',
                'total_pending' => $totalPending,
                'item_count' => $items->count(),
                'items' => $items->map(function($item) {
                    return [
                        'id' => $item->id_pembelian_detail,
                        'pembelian_id' => $item->id_pembelian,
                        'product_name' => $item->produk->nama_produk ?? 'Unknown',
                        'quantity' => $item->jumlah,
                        'total_amount' => $item->subtotal,
                        'amount_paid' => $item->amount_paid ?? 0,
                        'outstanding_balance' => floatval($item->subtotal ?? 0) - floatval($item->amount_paid ?? 0),
                        'purchase_number' => 'PUR-' . str_pad($item->id_pembelian, 6, '0', STR_PAD_LEFT),
                        'created_at' => $item->created_at,
                    ];
                })->values()
            ];
        })->values();

        return datatables()
            ->of($groupedBySupplier)
            ->addIndexColumn()
            ->addColumn('checkbox', function ($group) {
                return '<input type="checkbox" class="row-checkbox" value="' . $group['supplier_id'] . '" data-supplier-id="' . $group['supplier_id'] . '">';
            })
            ->addColumn('supplier_name', function ($group) {
                return $group['supplier_name'];
            })
            ->addColumn('supplier_phone', function ($group) {
                return $group['supplier_phone'];
            })
            ->addColumn('total_pending', function ($group) {
                return 'ksh ' . format_uang($group['total_pending']);
            })
            ->addColumn('item_count', function ($group) {
                return $group['item_count'] . ' item(s)';
            })
            ->addColumn('aksi', function ($group) {
                $u = auth()->user();
                $buttons = '<div class="btn-group">';
                if ($u && ($u->can_read || $u->hasModulePermission('consignment', 'read') || $u->hasRole('admin'))) {
                    $buttons .= '<button onclick="viewPurchase('.$group['supplier_id'].', null, true)" class="btn btn-xs btn-info btn-flat"><i class="fa fa-eye"></i> View</button>';
                }
                if ($u && ($u->can_create || $u->hasModulePermission('consignment', 'create') || $u->hasRole('admin'))) {
                    $buttons .= '<a href="'. route('payment.create', $group['supplier_id']) .'" class="btn btn-xs btn-success btn-flat"><i class="fa fa-credit-card"></i> Pay Now</a>';
                }
                $buttons .= '</div>';
                return $buttons;
            })
            ->rawColumns(['checkbox', 'aksi'])
            ->make(true);
    }

    public function exportPendingConsignmentsPdf(Request $request)
    {
        // Get all purchase details with outstanding balance
        $pendingItems = PembelianDetail::join('pembelian', 'pembelian_detail.id_pembelian', '=', 'pembelian.id_pembelian')
            ->join('produk', 'pembelian_detail.id_produk', '=', 'produk.id_produk')
            ->leftJoin('shops', 'produk.shop_id', '=', 'shops.id')
            ->leftJoin('supplier', 'pembelian.id_supplier', '=', 'supplier.id_supplier')
            ->select('pembelian_detail.*', 'pembelian.id_supplier')
            ->with(['produk.shop', 'pembelian.supplier'])
            ->whereRaw('pembelian_detail.subtotal - COALESCE(pembelian_detail.amount_paid, 0) > 0');
        
        // Apply supplier filter
        if ($request->filled('supplier_ids')) {
            $supplierIds = is_array($request->input('supplier_ids')) 
                ? $request->input('supplier_ids') 
                : explode(',', $request->input('supplier_ids'));
            $pendingItems->whereIn('pembelian.id_supplier', array_filter($supplierIds));
        }
        
        // Apply date filters
        if ($request->filled('start_date')) {
            $pendingItems->whereDate('pembelian_detail.created_at', '>=', $request->input('start_date'));
        }
        if ($request->filled('end_date')) {
            $pendingItems->whereDate('pembelian_detail.created_at', '<=', $request->input('end_date'));
        }
        
        $pendingItems = $pendingItems->orderBy('pembelian_detail.created_at', 'desc')
            ->get()
            ->filter(function($item) {
                $outstanding = floatval($item->subtotal ?? 0) - floatval($item->amount_paid ?? 0);
                return $outstanding > 0;
            });

        // Group by supplier
        $groupedBySupplier = $pendingItems->groupBy('supplier_id')->map(function($items, $supplierId) {
            $supplier = $items->first()->supplier;
            $totalPending = $items->sum(function($item) {
                return floatval($item->amount) - floatval($item->amount_paid ?? 0);
            });
            
            return [
                'supplier_id' => $supplierId,
                'supplier_name' => $supplier->nama ?? 'Unknown',
                'supplier_phone' => $supplier->telepon ?? '',
                'total_pending' => $totalPending,
                'item_count' => $items->count(),
            ];
        })->values();

        $totalPending = $groupedBySupplier->sum('total_pending');

        // Get supplier names for filter display
        $supplierNames = 'All Suppliers';
        if ($request->filled('supplier_ids')) {
            $supplierIds = is_array($request->input('supplier_ids')) 
                ? $request->input('supplier_ids') 
                : explode(',', $request->input('supplier_ids'));
            $suppliers = Supplier::whereIn('id_supplier', array_filter($supplierIds))->pluck('nama');
            $supplierNames = $suppliers->implode(', ');
        }

        $filters = [
            'start_date' => $request->input('start_date'),
            'end_date' => $request->input('end_date'),
        ];

        $setting = Setting::first();
        $pdf = PDF::loadView('payment.pending_pdf', [
            'suppliers' => $groupedBySupplier,
            'totalPending' => $totalPending,
            'supplierNames' => $supplierNames,
            'filters' => $filters,
            'setting' => $setting,
        ]);

        return $pdf->download('pending_consignments_' . now()->format('Ymd_His') . '.pdf');
    }

    public function consignmentOverview()
    {
        $suppliers = Supplier::orderBy('nama')->get(['id_supplier', 'nama']);
        return view('payment.consignments', compact('suppliers'));
    }

    public function consignmentOverviewData(Request $request)
    {
        $consignments = $this->buildConsignmentQuery($request);

        $totalsQuery = PembelianDetail::query();
        $totalsQuery = $this->applyConsignmentFilters($request, $totalsQuery);
        $totalsRow = $totalsQuery
            ->selectRaw('COALESCE(SUM(pembelian_detail.subtotal), 0) as total_amount')
            ->selectRaw('COALESCE(SUM(COALESCE(pembelian_detail.amount_paid, 0)), 0) as total_paid')
            ->selectRaw('COALESCE(SUM(pembelian_detail.subtotal - COALESCE(pembelian_detail.amount_paid, 0)), 0) as total_balance')
            ->first();

        $totals = [
            'total_amount' => (float) ($totalsRow->total_amount ?? 0),
            'total_paid' => (float) ($totalsRow->total_paid ?? 0),
            'total_balance' => max(0, (float) ($totalsRow->total_balance ?? 0)),
        ];

        return datatables()
            ->of($consignments)
            ->addIndexColumn()
            ->addColumn('supplier_name', function ($item) {
                return $item->pembelian->supplier->nama ?? 'Unknown';
            })
            ->addColumn('supplier_phone', function ($item) {
                return $item->pembelian->supplier->telepon ?? 'N/A';
            })
            ->addColumn('product_name', function ($item) {
                return $item->produk->nama_produk ?? 'Unknown';
            })
            ->addColumn('invoice_number', function ($item) {
                return 'PUR-' . str_pad($item->id_pembelian, 6, '0', STR_PAD_LEFT);
            })
            ->addColumn('shop_name', function ($item) {
                return optional($item->produk->shop)->shop_name ?? 'N/A';
            })
            ->addColumn('quantity', function ($item) {
                return number_format($item->jumlah ?? 0);
            })
            ->addColumn('total_amount', function ($item) {
                return 'ksh ' . format_uang($item->subtotal ?? 0);
            })
            ->addColumn('amount_paid', function ($item) {
                $paid = floatval($item->amount_paid ?? 0);
                return 'ksh ' . format_uang($paid);
            })
            ->addColumn('outstanding_balance', function ($item) {
                $balance = max(0, floatval($item->subtotal ?? 0) - floatval($item->amount_paid ?? 0));
                return 'ksh ' . format_uang($balance);
            })
            ->addColumn('status', function ($item) {
                $balance = max(0, floatval($item->subtotal ?? 0) - floatval($item->amount_paid ?? 0));
                $labelClass = $balance <= 0 ? 'label-success' : 'label-warning';
                $text = $balance <= 0 ? 'Paid' : 'Pending';
                return '<span class="label ' . $labelClass . '">' . $text . '</span>';
            })
            ->addColumn('aksi', function ($item) {
                $u = auth()->user();
                $supplierId = $item->pembelian->id_supplier ?? null;
                $buttons = '<div class="btn-group">';
                if ($u && ($u->can_read || $u->hasModulePermission('consignment', 'read') || $u->hasRole('admin'))) {
                    $buttons .= '<button onclick="viewPurchase('.$supplierId.', '.$item->id_pembelian_detail.')" class="btn btn-xs btn-info btn-flat"><i class="fa fa-eye"></i> View</button>';
                }
                if ($u && ($u->can_create || $u->hasModulePermission('consignment', 'create') || $u->hasRole('admin'))) {
                    $buttons .= '<a href="'. route('payment.create', $supplierId) .'" class="btn btn-xs btn-success btn-flat"><i class="fa fa-credit-card"></i> Pay</a>';
                }
                $buttons .= '</div>';
                return $buttons;
            })
            ->rawColumns(['status', 'aksi'])
            ->with('totals', $totals)
            ->make(true);
    }

    public function exportConsignmentsPdf(Request $request)
    {
        $consignments = $this->buildConsignmentQuery($request)->get();
        $totals = [
            'total_amount' => $consignments->sum('subtotal'),
            'total_paid' => $consignments->sum(function($item){ return floatval($item->amount_paid ?? 0); }),
        ];
        $totals['total_balance'] = max(0, $totals['total_amount'] - $totals['total_paid']);

        $filters = [
            'status' => $request->input('status'),
            'supplier' => optional(Supplier::find($request->input('supplier_id')))->nama,
            'start_date' => $request->input('start_date'),
            'end_date' => $request->input('end_date'),
        ];

        $setting = Setting::first();
        $pdf = PDF::loadView('payment.consignments_pdf', [
            'consignments' => $consignments,
            'totals' => $totals,
            'filters' => $filters,
            'setting' => $setting,
        ]);

        return $pdf->download('consignments_' . now()->format('Ymd_His') . '.pdf');
    }

    public function exportConsignmentsExcel(Request $request)
    {
        $consignments = $this->buildConsignmentQuery($request)->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $headers = ['Supplier', 'Product', 'Invoice', 'Quantity', 'Total Amount', 'Amount Paid', 'Balance', 'Status', 'Date'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:I1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F81BD']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $row = 2;
        foreach ($consignments as $item) {
            $amount = floatval($item->subtotal ?? 0);
            $paid = floatval($item->amount_paid ?? 0);
            $balance = max(0, $amount - $paid);
            $status = $balance <= 0 ? 'Paid' : ($paid > 0 ? 'Partially Paid' : 'Pending');

            $sheet->fromArray([
                $item->pembelian->supplier->nama ?? 'N/A',
                $item->produk->nama_produk ?? 'N/A',
                'PUR-' . str_pad($item->id_pembelian, 6, '0', STR_PAD_LEFT),
                $item->jumlah ?? 0,
                number_format($amount, 2),
                number_format($paid, 2),
                number_format($balance, 2),
                $status,
                optional($item->created_at)->format('Y-m-d'),
            ], null, 'A' . $row);
            $row++;
        }

        $sheet->getColumnDimension('A')->setWidth(25);
        $sheet->getColumnDimension('B')->setWidth(20);
        $sheet->getColumnDimension('C')->setWidth(18);
        $sheet->getColumnDimension('D')->setWidth(10);
        $sheet->getColumnDimension('E')->setWidth(15);
        $sheet->getColumnDimension('F')->setWidth(15);
        $sheet->getColumnDimension('G')->setWidth(15);
        $sheet->getColumnDimension('H')->setWidth(15);
        $sheet->getColumnDimension('I')->setWidth(15);

        $writer = new Xlsx($spreadsheet);
        $fileName = 'consignments_' . now()->format('Ymd_His') . '.xlsx';
        $tempPath = storage_path('app/' . $fileName);
        $writer->save($tempPath);

        return response()->download($tempPath)->deleteFileAfterSend(true);
    }
}