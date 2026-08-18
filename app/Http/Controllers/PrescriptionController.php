<?php

namespace App\Http\Controllers;

use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Produk;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade as PDF;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PrescriptionController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        return view('prescription.index');
    }

    /**
     * Get prescriptions data for DataTables
     */
    public function data(Request $request)
    {
        $query = Prescription::with(['items.product', 'creator'])
            ->orderBy('created_at', 'desc');

        return datatables()
            ->eloquent($query)
            ->addIndexColumn()
            ->addColumn('rx_number', function ($prescription) {
                return $prescription->rx_number ?? '-';
            })
            ->addColumn('patient_name', function ($prescription) {
                $phone = $prescription->patient_phone ? '<br><small class="text-muted">' . $prescription->patient_phone . '</small>' : '';
                return $prescription->patient_name . $phone;
            })
            ->addColumn('doctor_name', function ($prescription) {
                return $prescription->doctor_name;
            })
            ->addColumn('items_count', function ($prescription) {
                return $prescription->items->count();
            })
            ->addColumn('status', function ($prescription) {
                $status = $prescription->status ?? 'pending';
                $labelClass = $status === 'dispensed' ? 'label-success' : 'label-warning';
                $statusText = strtoupper($status);
                return '<span class="label ' . $labelClass . '">' . $statusText . '</span>';
            })
            ->addColumn('created_at', function ($prescription) {
                return $prescription->created_at->format('d/m/Y, H:i:s');
            })
            ->addColumn('action', function ($prescription) {
                $viewBtn = '<button onclick="viewPrescription(' . $prescription->id . ')" class="btn btn-xs btn-info btn-flat" title="View"><i class="fa fa-eye"></i> View</button>';
                
                if ($prescription->status === 'pending') {
                    $dispenseBtn = '<button onclick="dispensePrescription(' . $prescription->id . ')" class="btn btn-xs btn-success btn-flat" title="Dispense"><i class="fa fa-check"></i> Dispense</button>';
                } else {
                    $dispenseBtn = '<button class="btn btn-xs btn-default btn-flat" disabled title="Already Dispensed"><i class="fa fa-check"></i> Dispensed</button>';
                }
                
                $deleteBtn = '<button onclick="deleteData(`' . route('prescription.destroy', $prescription->id) . '`)" class="btn btn-xs btn-danger btn-flat" title="Delete"><i class="fa fa-trash"></i></button>';
                
                return $viewBtn . ' ' . $dispenseBtn . ' ' . $deleteBtn;
            })
            ->filterColumn('patient_name', function ($query, $keyword) {
                $query->where(function ($q) use ($keyword) {
                    $q->where('patient_name', 'like', '%' . $keyword . '%')
                      ->orWhere('patient_phone', 'like', '%' . $keyword . '%')
                      ->orWhere('diagnosis_notes', 'like', '%' . $keyword . '%');
                });
            })
            ->filterColumn('doctor_name', function ($query, $keyword) {
                $query->where('doctor_name', 'like', '%' . $keyword . '%');
            })
            ->filterColumn('rx_number', function ($query, $keyword) {
                $query->where('rx_number', 'like', '%' . $keyword . '%');
            })
            ->filterColumn('status', function ($query, $keyword) {
                if ($keyword !== '') {
                    $query->where('status', $keyword);
                }
            })
            ->rawColumns(['action', 'status', 'patient_name'])
            ->make(true);
    }

    /**
     * Get products for medicine dropdown
     */
    public function getProducts()
    {
        $products = Produk::where('status', 'active')
            ->orderBy('nama_produk')
            ->get(['id_produk', 'nama_produk', 'item_code', 'kode_produk']);

        return response()->json($products);
    }

    /**
     * List recent prescriptions for POS "Add from prescription" selector
     */
    public function listForPos()
    {
        $prescriptions = Prescription::with('items')
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get(['id', 'rx_number', 'patient_name', 'doctor_name', 'status', 'created_at']);

        return response()->json($prescriptions->map(function ($p) {
            return [
                'id' => $p->id,
                'rx_number' => $p->rx_number ?? '-',
                'patient_name' => $p->patient_name,
                'doctor_name' => $p->doctor_name,
                'status' => $p->status ?? 'pending',
                'items_count' => $p->items->count(),
                'created_at' => $p->created_at->format('d/m/Y H:i'),
            ];
        }));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $request->validate([
            'patient_name' => 'required|string|max:255',
            'patient_phone' => 'nullable|string|max:20',
            'doctor_name' => 'required|string|max:255',
            'diagnosis_notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.produk_id' => 'required|exists:produk,id_produk',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.notes' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            // Generate RX number
            $rxNumber = 'RX-' . time() . rand(100, 999);
            
            $prescription = Prescription::create([
                'rx_number' => $rxNumber,
                'patient_name' => $request->patient_name,
                'patient_phone' => $request->patient_phone,
                'doctor_name' => $request->doctor_name,
                'diagnosis_notes' => $request->diagnosis_notes,
                'status' => 'pending',
                'created_by' => auth()->id(),
            ]);

            foreach ($request->items as $item) {
                PrescriptionItem::create([
                    'prescription_id' => $prescription->id,
                    'produk_id' => $item['produk_id'],
                    'quantity' => $item['quantity'],
                    'notes' => $item['notes'] ?? null,
                ]);
            }

            DB::commit();

            return response()->json(['message' => 'Prescription created successfully'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error creating prescription: ' . $e->getMessage()], 500);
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
        $prescription = Prescription::with(['items.product', 'creator'])->findOrFail($id);
        return response()->json($prescription);
    }

    /**
     * Dispense prescription to POS
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function dispense($id)
    {
        try {
            $prescription = Prescription::with('items.product')->findOrFail($id);
            
            if ($prescription->status === 'dispensed') {
                return response()->json(['message' => 'Prescription has already been dispensed'], 400);
            }
            
            // Update status to dispensed
            $prescription->status = 'dispensed';
            $prescription->save();
            
            // Store prescription items in session for POS
            $prescriptionItems = $prescription->items->map(function ($item) {
                return [
                    'produk_id' => $item->produk_id,
                    'quantity' => $item->quantity,
                    'notes' => $item->notes,
                ];
            })->toArray();
            
            session(['prescription_items_' . $prescription->id => $prescriptionItems]);
            
            return response()->json([
                'message' => 'Prescription dispensed successfully',
                'redirect_url' => route('transaksi.baru') . '?prescription=' . $prescription->id
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error dispensing prescription: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Prescription report by date range (print view)
     */
    public function report(Request $request)
    {
        $startDate = $request->get('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', now()->format('Y-m-d'));

        $prescriptions = Prescription::with(['items.product', 'creator'])
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->orderBy('created_at', 'asc')
            ->get();

        $setting = Setting::first();
        return view('prescription.report', compact('prescriptions', 'startDate', 'endDate', 'setting'));
    }

    /**
     * Export prescription report as PDF (date range)
     */
    public function exportReportPdf(Request $request)
    {
        $startDate = $request->get('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', now()->format('Y-m-d'));

        $prescriptions = Prescription::with(['items.product', 'creator'])
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->orderBy('created_at', 'asc')
            ->get();

        $setting = Setting::first();
        $pdf = PDF::loadView('prescription.report_pdf', compact('prescriptions', 'startDate', 'endDate', 'setting'));
        $pdf->setPaper('a4', 'landscape');
        $filename = 'prescription_report_' . $startDate . '_to_' . $endDate . '.pdf';
        return $pdf->download($filename);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        try {
            $prescription = Prescription::findOrFail($id);
            $prescription->delete();
            return response()->json(['message' => 'Prescription deleted successfully'], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error deleting prescription: ' . $e->getMessage()], 500);
        }
    }
}
