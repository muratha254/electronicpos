<?php

namespace App\Services;

use App\Models\Account;
use App\Models\CustomerPayment;
use App\Models\Member;
use App\Models\Penjualan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class CustomerCreditService
{
    public const STATUS_PAID = 'paid';
    public const STATUS_PARTIAL = 'partial';
    public const STATUS_CREDIT = 'credit';

    public const PAYMENT_METHODS = ['Cash', 'Mpesa', 'Card', 'Split'];

    public function ensureWalkInCustomer(): Member
    {
        $query = Member::withoutGlobalScopes();

        if (Schema::hasColumn('member', 'is_walk_in')) {
            $existing = (clone $query)->where('is_walk_in', 1)->orderBy('id_member')->first();
            if ($existing) {
                return $existing;
            }
        }

        $byName = (clone $query)->where('nama', 'Walk-in Customer')->orderBy('id_member')->first();
        if ($byName) {
            if (Schema::hasColumn('member', 'is_walk_in')) {
                $byName->is_walk_in = true;
            }
            if (Schema::hasColumn('member', 'allow_credit')) {
                $byName->allow_credit = false;
            }
            if (Schema::hasColumn('member', 'status')) {
                $byName->status = 'active';
            }
            $byName->save();

            return $byName;
        }

        $member = new Member();
        $member->kode_member = $this->uniqueMemberCode('WALKIN');
        $member->nama = 'Walk-in Customer';
        $member->telepon = 'N/A';
        $member->alamat = null;
        if (Schema::hasColumn('member', 'email')) {
            $member->email = null;
        }
        if (Schema::hasColumn('member', 'notes')) {
            $member->notes = 'System default customer for cash / walk-in sales.';
        }
        if (Schema::hasColumn('member', 'status')) {
            $member->status = 'active';
        }
        if (Schema::hasColumn('member', 'credit_limit')) {
            $member->credit_limit = 0;
        }
        if (Schema::hasColumn('member', 'allow_credit')) {
            $member->allow_credit = false;
        }
        if (Schema::hasColumn('member', 'is_walk_in')) {
            $member->is_walk_in = true;
        }
        $member->save();

        return $member;
    }

    public function resolveCustomer(?int $memberId): Member
    {
        if ($memberId) {
            $member = Member::withoutGlobalScopes()->find($memberId);
            if ($member) {
                return $member;
            }
        }

        return $this->ensureWalkInCustomer();
    }

    public static function statusFromAmounts(float $total, float $paid): string
    {
        if ($paid + 0.009 >= $total) {
            return self::STATUS_PAID;
        }
        if ($paid > 0.009) {
            return self::STATUS_PARTIAL;
        }

        return self::STATUS_CREDIT;
    }

    public static function statusLabel(?string $status): string
    {
        return match ((string) $status) {
            self::STATUS_PAID => 'Paid',
            self::STATUS_PARTIAL => 'Partially Paid',
            self::STATUS_CREDIT => 'Credit / Unpaid',
            default => $status ? ucfirst($status) : 'Paid',
        };
    }

    public function salePaidAmount(Penjualan $sale): float
    {
        return max(0, (float) ($sale->diterima ?? 0));
    }

    public function saleOutstanding(Penjualan $sale): float
    {
        $total = (float) ($sale->bayar ?? 0);
        $paid = $this->salePaidAmount($sale);

        return round(max(0, $total - $paid), 2);
    }

    public function customerTotals(Member $customer): array
    {
        $query = Penjualan::query()->where('id_member', $customer->id_member);
        if (Schema::hasColumn('penjualan', 'status')) {
            $query->where('status', 'completed');
        }

        $sales = $query->get(['id_penjualan', 'bayar', 'diterima']);
        $totalPurchases = round((float) $sales->sum('bayar'), 2);
        $totalPaid = round((float) $sales->sum(function ($sale) {
            return min((float) $sale->diterima, (float) $sale->bayar);
        }), 2);
        $outstanding = round((float) $sales->sum(function ($sale) {
            return max(0, (float) $sale->bayar - (float) $sale->diterima);
        }), 2);

        return [
            'total_purchases' => $totalPurchases,
            'total_paid' => $totalPaid,
            'outstanding' => $outstanding,
        ];
    }

    public function outstandingBalance(Member $customer): float
    {
        return $this->customerTotals($customer)['outstanding'];
    }

    /**
     * Validate and normalize checkout payment for a customer.
     *
     * @return array{customer: Member, paid: float, status: string, credit_amount: float}
     */
    public function validateCheckoutPayment(Member $customer, float $total, float $amountPaid, string $paymentStatus): array
    {
        if ($amountPaid < 0) {
            throw ValidationException::withMessages([
                'diterima' => ['Amount paid cannot be negative.'],
            ]);
        }

        $walkIn = $customer->isWalkIn();
        $allowsCredit = $customer->allowsCredit();
        $status = strtolower(trim($paymentStatus));
        if (!in_array($status, [self::STATUS_PAID, self::STATUS_PARTIAL, self::STATUS_CREDIT], true)) {
            $status = self::statusFromAmounts($total, $amountPaid);
        }

        if ($walkIn && !$allowsCredit) {
            if ($total > 0.01 && $amountPaid + 0.009 < $total) {
                throw ValidationException::withMessages([
                    'diterima' => ['Walk-in Customer cannot buy on credit. Enter the full amount paid.'],
                ]);
            }
            $status = self::STATUS_PAID;
            if ($amountPaid + 0.009 < $total) {
                $amountPaid = $total;
            }
        } elseif ($status === self::STATUS_PAID) {
            if ($total > 0.01 && $amountPaid + 0.009 < $total) {
                throw ValidationException::withMessages([
                    'diterima' => ['Amount paid is less than the total payable. Enter at least Ksh '.format_uang($total).' or choose Partially Paid / Credit.'],
                ]);
            }
        } elseif ($status === self::STATUS_CREDIT) {
            $amountPaid = min($amountPaid, $total);
        } elseif ($status === self::STATUS_PARTIAL) {
            if ($amountPaid <= 0.009) {
                throw ValidationException::withMessages([
                    'diterima' => ['Enter the amount paid for a partially paid sale, or choose Credit / Unpaid.'],
                ]);
            }
            if ($amountPaid + 0.009 >= $total) {
                $status = self::STATUS_PAID;
            }
        }

        $computed = self::statusFromAmounts($total, min($amountPaid, $total));
        if ($walkIn && !$allowsCredit) {
            $computed = self::STATUS_PAID;
        }

        $creditAmount = round(max(0, $total - min($amountPaid, $total)), 2);

        if ($creditAmount > 0.009 && !$customer->allowsCredit()) {
            throw ValidationException::withMessages([
                'diterima' => [$customer->nama.' is not allowed to buy on credit.'],
            ]);
        }

        if ($creditAmount > 0.009) {
            $this->assertCreditLimit($customer, $creditAmount);
        }

        return [
            'customer' => $customer,
            'paid' => round($amountPaid, 2),
            'status' => $computed,
            'credit_amount' => $creditAmount,
        ];
    }

    public function assertCreditLimit(Member $customer, float $newCreditAmount): void
    {
        $limit = (float) ($customer->credit_limit ?? 0);
        if ($limit <= 0.009) {
            return;
        }

        $projected = $this->outstandingBalance($customer) + $newCreditAmount;
        if ($projected - $limit > 0.009) {
            throw ValidationException::withMessages([
                'diterima' => [
                    'This credit sale would exceed the credit limit of Ksh '.format_uang($limit)
                    .' for '.$customer->nama.'. Current outstanding: Ksh '.format_uang($this->outstandingBalance($customer)).'.',
                ],
            ]);
        }
    }

    public function applySalePaymentStatus(Penjualan $sale, float $paid): void
    {
        $total = (float) ($sale->bayar ?? 0);
        if (Schema::hasColumn('penjualan', 'payment_status')) {
            $sale->payment_status = self::statusFromAmounts($total, $paid);
        }
    }

    public function recordInitialSalePayments(
        Penjualan $sale,
        Member $customer,
        float $amountPaid,
        string $paymentMethod,
        ?string $reference,
        ?array $breakdown,
        ?string $idempotencyKey = null
    ): void {
        if (!CustomerPayment::tableReady() || $amountPaid <= 0.009) {
            return;
        }

        $applied = min($amountPaid, (float) $sale->bayar);
        if ($applied <= 0.009) {
            return;
        }

        if ($idempotencyKey && CustomerPayment::where('idempotency_key', $idempotencyKey)->exists()) {
            return;
        }

        $base = [
            'id_penjualan' => $sale->id_penjualan,
            'id_member' => $customer->id_member,
            'reference' => $reference,
            'notes' => 'Sale checkout payment',
            'payment_date' => now(),
            'received_by' => auth()->id(),
            'is_initial' => true,
        ];

        if (strtolower($paymentMethod) === 'split' && is_array($breakdown)) {
            $parts = [
                'Cash' => max(0, (float) ($breakdown['cash'] ?? 0)),
                'Mpesa' => max(0, (float) ($breakdown['mpesa'] ?? 0)),
                'Card' => max(0, (float) ($breakdown['card'] ?? 0)),
            ];
            $first = true;
            foreach ($parts as $method => $amount) {
                if ($amount <= 0.009) {
                    continue;
                }
                CustomerPayment::create($base + [
                    'amount' => round($amount, 2),
                    'payment_method' => $method,
                    'idempotency_key' => $first ? $idempotencyKey : null,
                ]);
                $first = false;
            }

            return;
        }

        $method = in_array($paymentMethod, ['Cash', 'Mpesa', 'Card'], true) ? $paymentMethod : 'Cash';
        CustomerPayment::create($base + [
            'amount' => round($applied, 2),
            'payment_method' => $method,
            'idempotency_key' => $idempotencyKey,
        ]);
    }

    /**
     * Record a later payment against existing credit sales. Does not create a sale or change stock.
     *
     * @return array{previous_balance: float, payment: float, new_balance: float, payments: array}
     */
    public function recordCustomerPayment(
        Member $customer,
        float $amount,
        string $paymentMethod,
        ?string $reference,
        ?string $notes,
        ?int $saleId,
        string $idempotencyKey
    ): array {
        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => ['Amount to pay must be greater than zero.'],
            ]);
        }

        $method = in_array($paymentMethod, ['Cash', 'Mpesa', 'Card'], true) ? $paymentMethod : 'Cash';

        return DB::transaction(function () use ($customer, $amount, $method, $reference, $notes, $saleId, $idempotencyKey) {
            if (CustomerPayment::tableReady() && CustomerPayment::where('idempotency_key', $idempotencyKey)->exists()) {
                throw ValidationException::withMessages([
                    'amount' => ['This payment was already recorded. Refresh the page and try again if needed.'],
                ]);
            }

            $previous = $this->outstandingBalance($customer);
            if ($previous <= 0.009) {
                throw ValidationException::withMessages([
                    'amount' => ['This customer has no outstanding balance.'],
                ]);
            }

            if ($amount - $previous > 0.009) {
                throw ValidationException::withMessages([
                    'amount' => ['Payment cannot exceed the outstanding balance of Ksh '.format_uang($previous).'.'],
                ]);
            }

            $salesQuery = Penjualan::query()
                ->where('id_member', $customer->id_member)
                ->orderBy('created_at')
                ->orderBy('id_penjualan')
                ->lockForUpdate();

            if (Schema::hasColumn('penjualan', 'status')) {
                $salesQuery->where('status', 'completed');
            }

            if ($saleId) {
                $salesQuery->where('id_penjualan', $saleId);
            }

            $sales = $salesQuery->get()->filter(function (Penjualan $sale) {
                return $this->saleOutstanding($sale) > 0.009;
            });

            if ($sales->isEmpty()) {
                throw ValidationException::withMessages([
                    $saleId ? 'id_penjualan' : 'amount' => ['No outstanding sale was found to apply this payment.'],
                ]);
            }

            if ($saleId) {
                $sale = $sales->first();
                $saleBal = $this->saleOutstanding($sale);
                if ($saleBal <= 0.009) {
                    throw ValidationException::withMessages([
                        'id_penjualan' => ['A payment cannot be recorded against a fully paid sale.'],
                    ]);
                }
                if ($amount - $saleBal > 0.009) {
                    throw ValidationException::withMessages([
                        'amount' => ['Payment cannot exceed the outstanding balance of Ksh '.format_uang($saleBal).' on this sale.'],
                    ]);
                }
            }

            $remaining = round($amount, 2);
            $created = [];
            $first = true;

            foreach ($sales as $sale) {
                if ($remaining <= 0.009) {
                    break;
                }
                $saleBal = $this->saleOutstanding($sale);
                if ($saleBal <= 0.009) {
                    continue;
                }
                $apply = round(min($remaining, $saleBal), 2);
                if ($apply <= 0.009) {
                    continue;
                }

                if (CustomerPayment::tableReady()) {
                    $created[] = CustomerPayment::create([
                        'id_penjualan' => $sale->id_penjualan,
                        'id_member' => $customer->id_member,
                        'amount' => $apply,
                        'payment_method' => $method,
                        'reference' => $reference,
                        'notes' => $notes,
                        'payment_date' => now(),
                        'received_by' => auth()->id(),
                        'idempotency_key' => $first ? $idempotencyKey : null,
                        'is_initial' => false,
                    ]);
                }

                $sale->diterima = round((float) $sale->diterima + $apply, 2);
                $this->applySalePaymentStatus($sale, (float) $sale->diterima);
                $sale->save();

                $this->creditAccount($method, $apply);
                $remaining = round($remaining - $apply, 2);
                $first = false;
            }

            if ($remaining > 0.009) {
                throw ValidationException::withMessages([
                    'amount' => ['Could not apply the full payment to outstanding sales.'],
                ]);
            }

            $newBalance = $this->outstandingBalance($customer->fresh());

            return [
                'previous_balance' => $previous,
                'payment' => round($amount, 2),
                'new_balance' => $newBalance,
                'payments' => $created,
            ];
        });
    }

    public function creditAccount(string $method, float $amount): void
    {
        if ($amount <= 0.009) {
            return;
        }
        $name = in_array($method, ['Cash', 'Mpesa', 'Card'], true) ? $method : 'Cash';
        $account = Account::getByName($name);
        if ($account) {
            $account->addAmount($amount);
        }
    }

    public function reverseAccount(string $method, float $amount): void
    {
        if ($amount <= 0.009) {
            return;
        }
        $name = in_array($method, ['Cash', 'Mpesa', 'Card'], true) ? $method : 'Cash';
        $account = Account::getByName($name);
        if ($account) {
            $account->deductAmount($amount);
        }
    }

    public function statementRows(Member $customer): array
    {
        $salesQuery = Penjualan::query()
            ->where('id_member', $customer->id_member)
            ->orderBy('created_at')
            ->orderBy('id_penjualan');
        if (Schema::hasColumn('penjualan', 'status')) {
            $salesQuery->where('status', 'completed');
        }
        $sales = $salesQuery->with(['details.produk'])->get();

        $payments = CustomerPayment::tableReady()
            ? CustomerPayment::where('id_member', $customer->id_member)
                ->orderBy('payment_date')
                ->orderBy('id')
                ->get()
                ->groupBy('id_penjualan')
            : collect();

        $rows = [];
        foreach ($sales as $sale) {
            $salePayments = $payments->get($sale->id_penjualan, collect());
            $initial = $salePayments->firstWhere('is_initial', true);
            $initialPaid = $initial
                ? (float) $salePayments->where('is_initial', true)->sum('amount')
                : min((float) $sale->diterima, (float) $sale->bayar);
            $later = $salePayments->where('is_initial', false);

            if ($initialPaid <= 0.009 && $later->isEmpty()) {
                $initialPaid = min((float) $sale->diterima, (float) $sale->bayar);
            }

            $runningPaid = $initialPaid;
            $runningBalance = max(0, (float) $sale->bayar - $runningPaid);
            $saleDate = $sale->created_at ?? $sale->saledate;
            $items = $sale->details->map(function ($detail) {
                $name = trim((string) optional($detail->produk)->nama_produk);
                $unit = strtolower((string) ($detail->sale_type ?? ''));

                return [
                    'name' => $name !== '' ? $name : 'Item',
                    'qty' => (int) $detail->jumlah,
                    'unit' => $unit === 'pack' ? 'pack' : '',
                ];
            })->values()->all();
            $rows[] = [
                'date' => $saleDate,
                'sort' => optional($saleDate)->timestamp ?? 0,
                'type' => 'sale',
                'reference' => $sale->receiptno,
                'items' => $items,
                'total' => (float) $sale->bayar,
                'paid' => $initialPaid,
                'balance' => $runningBalance,
                'status' => self::statusLabel(self::statusFromAmounts((float) $sale->bayar, $runningPaid)),
                'sale_id' => $sale->id_penjualan,
            ];

            foreach ($later as $payment) {
                $runningPaid += (float) $payment->amount;
                $runningBalance = max(0, (float) $sale->bayar - $runningPaid);
                $rows[] = [
                    'date' => $payment->payment_date,
                    'sort' => optional($payment->payment_date)->timestamp ?? 0,
                    'type' => 'payment',
                    'reference' => 'PAYMENT',
                    'items' => [],
                    'total' => null,
                    'paid' => (float) $payment->amount,
                    'balance' => $runningBalance,
                    'status' => $runningBalance <= 0.009 ? 'Paid' : 'Payment',
                    'sale_id' => $sale->id_penjualan,
                    'payment_id' => $payment->id,
                    'method' => $payment->payment_method,
                    'notes' => $payment->notes,
                    'payment_reference' => $payment->reference,
                ];
            }
        }

        usort($rows, function ($a, $b) {
            if ($a['sort'] === $b['sort']) {
                return ($a['type'] === 'sale' ? 0 : 1) <=> ($b['type'] === 'sale' ? 0 : 1);
            }

            return $a['sort'] <=> $b['sort'];
        });

        return $rows;
    }

    public function creditReportSummary(?string $startDate = null, ?string $endDate = null): array
    {
        $sales = Penjualan::query();
        if (Schema::hasColumn('penjualan', 'status')) {
            $sales->where('status', 'completed');
        }
        if ($startDate && $endDate) {
            $sales->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
        }
        $rows = $sales->get(['id_penjualan', 'id_member', 'bayar', 'diterima', 'payment_status']);

        $creditSales = $rows->filter(function ($sale) {
            return $this->saleOutstanding($sale) > 0.009
                || in_array($sale->payment_status, [self::STATUS_PARTIAL, self::STATUS_CREDIT], true);
        });

        $periodOutstanding = round((float) $rows->sum(function ($sale) {
            return $this->saleOutstanding($sale);
        }), 2);

        $paymentsQuery = CustomerPayment::tableReady() ? CustomerPayment::query() : null;
        $paymentsReceived = 0.0;
        if ($paymentsQuery) {
            if ($startDate && $endDate) {
                $paymentsQuery->whereBetween(DB::raw('DATE(payment_date)'), [$startDate, $endDate]);
            }
            $paymentsReceived = round((float) $paymentsQuery->sum('amount'), 2);
        }

        $customersWithBalance = Penjualan::query()
            ->select('id_member')
            ->selectRaw('SUM(GREATEST(COALESCE(bayar,0) - COALESCE(diterima,0), 0)) as outstanding');
        if (Schema::hasColumn('penjualan', 'status')) {
            $customersWithBalance->where('status', 'completed');
        }
        $customersWithBalance = $customersWithBalance
            ->groupBy('id_member')
            ->havingRaw('SUM(GREATEST(COALESCE(bayar,0) - COALESCE(diterima,0), 0)) > 0.009')
            ->get();

        return [
            'total_credit_sales' => round((float) $creditSales->sum('bayar'), 2),
            'total_outstanding' => $periodOutstanding,
            'total_payments_received' => $paymentsReceived,
            'customers_with_outstanding' => $customersWithBalance->count(),
            'global_outstanding' => round((float) $customersWithBalance->sum('outstanding'), 2),
        ];
    }

    private function uniqueMemberCode(string $base): string
    {
        $code = $base;
        $n = 0;
        while (Member::withoutGlobalScopes()->where('kode_member', $code)->exists()) {
            $n++;
            $code = $base.$n;
        }

        return $code;
    }
}
