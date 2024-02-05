<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Invoice;
use App\Models\Supplier;
use DataTables;

class InvoiceController extends Controller
{
    public function index()
    {
        // Assuming you have a Supplier model
        $supplier = Supplier::all()->pluck('nama', 'id_supplier');

        return view('invoice.index', compact('suppliers'));
    }

    public function data()
    {
        $invoices = Invoice::orderBy('id', 'desc')->get();

        return Datatables::of($invoices)
            ->addIndexColumn()
            ->addColumn('supplier_id', function ($invoice) {
                return '<span class="label label-success">' . $invoice->supplier_id . '</span>';
            })
            ->addColumn('aksi', function ($invoice) {
                return '
                    <div class="btn-group">
                        <button type="button" onclick="editForm(`' . route('invoice.update', $invoice->id) . '`)" class="btn btn-xs btn-primary btn-flat"><i class="fa fa-pencil"></i></button>
                        <button type="button" onclick="deleteData(`' . route('invoice.destroy', $invoice->id) . '`)" class="btn btn-xs btn-danger btn-flat"><i class="fa fa-trash"></i></button>
                    </div>
                ';
            })
            ->rawColumns(['aksi', 'supplier_id'])
            ->make(true);
    }

    public function create()
    {
        // Add any necessary code for the create view here
    }

    public function store(Request $request)
    {
        $invoice = Invoice::create($request->all());

        return response()->json('Data saved successfully', 200);
    }

    public function show($id)
    {
        $invoice = Invoice::find($id);

        return response()->json($invoice);
    }

    public function edit($id)
    {
        // Add any necessary code for the edit view here
    }

    public function update(Request $request, $id)
    {
        // Validate and update your data
        $invoice = Invoice::find($id);
        $invoice->update();

        return response()->json('Data saved successfully', 200);
    }

    public function destroy($id)
    {
        $invoice = Invoice::find($id);
        $invoice->delete();

        return response(null, 204);
    }
}
