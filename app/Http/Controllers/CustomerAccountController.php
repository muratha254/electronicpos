<?php

namespace App\Http\Controllers;

use App\Models\CustomerPayment;
use App\Models\Member;
use App\Models\Penjualan;
use App\Services\CustomerCreditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CustomerAccountController extends Controller
{
    public function __construct(protected CustomerCreditService $credit)
    {
    }

    public function search(Request $request)
    {
        $term = trim((string) $request->get('q', $request->get('term', '')));
        $walkIn = $this->credit->ensureWalkInCustomer();

        $query = Member::query()->orderByDesc('is_walk_in')->orderBy('nama');
        if (Schema::hasColumn('member', 'status')) {
            $query->where(function ($q) {
                $q->where('status', 'active')->orWhereNull('status');
            });
        }

        if ($term !== '') {
            $query->where(function ($q) use ($term) {
                $q->where('nama', 'like', '%'.$term.'%')
                    ->orWhere('telepon', 'like', '%'.$term.'%')
                    ->orWhere('kode_member', 'like', '%'.$term.'%')
                    ->orWhere('email', 'like', '%'.$term.'%');
            });
        }

        $members = $query->limit(40)->get();
        if ($members->where('id_member', $walkIn->id_member)->isEmpty()) {
            $members = collect([$walkIn])->merge($members);
        }

        return response()->json([
            'results' => $members->map(function (Member $member) {
                $totals = $this->credit->customerTotals($member);

                return [
                    'id' => $member->id_member,
                    'text' => $member->nama.($member->telepon && $member->telepon !== 'N/A' ? ' ('.$member->telepon.')' : ''),
                    'nama' => $member->nama,
                    'telepon' => $member->telepon,
                    'email' => $member->email,
                    'is_walk_in' => $member->isWalkIn(),
                    'allow_credit' => $member->allowsCredit(),
                    'credit_limit' => (float) ($member->credit_limit ?? 0),
                    'outstanding' => $totals['outstanding'],
                ];
            })->values(),
        ]);
    }

    public function quickStore(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:150',
            'telepon' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:150',
            'alamat' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:1000',
            'credit_limit' => 'nullable|numeric|min:0',
        ]);

        $name = trim($data['nama']);
        if ($name === '') {
            throw ValidationException::withMessages(['nama' => ['Customer name is required.']]);
        }
        if (strcasecmp($name, 'Walk-in Customer') === 0) {
            throw ValidationException::withMessages(['nama' => ['Walk-in Customer is a system customer and cannot be created again.']]);
        }

        $latest = Member::withoutGlobalScopes()
            ->whereRaw("kode_member REGEXP '^[0-9]+$'")
            ->orderByDesc('id_member')
            ->first();
        $next = $latest ? ((int) $latest->kode_member + 1) : 1;

        $member = new Member();
        $member->kode_member = tambah_nol_didepan($next, 5);
        $member->nama = $name;
        $member->telepon = trim((string) ($data['telepon'] ?? '')) ?: 'N/A';
        $member->alamat = $data['alamat'] ?? null;
        if (Schema::hasColumn('member', 'email')) {
            $member->email = $data['email'] ?? null;
        }
        if (Schema::hasColumn('member', 'notes')) {
            $member->notes = $data['notes'] ?? null;
        }
        if (Schema::hasColumn('member', 'status')) {
            $member->status = 'active';
        }
        if (Schema::hasColumn('member', 'credit_limit')) {
            $member->credit_limit = (float) ($data['credit_limit'] ?? 0);
        }
        if (Schema::hasColumn('member', 'allow_credit')) {
            $member->allow_credit = true;
        }
        if (Schema::hasColumn('member', 'is_walk_in')) {
            $member->is_walk_in = false;
        }
        $member->save();

        $totals = $this->credit->customerTotals($member);

        return response()->json([
            'message' => 'Customer saved',
            'customer' => [
                'id' => $member->id_member,
                'id_member' => $member->id_member,
                'nama' => $member->nama,
                'telepon' => $member->telepon,
                'email' => $member->email,
                'is_walk_in' => false,
                'allow_credit' => $member->allowsCredit(),
                'credit_limit' => (float) ($member->credit_limit ?? 0),
                'outstanding' => $totals['outstanding'],
            ],
        ]);
    }

    public function show($id)
    {
        $customer = Member::withoutGlobalScopes()->findOrFail($id);
        $totals = $this->credit->customerTotals($customer);
        $rows = $this->credit->statementRows($customer);
        $openSales = Penjualan::query()
            ->where('id_member', $customer->id_member)
            ->when(Schema::hasColumn('penjualan', 'status'), function ($q) {
                $q->where('status', 'completed');
            })
            ->orderByDesc('id_penjualan')
            ->get()
            ->filter(fn (Penjualan $sale) => $sale->outstandingAmount() > 0.009)
            ->values();

        return view('customers.account', compact('customer', 'totals', 'rows', 'openSales'));
    }

    public function outstanding()
    {
        $rows = $this->outstandingRows();

        return view('customers.outstanding', compact('rows'));
    }

    public function payments(Request $request)
    {
        $query = CustomerPayment::tableReady()
            ? CustomerPayment::with(['customer', 'sale', 'receiver'])->orderByDesc('payment_date')->orderByDesc('id')
            : null;

        $payments = $query ? $query->paginate(50)->withQueryString() : collect();

        return view('customers.payments', compact('payments'));
    }

    public function report(Request $request)
    {
        $startDate = $request->get('start_date', date('Y-m-01'));
        $endDate = $request->get('end_date', date('Y-m-d'));
        $summary = $this->credit->creditReportSummary($startDate, $endDate);

        return view('customers.report', compact('summary', 'startDate', 'endDate'));
    }

    public function payForm($id, Request $request)
    {
        $customer = Member::withoutGlobalScopes()->findOrFail($id);
        $totals = $this->credit->customerTotals($customer);
        $saleId = $request->get('sale_id');
        $openSales = Penjualan::query()
            ->where('id_member', $customer->id_member)
            ->when(Schema::hasColumn('penjualan', 'status'), function ($q) {
                $q->where('status', 'completed');
            })
            ->orderBy('created_at')
            ->get()
            ->filter(fn (Penjualan $sale) => $sale->outstandingAmount() > 0.009)
            ->values();

        $payload = [
            'customer' => [
                'id' => $customer->id_member,
                'nama' => $customer->nama,
                'telepon' => $customer->telepon,
            ],
            'outstanding' => $totals['outstanding'],
            'outstanding_formatted' => format_uang($totals['outstanding']),
            'sale_id' => $saleId,
            'open_sales' => $openSales->map(function (Penjualan $sale) {
                return [
                    'id' => $sale->id_penjualan,
                    'label' => $sale->receiptno.' — outstanding Ksh '.format_uang($sale->outstandingAmount()),
                    'outstanding' => $sale->outstandingAmount(),
                ];
            })->values(),
            'store_url' => route('customers.pay.store', $customer->id_member),
            'idempotency_key' => (string) Str::uuid(),
        ];

        if ($request->ajax() || $request->wantsJson() || $request->boolean('ajax')) {
            return response()->json($payload);
        }

        return view('customers.pay', compact('customer', 'totals', 'openSales', 'saleId'));
    }

    public function recordPayment($id, Request $request)
    {
        $customer = Member::withoutGlobalScopes()->findOrFail($id);
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:Cash,Mpesa,Card',
            'reference' => 'nullable|string|max:120',
            'notes' => 'nullable|string|max:1000',
            'id_penjualan' => 'nullable|integer',
            'idempotency_key' => 'required|string|max:64',
        ]);

        $result = $this->credit->recordCustomerPayment(
            $customer,
            (float) $data['amount'],
            $data['payment_method'],
            $data['reference'] ?? null,
            $data['notes'] ?? null,
            !empty($data['id_penjualan']) ? (int) $data['id_penjualan'] : null,
            $data['idempotency_key']
        );

        $message = 'Payment recorded. Previous balance Ksh '.format_uang($result['previous_balance'])
            .', payment Ksh '.format_uang($result['payment'])
            .', new balance Ksh '.format_uang($result['new_balance']).'.';

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'previous_balance' => $result['previous_balance'],
                'payment' => $result['payment'],
                'new_balance' => $result['new_balance'],
            ]);
        }

        return redirect()
            ->route('customers.show', $customer->id_member)
            ->with('success', $message);
    }

    protected function outstandingRows()
    {
        $members = Member::query()->orderBy('nama')->get();

        return $members->map(function (Member $member) {
            $totals = $this->credit->customerTotals($member);
            if ($totals['outstanding'] <= 0.009) {
                return null;
            }

            return [
                'customer' => $member,
                'phone' => $member->telepon,
                'total_credit' => $totals['total_purchases'],
                'total_paid' => $totals['total_paid'],
                'outstanding' => $totals['outstanding'],
            ];
        })->filter()->sortByDesc('outstanding')->values();
    }
}
