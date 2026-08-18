<?php

namespace App\Http\Controllers;

use App\Http\Requests\MarketplaceImportRequest;
use App\Imports\MarketplaceOrdersExcelImport;
use App\Marketplace\MarketplaceImportResult;
use App\Models\InventoryLog;
use App\Models\MarketplaceOrder;
use App\Models\Setting;
use App\Services\MarketplaceImportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;
use PDF;

class MarketplaceImportController extends Controller
{
    public function index()
    {
        if (! Schema::hasTable('marketplace_orders')) {
            return view('marketplace-import.upload', [
                'migrationMissing' => true,
            ]);
        }

        return view('marketplace-import.upload', [
            'migrationMissing' => false,
        ]);
    }

    public function store(MarketplaceImportRequest $request, MarketplaceImportService $service)
    {
        if (! Schema::hasTable('marketplace_orders')) {
            return redirect()->route('marketplace-import.index')
                ->with('error', 'Run database migrations to enable marketplace import.');
        }

        $marketplaceKey = $request->input('marketplace');
        $result = new MarketplaceImportResult();
        $service->beginImport($result);

        $uploaded = $request->file('file');
        $path = $uploaded->getRealPath() ?: $uploaded->path();

        if ($marketplaceKey === 'kilimall') {
            $service->processKilimallSpreadsheet($path);
        } else {
            Excel::import(new MarketplaceOrdersExcelImport($service, $marketplaceKey), $uploaded);
        }

        return redirect()->route('marketplace-import.index')
            ->with('import_summary', $result->toArray());
    }

    /**
     * Marketplace import rows (same filters for list, totals, and PDF).
     */
    protected function marketplaceSalesFilteredQuery(Request $request)
    {
        $q = MarketplaceOrder::query()
            ->forSessionVendor()
            ->forSessionShop();

        if ($request->filled('marketplace')) {
            $q->where('marketplace_name', $request->marketplace);
        }

        if ($request->filled('q')) {
            $term = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $request->q) . '%';
            $q->where(function ($w) use ($term) {
                $w->where('order_id', 'like', $term)
                    ->orWhere('product_name', 'like', $term)
                    ->orWhere('sku', 'like', $term);
            });
        }

        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $hasOrderDate = Schema::hasColumn('marketplace_orders', 'order_date');

        if ($dateFrom && $dateTo) {
            $start = Carbon::parse($dateFrom)->toDateString();
            $end = Carbon::parse($dateTo)->toDateString();
            if ($start > $end) {
                [$start, $end] = [$end, $start];
            }
            if ($hasOrderDate) {
                $q->whereRaw('COALESCE(order_date, DATE(imported_at)) >= ?', [$start])
                    ->whereRaw('COALESCE(order_date, DATE(imported_at)) <= ?', [$end]);
            } else {
                $q->whereBetween('imported_at', [
                    Carbon::parse($start)->startOfDay(),
                    Carbon::parse($end)->endOfDay(),
                ]);
            }
        } elseif ($dateFrom) {
            $start = Carbon::parse($dateFrom)->toDateString();
            if ($hasOrderDate) {
                $q->whereRaw('COALESCE(order_date, DATE(imported_at)) >= ?', [$start]);
            } else {
                $q->where('imported_at', '>=', Carbon::parse($dateFrom)->startOfDay());
            }
        } elseif ($dateTo) {
            $end = Carbon::parse($dateTo)->toDateString();
            if ($hasOrderDate) {
                $q->whereRaw('COALESCE(order_date, DATE(imported_at)) <= ?', [$end]);
            } else {
                $q->where('imported_at', '<=', Carbon::parse($dateTo)->endOfDay());
            }
        }

