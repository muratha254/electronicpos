<?php

namespace App\Services;

use App\Models\Shop;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SalesItemProfitReport
{
    /**
     * @return array{rows: Collection, totals: array{qty_sold: float, total_profit: float, total_sales: float, cash_sales: float, mpesa_sales: float}}
     */
    public function build(string $startDate, string $endDate, ?int $shopId = null): array
    {
        if (Schema::hasColumn('produk', 'harga_beli') && Schema::hasColumn('produk', 'last_purchase_price_per_pack')) {
            $buyPriceSql = 'COALESCE(NULLIF(produk.harga_beli, 0), NULLIF(produk.last_purchase_price_per_pack, 0), 0)';
        } elseif (Schema::hasColumn('produk', 'harga_beli')) {
            $buyPriceSql = 'COALESCE(NULLIF(produk.harga_beli, 0), 0)';
        } elseif (Schema::hasColumn('produk', 'last_purchase_price_per_pack')) {
            $buyPriceSql = 'COALESCE(NULLIF(produk.last_purchase_price_per_pack, 0), 0)';
        } else {
            $buyPriceSql = '0';
        }

        $query = DB::table('penjualan_detail')
            ->join('penjualan', 'penjualan_detail.id_penjualan', '=', 'penjualan.id_penjualan')
            ->join('produk', 'penjualan_detail.id_produk', '=', 'produk.id_produk');

        $this->applyReportScope($query, $startDate, $endDate, $shopId);

        $rows = $query
            ->select(
                'produk.id_produk',
                'produk.nama_produk',
                DB::raw('SUM(penjualan_detail.jumlah) as qty_sold'),
                DB::raw("MAX({$buyPriceSql}) as buying_price"),
                DB::raw('CASE WHEN SUM(penjualan_detail.jumlah) > 0 THEN SUM(penjualan_detail.subtotal) / SUM(penjualan_detail.jumlah) ELSE 0 END as selling_price'),
                DB::raw('SUM(penjualan_detail.subtotal) as revenue')
            )
            ->groupBy('produk.id_produk', 'produk.nama_produk')
            ->orderBy('produk.nama_produk')
            ->get()
            ->map(function ($row) {
                $qty = (float) $row->qty_sold;
                $bp = (float) $row->buying_price;
                $sp = (float) $row->selling_price;
                $profitPerUnit = $sp - $bp;
                $totalProfit = (float) $row->revenue - ($qty * $bp);

                return [
                    'item_name' => (string) $row->nama_produk,
                    'qty_sold' => $qty,
                    'buying_price' => $bp,
                    'selling_price' => $sp,
                    'profit_per_unit' => $profitPerUnit,
                    'total_profit' => $totalProfit,
                ];
            })
            ->values();

        $paymentTotals = $this->paymentTotals($startDate, $endDate, $shopId);

        return [
            'rows' => $rows,
            'totals' => [
                'qty_sold' => (float) $rows->sum('qty_sold'),
                'total_profit' => (float) $rows->sum('total_profit'),
                'total_sales' => $paymentTotals['total_sales'],
                'cash_sales' => $paymentTotals['cash_sales'],
                'mpesa_sales' => $paymentTotals['mpesa_sales'],
            ],
        ];
    }

    /**
     * Net sales by payment method for the report period (matches Sales List logic).
     *
     * @return array{total_sales: float, cash_sales: float, mpesa_sales: float}
     */
    public function paymentTotals(string $startDate, string $endDate, ?int $shopId = null): array
    {
        $query = DB::table('penjualan_detail')
            ->join('penjualan', 'penjualan_detail.id_penjualan', '=', 'penjualan.id_penjualan');

        if (Schema::hasTable('penjualan_returns') && Schema::hasColumn('penjualan_returns', 'loss_amount')) {
            $lossSub = DB::table('penjualan_returns')
                ->select('id_penjualan_detail', DB::raw('SUM(loss_amount) as return_loss_sum'))
                ->groupBy('id_penjualan_detail');
            if (Schema::hasColumn('penjualan_returns', 'status')) {
                $lossSub->where('penjualan_returns.status', 'approved');
            }
            $query->leftJoinSub($lossSub, 'pr_loss', function ($join) {
                $join->on('penjualan_detail.id_penjualan_detail', '=', 'pr_loss.id_penjualan_detail');
            });
        }

        $this->applyReportScope($query, $startDate, $endDate, $shopId);

        $netSql = $this->netRevenueSql();
        $totalSales = (float) $query->clone()->sum(DB::raw($netSql));

        $cashSales = 0.0;
        $mpesaSales = 0.0;

        if (Schema::hasColumn('penjualan', 'payment_method')) {
            $cashCase = '(LOWER(TRIM(COALESCE(penjualan.payment_method, \'\'))) IN (\'cash\', \'\')'
                . ' OR penjualan.payment_method IS NULL) AND LOWER(TRIM(COALESCE(penjualan.payment_method, \'\'))) <> \'split\'';
            $mpesaCase = 'LOWER(REPLACE(TRIM(COALESCE(penjualan.payment_method, \'\')), \'-\', \'\')) LIKE \'%mpesa%\'';
            $splitCase = 'LOWER(TRIM(COALESCE(penjualan.payment_method, \'\'))) = \'split\'';
            $hasPaymentBreakdown = Schema::hasColumn('penjualan', 'payment_breakdown');

            $cashExpr = $netSql;
            $mpesaExpr = $netSql;
            if ($hasPaymentBreakdown) {
                $splitTotalExpr = 'NULLIF(COALESCE(CAST(JSON_UNQUOTE(JSON_EXTRACT(penjualan.payment_breakdown, \'$.total\')) AS DECIMAL(18,2)), penjualan.bayar, 0), 0)';
                $splitCashExpr = 'COALESCE(CAST(JSON_UNQUOTE(JSON_EXTRACT(penjualan.payment_breakdown, \'$.cash\')) AS DECIMAL(18,2)), 0)';
                $splitMpesaExpr = 'COALESCE(CAST(JSON_UNQUOTE(JSON_EXTRACT(penjualan.payment_breakdown, \'$.mpesa\')) AS DECIMAL(18,2)), 0)';
                $cashExpr = 'CASE WHEN ' . $splitCase . ' THEN (' . $netSql . ' * (' . $splitCashExpr . ' / ' . $splitTotalExpr . ')) ELSE ' . $netSql . ' END';
                $mpesaExpr = 'CASE WHEN ' . $splitCase . ' THEN (' . $netSql . ' * (' . $splitMpesaExpr . ' / ' . $splitTotalExpr . ')) ELSE ' . $netSql . ' END';
            }

            $cashSales = (float) $query->clone()->sum(DB::raw(
                'CASE '
                . 'WHEN ' . $cashCase . ' OR (' . $splitCase . ' AND ' . ($hasPaymentBreakdown ? '1=1' : '1=0') . ') THEN ' . $cashExpr . ' '
                . 'ELSE 0 END'
            ));
            $mpesaSales = (float) $query->clone()->sum(DB::raw(
                'CASE '
                . 'WHEN (' . $mpesaCase . ' AND NOT (' . $cashCase . ')) OR (' . $splitCase . ' AND ' . ($hasPaymentBreakdown ? '1=1' : '1=0') . ') THEN ' . $mpesaExpr . ' '
                . 'ELSE 0 END'
            ));
        } else {
            $cashSales = $totalSales;
        }

        return [
            'total_sales' => $totalSales,
            'cash_sales' => $cashSales,
            'mpesa_sales' => $mpesaSales,
        ];
    }

    private function applyReportScope($query, string $startDate, string $endDate, ?int $shopId = null): void
    {
        $query->whereDate('penjualan.saledate', '>=', $startDate)
            ->whereDate('penjualan.saledate', '<=', $endDate);

        if (Schema::hasColumn('penjualan', 'status')) {
            $query->where(function ($q) {
                $q->whereNull('penjualan.status')->orWhere('penjualan.status', 'completed');
            });
        }

        if (Schema::hasColumn('penjualan', 'sale_type')) {
            $query->where(function ($q) {
                $q->where('penjualan.sale_type', 'normal')->orWhereNull('penjualan.sale_type');
            });
        }

        if ($shopId !== null && $shopId > 0 && Schema::hasColumn('penjualan', 'shop_id')) {
            $query->where('penjualan.shop_id', $shopId);
        } else {
            $shopScopeIds = Shop::penjualanShopScopeIdsForSession();
            if (count($shopScopeIds) === 1) {
                $query->where('penjualan.shop_id', $shopScopeIds[0]);
            } elseif (count($shopScopeIds) > 1) {
                $query->whereIn('penjualan.shop_id', $shopScopeIds);
            }
        }
    }

    private function netRevenueSql(): string
    {
        if (Schema::hasTable('penjualan_returns') && Schema::hasColumn('penjualan_returns', 'loss_amount')) {
            return '(penjualan_detail.subtotal - COALESCE(pr_loss.return_loss_sum, 0))';
        }

        return 'penjualan_detail.subtotal';
    }

    public function periodRange(string $period, ?string $startDate = null, ?string $endDate = null): array
    {
        switch ($period) {
            case 'today':
                $start = Carbon::today();
                $end = Carbon::today();
                break;
            case 'week':
                $start = Carbon::now()->startOfWeek();
                $end = Carbon::now()->endOfWeek();
                break;
            case 'month':
                $start = Carbon::now()->startOfMonth();
                $end = Carbon::now()->endOfMonth();
                break;
            case 'annual':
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
