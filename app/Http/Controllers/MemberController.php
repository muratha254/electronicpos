<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Penjualan;
use App\Models\Setting;
use App\Services\CustomerCreditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use PDF;

class MemberController extends Controller
{
    public function __construct(protected CustomerCreditService $credit)
    {
    }

    public function index()
    {
        return view('member.index');
    }

    public function data()
    {
        $member = Member::orderByDesc('is_walk_in')->orderBy('nama')->get();

        return datatables()
            ->of($member)
            ->addIndexColumn()
            ->addColumn('select_all', function ($produk) {
                if ($produk->isWalkIn()) {
                    return '';
                }

                return '<input type="checkbox" name="id_member[]" value="'. $produk->id_member .'">';
            })
            ->addColumn('kode_member', function ($member) {
                $label = $member->isWalkIn() ? 'label-info' : 'label-success';

                return '<span class="label '.$label.'">'. e($member->kode_member) .'</span>';
            })
            ->addColumn('status_label', function ($member) {
                if (!Schema::hasColumn('member', 'status')) {
                    return '<span class="label label-success">Active</span>';
                }
                $active = $member->isActive();

                return $active
                    ? '<span class="label label-success">Active</span>'
                    : '<span class="label label-default">Inactive</span>';
            })
            ->addColumn('outstanding', function ($member) {
                $totals = $this->credit->customerTotals($member);

                return 'Ksh '.format_uang($totals['outstanding']);
            })
            ->addColumn('aksi', function ($member) {
                $totals = $this->credit->customerTotals($member);
                $view = '<a href="'.route('customers.show', $member->id_member).'" class="btn btn-xs btn-info btn-flat" title="View account"><i class="fa fa-eye"></i></a>';
                $pay = $totals['outstanding'] > 0.009
                    ? '<button type="button" class="btn btn-xs btn-success btn-flat js-record-payment" data-customer-id="'.$member->id_member.'" title="Record Payment"><i class="fa fa-money"></i></button>'
                    : '';
                $edit = '<button type="button" onclick="editForm(`'. route('member.update', $member->id_member) .'`)" class="btn btn-xs btn-primary btn-flat"><i class="fa fa-pencil"></i></button>';
                $del = $member->isWalkIn()
                    ? ''
                    : '<button type="button" onclick="deleteData(`'. route('member.destroy', $member->id_member) .'`)" class="btn btn-xs btn-danger btn-flat"><i class="fa fa-trash"></i></button>';

                return '<div class="btn-group">'.$view.$pay.$edit.$del.'</div>';
            })
            ->rawColumns(['aksi', 'select_all', 'kode_member', 'status_label'])
            ->make(true);
    }

    public function store(Request $request)
    {
        $data = $this->validatedCustomer($request);

        $latest = Member::withoutGlobalScopes()
            ->whereRaw("kode_member REGEXP '^[0-9]+$'")
            ->orderByDesc('id_member')
            ->first() ?? new Member();
        $kode_member = (int) $latest->kode_member + 1;

        $member = new Member();
        $member->kode_member = tambah_nol_didepan($kode_member, 5);
        $this->fillCustomer($member, $data, false);
        $member->save();

        return response()->json('Data saved successfully', 200);
    }

    public function show($id)
    {
        $member = Member::find($id);

        return response()->json($member);
    }

    public function update(Request $request, $id)
    {
        $member = Member::findOrFail($id);
        $data = $this->validatedCustomer($request, $member);
        $this->fillCustomer($member, $data, $member->isWalkIn());
        $member->save();

        return response()->json('Data saved successfully', 200);
    }

    public function destroy($id)
    {
        $member = Member::findOrFail($id);
        if ($member->isWalkIn()) {
            return response()->json(['message' => 'Walk-in Customer cannot be deleted.'], 422);
        }

        $hasSales = Penjualan::where('id_member', $member->id_member)->exists();
        if ($hasSales) {
            if (Schema::hasColumn('member', 'status')) {
                $member->status = 'inactive';
                $member->save();

                return response()->json(['message' => 'Customer has sales history and was marked Inactive instead of deleted.'], 200);
            }

            return response()->json(['message' => 'Customer has sales history and cannot be deleted.'], 422);
        }

        $member->delete();

        return response(null, 204);
    }

    public function cetakMember(Request $request)
    {
        $datamember = collect(array());
        foreach ($request->id_member as $id) {
            $member = Member::find($id);
            $datamember[] = $member;
        }

        $datamember = $datamember->chunk(2);
        $setting    = Setting::first();

        $no  = 1;
        $pdf = PDF::loadView('member.cetak', compact('datamember', 'no', 'setting'));
        $pdf->setPaper(array(0, 0, 566.93, 850.39), 'potrait');
        return $pdf->stream('member.pdf');
    }

    protected function validatedCustomer(Request $request, ?Member $existing = null): array
    {
        $data = $request->validate([
            'nama' => 'required|string|max:150',
            'telepon' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:150',
            'alamat' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:1000',
            'status' => 'nullable|in:active,inactive',
            'credit_limit' => 'nullable|numeric|min:0',
            'allow_credit' => 'nullable',
        ]);

        $name = trim($data['nama']);
        if ($name === '') {
            throw ValidationException::withMessages(['nama' => ['Customer name is required.']]);
        }

        $isWalkIn = $existing && $existing->isWalkIn();
        if ($isWalkIn) {
            $data['nama'] = 'Walk-in Customer';
        } elseif (strcasecmp($name, 'Walk-in Customer') === 0) {
            throw ValidationException::withMessages(['nama' => ['Walk-in Customer is reserved for the system default customer.']]);
        }

        return $data;
    }

    protected function fillCustomer(Member $member, array $data, bool $isWalkIn): void
    {
        $member->nama = $data['nama'];
        $member->telepon = trim((string) ($data['telepon'] ?? '')) ?: ($isWalkIn ? 'N/A' : '');
        $member->alamat = $data['alamat'] ?? null;
        if (Schema::hasColumn('member', 'email')) {
            $member->email = $data['email'] ?? null;
        }
        if (Schema::hasColumn('member', 'notes')) {
            $member->notes = $data['notes'] ?? null;
        }
        if (Schema::hasColumn('member', 'status')) {
            $member->status = $isWalkIn ? 'active' : ($data['status'] ?? 'active');
        }
        if (Schema::hasColumn('member', 'credit_limit')) {
            $member->credit_limit = (float) ($data['credit_limit'] ?? 0);
        }
        if (Schema::hasColumn('member', 'allow_credit')) {
            $allow = filter_var($data['allow_credit'] ?? ($isWalkIn ? false : true), FILTER_VALIDATE_BOOLEAN);
            $member->allow_credit = $allow;
        }
        if (Schema::hasColumn('member', 'is_walk_in') && $isWalkIn) {
            $member->is_walk_in = true;
        }
    }
}
