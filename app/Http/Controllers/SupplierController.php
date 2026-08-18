<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Supplier;
use App\Models\InvoiceItem;
use App\Models\PembelianDetail;
use App\Models\PaymentItem;
use App\Models\Payment;
use App\Models\Produk;
use App\Models\PenjualanDetail;
use App\Models\Penjualan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade as PDF;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use App\Models\Setting;
use App\Models\SupplierWithdrawal;
use App\Models\ProdukHistory;
use App\Models\User;

class SupplierController extends Controller
{
    public function index()
    {
        return view('supplier.index');
    }

    public function data()
    {
        $shopId = session('current_shop_id');
        $query = Supplier::orderBy('id_supplier', 'desc');
        
        if ($shopId) {
            $query->where('shop_id', $shopId);
        }
        
        $supplier = $query->get();

        return datatables()
            ->of($supplier)
            ->addIndexColumn()
            ->addColumn('aksi', function ($supplier) {
                $u = auth()->user();
                $buttons = '<div class="btn-group">';
                if (!$u || $u->can_read) {
                    $buttons .= '<button type="button" onclick="viewConsignment(`'. route('supplier.consignment', $supplier->id_supplier) .'`)" class="btn btn-xs btn-info btn-flat"><i class="fa fa-eye"></i> View</button>';
                }
                if (!$u || $u->can_read) {
                    $buttons .= '<a href="'. route('supplier.withdrawal', $supplier->id_supplier) .'" class="btn btn-xs btn-warning btn-flat" title="Withdraw Items"><i class="fa fa-arrow-down"></i> Withdraw</a>';
                }
                if ($u && ($u->can_update || $u->hasRole('admin'))) {
                    $buttons .= '<button type="button" onclick="editForm(`'. route('supplier.show', $supplier->id_supplier) .'`, `'. route('supplier.update', $supplier->id_supplier) .'`)" class="btn btn-xs btn-primary btn-flat" title="Edit"><i class="fa fa-pencil"></i></button>';
                }
                if ($u && $u->can_delete) {
                    $buttons .= '<button type="button" onclick="deleteData(`'. route('supplier.destroy', $supplier->id_supplier) .'`)" class="btn btn-xs btn-danger btn-flat"><i class="fa fa-trash"></i></button>';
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

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        try {
            $request->validate([
                'nama' => 'required|string|max:255',
                'telepon' => 'required|string|max:50',
                'email' => 'nullable|email|max:255',
            ]);

            $data = $this->prepareSupplierData($request->all(), true);
            // Ensure opening_balance defaults to 0 if not provided
            if (!isset($data['opening_balance']) || $data['opening_balance'] === null || $data['opening_balance'] === '') {
                $data['opening_balance'] = 0;
            }
            // Set shop_id from current shop context
            $shopId = session('current_shop_id');
            if ($shopId) {
                $data['shop_id'] = $shopId;
            }
            // Set vendor_id from current user if available
            $user = auth()->user();
            if ($user && $user->vendor_id) {
                $data['vendor_id'] = $user->vendor_id;
            }
            $supplier = Supplier::create($data);

            // Return supplier data for dropdown update
            return response()->json([
                'message' => 'Data saved successfully',
                'supplier' => [
                    'id_supplier' => $supplier->id_supplier,
                    'nama' => $supplier->nama
                ]
            ], 200);
        } catch (\Exception $e) {
            \Log::error('Error creating supplier: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json(['error' => 'Unable to save data: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $supplier = Supplier::find($id);

        return response()->json($supplier);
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
        try {
            $request->validate([
                'nama' => 'required|string|max:255',
                'telepon' => 'required|string|max:50',
                'email' => 'nullable|email|max:255',
            ]);

            $data = $this->prepareSupplierData($request->all(), false);
            // Ensure opening_balance defaults to 0 if not provided
            if (!isset($data['opening_balance']) || $data['opening_balance'] === null || $data['opening_balance'] === '') {
                $data['opening_balance'] = 0;
            }
            // Set vendor_id from current user if available (only if not already set)
            $user = auth()->user();
            if ($user && $user->vendor_id && !isset($data['vendor_id'])) {
                $data['vendor_id'] = $user->vendor_id;
            }
            $supplier = Supplier::find($id);
            if (!$supplier) {
                return response()->json(['error' => 'Supplier not found'], 404);
            }
            $supplier->update($data);

            return response()->json('Data saved successfully', 200);
        } catch (\Exception $e) {
            \Log::error('Error updating supplier: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json(['error' => 'Unable to save data: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $supplier = Supplier::find($id)->delete();

        return response(null, 204);
    }

    /**
     * Get supplier consignment details (paid and pending)
     *
     * @param  int  $id
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function consignment($id, Request $request)
    {
        try {
            $supplier = Supplier::findOrFail($id);
            
            // Get filters from request
            $startDate = $request->input('start_date');
            $endDate = $request->input('end_date');
            $purchaseDetailId = $request->input('invoice_item_id'); // Keep for backward compatibility
            $pendingOnly = $request->boolean('pending_only');
            
            // Build query for purchase details with filters
            $purchaseDetailsQuery = PembelianDetail::whereHas('pembelian', function($q) use ($supplier) {
                $q->where('id_supplier', $supplier->id_supplier);
            })
            ->with(['produk.shop', 'pembelian.supplier']);
            
            Log::info('Purchase details query built', [
                'supplier_id' => $supplier->id_supplier,
                'query_count' => $purchaseDetailsQuery->count()
            ]);
        
            if ($purchaseDetailId) {
            $purchaseDetailsQuery->where('id_pembelian_detail', $purchaseDetailId);
        }
        
        if ($pendingOnly) {
            $purchaseDetailsQuery->whereRaw('pembelian_detail.subtotal - COALESCE(pembelian_detail.amount_paid, 0) > 0');
        }
        
        // Apply date filters if provided
        if ($startDate) {
            $purchaseDetailsQuery->whereDate('pembelian_detail.created_at', '>=', $startDate);
        }
        if ($endDate) {
            $purchaseDetailsQuery->whereDate('pembelian_detail.created_at', '<=', $endDate);
        }
        
        $selectedItemData = null;
        if ($purchaseDetailId) {
            $selectedItem = PembelianDetail::with(['produk.shop', 'pembelian.supplier'])
                ->whereHas('pembelian', function($q) use ($supplier) {
                    $q->where('id_supplier', $supplier->id_supplier);
                })
                ->where('id_pembelian_detail', $purchaseDetailId)
                ->first();
            
            if (!$selectedItem) {
                return response()->json([
                    'message' => 'Purchase item not found for this supplier.'
                ], 404);
            }
            
            $selectedAmount = floatval($selectedItem->subtotal ?? 0);
            $selectedPaid = floatval($selectedItem->amount_paid ?? 0);
            $selectedBalance = max($selectedAmount - $selectedPaid, 0);
            $selectedStatus = 'Unpaid';
            if ($selectedPaid > 0 && $selectedBalance > 0) {
                $selectedStatus = 'Partially Paid';
            } elseif ($selectedBalance <= 0 && $selectedAmount > 0) {
                $selectedStatus = 'Paid';
            }
            
            $purchaseNumber = 'PUR-' . str_pad($selectedItem->id_pembelian, 6, '0', STR_PAD_LEFT);
            
            $selectedItemData = [
                'id' => $selectedItem->id_pembelian_detail,
                'supplier_name' => $selectedItem->pembelian->supplier->nama ?? $supplier->nama,
                'shop_name' => optional($selectedItem->produk->shop)->shop_name ?? 'N/A',
                'invoice_number' => $purchaseNumber,
                'product_name' => $selectedItem->produk->nama_produk ?? 'N/A',
                'product_code' => $selectedItem->produk->item_code ?? $selectedItem->produk->kode_produk ?? 'N/A',
                'quantity' => $selectedItem->jumlah ?? 0,
                'buying_price' => $selectedItem->harga_beli ?? 0,
                'unit_price' => $selectedItem->harga_beli ?? 0, // Add unit_price as alias
                'total_amount' => $selectedAmount,
                'amount_paid' => $selectedPaid,
                'balance' => $selectedBalance,
                'status' => $selectedStatus,
                'date' => optional($selectedItem->created_at)->format('Y-m-d'),
                'created_at' => optional($selectedItem->created_at)->format('Y-m-d'),
                'updated_at' => optional($selectedItem->updated_at)->format('Y-m-d'),
            ];
        } else {
            // If no purchaseDetailId provided, use the first item from all_items as selected_item
            // This ensures the Selected Purchase section always has data to display
            $firstItem = (clone $purchaseDetailsQuery)
                ->orderBy('pembelian_detail.created_at', 'desc')
                ->first();
            
            if ($firstItem) {
                $firstAmount = floatval($firstItem->subtotal ?? 0);
                $firstPaid = floatval($firstItem->amount_paid ?? 0);
                $firstBalance = max($firstAmount - $firstPaid, 0);
                $firstStatus = 'Unpaid';
                if ($firstPaid > 0 && $firstBalance > 0) {
                    $firstStatus = 'Partially Paid';
                } elseif ($firstBalance <= 0 && $firstAmount > 0) {
                    $firstStatus = 'Paid';
                }
                
                $firstPurchaseNumber = 'PUR-' . str_pad($firstItem->id_pembelian, 6, '0', STR_PAD_LEFT);
                
                $selectedItemData = [
                    'id' => $firstItem->id_pembelian_detail,
                    'supplier_name' => $firstItem->pembelian->supplier->nama ?? $supplier->nama,
                    'shop_name' => optional($firstItem->produk->shop)->shop_name ?? 'N/A',
                    'invoice_number' => $firstPurchaseNumber,
                    'product_name' => $firstItem->produk->nama_produk ?? 'N/A',
                    'product_code' => $firstItem->produk->item_code ?? $firstItem->produk->kode_produk ?? 'N/A',
                    'quantity' => $firstItem->jumlah ?? 0,
                    'buying_price' => $firstItem->harga_beli ?? 0,
                    'unit_price' => $firstItem->harga_beli ?? 0,
                    'total_amount' => $firstAmount,
                    'amount_paid' => $firstPaid,
                    'balance' => $firstBalance,
                    'status' => $firstStatus,
                    'date' => optional($firstItem->created_at)->format('Y-m-d'),
                    'created_at' => optional($firstItem->created_at)->format('Y-m-d'),
                    'updated_at' => optional($firstItem->updated_at)->format('Y-m-d'),
                ];
            }
        }
        
        // Calculate totals based on ALL items (not filtered by pending_only) for accurate status
        $totalsQuery = PembelianDetail::whereHas('pembelian', function($q) use ($supplier) {
            $q->where('id_supplier', $supplier->id_supplier);
        });
        
        // Apply date filters if provided (but NOT pending_only filter)
        if ($startDate) {
            $totalsQuery->whereDate('pembelian_detail.created_at', '>=', $startDate);
        }
        if ($endDate) {
            $totalsQuery->whereDate('pembelian_detail.created_at', '<=', $endDate);
        }
        
        // Calculate total pending payment (from ALL items)
        $pendingResult = (clone $totalsQuery)
            ->select(DB::raw('COALESCE(SUM(pembelian_detail.subtotal - COALESCE(pembelian_detail.amount_paid, 0)), 0) as pending'))
            ->first();
        
        $pendingAmount = $pendingResult && isset($pendingResult->pending) ? floatval($pendingResult->pending) : 0;
        
        // Calculate total paid payment (from ALL items)
        $paidResult = (clone $totalsQuery)
            ->select(DB::raw('COALESCE(SUM(COALESCE(pembelian_detail.amount_paid, 0)), 0) as paid'))
            ->first();
        
        $paidAmount = $paidResult && isset($paidResult->paid) ? floatval($paidResult->paid) : 0;
        
        // Calculate total purchase amount (from ALL items)
        $totalResult = (clone $totalsQuery)
            ->select(DB::raw('COALESCE(SUM(pembelian_detail.subtotal), 0) as total'))
            ->first();
        
        $totalAmount = $totalResult && isset($totalResult->total) ? floatval($totalResult->total) : 0;
        
        // Get ALL items with details (filtered by date if provided, but no payment status filter)
        $allItems = (clone $purchaseDetailsQuery)
            ->orderBy('pembelian_detail.created_at', 'desc')
            ->get();
        
        Log::info('Supplier consignment query results', [
            'supplier_id' => $supplier->id_supplier,
            'total_items_found' => $allItems->count(),
            'query_sql' => (clone $purchaseDetailsQuery)->toSql(),
            'first_item' => $allItems->first() ? [
                'id' => $allItems->first()->id_pembelian_detail,
                'subtotal' => $allItems->first()->subtotal,
                'has_produk' => $allItems->first()->produk ? true : false,
                'has_pembelian' => $allItems->first()->pembelian ? true : false,
            ] : null
        ]);
        
        $allItems = $allItems->map(function($item) {
            // Check if relationships are loaded
            if (!$item->produk) {
                Log::warning('PembelianDetail missing produk relationship', ['id' => $item->id_pembelian_detail]);
                // Try to reload the relationship
                $item->load('produk');
            }
            if (!$item->pembelian) {
                Log::warning('PembelianDetail missing pembelian relationship', ['id' => $item->id_pembelian_detail]);
                // Try to reload the relationship
                $item->load('pembelian.supplier');
            }
            
            $amount = floatval($item->subtotal ?? 0);
            $amountPaid = floatval($item->amount_paid ?? 0);
            $balance = max($amount - $amountPaid, 0);
            $status = 'Partially Paid';
            if ($amountPaid <= 0) {
                $status = 'Unpaid';
            } elseif ($balance <= 0 && $amount > 0) {
                $status = 'Paid';
            }

            $purchaseNumber = 'PUR-' . str_pad($item->id_pembelian, 6, '0', STR_PAD_LEFT);

            return [
                    'id' => $item->id_pembelian_detail,
                    'invoice_number' => $purchaseNumber,
                    'product_name' => $item->produk->nama_produk ?? 'N/A',
                    'product_code' => $item->produk->item_code ?? $item->produk->kode_produk ?? 'N/A',
                    'quantity' => $item->jumlah ?? 0,
                    'unit_price' => $item->harga_beli ?? 0,
                    'total_amount' => $amount,
                    'amount_paid' => $amountPaid,
                    'balance' => $balance,
                    'pembelian_id' => $item->id_pembelian,
                    'status' => $status,
                    'payment_date' => $item->updated_at ? $item->updated_at->format('Y-m-d') : null,
                    'created_at' => $item->created_at ? $item->created_at->format('Y-m-d') : null,
                ];
            });
        
        // Separate paid and pending for backward compatibility and statistics
        $paidItems = $allItems->filter(function($item) {
            return floatval($item['amount_paid'] ?? 0) > 0;
        })->values();
        
        $pendingItems = $allItems->filter(function($item) {
            return floatval($item['balance'] ?? 0) > 0;
        })->values();
        
        $responseData = [
            'supplier' => [
                'id' => $supplier->id_supplier,
                'nama' => $supplier->nama,
                'telepon' => $supplier->telepon,
                'alamat' => $supplier->alamat,
            ],
            'selected_item' => $selectedItemData,
            'consignment' => [
                'total' => $totalAmount,
                'paid' => $paidAmount,
                'pending' => $pendingAmount,
                'status' => ($totalAmount > 0 && $pendingAmount == 0) ? 'Paid' : (($paidAmount <= 0) ? 'Not paid' : 'Partially paid'),
            ],
            'all_items' => $allItems->values(),
            'paid_items' => $paidItems,
            'pending_items' => $pendingItems,
            'filters' => [
                'start_date' => $startDate,
                'end_date' => $endDate
            ]
        ];
        
        Log::info('Returning supplier consignment response', [
            'supplier_id' => $supplier->id_supplier,
            'has_supplier' => isset($responseData['supplier']),
            'has_consignment' => isset($responseData['consignment']),
            'all_items_count' => count($responseData['all_items']),
            'pending_items_count' => count($responseData['pending_items'])
        ]);
        
        return response()->json($responseData);
        } catch (\Exception $e) {
            Log::error('Error in SupplierController::consignment: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json([
                'error' => 'An error occurred while loading purchase details: ' . $e->getMessage(),
                'message' => 'An error occurred while loading purchase details. Please check the logs for more information.'
            ], 500);
        }
    }
    
    /**
     * Export paid consignment items to PDF
     */
    public function exportPaidItemsPdf($id, Request $request)
    {
        $supplier = Supplier::findOrFail($id);
        
        // Get date filters from request
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $pendingOnly = $request->boolean('pending_only');
        
        // Build base query scoped to supplier
        $itemsQuery = InvoiceItem::where('supplier_id', $supplier->id_supplier);

        // For pending-only export (from Pending Consignments), restrict to items with outstanding balance
        if ($pendingOnly) {
            $itemsQuery->whereRaw('amount - COALESCE(amount_paid, 0) > 0');
        } else {
            // Default behaviour: paid items only
            $itemsQuery->where(DB::raw('COALESCE(amount_paid, 0)'), '>', 0);
        }
        
        // Apply date filters if provided
        if ($startDate) {
            $itemsQuery->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $itemsQuery->whereDate('created_at', '<=', $endDate);
        }
        
        // Get items and calculate balance and status correctly
        $items = $itemsQuery
            ->with(['produk.shop', 'invoice'])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function($item) {
                // Calculate balance from amount and amount_paid
                $amount = floatval($item->amount ?? 0);
                $amountPaid = floatval($item->amount_paid ?? 0);
                $balance = $amount - $amountPaid;
                
                // Calculate status based on balance
                $status = 'Unpaid';
                if ($balance <= 0.01) {
                    $status = 'Paid';
                } elseif ($amountPaid > 0) {
                    $status = 'Partially paid';
                }
                
                // Find the sale through penjualan_detail that matches this invoice item
                $receiptNo = 'N/A';
                $penjualanDetail = PenjualanDetail::where('id_produk', $item->produk_id)
                    ->where('jumlah', $item->quantity)
                    ->whereDate('created_at', $item->created_at->format('Y-m-d'))
                    ->orderBy('created_at', 'desc')
                    ->first();
                
                if ($penjualanDetail) {
                    $sale = Penjualan::find($penjualanDetail->id_penjualan);
                    if ($sale) {
                        $receiptNo = $sale->receiptno ?? 'N/A';
                    }
                }
                
                // Get shop name
                $shopName = optional($item->produk->shop)->shop_name ?? 'N/A';
                
                // Get buying price (unit price)
                $buyingPrice = $item->quantity > 0 ? ($amount / $item->quantity) : 0;
                
                // Add calculated fields
                $item->calculated_balance = $balance;
                $item->calculated_status = $status;
                $item->receipt_no = $receiptNo;
                $item->shop_name = $shopName;
                $item->buying_price = $buyingPrice;
                
                return $item;
            });
        
        // Calculate totals
        $totalAmount = $items->sum('amount');
        $totalPaid = $items->sum('amount_paid');
        
        // Build filename with date range if filtered
        $filename = $pendingOnly
            ? 'consignment_pending_items_'
            : 'consignment_paid_items_';
        $filename .= $supplier->id_supplier . '_' . date('Y-m-d');
        if ($startDate || $endDate) {
            $dateRange = ($startDate ? $startDate : 'all') . '_to_' . ($endDate ? $endDate : 'all');
            $filename .= '_' . $dateRange;
        }
        $filename .= '.pdf';
        
        $setting = Setting::first();
        
        // Use different view for pending items
        $viewName = $pendingOnly ? 'supplier.pending_items_pdf' : 'supplier.paid_items_pdf';
        
        $pdf = PDF::loadView($viewName, [
            'supplier' => $supplier,
            'items' => $items,
            'paidItems' => $items, // Keep for backward compatibility
            'totalAmount' => $totalAmount,
            'totalPaid' => $totalPaid,
            'exportDate' => now()->format('Y-m-d H:i:s'),
            'setting' => $setting,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'pendingOnly' => $pendingOnly
        ]);
        
        $pdf->setPaper('a4', 'landscape');
        return $pdf->download($filename);
    }
    
    /**
     * Export paid consignment items to Excel
     */
    public function exportPaidItemsExcel($id, Request $request)
    {
        $supplier = Supplier::findOrFail($id);
        
        // Get date filters from request
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $pendingOnly = $request->boolean('pending_only');
        
        // Build query with date filters
        $paidItemsQuery = InvoiceItem::where('supplier_id', $supplier->id_supplier);
        
        // For pending-only export (from Pending Consignments), restrict to items with outstanding balance
        if ($pendingOnly) {
            $paidItemsQuery->whereRaw('amount - COALESCE(amount_paid, 0) > 0');
        } else {
            // Default behaviour: paid items only
            $paidItemsQuery->where(DB::raw('COALESCE(amount_paid, 0)'), '>', 0);
        }
        
        // Apply date filters if provided
        if ($startDate) {
            $paidItemsQuery->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $paidItemsQuery->whereDate('created_at', '<=', $endDate);
        }
        
        // Get items and calculate balance and status correctly
        $paidItems = $paidItemsQuery
            ->with(['produk', 'invoice'])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function($item) {
                // Calculate balance from amount and amount_paid
                $amount = floatval($item->amount ?? 0);
                $amountPaid = floatval($item->amount_paid ?? 0);
                $balance = $amount - $amountPaid;
                
                // Calculate status based on balance
                $status = 'Unpaid';
                if ($balance <= 0.01) {
                    $status = 'Paid';
                } elseif ($amountPaid > 0) {
                    $status = 'Partially paid';
                }
                
                // Add calculated balance and status to the item
                $item->calculated_balance = $balance;
                $item->calculated_status = $status;
                
                return $item;
            });
        
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        // Set headers
        $sheet->setCellValue('A1', 'Product Code');
        $sheet->setCellValue('B1', 'Product Name');
        $sheet->setCellValue('C1', 'Quantity');
        $sheet->setCellValue('D1', 'Unit Price');
        $sheet->setCellValue('E1', 'Total Amount');
        $sheet->setCellValue('F1', 'Amount Paid');
        $sheet->setCellValue('G1', 'Balance');
        $sheet->setCellValue('H1', 'Status');
        $sheet->setCellValue('I1', 'Payment Date');
        
        // Style headers
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4472C4']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ];
        $sheet->getStyle('A1:I1')->applyFromArray($headerStyle);
        
        // Add data
        $row = 2;
        foreach ($paidItems as $item) {
            $balance = isset($item->calculated_balance) ? $item->calculated_balance : (floatval($item->amount ?? 0) - floatval($item->amount_paid ?? 0));
            $status = isset($item->calculated_status) ? $item->calculated_status : 'Partially paid';
            
            $sheet->setCellValue('A' . $row, $item->produk->kode_produk ?? 'N/A');
            $sheet->setCellValue('B' . $row, $item->produk->nama_produk ?? 'N/A');
            $sheet->setCellValue('C' . $row, $item->quantity ?? 0);
            $sheet->setCellValue('D' . $row, number_format(($item->amount ?? 0) / max(($item->quantity ?? 1), 1), 2));
            $sheet->setCellValue('E' . $row, number_format($item->amount ?? 0, 2));
            $sheet->setCellValue('F' . $row, number_format($item->amount_paid ?? 0, 2));
            $sheet->setCellValue('G' . $row, number_format($balance, 2));
            $sheet->setCellValue('H' . $row, $status);
            $sheet->setCellValue('I' . $row, $item->updated_at ? $item->updated_at->format('Y-m-d') : 'N/A');
            $row++;
        }
        
        // Add totals row
        $sheet->setCellValue('E' . $row, 'Total Paid:');
        $sheet->setCellValue('F' . $row, number_format($paidItems->sum('amount_paid'), 2));
        $sheet->getStyle('E' . $row . ':F' . $row)->applyFromArray(['font' => ['bold' => true]]);
        
        // Auto-size columns
        foreach (range('A', 'I') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        // Set title
        $sheet->setTitle($pendingOnly ? 'Pending Consignment Items' : 'Paid Consignment Items');
        
        // Build filename with date range if filtered
        $filename = $pendingOnly 
            ? 'consignment_pending_items_' 
            : 'consignment_paid_items_';
        $filename .= $supplier->id_supplier . '_' . date('Y-m-d');
        if ($startDate || $endDate) {
            $dateRange = ($startDate ? $startDate : 'all') . '_to_' . ($endDate ? $endDate : 'all');
            $filename .= '_' . $dateRange;
        }
        $filename .= '.xlsx';
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    /**
     * Show withdrawal index page listing all suppliers
     *
     * @return \Illuminate\Http\Response
     */
    public function withdrawalIndex()
    {
        return view('supplier.withdrawal-index');
    }

    /**
     * Show withdrawal page for a supplier
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function withdrawal($id)
    {
        $supplier = Supplier::findOrFail($id);
        
        // Get products from this supplier that have stock > 0
        $products = Produk::where('id_supplier', $supplier->id_supplier)
            ->where('stok', '>', 0)
            ->with('shop')
            ->orderBy('nama_produk')
            ->get();
        
        return view('supplier.withdrawal', compact('supplier', 'products'));
    }

    /**
     * Get products for withdrawal (AJAX)
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function getWithdrawalProducts($id)
    {
        $supplier = Supplier::findOrFail($id);
        
        $products = Produk::where('id_supplier', $supplier->id_supplier)
            ->where('stok', '>', 0)
            ->with('shop')
            ->orderBy('nama_produk')
            ->get()
            ->map(function($product) {
                return [
                    'id_produk' => $product->id_produk,
                    'kode_produk' => $product->kode_produk,
                    'nama_produk' => $product->nama_produk,
                    'stok' => $product->stok,
                    'harga_beli' => $product->harga_beli,
                    'shop_name' => $product->shop->shop_name ?? 'N/A',
                ];
            });
        
        return response()->json($products);
    }

    /**
     * Process withdrawal
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function processWithdrawal(Request $request)
    {
        $request->validate([
            'supplier_id' => 'required|exists:supplier,id_supplier',
            'withdrawals' => 'required|array|min:1',
            'withdrawals.*.produk_id' => 'required|exists:produk,id_produk',
            'withdrawals.*.quantity' => 'required|integer|min:1',
            'withdrawal_date' => 'required|date',
            'reason' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            $supplier = Supplier::findOrFail($request->supplier_id);
            $withdrawalDate = $request->withdrawal_date;
            $withdrawalNumber = SupplierWithdrawal::generateWithdrawalNumber();
            $userId = auth()->id();

            foreach ($request->withdrawals as $withdrawalData) {
                $produk = Produk::findOrFail($withdrawalData['produk_id']);
                
                // Verify product belongs to supplier
                if ($produk->id_supplier != $supplier->id_supplier) {
                    throw new \Exception("Product {$produk->nama_produk} does not belong to supplier {$supplier->nama}");
                }

                $quantity = intval($withdrawalData['quantity']);
                
                // Verify sufficient stock
                if ($produk->stok < $quantity) {
                    throw new \Exception("Insufficient stock for {$produk->nama_produk}. Available: {$produk->stok}, Requested: {$quantity}");
                }

                // Calculate amounts
                $unitPrice = $produk->harga_beli ?? 0;
                $totalAmount = $unitPrice * $quantity;

                // Create withdrawal record
                $withdrawal = SupplierWithdrawal::create([
                    'withdrawal_number' => $withdrawalNumber,
                    'supplier_id' => $supplier->id_supplier,
                    'produk_id' => $produk->id_produk,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'total_amount' => $totalAmount,
                    'reason' => $request->reason,
                    'notes' => $request->notes,
                    'user_id' => $userId,
                    'withdrawal_date' => $withdrawalDate,
                ]);

                // Update product stock
                $previousStock = $produk->stok;
                $newStock = $previousStock - $quantity;
                
                $produk->update([
                    'stok' => $newStock
                ]);

                // Log in produk_history if table exists
                try {
                    ProdukHistory::create([
                        'id_produk' => $produk->id_produk,
                        'previous_stock' => $previousStock,
                        'restock_amount' => -$quantity, // Negative for withdrawal
                        'current_stock' => $newStock,
                        'type' => 'withdrawal',
                        'notes' => "Supplier withdrawal: {$withdrawalNumber}. Supplier: {$supplier->nama}",
                    ]);
                } catch (\Exception $e) {
                    // If produk_history table doesn't exist or has issues, continue
                    \Log::warning('Could not log to produk_history: ' . $e->getMessage());
                }
            }

            DB::commit();

            return response()->json([
                'message' => 'Withdrawal processed successfully',
                'withdrawal_number' => $withdrawalNumber
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Error processing withdrawal: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error processing withdrawal: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get withdrawal history for a supplier
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function withdrawalHistory($id)
    {
        $supplier = Supplier::findOrFail($id);
        
        $withdrawals = SupplierWithdrawal::where('supplier_id', $supplier->id_supplier)
            ->with(['produk', 'user'])
            ->orderBy('withdrawal_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();
        
        return response()->json($withdrawals);
    }

    /**
     * Show all withdrawals page with filters
     *
     * @return \Illuminate\Http\Response
     */
    public function withdrawals(Request $request)
    {
        // Load suppliers for dropdown - Select2 will handle searching efficiently
        $suppliers = Supplier::select('id_supplier', 'nama')
            ->orderBy('nama')
            ->get();
        return view('supplier.withdrawals', compact('suppliers'));
    }

    /**
     * Get withdrawals data for DataTables
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function withdrawalsData(Request $request)
    {
        $query = SupplierWithdrawal::with(['supplier', 'produk', 'user'])
            ->orderBy('withdrawal_date', 'desc')
            ->orderBy('created_at', 'desc');

        // Filter by supplier
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        // Filter by date range
        if ($request->filled('start_date')) {
            $query->whereDate('withdrawal_date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('withdrawal_date', '<=', $request->end_date);
        }

        return datatables()
            ->of($query)
            ->addIndexColumn()
            ->addColumn('withdrawal_number_display', function ($withdrawal) {
                return $withdrawal->withdrawal_number ?? 'N/A';
            })
            ->addColumn('supplier_name', function ($withdrawal) {
                return $withdrawal->supplier->nama ?? 'N/A';
            })
            ->addColumn('product_name', function ($withdrawal) {
                return $withdrawal->produk->nama_produk ?? 'N/A';
            })
            ->addColumn('product_code', function ($withdrawal) {
                return $withdrawal->produk->kode_produk ?? 'N/A';
            })
            ->addColumn('withdrawal_date_formatted', function ($withdrawal) {
                return $withdrawal->withdrawal_date ? date('Y-m-d', strtotime($withdrawal->withdrawal_date)) : 'N/A';
            })
            ->addColumn('user_name', function ($withdrawal) {
                return $withdrawal->user->name ?? 'N/A';
            })
            ->addColumn('unit_price_formatted', function ($withdrawal) {
                return number_format($withdrawal->unit_price ?? 0, 2);
            })
            ->addColumn('total_amount_formatted', function ($withdrawal) {
                return number_format($withdrawal->total_amount ?? 0, 2);
            })
            ->addColumn('remaining_stock', function ($withdrawal) {
                // Show current stock as remaining stock (stock in shop now)
                return $withdrawal->produk->stok ?? 0;
            })
            ->rawColumns([])
            ->make(true);
    }

    /**
     * Export withdrawals to PDF
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function exportWithdrawalsPdf(Request $request)
    {
        $query = SupplierWithdrawal::with(['supplier', 'produk', 'user'])
            ->orderBy('withdrawal_date', 'desc')
            ->orderBy('created_at', 'desc');

        // Filter by supplier
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        // Filter by date range
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        if ($startDate) {
            $query->whereDate('withdrawal_date', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('withdrawal_date', '<=', $endDate);
        }

        $withdrawals = $query->get();
        
        // Calculate remaining stock for each withdrawal
        // Remaining stock = current stock (since withdrawal already reduced it)
        // Stock before withdrawal = current stock + withdrawn quantity
        foreach ($withdrawals as $withdrawal) {
            if ($withdrawal->produk) {
                $currentStock = $withdrawal->produk->stok ?? 0;
                $withdrawnQty = $withdrawal->quantity ?? 0;
                $withdrawal->stock_before = $currentStock + $withdrawnQty;
                $withdrawal->stock_after = $currentStock;
            } else {
                $withdrawal->stock_before = 0;
                $withdrawal->stock_after = 0;
            }
        }
        
        $supplier = $request->filled('supplier_id') ? Supplier::find($request->supplier_id) : null;
        $setting = Setting::first();

        // Calculate totals
        $totalQuantity = $withdrawals->sum('quantity');
        $totalQuantityBefore = $withdrawals->sum('stock_before');
        $totalQuantityAfter = $withdrawals->sum('stock_after');
        $totalAmount = $withdrawals->sum('total_amount');

        // Build filename
        $filename = 'supplier_withdrawals_' . date('Y-m-d');
        if ($startDate || $endDate) {
            $dateRange = ($startDate ? $startDate : 'all') . '_to_' . ($endDate ? $endDate : 'all');
            $filename .= '_' . $dateRange;
        }
        if ($supplier) {
            $filename .= '_' . $supplier->id_supplier;
        }
        $filename .= '.pdf';

        $pdf = PDF::loadView('supplier.withdrawals_pdf', [
            'withdrawals' => $withdrawals,
            'supplier' => $supplier,
            'setting' => $setting,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'totalQuantity' => $totalQuantity,
            'totalQuantityBefore' => $totalQuantityBefore,
            'totalQuantityAfter' => $totalQuantityAfter,
            'totalAmount' => $totalAmount,
            'exportDate' => now()->format('Y-m-d H:i:s'),
        ]);

        $pdf->setPaper('a4', 'landscape');
        return $pdf->download($filename);
    }

    private function prepareSupplierData(array $data, bool $isCreate): array
    {
        $data['email'] = isset($data['email']) && trim((string) $data['email']) !== ''
            ? trim((string) $data['email'])
            : null;

        if (!isset($data['mop']) || trim((string) $data['mop']) === '') {
            if ($isCreate) {
                $data['mop'] = '';
            } else {
                unset($data['mop']);
            }
        }

        return $data;
    }
}
// visit "codeastro" for more projects!