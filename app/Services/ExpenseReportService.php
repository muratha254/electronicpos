<?php

namespace App\Services;

use App\Models\Pengeluaran;
use Carbon\Carbon;

class ExpenseReportService
{
    /**
     * @return array{rows: \Illuminate\Support\Collection, totals: array{count: int, amount: float}}
     */
    public function build(string $startDate, string $endDate): array
    {
        $rows = Pengeluaran::query()
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->orderBy('created_at', 'desc')
            ->orderBy('id_pengeluaran', 'desc')
            ->get()
            ->map(function ($expense) {
                return [
                    'date' => $expense->created_at->format('Y-m-d'),
                    'date_formatted' => tanggal_indonesia($expense->created_at, false),
                    'description' => (string) $expense->deskripsi,
                    'amount' => (float) $expense->nominal,
                ];
            })
            ->values();

        return [
            'rows' => $rows,
            'totals' => [
                'count' => $rows->count(),
                'amount' => (float) $rows->sum('amount'),
            ],
        ];
    }

    public function periodRange(string $period, ?string $startDate = null, ?string $endDate = null): array
    {
        switch ($period) {
            case 'today':
            case 'daily':
                $start = Carbon::today();
                $end = Carbon::today();
                break;
            case 'week':
            case 'weekly':
                $start = Carbon::now()->startOfWeek();
                $end = Carbon::now()->endOfWeek();
                break;
            case 'month':
            case 'monthly':
                $start = Carbon::now()->startOfMonth();
                $end = Carbon::now()->endOfMonth();
                break;
            case 'annual':
            case 'yearly':
                $start = Carbon::now()->startOfYear();
                $end = Carbon::now()->endOfYear();
                break;
            case 'custom':
                $start = $startDate ? Carbon::parse($startDate) : Carbon::today();
                $end = $endDate ? Carbon::parse($endDate) : Carbon::today();
                break;
            default:
                $start = Carbon::today();
                $end = Carbon::today();
        }

        return [
            'start' => $start->format('Y-m-d'),
            'end' => $end->format('Y-m-d'),
            'start_carbon' => $start,
            'end_carbon' => $end,
        ];
    }
}