        return $q;
    }

    public function salesReport(Request $request)
    {
        if (! Schema::hasTable('marketplace_orders')) {
            return view('marketplace-import.sales-report', [
                'orders' => collect(),
                'migrationMissing' => true,
                'totals' => null,
                'filters' => [],
            ]);
        }

        $base = $this->marketplaceSalesFilteredQuery($request);

        $totalNetIncome = (clone $base)->sum('net_income');
        $totalSales = (clone $base)->sum('total_sales');
        $totalCommission = (clone $base)->sum('commission');
        $rowCount = (clone $base)->count();

        $orders = (clone $base)
            ->with(['product:id_produk,nama_produk,item_code,kode_produk'])
            ->orderByDesc('imported_at')
            ->paginate(40)
            ->withQueryString();

        return view('marketplace-import.sales-report', [
            'orders' => $orders,
            'migrationMissing' => false,
            'totals' => [
                'net_income' => (float) $totalNetIncome,
                'total_sales' => (float) $totalSales,
                'commission' => (float) $totalCommission,
                'row_count' => (int) $rowCount,
            ],
            'filters' => [
                'q' => $request->input('q', ''),
                'marketplace' => $request->input('marketplace', ''),
                'date_from' => $request->input('date_from', ''),
                'date_to' => $request->input('date_to', ''),
            ],
        ]);
    }

    public function salesReportPdf(Request $request)
    {
        if (! Schema::hasTable('marketplace_orders')) {
            abort(404, 'Marketplace orders table not found.');
        }

        $base = $this->marketplaceSalesFilteredQuery($request);

        $totalNetIncome = (float) (clone $base)->sum('net_income');
        $totalSales = (float) (clone $base)->sum('total_sales');
        $totalCommission = (float) (clone $base)->sum('commission');

        $limit = 5000;
        $orders = (clone $base)
            ->with(['product:id_produk,nama_produk,item_code,kode_produk'])
            ->orderByDesc('imported_at')
            ->limit($limit)
            ->get();

        $truncated = (clone $base)->count() > $limit;

        $setting = Schema::hasTable('setting') ? Setting::first() : null;

        $pdf = PDF::loadView('marketplace-import.sales-report-pdf', [
            'orders' => $orders,
            'setting' => $setting,
            'totalNetIncome' => $totalNetIncome,
            'totalSales' => $totalSales,
            'totalCommission' => $totalCommission,
            'filters' => [
                'q' => $request->input('q', ''),
                'marketplace' => $request->input('marketplace', ''),
                'date_from' => $request->input('date_from', ''),
                'date_to' => $request->input('date_to', ''),
            ],
            'truncated' => $truncated,
            'rowLimit' => $limit,
        ]);

        $suffix = date('Y-m-d');
        if ($request->filled('date_from')) {
            $suffix = preg_replace('/[^0-9-]/', '', (string) $request->date_from) . '_' . ($request->filled('date_to') ? preg_replace('/[^0-9-]/', '', (string) $request->date_to) : $suffix);
        }

        return $pdf->stream('marketplace_import_sales_' . $suffix . '.pdf');
    }

    public function inventoryLogs(Request $request)
    {
        if (! Schema::hasTable('inventory_logs')) {
            return view('marketplace-import.inventory-logs', [
                'logs' => collect(),
                'migrationMissing' => true,
            ]);
        }

        $q = InventoryLog::query()
            ->with([
                'product:id_produk,nama_produk',
                'marketplaceOrder:id,order_id,marketplace_name,product_name',
            ])
            ->orderByDesc('created_at');

        $shopId = session('current_shop_id');
        if ($shopId) {
            $q->whereHas('product', function ($p) use ($shopId) {
                $p->where('shop_id', $shopId);
            });
        }

        if ($request->filled('source')) {
            $q->where('source', $request->source);
        }

        if ($request->filled('q')) {
            $term = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $request->q) . '%';
            $q->where(function ($w) use ($term) {
                $w->whereHas('product', function ($p) use ($term) {
                    $p->where('nama_produk', 'like', $term);
                })
                    ->orWhereHas('marketplaceOrder', function ($mo) use ($term) {
                        $mo->where('order_id', 'like', $term);
                    });
            });
        }

        $logs = $q->paginate(50)->withQueryString();

        return view('marketplace-import.inventory-logs', [
            'logs' => $logs,
            'migrationMissing' => false,
            'filters' => [
                'q' => $request->input('q', ''),
                'source' => $request->input('source', ''),
            ],
        ]);
    }
}
