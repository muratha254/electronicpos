<?php

namespace App\Services;

class NetEarningsReportService
{
    /**
     * @return array{
     *     sales: array{rows: \Illuminate\Support\Collection, totals: array{qty_sold: float, total_profit: float}},
     *     expenses: array{rows: \Illuminate\Support\Collection, totals: array{count: int, amount: float}},
     *     totals: array{sales_profit: float, expenses: float, net_earnings: float}
     * }
     */
    public function build(string $startDate, string $endDate): array
    {
        $sales = app(SalesItemProfitReport::class)->build($startDate, $endDate);
        $expenses = app(ExpenseReportService::class)->build($startDate, $endDate);

        $salesProfit = (float) $sales['totals']['total_profit'];
        $totalExpenses = (float) $expenses['totals']['amount'];

        return [
            'sales' => $sales,
            'expenses' => $expenses,
            'totals' => [
                'sales_profit' => $salesProfit,
                'expenses' => $totalExpenses,
                'net_earnings' => $salesProfit - $totalExpenses,
            ],
        ];
    }
}
