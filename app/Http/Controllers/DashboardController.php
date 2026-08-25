<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Member;
use App\Models\Pembelian;
use App\Models\PembelianDetail;
use App\Models\Pengeluaran;
use App\Models\Penjualan;
use App\Models\PenjualanDetail;
use App\Models\Produk;
use App\Models\Shop;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $shopId = session('current_shop_id');
        $penjualanShopScopeIds = Shop::penjualanShopScopeIdsForSession();

        $kategori = Kategori::forCurrentShop()->count();
        $produk = Produk::forCurrentShop()->count();
        $supplier = Supplier::forCurrentShop()->count();
        $member = Member::count(); // Member uses branch global scope (BelongsToBranch)
        $penjualan = Penjualan::forCurrentShop()->sum('diterima');
        $pengeluaran = Pengeluaran::sum('nominal'); // Pengeluaran uses branch global scope (BelongsToBranch)
        $pembelian = Pembelian::forCurrentShop()->sum('bayar');

        $outOfStockCount = Produk::forCurrentShop()->where('stok', '<=', 0)->count();
        $outOfStockCols = ['id_produk', 'nama_produk', 'stok'];
        if (Schema::hasColumn('produk', 'shop_id')) {
            $outOfStockCols[] = 'shop_id';
        }
        $outOfStockQuery = Produk::forCurrentShop()
            ->where('stok', '<=', 0)
            ->orderBy('nama_produk')
            ->limit(10);
        if (Schema::hasColumn('produk', 'shop_id')) {
            $outOfStockQuery->with('shop:id,shop_name');
        }
        $outOfStockProducts = $outOfStockQuery->get($outOfStockCols);

        $tanggal_awal = date('Y-m-01');
        $tanggal_akhir = date('Y-m-d');

        $data_tanggal = array();
        $data_pendapatan = array();

        while (strtotime($tanggal_awal) <= strtotime($tanggal_akhir)) {
            $data_tanggal[] = (int) substr($tanggal_awal, 8, 2);

            $total_penjualan = Penjualan::forCurrentShop()->where('created_at', 'LIKE', "%$tanggal_awal%")->sum('bayar');
            $total_pembelian = Pembelian::forCurrentShop()->where('created_at', 'LIKE', "%$tanggal_awal%")->sum('bayar');
            $total_pengeluaran = Pengeluaran::where('created_at', 'LIKE', "%$tanggal_awal%")->sum('nominal');

            $pendapatan = $total_penjualan - $total_pembelian - $total_pengeluaran;
            $data_pendapatan[] += $pendapatan;

            $tanggal_awal = date('Y-m-d', strtotime("+1 day", strtotime($tanggal_awal)));
        }

        $tanggal_awal = date('Y-m-01');

        // 1. Today's sales & profit
        $todayStart = Carbon::today()->startOfDay();
        $todayEnd = Carbon::today()->endOfDay();
        
        $todaySalesQuery = Penjualan::forCurrentShop()->whereBetween('created_at', [$todayStart, $todayEnd]);
        if (Schema::hasColumn('penjualan', 'status')) {
            $todaySalesQuery->where('status', 'completed');
        }
        if (Schema::hasColumn('penjualan', 'sale_type')) {
            $todaySalesQuery->where(function($q) {
                $q->where('sale_type', 'normal')->orWhereNull('sale_type');
            });
        }
        $todaySales = (clone $todaySalesQuery)->sum('bayar');

        $todayPurchases = Pembelian::forCurrentShop()
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->sum('bayar');
        $todayExpenses = Pengeluaran::whereBetween('created_at', [$todayStart, $todayEnd])
            ->sum('nominal');
        
        // Calculate profit: sales - (cost of goods sold)
        $todaySalesDetails = PenjualanDetail::join('penjualan', 'penjualan_detail.id_penjualan', '=', 'penjualan.id_penjualan')
            ->join('produk', 'penjualan_detail.id_produk', '=', 'produk.id_produk')
            ->whereBetween('penjualan.created_at', [$todayStart, $todayEnd])
            ->when(count($penjualanShopScopeIds) === 1, function ($q) use ($penjualanShopScopeIds) {
                $q->where('penjualan.shop_id', $penjualanShopScopeIds[0]);
            })
            ->when(count($penjualanShopScopeIds) > 1, function ($q) use ($penjualanShopScopeIds) {
                $q->whereIn('penjualan.shop_id', $penjualanShopScopeIds);
            })
            ->where(function($q) {
                if (Schema::hasColumn('penjualan', 'status')) {
                    $q->whereNull('penjualan.status')->orWhere('penjualan.status', 'completed');
                }
            })
            ->select(DB::raw('SUM(penjualan_detail.subtotal) as total_sales, SUM(penjualan_detail.jumlah * produk.harga_beli) as total_cost'))
            ->first();
        
        $todayProfit = ($todaySalesDetails->total_sales ?? 0) - ($todaySalesDetails->total_cost ?? 0);

        $dashboardSalesQuery = Penjualan::forCurrentShop()
            ->when(Schema::hasColumn('penjualan', 'status'), function ($q) {
                $q->where(function ($qq) {
                    $qq->whereNull('status')->orWhere('status', 'completed');
                });
            })
            ->when(Schema::hasColumn('penjualan', 'sale_type'), function ($q) {
                $q->where(function ($qq) {
                    $qq->where('sale_type', 'normal')->orWhereNull('sale_type');
                });
            });

        $dashboardTotalRevenue = (float) (clone $dashboardSalesQuery)->sum('bayar');
        $dashboardTotalOrders = (int) (clone $dashboardSalesQuery)->count();
        $dashboardProductsCount = $produk;
        $dashboardLowStockCount = $outOfStockCount;

        $recentSales = Penjualan::query()
            ->leftJoin('penjualan_detail', 'penjualan.id_penjualan', '=', 'penjualan_detail.id_penjualan')
            ->leftJoin('produk', 'penjualan_detail.id_produk', '=', 'produk.id_produk')
            ->when(count($penjualanShopScopeIds) === 1, function ($q) use ($penjualanShopScopeIds) {
                $q->where('penjualan.shop_id', $penjualanShopScopeIds[0]);
            })
            ->when(count($penjualanShopScopeIds) > 1, function ($q) use ($penjualanShopScopeIds) {
                $q->whereIn('penjualan.shop_id', $penjualanShopScopeIds);
            })
            ->when(Schema::hasColumn('penjualan', 'status'), function ($q) {
                $q->where(function ($qq) {
                    $qq->whereNull('penjualan.status')->orWhere('penjualan.status', 'completed');
                });
            })
            ->when(true, function ($q) {
                $gb = [
                    'penjualan.id_penjualan',
                    'penjualan.saledate',
                    'penjualan.created_at',
                    'penjualan.bayar',
                ];
                $sel = [
                    'penjualan.id_penjualan',
                    'penjualan.saledate',
                    'penjualan.created_at',
                    'penjualan.bayar',
                    DB::raw('COALESCE(SUM(penjualan_detail.jumlah), 0) as total_qty'),
                    DB::raw('COALESCE(MIN(produk.nama_produk), "Unknown Product") as product_name'),
                ];
                if (Schema::hasColumn('penjualan', 'payment_method')) {
                    $sel[] = 'penjualan.payment_method';
                    $gb[] = 'penjualan.payment_method';
                }
                if (Schema::hasColumn('penjualan', 'sales_channel')) {
                    $sel[] = 'penjualan.sales_channel';
                    $gb[] = 'penjualan.sales_channel';
                }
                $q->select($sel)->groupBy($gb);
            })
            ->orderBy('penjualan.created_at', 'desc')
            ->limit(8)
            ->get()
            ->map(function ($sale) {
                $method = trim((string) ($sale->payment_method ?? ''));
                $normalized = strtolower($method);
                if ($normalized === '' || $normalized === 'cash') {
                    $label = 'Cash';
                } elseif (strpos(str_replace('-', '', $normalized), 'mpesa') !== false) {
                    $label = 'M-Pesa';
                } elseif ($normalized === 'card') {
                    $label = 'Card';
                } elseif ($normalized === 'split') {
                    $label = 'Split';
                } else {
                    $label = $method !== '' ? $method : 'Cash';
                }

                $sale->payment_label = $label;
                return $sale;
            });

        // 2. Stock health (low stock / expiring)
        $lowStockProducts = collect();
        if (Schema::hasColumn('produk', 'reorder')) {
            $lowStockProducts = Produk::forCurrentShop()
                ->where('stok', '>', 0)
                ->whereNotNull('reorder')
                ->whereRaw('stok <= reorder')
                ->orderBy('stok', 'asc')
                ->limit(10)
                ->get(['id_produk', 'nama_produk', 'stok', 'reorder']);
        }

        $expiringProducts = collect();
        if (Schema::hasColumn('produk', 'expiry_date')) {
            $expiringProducts = Produk::forCurrentShop()
                ->whereNotNull('expiry_date')
                ->whereBetween('expiry_date', [Carbon::today(), Carbon::today()->addDays(30)])
                ->where('stok', '>', 0)
                ->orderBy('expiry_date', 'asc')
                ->limit(10)
                ->get(['id_produk', 'nama_produk', 'expiry_date', 'stok']);
        }

        // 3. Top 10 selling items (by quantity sold)
        $topSellingItems = PenjualanDetail::join('penjualan', 'penjualan_detail.id_penjualan', '=', 'penjualan.id_penjualan')
            ->join('produk', 'penjualan_detail.id_produk', '=', 'produk.id_produk')
            ->when(count($penjualanShopScopeIds) === 1, function ($q) use ($penjualanShopScopeIds) {
                $q->where('penjualan.shop_id', $penjualanShopScopeIds[0]);
            })
            ->when(count($penjualanShopScopeIds) > 1, function ($q) use ($penjualanShopScopeIds) {
                $q->whereIn('penjualan.shop_id', $penjualanShopScopeIds);
            })
            ->where(function($q) {
                if (Schema::hasColumn('penjualan', 'status')) {
                    $q->whereNull('penjualan.status')->orWhere('penjualan.status', 'completed');
                }
            })
            ->select(
                'produk.id_produk',
                'produk.nama_produk',
                DB::raw('SUM(penjualan_detail.jumlah) as total_sold'),
                DB::raw('SUM(penjualan_detail.subtotal) as total_revenue')
            )
            ->groupBy('produk.id_produk', 'produk.nama_produk')
            ->orderBy('total_sold', 'desc')
            ->limit(10)
            ->get();

        // 4. Outstanding supplier payments
        $outstandingPayments = collect();
        if (Schema::hasColumn('pembelian_detail', 'amount_paid')) {
            $outstandingPayments = PembelianDetail::select(
                    'pembelian.id_supplier',
                    'supplier.nama as supplier_name',
                    DB::raw('SUM(pembelian_detail.subtotal - COALESCE(pembelian_detail.amount_paid, 0)) as outstanding_amount'),
                    DB::raw('COUNT(*) as item_count')
                )
                ->join('pembelian', 'pembelian_detail.id_pembelian', '=', 'pembelian.id_pembelian')
                ->join('supplier', 'pembelian.id_supplier', '=', 'supplier.id_supplier')
                ->whereRaw('pembelian_detail.subtotal - COALESCE(pembelian_detail.amount_paid, 0) > 0')
                ->when($shopId && Schema::hasColumn('pembelian', 'shop_id'), function ($q) use ($shopId) {
                    $q->where('pembelian.shop_id', $shopId);
                })
                ->groupBy('pembelian.id_supplier', 'supplier.nama')
                ->orderBy('outstanding_amount', 'desc')
                ->get();
        }
        
        $totalOutstanding = $outstandingPayments->sum('outstanding_amount');

        // 5. Compliance alerts
        $complianceAlerts = [];
        
        $expiredCount = 0;
        $expiringSoonCount = 0;
        $nearExpiryAndExpiredCount = 0;
        if (Schema::hasColumn('produk', 'expiry_date')) {
            $expiredCount = Produk::forCurrentShop()
                ->whereNotNull('expiry_date')
                ->where('expiry_date', '<', Carbon::today())
                ->where('stok', '>', 0)
                ->count();
            $expiringSoonCount = Produk::forCurrentShop()
                ->whereNotNull('expiry_date')
                ->whereBetween('expiry_date', [Carbon::today(), Carbon::today()->addDays(7)])
                ->where('stok', '>', 0)
                ->count();
            $nearExpiryAndExpiredCount = Produk::whereNotNull('expiry_date')
                ->forCurrentShop()
                ->where('expiry_date', '<=', Carbon::today()->addDays(30))
                ->where('stok', '>', 0)
                ->count();
        }
        if ($expiredCount > 0) {
            $complianceAlerts[] = [
                'type' => 'danger',
                'icon' => 'fa-exclamation-circle',
                'message' => "{$expiredCount} product(s) have expired and are still in stock",
                'link' => route('produk.index')
            ];
        }
        if ($expiringSoonCount > 0) {
            $complianceAlerts[] = [
                'type' => 'warning',
                'icon' => 'fa-clock-o',
                'message' => "{$expiringSoonCount} product(s) expiring within 7 days",
                'link' => route('produk.index')
            ];
        }
        
        // Out of stock products
        if ($outOfStockCount > 0) {
            $complianceAlerts[] = [
                'type' => 'warning',
                'icon' => 'fa-exclamation-triangle',
                'message' => "{$outOfStockCount} product(s) are out of stock",
                'link' => route('produk.index')
            ];
        }

        $shopStockUnitsTotal = (float) Produk::forCurrentShop()->sum('stok');

        if (auth()->user()->level == 1) {
            return view('admin.dashboard', compact(
                'kategori',
                'produk',
                'supplier',
                'member',
                'penjualan',
                'pengeluaran',
                'pembelian',
                'tanggal_awal',
                'tanggal_akhir',
                'data_tanggal',
                'data_pendapatan',
                'outOfStockCount',
                'outOfStockProducts',
                'todaySales',
                'todayProfit',
                'todayPurchases',
                'todayExpenses',
                'lowStockProducts',
                'expiringProducts',
                'topSellingItems',
                'outstandingPayments',
                'totalOutstanding',
                'complianceAlerts',
                'nearExpiryAndExpiredCount',
                'dashboardTotalRevenue',
                'dashboardTotalOrders',
                'dashboardProductsCount',
                'dashboardLowStockCount',
                'recentSales',
                'shopStockUnitsTotal'
            ));
        } else {
            return view('kasir.dashboard');
        }
    }
}
// visit "codeastro" for more projects!