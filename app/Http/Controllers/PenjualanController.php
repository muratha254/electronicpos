<?php

namespace App\Http\Controllers;

use App\Models\Penjualan;
use App\Models\PenjualanDetail;
use App\Models\PenjualanReturn;
use App\Models\MarketplaceSaleItem;
use App\Models\Produk;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Setting;
use App\Models\Account;
use App\Models\DailyCash;
use App\Models\Shop;
use Illuminate\Http\Request;
use PDF;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Yajra\DataTables\Facades\DataTables;
use App\Services\PosSaleReturnService;
use App\Services\SalesItemProfitReport;
use App\Services\CustomerCreditService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;


class PenjualanController extends Controller
{
    private function branchReceiptPrefix(?int $shopId): string
    {
        if (!$shopId) {
            return 'A';
        }

        static $prefixMap = null;

        if ($prefixMap === null) {
            $shops = Shop::orderBy('shop_name')->get(['id', 'shop_name', 'shop_code']);

            // Build clean token per shop (prefer code, fallback name). Keep letters only.
            $tokens = [];
            foreach ($shops as $s) {
                $raw = $s->shop_code ?: $s->shop_name ?: 'A';
                $token = strtoupper(preg_replace('/[^A-Z]/i', '', (string) $raw));
                $tokens[$s->id] = $token !== '' ? $token : 'A';
            }

            // Group by first letter so single-letter prefixes remain possible when unique.
            $groups = [];
            foreach ($tokens as $id => $token) {
                $first = substr($token, 0, 1) ?: 'A';
                $groups[$first][] = ['id' => $id, 'token' => $token];
            }

            $prefixMap = [];
            foreach ($groups as $first => $items) {
                if (count($items) === 1) {
                    $prefixMap[$items[0]['id']] = $first;
                    continue;
                }

                // Collision case: assign shortest readable unique prefixes (MA, MAR, ...).
                usort($items, fn ($a, $b) => strcmp($a['token'], $b['token']));
                $used = [];
                foreach ($items as $it) {
                    $token = $it['token'];
                    $len = min(2, strlen($token));
                    $candidate = substr($token, 0, $len);

                    while (in_array($candidate, $used, true) && $len < strlen($token)) {
                        $len++;
                        $candidate = substr($token, 0, $len);
                    }

                    if (in_array($candidate, $used, true)) {
                        // Rare fallback for identical names/codes.
                        $suffix = 2;
                        $base = $candidate;
                        while (in_array($base . $suffix, $used, true)) {
                            $suffix++;
                        }
                        $candidate = $base . $suffix;
                    }

                    $used[] = $candidate;
                    $prefixMap[$it['id']] = $candidate;
                }
            }
        }

        return $prefixMap[$shopId] ?? 'A';
    }

    private function generateBranchReceiptNo(string $saleType, ?int $shopId): string
    {
        $prefix = $this->branchReceiptPrefix($shopId);

        $last = Penjualan::where('total_item', '>', 0)
            ->where('total_harga', '>', 0)
            ->when($saleType === 'management', fn ($q) => $q->where('sale_type', 'management'))
            ->when($saleType !== 'management', function ($q) {
                $q->where(function ($qq) {
                    if (Schema::hasColumn('penjualan', 'sale_type')) {
                        $qq->where('sale_type', 'normal')->orWhereNull('sale_type');
                    }
                });
            })
            ->when($shopId, fn ($q) => $q->where('shop_id', $shopId));

        if (Schema::hasColumn('penjualan', 'status')) {
            $last->whereIn('status', ['completed', 'suspended']);
        }

        $last = $last->orderBy('id_penjualan', 'desc')->first();

        $newNumber = 1;
        if ($last && $last->receiptno && strpos($last->receiptno, $prefix) === 0) {
            $numPart = substr($last->receiptno, strlen($prefix));
            $lastNumber = intval(preg_replace('/\D+/', '', (string) $numPart));
            $newNumber = $lastNumber + 1;
        }

        // Examples: G001, MA001, MAR001
        return $prefix . str_pad((string) $newNumber, 3, '0', STR_PAD_LEFT);
    }

    public function index(Request $request)
    {
        $u = auth()->user();
        if ($u && ($u->hasRole('admin') || $u->isSuperAdmin())) {
            // Full sales list (admin)
        } elseif ($u && $this->currentUserMayViewMySalesToday()) {
            return redirect()->route('penjualan.my-sales-today');
        } else {
            abort(403, 'Unauthorized. Only administrators can access the Sales List.');
        }

        $query = Penjualan::query();

        if ($request->filled('start_date')) {
            $query->whereDate('saledate', '>=', $request->input('start_date'));
        }

        if ($request->filled('end_date')) {
            $query->whereDate('saledate', '<=', $request->input('end_date'));
        }

        $penjualans = $query->get();

        return view('penjualan.index', compact('penjualans'));
    }

    /**
     * Display management sales list
     */
    public function managementSales(Request $request)
    {
        // Only allow admin and manager roles
        $user = auth()->user();
        if (!$user || (!$user->hasRole('admin') && !$user->hasRole('manager'))) {
            abort(403, 'Unauthorized. Only management can access the Management Sales List.');
        }

        return view('penjualan.management_index');
    }
        
    /**
     * Cashiers / sales staff: today's line items for the logged-in user only.
     */
    protected function currentUserMayViewMySalesToday(): bool
    {
        $u = auth()->user();
        if (!$u) {
            return false;
        }
        if ($u->hasRole('admin') || $u->isSuperAdmin()) {
            return true;
        }
        if (method_exists($u, 'hasModulePermission') && $u->hasModulePermission('sales', 'read')) {
            return true;
        }

        return false;
    }

    /**
     * Admins: unrestricted. Managers: sales in current branch session. Others: own sales only, same branch.
     */
    protected function authorizePosSaleAccess(Penjualan $sale): void
    {
        $user = auth()->user();
        if (!$user) {
            abort(403);
        }
        if ($user->hasRole('admin') || $user->isSuperAdmin()) {
            return;
        }
        if ($user->hasRole('manager')) {
            $ids = Shop::penjualanShopScopeIdsForSession();
            if ($ids !== [] && Schema::hasColumn('penjualan', 'shop_id') && $sale->shop_id
                && !in_array((int) $sale->shop_id, $ids, true)) {
                abort(403, 'This sale belongs to another branch.');
            }

            return;
        }
        if ((int) ($sale->id_user ?? 0) !== (int) $user->id) {
            abort(403, 'You can only access your own sales.');
        }
        $ids = Shop::penjualanShopScopeIdsForSession();
        if ($ids !== [] && Schema::hasColumn('penjualan', 'shop_id') && $sale->shop_id
            && !in_array((int) $sale->shop_id, $ids, true)) {
            abort(403, 'This sale belongs to another branch.');
        }
    }

    protected function myTodaySalesLineQuery(Request $request): \Illuminate\Database\Query\Builder
    {
        $today = now()->toDateString();
        $sub = Request::create('/', 'GET', array_merge($request->query(), [
            'start_date' => $today,
            'end_date' => $today,
            'payment_method' => $request->input('payment_method', 'all'),
        ]));

        $query = $this->salesHistoryBaseQuery($sub);
        $query->where('penjualan.id_user', (int) auth()->id());

        return $query;
    }

    public function cashierTodaySales(Request $request)
    {
        if (!$this->currentUserMayViewMySalesToday()) {
            abort(403, 'You do not have access to this page.');
        }

        return view('penjualan.cashier_today');
    }

    public function cashierTodaySalesData(Request $request)
    {
        if (!$this->currentUserMayViewMySalesToday()) {
            abort(403);
        }

        $query = $this->myTodaySalesLineQuery($request);

        return DataTables::of($query)
            ->addIndexColumn()
            ->editColumn('saledate', function ($row) {
                if (!empty($row->saledate)) {
                    return date('Y-m-d', strtotime($row->saledate));
                }

                return date('Y-m-d', strtotime($row->created_at));
            })
            ->addColumn('payment_method', function ($row) {
                return $this->paymentMethodBadgeFromRow($row);
            })
            ->addColumn('receipt_no', function ($row) {
                $r = trim((string) ($row->receiptno ?? ''));

                return $r !== '' ? e($r) : '—';
            })
            ->addColumn('qty', function ($row) {
                return format_uang($row->jumlah ?? 0);
            })
            ->addColumn('buy_price', function ($row) {
                return 'KSh ' . format_uang($row->harga_beli ?? 0);
            })
            ->addColumn('unit_price', function ($row) {
                return 'KSh ' . format_uang($row->harga_jual ?? 0);
            })
            ->addColumn('line_total', function ($row) {
                $eff = isset($row->effective_line_total) ? (float) $row->effective_line_total : (float) ($row->subtotal ?? 0);

                return '<strong>KSh ' . format_uang($eff) . '</strong>';
            })
            ->addColumn('aksi', function ($row) {
                $idPenjualan = (int) $row->id_penjualan;
                $buttons = '
            <div class="btn-group">
                <button type="button" onclick="showDetail(`' . route('penjualan.show', $idPenjualan) . '`)" class="btn btn-xs btn-primary btn-flat" title="View sale"><i class="fa fa-eye"></i></button>
                <button type="button" onclick="reprintReceipt(`' . route('penjualan.reprint', $idPenjualan) . '`)" class="btn btn-xs btn-info btn-flat" title="Reprint"><i class="fa fa-print"></i></button>
            </div>';

                return $buttons;
            })
            ->filterColumn('nama_produk', function ($query, $keyword) {
                $query->where('produk.nama_produk', 'like', '%' . $keyword . '%');
            })
            ->filterColumn('receipt_no', function ($query, $keyword) {
                $query->where('penjualan.receiptno', 'like', '%' . $keyword . '%');
            })
            ->orderColumn('receipt_no', 'penjualan.receiptno $1')
            ->removeColumn('id_penjualan_detail')
            ->removeColumn('id_penjualan')
            ->removeColumn('jumlah')
            ->removeColumn('harga_jual')
            ->removeColumn('subtotal')
            ->removeColumn('created_at')
            ->removeColumn('sales_channel')
            ->removeColumn('receiptno')
            ->removeColumn('marketplace_order_ref')
            ->removeColumn('channel_order_reference')
            ->removeColumn('return_loss_sum')
            ->removeColumn('effective_line_total')
            ->removeColumn('harga_beli')
            ->removeColumn('line_profit')
            ->rawColumns(['payment_method', 'line_total', 'aksi'])
            ->withQuery('summary', function ($filteredQuery) {
                $agg = clone $filteredQuery;
                $agg->limit = null;
                $agg->offset = null;
                $sumCol = Schema::hasColumn('penjualan_returns', 'loss_amount')
                    ? DB::raw('(penjualan_detail.subtotal - COALESCE(pr_loss.return_loss_sum, 0))')
                    : 'penjualan_detail.subtotal';

                return [
                    'count' => $agg->count(),
                    'total' => (float) $agg->sum($sumCol),
                ];
            })
            ->make(true);
    }

    /**
     * Sales list: one row per line item (product line) for in-store sales history.
     */
    public function data(Request $request)
    {
        if (!auth()->user()->hasRole('admin') && !auth()->user()->isSuperAdmin()) {
            abort(403, 'Only administrators can use the full sales list.');
        }

        $query = $this->salesHistoryBaseQuery($request);

        return DataTables::of($query)
            ->addIndexColumn()
            ->editColumn('saledate', function ($row) {
                if (!empty($row->saledate)) {
                    return date('Y-m-d', strtotime($row->saledate));
                }

                return date('Y-m-d', strtotime($row->created_at));
            })
            ->addColumn('payment_method', function ($row) {
                return $this->paymentMethodBadgeFromRow($row);
            })
            ->addColumn('receipt_no', function ($row) {
                $r = trim((string) ($row->receiptno ?? ''));

                return $r !== '' ? e($r) : '—';
            })
            ->addColumn('qty', function ($row) {
                return format_uang($row->jumlah ?? 0);
            })
            ->addColumn('buy_price', function ($row) {
                return 'KSh ' . format_uang($row->harga_beli ?? 0);
            })
            ->addColumn('unit_price', function ($row) {
                return 'KSh ' . format_uang($row->harga_jual ?? 0);
            })
            ->addColumn('line_total', function ($row) {
                $eff = isset($row->effective_line_total) ? (float) $row->effective_line_total : (float) ($row->subtotal ?? 0);

                return '<strong>KSh ' . format_uang($eff) . '</strong>';
            })
            ->addColumn('line_profit', function ($row) {
                $p = isset($row->line_profit) ? (float) $row->line_profit : 0.0;
                $cls = $p < -0.0001 ? 'text-danger' : ($p > 0.0001 ? 'text-success' : '');

                return '<span class="' . $cls . '" title="Net line total minus cost (qty × product buy price)">KSh ' . format_uang($p) . '</span>';
            })
            ->addColumn('aksi', function ($row) {
                $idPenjualan = (int) $row->id_penjualan;
                $buttons = '
            <div class="btn-group">
                <button type="button" onclick="showDetail(`' . route('penjualan.show', $idPenjualan) . '`)" class="btn btn-xs btn-primary btn-flat" title="View sale"><i class="fa fa-eye"></i></button>
                <button type="button" onclick="reprintReceipt(`' . route('penjualan.reprint', $idPenjualan) . '`)" class="btn btn-xs btn-info btn-flat" title="Reprint"><i class="fa fa-print"></i></button>';

                if (auth()->user()->hasRole('admin')) {
                    $buttons .= '<button type="button" onclick="deleteData(`' . route('penjualan.destroy', $idPenjualan) . '`)" class="btn btn-xs btn-danger btn-flat" title="Delete sale"><i class="fa fa-trash"></i></button>';
                }

                $buttons .= '</div>';

                return $buttons;
            })
            ->filterColumn('nama_produk', function ($query, $keyword) {
                $query->where('produk.nama_produk', 'like', '%' . $keyword . '%');
            })
            ->filterColumn('receipt_no', function ($query, $keyword) {
                $query->where('penjualan.receiptno', 'like', '%' . $keyword . '%');
            })
            ->orderColumn('receipt_no', 'penjualan.receiptno $1')
            ->removeColumn('id_penjualan_detail')
            ->removeColumn('id_penjualan')
            ->removeColumn('jumlah')
            ->removeColumn('harga_jual')
            ->removeColumn('subtotal')
            ->removeColumn('created_at')
            ->removeColumn('sales_channel')
            ->removeColumn('receiptno')
            ->removeColumn('marketplace_order_ref')
            ->removeColumn('channel_order_reference')
            ->removeColumn('return_loss_sum')
            ->removeColumn('effective_line_total')
            ->removeColumn('harga_beli')
            ->rawColumns(['payment_method', 'line_total', 'line_profit', 'aksi'])
            ->withQuery('summary', function ($filteredQuery) {
                $agg = clone $filteredQuery;
                $agg->limit = null;
                $agg->offset = null;

                $sumCol = Schema::hasColumn('penjualan_returns', 'loss_amount')
                    ? DB::raw('(penjualan_detail.subtotal - COALESCE(pr_loss.return_loss_sum, 0))')
                    : 'penjualan_detail.subtotal';

                $profitExpr = DB::raw('(' . $this->salesHistoryLineProfitSql() . ')');

                $paidCash = 0.0;
                $paidMpesa = 0.0;
                $paidCard = 0.0;
                if (Schema::hasColumn('penjualan', 'payment_method')) {
                    $netSql = $this->salesHistoryNetRevenueSql();
                    $cashCase = '(LOWER(TRIM(COALESCE(penjualan.payment_method, \'\'))) IN (\'cash\', \'\')'
                        . ' OR penjualan.payment_method IS NULL) AND LOWER(TRIM(COALESCE(penjualan.payment_method, \'\'))) <> \'split\'';
                    $mpesaCase = 'LOWER(REPLACE(TRIM(COALESCE(penjualan.payment_method, \'\')), \'-\', \'\')) LIKE \'%mpesa%\'';
                    $cardCase = 'LOWER(TRIM(COALESCE(penjualan.payment_method, \'\'))) = \'card\'';
                    $splitCase = 'LOWER(TRIM(COALESCE(penjualan.payment_method, \'\'))) = \'split\'';
                    $hasPaymentBreakdown = Schema::hasColumn('penjualan', 'payment_breakdown');

                    $cashExpr = $netSql;
                    $mpesaExpr = $netSql;
                    $cardExpr = $netSql;
                    if ($hasPaymentBreakdown) {
                        $splitTotalExpr = 'NULLIF(COALESCE(CAST(JSON_UNQUOTE(JSON_EXTRACT(penjualan.payment_breakdown, \'$.total\')) AS DECIMAL(18,2)), penjualan.bayar, 0), 0)';
                        $splitCashExpr = 'COALESCE(CAST(JSON_UNQUOTE(JSON_EXTRACT(penjualan.payment_breakdown, \'$.cash\')) AS DECIMAL(18,2)), 0)';
                        $splitMpesaExpr = 'COALESCE(CAST(JSON_UNQUOTE(JSON_EXTRACT(penjualan.payment_breakdown, \'$.mpesa\')) AS DECIMAL(18,2)), 0)';
                        $splitCardExpr = 'COALESCE(CAST(JSON_UNQUOTE(JSON_EXTRACT(penjualan.payment_breakdown, \'$.card\')) AS DECIMAL(18,2)), 0)';
                        $cashExpr = 'CASE WHEN ' . $splitCase . ' THEN (' . $netSql . ' * (' . $splitCashExpr . ' / ' . $splitTotalExpr . ')) ELSE ' . $netSql . ' END';
                        $mpesaExpr = 'CASE WHEN ' . $splitCase . ' THEN (' . $netSql . ' * (' . $splitMpesaExpr . ' / ' . $splitTotalExpr . ')) ELSE ' . $netSql . ' END';
                        $cardExpr = 'CASE WHEN ' . $splitCase . ' THEN (' . $netSql . ' * (' . $splitCardExpr . ' / ' . $splitTotalExpr . ')) ELSE ' . $netSql . ' END';
                    }

                    $paidCash = (float) $agg->clone()->sum(DB::raw(
                        'CASE '
                        . 'WHEN ' . $cashCase . ' OR (' . $splitCase . ' AND ' . ($hasPaymentBreakdown ? '1=1' : '1=0') . ') THEN ' . $cashExpr . ' '
                        . 'ELSE 0 END'
                    ));
                    $paidMpesa = (float) $agg->clone()->sum(DB::raw(
                        'CASE '
                        . 'WHEN (' . $mpesaCase . ' AND NOT (' . $cashCase . ')) OR (' . $splitCase . ' AND ' . ($hasPaymentBreakdown ? '1=1' : '1=0') . ') THEN ' . $mpesaExpr . ' '
                        . 'ELSE 0 END'
                    ));
                    $paidCard = (float) $agg->clone()->sum(DB::raw(
                        'CASE '
                        . 'WHEN ' . $cardCase . ' OR (' . $splitCase . ' AND ' . ($hasPaymentBreakdown ? '1=1' : '1=0') . ') THEN ' . $cardExpr . ' '
                        . 'ELSE 0 END'
                    ));
                }

                return [
                    'count' => $agg->count(),
                    'total' => (float) $agg->sum($sumCol),
                    'profit' => (float) $agg->sum($profitExpr),
                    'paid_cash' => $paidCash,
                    'paid_mpesa' => $paidMpesa,
                    'paid_card' => $paidCard,
                ];
            })
            ->make(true);
    }

    /**
     * SQL: net line revenue after approved return losses (same basis as effective_line_total).
     */
    protected function salesHistoryNetRevenueSql(): string
    {
        if (Schema::hasTable('penjualan_returns') && Schema::hasColumn('penjualan_returns', 'loss_amount')) {
            return '(penjualan_detail.subtotal - COALESCE(pr_loss.return_loss_sum, 0))';
        }

        return 'penjualan_detail.subtotal';
    }

    /**
     * SQL: line COGS using qty × product buy price (matches dashboard; uses current product card cost).
     */
    protected function salesHistoryLineCogsSql(): string
    {
        if (!Schema::hasColumn('produk', 'harga_beli')) {
            return '0';
        }

        $unitCostSql = 'COALESCE(NULLIF(produk.harga_beli, 0), 0)';
        if (Schema::hasColumn('produk', 'last_purchase_price_per_pack')) {
            $unitCostSql = 'COALESCE(NULLIF(produk.harga_beli, 0), NULLIF(produk.last_purchase_price_per_pack, 0), 0)';
        }

        return '(penjualan_detail.jumlah * ' . $unitCostSql . ')';
    }

    /**
     * SQL: estimated profit on the line (net revenue − COGS scaled by net/gross when subtotal &gt; 0).
     */
    protected function salesHistoryLineProfitSql(): string
    {
        $net = $this->salesHistoryNetRevenueSql();
        $cogs = $this->salesHistoryLineCogsSql();

        return 'CASE WHEN penjualan_detail.subtotal > 0.0000001'
            . " THEN {$net} - {$cogs} * ({$net} / penjualan_detail.subtotal)"
            . ' ELSE 0 END';
    }

    /**
     * Base query for sales history (line items): filters only, no ordering from DataTables yet.
     */
    protected function salesHistoryBaseQuery(Request $request)
    {
        $select = [
            'penjualan_detail.id_penjualan_detail',
            'penjualan_detail.id_penjualan',
            'penjualan_detail.jumlah',
            'penjualan_detail.harga_jual',
            'penjualan_detail.subtotal',
            'penjualan.saledate',
            'penjualan.created_at',
            'penjualan.receiptno',
            'penjualan.payment_method',
            'produk.nama_produk as nama_produk',
        ];
        if (Schema::hasColumn('produk', 'harga_beli')) {
            $select[] = 'produk.harga_beli';
        } else {
            $select[] = DB::raw('0 as harga_beli');
        }
        if (Schema::hasColumn('penjualan', 'sales_channel')) {
            $select[] = 'penjualan.sales_channel';
        } else {
            $select[] = DB::raw('NULL as sales_channel');
        }
        if (Schema::hasColumn('penjualan', 'marketplace_order_ref')) {
            $select[] = 'penjualan.marketplace_order_ref';
        } else {
            $select[] = DB::raw('NULL as marketplace_order_ref');
        }
        if (Schema::hasColumn('penjualan_detail', 'channel_order_reference')) {
            $select[] = 'penjualan_detail.channel_order_reference';
        } else {
            $select[] = DB::raw('NULL as channel_order_reference');
        }

        $query = DB::table('penjualan_detail')
            ->join('penjualan', 'penjualan_detail.id_penjualan', '=', 'penjualan.id_penjualan')
            ->join('produk', 'penjualan_detail.id_produk', '=', 'produk.id_produk');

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
            $select[] = DB::raw('COALESCE(pr_loss.return_loss_sum, 0) as return_loss_sum');
            $select[] = DB::raw('(penjualan_detail.subtotal - COALESCE(pr_loss.return_loss_sum, 0)) as effective_line_total');
        } else {
            $select[] = DB::raw('0 as return_loss_sum');
            $select[] = DB::raw('penjualan_detail.subtotal as effective_line_total');
        }

        $select[] = DB::raw($this->salesHistoryLineProfitSql() . ' as line_profit');

        $query->select($select);

        $shopScopeIds = Shop::penjualanShopScopeIdsForSession();
        if (count($shopScopeIds) === 1) {
            $query->where('penjualan.shop_id', $shopScopeIds[0]);
        } elseif (count($shopScopeIds) > 1) {
            $query->whereIn('penjualan.shop_id', $shopScopeIds);
        }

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

        if ($request->filled('start_date')) {
            $query->whereDate('penjualan.saledate', '>=', $request->input('start_date'));
        }

        if ($request->filled('end_date')) {
            $query->whereDate('penjualan.saledate', '<=', $request->input('end_date'));
        }

        $this->applySalesHistoryPaymentFilter($query, $request);

        $query->orderBy('penjualan.created_at', 'desc')
            ->orderBy('penjualan_detail.id_penjualan_detail', 'desc');

        return $query;
    }

    /**
     * Financial totals for sales history exports (same filters as salesHistoryBaseQuery).
     */
    protected function getSalesHistoryFinancialSummary(Request $request): array
    {
        $q = $this->salesHistoryBaseQuery($request);
        $grossSales = (float) $q->clone()->reorder()->sum('penjualan_detail.subtotal');

        $totalLosses = 0.0;
        if (Schema::hasTable('penjualan_returns') && Schema::hasColumn('penjualan_returns', 'loss_amount')) {
            $totalLosses = (float) $q->clone()->reorder()->sum(DB::raw('COALESCE(pr_loss.return_loss_sum, 0)'));
        }

        $lineCount = (int) $q->clone()->reorder()->count();

        $totalCogsScaled = (float) $q->clone()->reorder()->sum(DB::raw(
            'CASE WHEN penjualan_detail.subtotal > 0.0000001'
                . ' THEN (' . $this->salesHistoryLineCogsSql() . ') * ((' . $this->salesHistoryNetRevenueSql() . ') / penjualan_detail.subtotal)'
                . ' ELSE 0 END'
        ));
        $totalEstimatedProfit = (float) $q->clone()->reorder()->sum(DB::raw('(' . $this->salesHistoryLineProfitSql() . ')'));

        return [
            'gross_sales' => $grossSales,
            'total_losses' => $totalLosses,
            'net_profit' => $grossSales - $totalLosses,
            'line_count' => $lineCount,
            'total_cogs_scaled' => $totalCogsScaled,
            'total_estimated_profit' => $totalEstimatedProfit,
        ];
    }

    protected function salesHistoryPeriodLabel(Request $request): string
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        if ($startDate && $endDate) {
            return Carbon::parse($startDate)->format('d/m/Y') . ' – ' . Carbon::parse($endDate)->format('d/m/Y');
        }
        if ($startDate) {
            return 'From ' . Carbon::parse($startDate)->format('d/m/Y');
        }
        if ($endDate) {
            return 'Until ' . Carbon::parse($endDate)->format('d/m/Y');
        }

        return 'All dates';
    }

    protected function paymentLabelFromMethod(?string $method): string
    {
        $normalized = strtolower(trim((string) $method));
        if ($normalized === '' || $normalized === 'cash') {
            return 'Cash';
        }
        if (strpos(str_replace('-', '', $normalized), 'mpesa') !== false) {
            return 'M-Pesa';
        }
        if ($normalized === 'card') {
            return 'Card';
        }
        if ($normalized === 'split') {
            return 'Split';
        }

        return trim((string) $method) !== '' ? trim((string) $method) : 'Cash';
    }

    protected function paymentMethodBadgeFromRow(object $row): string
    {
        $label = $this->paymentLabelFromMethod($row->payment_method ?? null);
        $classMap = [
            'Cash' => 'sales-pay-badge-cash',
            'M-Pesa' => 'sales-pay-badge-mpesa',
            'Card' => 'sales-pay-badge-card',
            'Split' => 'sales-pay-badge-split',
        ];
        $cls = 'sales-pay-badge ' . ($classMap[$label] ?? 'sales-pay-badge-cash');

        return '<span class="' . $cls . '">' . e($label) . '</span>';
    }

    protected function paymentLabelFromSalesHistoryRow(object $row): string
    {
        return $this->paymentLabelFromMethod($row->payment_method ?? null);
    }

    protected function applySalesHistoryPaymentFilter($query, Request $request): void
    {
        if (!Schema::hasColumn('penjualan', 'payment_method')) {
            return;
        }

        $payment = strtolower(trim((string) $request->input('payment_method', 'all')));
        if ($payment === '' || $payment === 'all') {
            return;
        }

        if ($payment === 'cash') {
            $query->where(function ($q) {
                $q->whereNull('penjualan.payment_method')
                    ->orWhereRaw("LOWER(TRIM(COALESCE(penjualan.payment_method, ''))) IN ('', 'cash')");
            });
        } elseif ($payment === 'mpesa') {
            $query->whereRaw("LOWER(REPLACE(TRIM(COALESCE(penjualan.payment_method, '')), '-', '')) LIKE '%mpesa%'");
        } elseif ($payment === 'card') {
            $query->whereRaw("LOWER(TRIM(COALESCE(penjualan.payment_method, ''))) = 'card'");
        } elseif ($payment === 'split') {
            $query->whereRaw("LOWER(TRIM(COALESCE(penjualan.payment_method, ''))) = 'split'");
        }
    }

    protected function salesHistoryPaymentFilterLabel(Request $request): string
    {
        switch (strtolower(trim((string) $request->input('payment_method', 'all')))) {
            case 'cash':
                return 'Cash';
            case 'mpesa':
                return 'M-Pesa';
            case 'card':
                return 'Card';
            case 'split':
                return 'Split';
            default:
                return 'All payment methods';
        }
    }

    protected function platformLabelFromSalesHistoryRow(object $row): string
    {
        return $this->paymentLabelFromSalesHistoryRow($row);
    }

    /**
     * Export sales history as a balance-sheet–style PDF (sales, losses, net profit).
     */
    public function exportSalesHistorySummaryPdf(Request $request)
    {
        if (!auth()->user()->hasRole('admin')) {
            abort(403, 'Unauthorized. Only administrators can export the Sales List.');
        }

        $summary = $this->getSalesHistoryFinancialSummary($request);
        $periodLabel = $this->salesHistoryPeriodLabel($request);
        $paymentLabel = $this->salesHistoryPaymentFilterLabel($request);
        $setting = Setting::first();

        $lineLimit = 500;
        $linesQuery = $this->salesHistoryBaseQuery($request)->reorder()
            ->orderBy('penjualan.saledate', 'desc')
            ->orderBy('penjualan_detail.id_penjualan_detail', 'desc');
        $lines = $linesQuery->limit($lineLimit + 1)->get();
        $linesTruncated = $lines->count() > $lineLimit;
        $lines = $lines->take($lineLimit);

        $pdf = PDF::loadView('penjualan.sales_history_summary_pdf', [
            'summary' => $summary,
            'periodLabel' => $periodLabel,
            'paymentLabel' => $paymentLabel,
            'setting' => $setting,
            'lines' => $lines,
            'linesTruncated' => $linesTruncated,
            'lineLimit' => $lineLimit,
        ]);

        $pdf->setPaper('a4', 'portrait');

        $filename = 'sales_history_summary_' . date('Y-m-d') . '.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Export sales history summary + line detail to Excel.
     */
    public function exportSalesHistorySummaryExcel(Request $request)
    {
        if (!auth()->user()->hasRole('admin')) {
            abort(403, 'Unauthorized. Only administrators can export the Sales List.');
        }

        $summary = $this->getSalesHistoryFinancialSummary($request);
        $periodLabel = $this->salesHistoryPeriodLabel($request);
        $paymentLabel = $this->salesHistoryPaymentFilterLabel($request);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Summary');

        $sheet->setCellValue('A1', 'Sales history — income statement');
        $sheet->mergeCells('A1:D1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('A2', 'Period: ' . $periodLabel . '  |  Payment: ' . $paymentLabel);
        $sheet->mergeCells('A2:D2');
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $row = 4;
        $sheet->setCellValue('A' . $row, 'Description');
        $sheet->setCellValue('B' . $row, 'Amount (KSh)');
        $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);
        $sheet->getStyle('A' . $row . ':B' . $row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $row++;

        $sheet->setCellValue('A' . $row, 'Gross sales (line subtotals)');
        $sheet->setCellValue('B' . $row, number_format($summary['gross_sales'], 2, '.', ''));
        $sheet->getStyle('A' . $row . ':B' . $row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $row++;

        $sheet->setCellValue('A' . $row, 'Less: approved returns (value of returned goods)');
        $sheet->setCellValue('B' . $row, number_format(-1 * $summary['total_losses'], 2, '.', ''));
        $sheet->getStyle('A' . $row . ':B' . $row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $row++;

        $sheet->setCellValue('A' . $row, 'Net sales after returns');
        $sheet->setCellValue('B' . $row, number_format($summary['net_profit'], 2, '.', ''));
        $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);
        $sheet->getStyle('A' . $row . ':B' . $row)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE8E8E8');
        $sheet->getStyle('A' . $row . ':B' . $row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $row++;

        $sheet->setCellValue('A' . $row, 'Estimated COGS (qty × buy price, scaled for returns)');
        $sheet->setCellValue('B' . $row, number_format(-1 * ($summary['total_cogs_scaled'] ?? 0), 2, '.', ''));
        $sheet->getStyle('A' . $row . ':B' . $row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $row++;

        $sheet->setCellValue('A' . $row, 'Estimated gross profit (net sales − COGS)');
        $sheet->setCellValue('B' . $row, number_format($summary['total_estimated_profit'] ?? 0, 2, '.', ''));
        $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);
        $sheet->getStyle('A' . $row . ':B' . $row)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE8E8E8');
        $sheet->getStyle('A' . $row . ':B' . $row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $row += 2;

        $sheet->setCellValue('A' . $row, 'Line items in scope: ' . $summary['line_count']);
        $sheet->mergeCells('A' . $row . ':D' . $row);

        foreach (range('A', 'D') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $detailSheet = $spreadsheet->createSheet();
        $detailSheet->setTitle('Line items');

        $headers = ['Date', 'Receipt', 'Product', 'Payment', 'Qty', 'Unit price', 'Gross line', 'Return adj.', 'Net line', 'Est. profit'];
        $dr = 1;
        $hCols = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J'];
        foreach ($headers as $i => $h) {
            $detailSheet->setCellValue($hCols[$i] . $dr, $h);
        }
        $detailSheet->getStyle('A1:J1')->getFont()->setBold(true);
        $detailSheet->getStyle('A1:J1')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $dr++;

        $detailLimit = 10000;
        $detailQuery = $this->salesHistoryBaseQuery($request)->reorder()
            ->orderBy('penjualan.saledate', 'desc')
            ->orderBy('penjualan_detail.id_penjualan_detail', 'desc');
        $detailRows = $detailQuery->limit($detailLimit + 1)->get();
        $detailTruncated = $detailRows->count() > $detailLimit;
        $detailRows = $detailRows->take($detailLimit);

        foreach ($detailRows as $line) {
            $dateStr = !empty($line->saledate)
                ? date('Y-m-d', strtotime($line->saledate))
                : date('Y-m-d', strtotime($line->created_at));
            $loss = isset($line->return_loss_sum) ? (float) $line->return_loss_sum : 0.0;
            $gross = (float) ($line->subtotal ?? 0);
            $net = isset($line->effective_line_total) ? (float) $line->effective_line_total : $gross;
            $profit = isset($line->line_profit) ? (float) $line->line_profit : 0.0;

            $detailSheet->setCellValue('A' . $dr, $dateStr);
            $detailSheet->setCellValue('B' . $dr, $line->receiptno ?? '');
            $detailSheet->setCellValue('C' . $dr, $line->nama_produk ?? '');
            $detailSheet->setCellValue('D' . $dr, $this->paymentLabelFromSalesHistoryRow($line));
            $detailSheet->setCellValue('E' . $dr, (float) ($line->jumlah ?? 0));
            $detailSheet->setCellValue('F' . $dr, (float) ($line->harga_jual ?? 0));
            $detailSheet->setCellValue('G' . $dr, $gross);
            $detailSheet->setCellValue('H' . $dr, $loss);
            $detailSheet->setCellValue('I' . $dr, $net);
            $detailSheet->setCellValue('J' . $dr, $profit);
            foreach (range('A', 'J') as $col) {
                $detailSheet->getStyle($col . $dr)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            }
            $dr++;
        }

        if ($detailTruncated) {
            $detailSheet->setCellValue('A' . $dr, 'Note: export limited to first ' . $detailLimit . ' lines.');
            $detailSheet->mergeCells('A' . $dr . ':J' . $dr);
            $dr++;
        }

        foreach (range('A', 'J') as $col) {
            $detailSheet->getColumnDimension($col)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);

        $writer = new Xlsx($spreadsheet);
        $fileName = 'sales_history_summary_' . date('Y-m-d_His') . '.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Get management sales data for DataTables
     */
    public function managementSalesData(Request $request)
    {
        $query = Penjualan::with('member')
            ->where('sale_type', 'management')
            ->orderBy('id_penjualan', 'desc');
        
        // Only filter by status if the column exists
        if (Schema::hasColumn('penjualan', 'status')) {
            $query->where('status', 'completed'); // Only show completed sales
        }

        // Date Filtering
        if ($request->filled('start_date')) {
            $query->whereDate('saledate', '>=', $request->input('start_date'));
        }

        if ($request->filled('end_date')) {
            $query->whereDate('saledate', '<=', $request->input('end_date'));
        }

        $penjualan = $query->get();

        return datatables()
            ->of($penjualan)
            ->addIndexColumn()
            ->addColumn('total_item', function ($penjualan) {
                return format_uang($penjualan->total_item);
            })
            ->addColumn('total_harga', function ($penjualan) {
                return 'Ksh ' . format_uang($penjualan->total_harga);
            })
            ->addColumn('bayar', function ($penjualan) {
                return 'Ksh ' . format_uang($penjualan->bayar);
            })
            ->addColumn('saledate', function ($penjualan) {
                return $penjualan->saledate ? date('Y-m-d', strtotime($penjualan->saledate)) : tanggal_indonesia($penjualan->created_at, false);
            })
            ->addColumn('tanggal', function ($penjualan) {
                return tanggal_indonesia($penjualan->created_at, false);
            })
            ->addColumn('kode_member', function ($penjualan) {
                $member = $penjualan->member->kode_member ?? '';
                return '<span class="label label-success">' . $member . '</span>';
            })
            ->editColumn('diskon', function ($penjualan) {
                return $penjualan->diskon . '%';
            })
            ->editColumn('kasir', function ($penjualan) {
                return $penjualan->user->name ?? '';
            })
            ->addColumn('payment_method', function ($penjualan) {
                $method = $penjualan->payment_method ?? 'Cash';
                // Add badge styling based on payment method
                $badgeClass = 'label-default';
                if ($method === 'Mpesa') {
                    $badgeClass = 'label-success';
                } elseif ($method === 'Card') {
                    $badgeClass = 'label-info';
                } elseif ($method === 'Cash') {
                    $badgeClass = 'label-primary';
                }
                return '<span class="label ' . $badgeClass . '">' . $method . '</span>';
            })
            ->addColumn('sale_type_badge', function ($penjualan) {
                return '<span class="label label-warning"><i class="fa fa-gift"></i> Management Sale</span>';
            })
            ->addColumn('aksi', function ($penjualan) {
                $buttons = '
                <div class="btn-group">
                    <button onclick="showDetail(`' . route('penjualan.show', $penjualan->id_penjualan) . '`)" class="btn btn-xs btn-primary btn-flat" title="View Details"><i class="fa fa-eye"></i></button>
                    <button onclick="reprintReceipt(`' . route('penjualan.reprint', $penjualan->id_penjualan) . '`)" class="btn btn-xs btn-info btn-flat" title="Reprint Receipt"><i class="fa fa-print"></i></button>';
                
                // Only show delete button for admins
                if (auth()->user()->hasRole('admin')) {
                    $buttons .= '<button onclick="deleteData(`' . route('penjualan.destroy', $penjualan->id_penjualan) . '`)" class="btn btn-xs btn-danger btn-flat" title="Delete"><i class="fa fa-trash"></i></button>';
                }
                
                $buttons .= '</div>';
                return $buttons;
            })
            ->rawColumns(['aksi', 'kode_member', 'payment_method', 'sale_type_badge'])
            ->make(true);
    }

    /**
     * Export management sales report as PDF
     */
    public function exportManagementSalesPdf(Request $request)
    {
        $user = auth()->user();
        if (!$user || (!$user->hasRole('admin') && !$user->hasRole('manager'))) {
            abort(403, 'Unauthorized. Only management can access the Management Sales List.');
        }

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        // Query management sales
        $query = Penjualan::with(['member', 'user'])
            ->where('sale_type', 'management')
            ->orderBy('saledate', 'asc')
            ->orderBy('created_at', 'asc');

        // Only filter by status if the column exists
        if (Schema::hasColumn('penjualan', 'status')) {
            $query->where('status', 'completed');
        }

        // Date Filtering
        if ($startDate) {
            $query->whereDate('saledate', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('saledate', '<=', $endDate);
        }

        $sales = $query->get();

        // Calculate totals
        $totalQuantity = $sales->sum('total_item');
        $totalAmount = $sales->sum('bayar');
        $totalDiscount = $sales->sum(function($sale) {
            return floatval($sale->total_harga) * (floatval($sale->diskon) / 100);
        });

        // Format dates for display
        $periodLabel = 'All Time';
        if ($startDate && $endDate) {
            $periodLabel = Carbon::parse($startDate)->format('d/m/Y') . ' - ' . Carbon::parse($endDate)->format('d/m/Y');
        } elseif ($startDate) {
            $periodLabel = 'From ' . Carbon::parse($startDate)->format('d/m/Y');
        } elseif ($endDate) {
            $periodLabel = 'Until ' . Carbon::parse($endDate)->format('d/m/Y');
        }

        $setting = Setting::first();

        $pdf = PDF::loadView('penjualan.management_sales_pdf', compact(
            'sales',
            'totalQuantity',
            'totalAmount',
            'totalDiscount',
            'periodLabel',
            'startDate',
            'endDate',
            'setting'
        ));

        $pdf->setPaper('a4', 'landscape');
        
        $filename = 'management_sales_report_' . date('Y-m-d') . '.pdf';
        
        return $pdf->stream($filename);
    }

    public function create()
    {
        // Check if day is opened
        if (!DailyCash::isTodayOpened()) {
            return redirect()->route('daily-cash.open-form')
                ->withErrors(['error' => 'Cash on Hand must be entered before sales can be recorded.']);
        }

        // Check if day is closed
        if (DailyCash::isTodayClosed()) {
            return redirect()->route('dashboard')
                ->withErrors(['error' => 'Today has already been closed. Please open a new day.']);
        }

        // Clean up incomplete sales from previous sessions (sales with no items or total = 0)
        $this->cleanupIncompleteSales();

        $shopId = Shop::effectivePosShopId();
        if (Schema::hasColumn('shops', 'is_main_warehouse') && Schema::hasColumn('penjualan', 'shop_id') && !$shopId) {
            return redirect()->route('dashboard')
                ->withErrors(['error' => 'POS needs a retail location. Add a shop that is not the main warehouse, or turn off main warehouse on your selling branch.']);
        }

        $receiptNo = $this->generateBranchReceiptNo('normal', $shopId);

        $penjualan = new Penjualan();
        $penjualan->total_item = 0;
        $penjualan->total_harga = 0;
        $penjualan->diskon = 0;
        $penjualan->bayar = 0;
        $penjualan->diterima = 0;
        $penjualan->receiptno = $receiptNo;
        $penjualan->saledate = Carbon::now()->toDateString();
        $penjualan->id_user = auth()->id();
        $penjualan->sale_type = 'normal';
        if ($shopId) {
            $penjualan->shop_id = $shopId;
        }
        
        // Set status if column exists
        if (Schema::hasColumn('penjualan', 'status')) {
            $penjualan->status = 'active';
        }
        if (Schema::hasColumn('penjualan', 'sales_channel')) {
            $penjualan->sales_channel = 'direct';
        }
        $this->assignDefaultCustomer($penjualan);
        $penjualan->save();

        session(['id_penjualan' => $penjualan->id_penjualan]);
        return redirect()->route('transaksi.index');
    }

    /**
     * Create a management sale (for gifts, employee purchases, etc.)
     */
    public function createManagement()
    {
        // Only allow admin and manager roles
        $user = auth()->user();
        if (!$user || (!$user->hasRole('admin') && !$user->hasRole('manager'))) {
            abort(403, 'Unauthorized. Only management can create management sales.');
        }

        // Check if day is opened
        if (!DailyCash::isTodayOpened()) {
            return redirect()->route('daily-cash.open-form')
                ->withErrors(['error' => 'Cash on Hand must be entered before sales can be recorded.']);
        }

        // Check if day is closed
        if (DailyCash::isTodayClosed()) {
            return redirect()->route('dashboard')
                ->withErrors(['error' => 'Today has already been closed. Please open a new day.']);
        }

        // Clean up incomplete sales from previous sessions
        $this->cleanupIncompleteSales();

        $shopId = Shop::effectivePosShopId();
        if (Schema::hasColumn('shops', 'is_main_warehouse') && Schema::hasColumn('penjualan', 'shop_id') && !$shopId) {
            return redirect()->route('dashboard')
                ->withErrors(['error' => 'POS needs a retail location. Add a shop that is not the main warehouse, or turn off main warehouse on your selling branch.']);
        }

        $receiptNo = $this->generateBranchReceiptNo('management', $shopId);

        $penjualan = new Penjualan();
        $penjualan->total_item = 0;
        $penjualan->total_harga = 0;
        $penjualan->diskon = 0;
        $penjualan->bayar = 0;
        $penjualan->diterima = 0;
        $penjualan->receiptno = $receiptNo;
        $penjualan->saledate = Carbon::now()->toDateString();
        $penjualan->id_user = auth()->id();
        $penjualan->sale_type = 'management';
        if ($shopId) {
            $penjualan->shop_id = $shopId;
        }
        
        // Set status if column exists
        if (Schema::hasColumn('penjualan', 'status')) {
            $penjualan->status = 'active';
        }
        if (Schema::hasColumn('penjualan', 'sales_channel')) {
            $penjualan->sales_channel = 'direct';
        }
        $this->assignDefaultCustomer($penjualan);
        $penjualan->save();

        session(['id_penjualan' => $penjualan->id_penjualan]);
        return redirect()->route('transaksi.index');
    }

    /**
     * Create a new sale (helper method)
     */
    private function createNewSale()
    {
        $shopId = Shop::effectivePosShopId();
        $receiptNo = $this->generateBranchReceiptNo('normal', $shopId);

        $penjualan = new Penjualan();
        $penjualan->total_item = 0;
        $penjualan->total_harga = 0;
        $penjualan->diskon = 0;
        $penjualan->bayar = 0;
        $penjualan->diterima = 0;
        $penjualan->receiptno = $receiptNo;
        $penjualan->saledate = Carbon::now()->toDateString();
        $penjualan->id_user = auth()->id();
        $penjualan->sale_type = 'normal';
        if ($shopId) {
            $penjualan->shop_id = $shopId;
        }
        
        // Set status if column exists
        if (Schema::hasColumn('penjualan', 'status')) {
            $penjualan->status = 'active';
        }
        if (Schema::hasColumn('penjualan', 'sales_channel')) {
            $penjualan->sales_channel = 'direct';
        }
        $this->assignDefaultCustomer($penjualan);
        $penjualan->save();

        session(['id_penjualan' => $penjualan->id_penjualan]);
        
        return $penjualan;
    }

    /**
     * Clean up incomplete sales (sales with no items or total = 0)
     */
    private function cleanupIncompleteSales()
    {
        $incompleteSales = Penjualan::where(function($query) {
            $query->where('total_item', 0)
                  ->orWhere('total_harga', 0)
                  ->orWhereNull('total_item')
                  ->orWhereNull('total_harga');
        })->get();

        foreach ($incompleteSales as $sale) {
            // Delete all related sale details
            PenjualanDetail::where('id_penjualan', $sale->id_penjualan)->delete();
            // Delete the sale itself
            $sale->delete();
        }
    }

    /**
     * Cleanup incomplete sale via AJAX
     */
    public function cleanupIncompleteSale(Request $request)
    {
        $idPenjualan = session('id_penjualan');
        
        if (!$idPenjualan) {
            return response()->json(['message' => 'No active sale found'], 200);
        }

        $penjualan = Penjualan::find($idPenjualan);
        
        if (!$penjualan) {
            return response()->json(['message' => 'Sale not found'], 200);
        }

        // Only delete if it's incomplete (no items or total = 0)
        if ($penjualan->total_item == 0 || $penjualan->total_harga == 0) {
            // Delete all related sale details
            PenjualanDetail::where('id_penjualan', $penjualan->id_penjualan)->delete();
            // Delete the sale itself
            $penjualan->delete();
            // Clear session
            session()->forget('id_penjualan');
            
            return response()->json(['message' => 'Incomplete sale cleaned up'], 200);
        }

        return response()->json(['message' => 'Sale is complete, not cleaned up'], 200);
    }

    public function store(Request $request)
    {
        // Check if there are any sale items first
        $detailCount = PenjualanDetail::where('id_penjualan', $request->id_penjualan)->count();
        
        // Get actual totals from the sale details if they weren't provided in the request
        $calculatedTotal = 0;
        $calculatedTotalItem = 0;
        
        if ($detailCount > 0) {
            $details = PenjualanDetail::where('id_penjualan', $request->id_penjualan)->get();
            foreach ($details as $detail) {
                $correctLine = PenjualanDetail::computeLineSubtotal(
                    (float) $detail->harga_jual,
                    (int) $detail->jumlah,
                    (float) $detail->diskon
                );
                if (abs((float) $detail->subtotal - $correctLine) > 0.02) {
                    $detail->subtotal = $correctLine;
                    $detail->save();
                }
                $calculatedTotal += (float) $detail->subtotal;
                $calculatedTotalItem += (int) $detail->jumlah;
            }
        }
        
        // Use calculated values if request values are missing or zero
        $totalItem = $request->total_item ?? $calculatedTotalItem;
        $total = $request->total ?? $calculatedTotal;
        
        // Validate required fields
        $request->validate([
            'ReceiptNo' => 'required|string',
            'id_penjualan' => 'required|integer|exists:penjualan,id_penjualan',
        ]);
        
        if ($detailCount === 0 || $totalItem == 0 || $total <= 0) {
            if ($request->ajax()) {
                return response()->json([
                    'message' => 'Cannot save a sale without items. Please add at least one product.',
                    'errors' => ['items' => ['Please add at least one product to complete the sale.']]
                ], 422);
            }
            return redirect()->back()->withErrors(['items' => 'Please add at least one product to complete the sale.']);
        }

        $checkoutChannel = 'direct';
        if ($request->filled('salesChannel')) {
            $checkoutChannel = $request->salesChannel;
        } elseif ($request->filled('sales_channel')) {
            $checkoutChannel = $request->sales_channel;
        }
        if (!in_array($checkoutChannel, ['direct', 'jumia', 'kilimall'], true)) {
            $checkoutChannel = 'direct';
        }
        if (Schema::hasColumn('penjualan_detail', 'channel_order_reference')
            && in_array($checkoutChannel, ['jumia', 'kilimall'], true)) {
            $linesWithoutRef = PenjualanDetail::where('id_penjualan', $request->id_penjualan)
                ->where(function ($q) {
                    $q->whereNull('channel_order_reference')->orWhere('channel_order_reference', '');
                })
                ->count();
            if ($linesWithoutRef > 0) {
                $msg = 'Every line must have a marketplace order reference for Jumia/Kilimall. Remove lines without a reference or add items again with a reference.';
                if ($request->ajax()) {
                    return response()->json([
                        'message' => $msg,
                        'errors' => ['channel_order_reference' => [$msg]],
                    ], 422);
                }

                return redirect()->back()->withErrors(['channel_order_reference' => $msg]);
            }
        }

        $existingSale = Penjualan::findOrFail($request->id_penjualan);
        if (Schema::hasColumn('penjualan', 'status') && $existingSale->status === 'completed') {
            if ($request->ajax()) {
                return response()->json(['success' => true]);
            }

            return redirect()->route('transaksi.selesai');
        }

        $creditService = app(CustomerCreditService::class);
        $customer = $creditService->resolveCustomer($request->filled('id_member') ? (int) $request->id_member : null);

        return DB::transaction(function () use ($request, $totalItem, $total, $detailCount, $creditService, $customer) {
        $penjualan = Penjualan::where('id_penjualan', $request->id_penjualan)->lockForUpdate()->firstOrFail();
        if (Schema::hasColumn('penjualan', 'status') && $penjualan->status === 'completed') {
            return $request->ajax()
                ? response()->json(['success' => true])
                : redirect()->route('transaksi.selesai');
        }
        $penjualan->id_member = $customer->id_member;
        $penjualan->total_item = $totalItem;
        $penjualan->total_harga = $total;
        
        // Calculate and store discount
        // Since diskon column is tinyInteger, it can only store 0-100 (for percentage)
        // We need to get the original total before discount to calculate percentage
        // The 'total' field already has discount applied, so we need to calculate the original
        
        $diskonValue = 0;
        
        if ($request->filled('diskon')) {
            // Get the discount input value and type
            $diskonInput = (float) str_replace(',', '', $request->diskon); // Remove commas if present
            $discountType = $request->discount_type ?? 'percentage';
            
            // Get the original total before discount from sale details
            $originalTotalBeforeDiscount = 0;
            if ($detailCount > 0) {
                $details = PenjualanDetail::where('id_penjualan', $request->id_penjualan)->get();
                foreach ($details as $detail) {
                    $originalTotalBeforeDiscount += PenjualanDetail::computeLineSubtotal(
                        (float) $detail->harga_jual,
                        (int) $detail->jumlah,
                        (float) $detail->diskon
                    );
                }
            }
            
            if ($discountType === 'percentage') {
                // Store percentage directly (0-100)
                $diskonValue = min(100, max(0, (int) round($diskonInput)));
            } else {
                // Fixed amount - calculate what percentage it represents
                if ($originalTotalBeforeDiscount > 0 && $diskonInput > 0) {
                    $discountPercentage = ($diskonInput / $originalTotalBeforeDiscount) * 100;
                    $diskonValue = min(100, max(0, (int) round($discountPercentage)));
                } else {
                    $diskonValue = 0;
                }
            }
        }
        
        $penjualan->diskon = $diskonValue;
        
        $penjualan->bayar = $request->bayar ?? $total;
        $penjualan->receiptno = $request->ReceiptNo;
        $penjualan->created_at = $request->saledate2 ?? Carbon::now();
        $penjualan->diterima = max(0, (float) ($request->diterima ?? 0));

        $paymentBreakdown = null;
        $paymentMethod = 'Cash';
        // Store payment method if column exists
        if (Schema::hasColumn('penjualan', 'payment_method')) {
            if ($request->filled('paymentMode')) {
                $paymentMethod = $request->paymentMode;
            } elseif ($request->filled('payment_method')) {
                $paymentMethod = $request->payment_method;
            }
            if (!in_array($paymentMethod, ['Cash', 'Mpesa', 'Card', 'Split'], true)) {
                $paymentMethod = 'Cash';
            }

            if ($paymentMethod === 'Split') {
                $splitCash = max(0, (float) $request->input('split_cash', 0));
                $splitMpesa = max(0, (float) $request->input('split_mpesa', 0));
                $splitCard = max(0, (float) $request->input('split_card', 0));
                $splitTotal = round($splitCash + $splitMpesa + $splitCard, 2);
                $partsUsed = count(array_filter([$splitCash, $splitMpesa, $splitCard], function ($v) {
                    return $v > 0.009;
                }));

                if ($partsUsed < 2) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'split_payment' => ['Split payment requires at least two payment methods with amounts above zero.'],
                    ]);
                }

                $paymentBreakdown = [
                    'cash' => round($splitCash, 2),
                    'mpesa' => round($splitMpesa, 2),
                    'card' => round($splitCard, 2),
                    'total' => $splitTotal,
                ];
                $penjualan->diterima = $splitTotal;
            }

            $penjualan->payment_method = $paymentMethod;
            if (Schema::hasColumn('penjualan', 'payment_breakdown')) {
                $penjualan->payment_breakdown = $paymentBreakdown;
            }
            \Log::info('Payment method being saved:', [
                'paymentMode' => $request->input('paymentMode'),
                'payment_method' => $request->input('payment_method'),
                'split_cash' => $request->input('split_cash'),
                'split_mpesa' => $request->input('split_mpesa'),
                'split_card' => $request->input('split_card'),
                'final_value' => $paymentMethod,
                'penjualan_id' => $penjualan->id_penjualan
            ]);
        } else {
            \Log::warning('payment_method column does not exist in penjualan table');
        }

        $amountDue = (float) ($penjualan->bayar ?? 0);
        $received = (float) ($penjualan->diterima ?? 0);
        $paymentStatusInput = (string) $request->input('payment_status', CustomerCreditService::statusFromAmounts($amountDue, $received));
        $checkout = $creditService->validateCheckoutPayment($customer, $amountDue, $received, $paymentStatusInput);
        $penjualan->diterima = $checkout['paid'];
        $creditService->applySalePaymentStatus($penjualan, min($checkout['paid'], $amountDue));

        if (Schema::hasColumn('penjualan', 'sales_channel')) {
            $channel = 'direct';
            if ($request->filled('salesChannel')) {
                $channel = $request->salesChannel;
            } elseif ($request->filled('sales_channel')) {
                $channel = $request->sales_channel;
            }
            if (!in_array($channel, ['direct', 'jumia', 'kilimall'], true)) {
                $channel = 'direct';
            }
            $penjualan->sales_channel = $channel;
        }

        if (Schema::hasColumn('penjualan', 'marketplace_order_ref')) {
            $ref = $request->filled('marketplace_order_ref') ? trim((string) $request->marketplace_order_ref) : '';
            $penjualan->marketplace_order_ref = $ref !== '' ? $ref : null;
        }
        
        // Calculate and store tax (16% VAT inclusive)
        $taxAmount = 0;
        if ($request->filled('tax')) {
            $taxAmount = floatval($request->tax);
        } else {
            // Calculate tax if not provided (16% inclusive)
            $taxAmount = round($penjualan->bayar * (16 / 116), 2);
        }
        
        // Store tax if column exists
        if (Schema::hasColumn('penjualan', 'tax')) {
            $penjualan->tax = $taxAmount;
        }
        
        // Calculate and store driver commission (from subtotal before VAT)
        // Commission is calculated from subtotal before VAT
        // Example: Total payable = 1600, VAT = 221, Subtotal = 1379, Commission = 10% of 1379 = 137.9
        $driverCommission = 0;
        
        // Calculate subtotal before VAT: bayar (total payable) - tax
        // bayar is the total payable amount (after discount if any), which includes VAT
        $subtotalBeforeVat = $penjualan->bayar - $taxAmount;
        $setting = Setting::first();
        $commissionRate = $setting->driver_commission_rate ?? 0;
        
        \Log::info('Calculating driver commission:', [
            'bayar' => $penjualan->bayar,
            'tax' => $taxAmount,
            'subtotal_before_vat' => $subtotalBeforeVat,
            'commission_rate' => $commissionRate
        ]);
        
        if ($commissionRate > 0 && $subtotalBeforeVat > 0) {
            $driverCommission = round($subtotalBeforeVat * ($commissionRate / 100), 2);
            \Log::info('Calculated driver commission: ' . $driverCommission);
        } else {
            \Log::warning('Commission not calculated. Rate: ' . $commissionRate . ', Subtotal: ' . $subtotalBeforeVat);
        }
        
        // Always try to save commission - use both Eloquent and direct DB update
        try {
            if (Schema::hasColumn('penjualan', 'driver_commission')) {
                $penjualan->driver_commission = $driverCommission;
            }
        } catch (\Exception $e) {
            \Log::warning('Could not set via Eloquent: ' . $e->getMessage());
        }
        
        // Also try direct DB update as fallback
        if (Schema::hasColumn('penjualan', 'driver_commission')) {
            try {
                DB::table('penjualan')
                    ->where('id_penjualan', $penjualan->id_penjualan)
                    ->update(['driver_commission' => $driverCommission]);
                \Log::info('Updated commission via direct DB query: ' . $driverCommission);
            } catch (\Exception $e) {
                \Log::error('Direct DB update failed: ' . $e->getMessage());
            }
        } else {
            \Log::error('driver_commission column does NOT exist in penjualan table!');
        }
        
        $penjualan->update();
        
        // Verify commission was saved by refreshing and checking
        $penjualan->refresh();
        $savedCommission = $penjualan->driver_commission ?? 0;
        \Log::info('Commission after save: ' . $savedCommission);
        
        if ($savedCommission == 0 && $driverCommission > 0) {
            \Log::error('Commission was calculated (' . $driverCommission . ') but not saved!');
        }
        
        // Validate stock availability before finalizing sale
        $details = PenjualanDetail::where('id_penjualan', $penjualan->id_penjualan)
                    ->join('produk', 'penjualan_detail.id_produk', '=', 'produk.id_produk')
                    ->get();
        
        // Check stock for all items
        // Stock is stored as PACKS in produk.stok
        $outOfStockItems = [];
        foreach ($details as $detail) {
            $produk = Produk::find($detail->id_produk);
            if (!$produk) {
                $outOfStockItems[] = "Product ID {$detail->id_produk} not found";
                continue;
            }
            
            $saleType = $detail->sale_type ?? 'pack'; // Default to pack for backward compatibility
            $unitsPerPack = intval($produk->units_per_pack ?? 1);
            $stockInPacks = floatval($produk->stok ?? 0);
            $stockInUnits = $stockInPacks * $unitsPerPack;
            
            if ($saleType === 'loose') {
                // Loose sale: detail->jumlah is in units
                if ($detail->jumlah > $stockInUnits) {
                    $outOfStockItems[] = "{$produk->nama_produk} (Code: {$produk->kode_produk}): Available: {$stockInUnits} units ({$stockInPacks} packs), Requested: {$detail->jumlah} units";
                }
            } else {
                // Pack sale: detail->jumlah is in packs
                if ($detail->jumlah > $stockInPacks) {
                    $outOfStockItems[] = "{$produk->nama_produk} (Code: {$produk->kode_produk}): Available: {$stockInPacks} packs, Requested: {$detail->jumlah} packs";
                }
            }
        }
        
        if (!empty($outOfStockItems)) {
            $errorMessage = "Cannot complete sale. Insufficient stock for the following products:\n" . implode("\n", $outOfStockItems);
            throw \Illuminate\Validation\ValidationException::withMessages([
                'stock' => $outOfStockItems,
            ]);
        }
        
        // Group by supplier after stock validation
        $details = $details->groupBy('produk.id_supplier');            

        foreach ($details as $supplierId => $items) {
            // Create invoice for each supplier
            $invoice = new Invoice();
            $invoice->total = 0; // Initialize total
            $invoice->id_supplier = $supplierId;
            $invoice->save();

            foreach ($items as $item) {
                // Update PenjualanDetail
                // Note: penjualan_detail.diskon is tinyInteger (0-100) for percentage only
                // Don't update item-level diskon from sale-level discount (which could be fixed amount)
                // Item-level diskon should remain as the product's original discount percentage
                // The sale-level discount is already applied in the penjualan table
                // $item->diskon should not be changed here as it's already set per product
                // $item->diskon = $request->diskon; // REMOVED: This was causing out of range errors
                // No need to update diskon at item level - it's already set correctly per product

                // Update Produk stok
                // Stock is stored as PACKS, so we need to deduct accordingly
                $produk = Produk::find($item->id_produk);
                $saleType = $item->sale_type ?? 'pack'; // Default to pack for backward compatibility
                $unitsPerPack = intval($produk->units_per_pack ?? 1);
                
                if ($saleType === 'loose') {
                    // Loose sale: item->jumlah is in units, convert to fractional packs for deduction
                    // Calculate exact fractional packs (e.g., 1 unit / 10 units_per_pack = 0.1 packs)
                    $packsToDeduct = $item->jumlah / $unitsPerPack;
                    $produk->stok = max(0, $produk->stok - $packsToDeduct);
                } else {
                    // Pack sale: item->jumlah is in packs, deduct directly
                    $produk->stok -= $item->jumlah;
                }
                
                // Ensure stock doesn't go negative
                if ($produk->stok < 0) {
                    $produk->stok = 0;
                }
                
                $produk->update();

                // Create invoice item
                $invoiceItem = new InvoiceItem();
                $invoiceItem->uniqid = uniqid();
                $invoiceItem->produk_id = $item->id_produk;
                $invoiceItem->supplier_id = $supplierId;
                $invoiceItem->invoice_id = $invoice->id;
                $invoiceItem->status = 'Not paid';
                $invoiceItem->discount = $item->discount;
                $invoiceItem->balance = 0;
                $invoiceItem->quantity = $item->jumlah;
                // Calculate amount for the invoice item
                $amount = $item->jumlah * $produk->harga_beli;
                $invoiceItem->amount = $amount;
                $invoiceItem->save();

                // Update invoice total
                $invoice->total += $amount;
            }

            // Update invoice total
            $invoice->save();
        }

        // Mark sale as completed if status column exists
        if (Schema::hasColumn('penjualan', 'status')) {
            $penjualan->status = 'completed';
            $penjualan->update();
        }

        $this->syncMarketplaceSaleItemsFromPenjualan($penjualan->fresh());

        // Add sale amount to corresponding account based on payment method
        // Skip account update for management sales (gifts, employee purchases, etc.)
        $saleType = $penjualan->sale_type ?? 'normal';
        if ($saleType !== 'management') {
            try {
                $accountAllocations = $this->resolveAccountAllocationsForSale($penjualan);
                foreach ($accountAllocations as $accountName => $amount) {
                    if ($amount <= 0.009) {
                        continue;
                    }
                    $account = Account::getByName($accountName);
                    if ($account) {
                        $account->addAmount($amount);
                        \Log::info('Sale amount added to account:', [
                            'account' => $accountName,
                            'amount' => $amount,
                            'new_balance' => $account->balance,
                            'penjualan_id' => $penjualan->id_penjualan
                        ]);
                    } else {
                        \Log::warning('Account not found for payment method:', [
                            'payment_method' => $accountName,
                            'penjualan_id' => $penjualan->id_penjualan
                        ]);
                    }
                }
            } catch (\Exception $e) {
                \Log::error('Error adding sale amount to account: ' . $e->getMessage());
                // Don't fail the sale if account update fails
            }
        } else {
            \Log::info('Management sale completed - skipping account update:', [
                'penjualan_id' => $penjualan->id_penjualan,
                'receiptno' => $penjualan->receiptno,
                'amount' => $penjualan->bayar
            ]);
        }

        $creditService->recordInitialSalePayments(
            $penjualan->fresh(),
            $customer,
            (float) $penjualan->diterima,
            $paymentMethod ?? 'Cash',
            $request->input('payment_reference'),
            $paymentBreakdown,
            'sale-'.$penjualan->id_penjualan
        );

        if ($request->ajax()) {
            return response()->json(['success' => true]);
        }
    
        return redirect()->route('transaksi.selesai');
        });
    }

    public function suspend(Request $request)
    {
        $penjualan = Penjualan::findOrFail($request->id_penjualan);
        
        // Check if sale has items
        $detailCount = PenjualanDetail::where('id_penjualan', $penjualan->id_penjualan)->count();
        
        if ($detailCount === 0) {
            if ($request->ajax()) {
                return response()->json([
                    'message' => 'Cannot suspend a sale without items.',
                    'errors' => ['items' => ['Please add at least one product to suspend the sale.']]
                ], 422);
            }
            return redirect()->back()->withErrors(['items' => 'Please add at least one product to suspend the sale.']);
        }

        // Save current sale state
        $penjualan->total_item = $request->total_item ?? 0;
        $penjualan->total_harga = $request->total ?? 0;
        $penjualan->diskon = $request->diskon ?? 0;
        $penjualan->bayar = $request->bayar ?? 0;
        $penjualan->diterima = $request->diterima ?? 0;
        
        // Store payment method if provided and column exists
        if (Schema::hasColumn('penjualan', 'payment_method')) {
            if ($request->filled('paymentMode')) {
                $pm = $request->paymentMode;
                $penjualan->payment_method = in_array($pm, ['Cash', 'Mpesa', 'Card', 'Split'], true) ? $pm : 'Cash';
            } elseif ($request->filled('payment_method')) {
                $penjualan->payment_method = $request->payment_method;
            }
        }

        if (Schema::hasColumn('penjualan', 'sales_channel')) {
            if ($request->filled('salesChannel')) {
                $ch = $request->salesChannel;
                $penjualan->sales_channel = in_array($ch, ['direct', 'jumia', 'kilimall'], true) ? $ch : 'direct';
            } elseif ($request->filled('sales_channel')) {
                $penjualan->sales_channel = $request->sales_channel;
            }
        }

        if (Schema::hasColumn('penjualan', 'marketplace_order_ref')) {
            $ref = $request->filled('marketplace_order_ref') ? trim((string) $request->marketplace_order_ref) : '';
            $penjualan->marketplace_order_ref = $ref !== '' ? $ref : null;
        }
        
        // Mark as suspended so it appears in suspended sales list
        if (Schema::hasColumn('penjualan', 'status')) {
            $penjualan->status = 'suspended';
        }
        $penjualan->update();

        // Clear session to allow starting a new sale
        session()->forget('id_penjualan');

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Sale suspended successfully. Starting a new sale...'
            ]);
        }
    
        return redirect()->route('transaksi.baru')->with('success', 'Sale suspended successfully.');
    }

    public function unsuspend($id)
    {
        $penjualan = Penjualan::findOrFail($id);
        
        if (!Schema::hasColumn('penjualan', 'status')) {
            return redirect()->back()->withErrors(['error' => 'Suspend feature is not available. Please run migration first.']);
        }
        
        if ($penjualan->status !== 'suspended') {
            return redirect()->back()->withErrors(['error' => 'This sale is not suspended.']);
        }

        // Activate the suspended sale
        $penjualan->status = 'active';
        $penjualan->update();

        // Set session to continue with this sale
        session(['id_penjualan' => $penjualan->id_penjualan]);

        return redirect()->route('transaksi.index')->with('success', 'Sale unsuspended. You can continue with the sale.');
    }

    public function suspendedSales()
    {
        if (!Schema::hasColumn('penjualan', 'status')) {
            return redirect()->route('transaksi.baru')
                ->withErrors(['error' => 'Suspend feature is not available. Please run migration: php artisan migrate']);
        }
        
        $suspendedSales = Penjualan::where('status', 'suspended')
            ->with(['member', 'user'])
            ->orderBy('updated_at', 'desc')
            ->get();

        return view('penjualan.suspended', compact('suspendedSales'));
    }

    public function suspendedSalesData()
    {
        if (!Schema::hasColumn('penjualan', 'status')) {
            return response()->json(['suspendedSales' => []]);
        }
        
        $suspendedSales = Penjualan::where('status', 'suspended')
            ->with(['member', 'user'])
            ->orderBy('updated_at', 'desc')
            ->get();

        $data = [];
        foreach ($suspendedSales as $index => $sale) {
            $data[] = [
                'index' => $index + 1,
                'id' => $sale->id_penjualan,
                'date' => $sale->saledate ?? $sale->created_at->format('Y-m-d'),
                'receiptno' => $sale->receiptno,
                'total_item' => $sale->total_item,
                'total_harga' => format_uang($sale->total_harga),
                'diskon' => $sale->diskon . '%',
                'bayar' => format_uang($sale->bayar),
                'cashier' => $sale->user->name ?? 'N/A',
                'suspended_at' => $sale->updated_at->format('Y-m-d H:i:s'),
            ];
        }

        return response()->json(['suspendedSales' => $data]);
    }
    

    public function show($id)
    {
        $sale = Penjualan::findOrFail($id);
        $this->authorizePosSaleAccess($sale);

        $detail = PenjualanDetail::with('produk')->where('id_penjualan', $id)->get();

        return datatables()
            ->of($detail)
            ->addIndexColumn()
            ->addColumn('kode_produk', function ($detail) {
                return '<span class="label label-success">'. $detail->produk->kode_produk .'</span>';
            })
            ->addColumn('nama_produk', function ($detail) {
                return $detail->produk->nama_produk;
            })
            ->addColumn('harga_jual', function ($detail) {
                return 'ksh '. format_uang($detail->harga_jual);
            })
            ->addColumn('jumlah', function ($detail) {
                return format_uang($detail->jumlah);
            })
            ->addColumn('subtotal', function ($detail) {
                return 'ksh '. format_uang($detail->subtotal);
            })
            ->rawColumns(['kode_produk'])
            ->make(true);
    }

    public function returnableItems($id)
    {
        $sale = Penjualan::findOrFail($id);
        $this->authorizePosSaleAccess($sale);

        $details = PenjualanDetail::with('produk')
            ->where('id_penjualan', $sale->id_penjualan)
            ->get();

        $items = $details->map(function ($detail) use ($sale) {
            $rq = PenjualanReturn::where('id_penjualan_detail', $detail->id_penjualan_detail);
            if (Schema::hasColumn('penjualan_returns', 'status')) {
                $rq->whereIn('status', PosSaleReturnService::statusesThatReserveReturnQuantity());
            }
            $alreadyReturned = $rq->sum('returned_quantity');
            $soldQty = (float) $detail->jumlah;
            $remainingQty = max(0, $soldQty - (float) $alreadyReturned);

            return [
                'id_penjualan_detail' => $detail->id_penjualan_detail,
                'id_produk' => $detail->id_produk,
                'product_name' => $detail->produk->nama_produk ?? 'Unknown',
                'sale_type' => $detail->sale_type ?? 'pack',
                'sold_qty' => $soldQty,
                'already_returned_qty' => (float) $alreadyReturned,
                'returnable_qty' => $remainingQty,
            ];
        });

        return response()->json([
            'sale' => [
                'id_penjualan' => $sale->id_penjualan,
                'receiptno' => $sale->receiptno,
                'payment_method' => $this->paymentLabelFromMethod($sale->payment_method ?? null),
            ],
            'items' => $items,
        ]);
    }

    public function recordReturn(Request $request, $id)
    {
        $sale = Penjualan::findOrFail($id);
        $this->authorizePosSaleAccess($sale);

        $validReasons = implode(',', [
            PosSaleReturnService::REASON_DAMAGED,
            PosSaleReturnService::REASON_WRONG,
            PosSaleReturnService::REASON_NOT_AS_DESCRIBED,
            PosSaleReturnService::REASON_CHANGED_MIND,
            PosSaleReturnService::REASON_OTHER,
        ]);

        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.id_penjualan_detail' => 'required|integer|exists:penjualan_detail,id_penjualan_detail',
            'items.*.qty' => 'required|numeric|min:0',
            'items.*.reason' => 'nullable|string|in:' . $validReasons,
            'return_reason' => 'nullable|string|in:' . $validReasons,
            'return_condition' => 'nullable|string|max:30',
            'reason' => 'nullable|string|max:255',
        ]);

        $hasAnyReturn = collect($request->items)->contains(function ($row) {
            return (float) ($row['qty'] ?? 0) > 0;
        });

        if (!$hasAnyReturn) {
            return response()->json(['message' => 'Please enter at least one returned quantity greater than zero.'], 422);
        }

        $defaultReason = $request->input('return_reason');
        if (!$defaultReason && $request->filled('return_condition')) {
            $defaultReason = $this->mapLegacyReturnConditionToReason($request->input('return_condition'));
        }
        if (!$defaultReason) {
            $defaultReason = PosSaleReturnService::REASON_CHANGED_MIND;
        }

        $itemsPayload = [];
        foreach ($request->items as $row) {
            $qty = (float) ($row['qty'] ?? 0);
            if ($qty <= 0) {
                continue;
            }
            $itemsPayload[] = [
                'id_penjualan_detail' => (int) $row['id_penjualan_detail'],
                'qty' => $qty,
                'reason' => $row['reason'] ?? $defaultReason,
            ];
        }

        if (count($itemsPayload) === 0) {
            return response()->json(['message' => 'Please enter at least one returned quantity greater than zero.'], 422);
        }

        try {
            app(PosSaleReturnService::class)->processReturnLines($sale, $itemsPayload, $defaultReason, (int) auth()->id());
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Return submitted for administrator approval. Inventory and sales totals update only after approval.',
        ]);
    }

    /**
     * Pending POS returns awaiting admin approval (stock / loss not applied yet).
     */
    public function pendingReturnsData(Request $request)
    {
        if (!auth()->user()->hasRole('admin')) {
            abort(403, 'Unauthorized.');
        }

        if (!Schema::hasColumn('penjualan_returns', 'status')) {
            return datatables()->of(PenjualanReturn::query()->whereRaw('0 = 1'))->make(true);
        }

        $shopId = session('current_shop_id');

        $query = PenjualanReturn::query()
            ->with(['penjualan', 'detail.produk', 'processedByUser'])
            ->where('status', PosSaleReturnService::STATUS_PENDING);

        if ($shopId && Schema::hasColumn('penjualan', 'shop_id')) {
            $query->whereHas('penjualan', function ($q) use ($shopId) {
                $q->where('shop_id', $shopId);
            });
        }

        $query->orderByDesc('created_at');

        return datatables()
            ->of($query)
            ->addIndexColumn()
            ->editColumn('created_at', function ($row) {
                return $row->created_at ? $row->created_at->format('Y-m-d H:i') : '';
            })
            ->editColumn('returned_quantity', function ($row) {
                return format_uang($row->returned_quantity ?? 0);
            })
            ->editColumn('reason_code', function ($row) {
                $c = (string) ($row->reason_code ?? $row->return_condition ?? $row->reason ?? '');

                return e(str_replace('_', ' ', $c));
            })
            ->addColumn('receiptno', function ($row) {
                return e($row->penjualan->receiptno ?? '');
            })
            ->addColumn('product_name', function ($row) {
                return e(optional(optional($row->detail)->produk)->nama_produk ?? '—');
            })
            ->addColumn('effect', function ($row) {
                $reasonCode = (string) ($row->reason_code ?? $row->return_condition ?? $row->reason ?? '');
                $restocks = PosSaleReturnService::reasonRestocksInventory($reasonCode);

                return $restocks
                    ? '<span class="label label-success">Restock + sale line</span>'
                    : '<span class="label label-warning">Sale line (no restock)</span>';
            })
            ->addColumn('aksi', function ($row) {
                $approveUrl = route('penjualan.return.approve', $row);
                $rejectUrl = route('penjualan.return.reject', $row);
                $token = csrf_token();

                $reasonCode = (string) ($row->reason_code ?? $row->return_condition ?? $row->reason ?? '');
                $restocks = PosSaleReturnService::reasonRestocksInventory($reasonCode);
                $detail = $row->detail;
                $qty = (float) ($row->returned_quantity ?? 0);
                $jumlahRaw = $detail ? (float) $detail->jumlah : 0.0;
                $unitValue = $jumlahRaw > 0.00001 ? ((float) $detail->subtotal / $jumlahRaw) : 0.0;
                $estLineReduction = round($qty * $unitValue, 2);

                $reasonLabel = str_replace('_', ' ', (string) ($row->reason_code ?? $row->return_condition ?? $row->reason ?? ''));

                $payload = [
                    'receipt' => $row->penjualan->receiptno ?? '',
                    'product' => optional(optional($row->detail)->produk)->nama_produk ?? '—',
                    'payment_method' => $this->paymentLabelFromMethod(optional($row->penjualan)->payment_method),
                    'qty' => format_uang($qty),
                    'qty_raw' => $qty,
                    'reason' => $reasonLabel,
                    'restocks' => $restocks,
                    'effect_summary' => $restocks
                        ? 'Inventory will be increased and the sales list line total will be reduced by the returned value when you approve.'
                        : 'Sales history will be reduced by the returned value when you approve (goods not restocked).',
                    'estimated_loss_ksh' => $estLineReduction,
                    'submitted_at' => $row->created_at ? $row->created_at->format('Y-m-d H:i') : '',
                    'submitted_by' => optional($row->processedByUser)->name ?? '—',
                    'sale_line_id' => (int) ($row->id_penjualan_detail ?? 0),
                ];

                $payloadB64 = base64_encode(json_encode($payload));

                return '<button type="button" class="btn btn-xs btn-primary btn-flat btn-review-return" '
                    . 'data-payload-b64="' . e($payloadB64) . '" '
                    . 'data-approve-url="' . e($approveUrl) . '" '
                    . 'data-reject-url="' . e($rejectUrl) . '" '
                    . 'data-token="' . e($token) . '">'
                    . '<i class="fa fa-eye"></i> Review</button>';
            })
            ->orderColumn('created_at', 'penjualan_returns.created_at $1')
            ->rawColumns(['effect', 'aksi'])
            ->make(true);
    }

    public function approveReturn(Request $request, PenjualanReturn $penjualanReturn)
    {
        if (!auth()->user()->hasRole('admin')) {
            return response()->json(['message' => 'Only administrators can approve returns.'], 403);
        }

        try {
            app(PosSaleReturnService::class)->approveReturn($penjualanReturn, (int) auth()->id());
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['message' => 'Return approved. Stock and sales figures have been updated.']);
    }

    public function rejectReturn(Request $request, PenjualanReturn $penjualanReturn)
    {
        if (!auth()->user()->hasRole('admin')) {
            return response()->json(['message' => 'Only administrators can reject returns.'], 403);
        }

        try {
            app(PosSaleReturnService::class)->rejectReturn($penjualanReturn, (int) auth()->id());
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['message' => 'Return rejected. No stock or sales changes were made.']);
    }

    protected function mapLegacyReturnConditionToReason(string $condition): string
    {
        switch ($condition) {
            case 'damaged_delivery':
                return PosSaleReturnService::REASON_DAMAGED;
            case 'wrong_item':
                return PosSaleReturnService::REASON_WRONG;
            case 'customer_return':
                return PosSaleReturnService::REASON_CHANGED_MIND;
            default:
                return PosSaleReturnService::REASON_OTHER;
        }
    }

    protected function assignDefaultCustomer(Penjualan $penjualan): void
    {
        if (!Schema::hasColumn('penjualan', 'id_member')) {
            return;
        }
        $walkIn = app(CustomerCreditService::class)->ensureWalkInCustomer();
        $penjualan->id_member = $walkIn->id_member;
    }

    protected function resolveAccountAllocationsForSale(Penjualan $penjualan): array
    {
        $paymentMethod = (string) ($penjualan->payment_method ?? 'Cash');
        $due = (float) ($penjualan->bayar ?? 0);
        $received = (float) ($penjualan->diterima ?? 0);
        $creditAmount = $received > $due + 0.009 ? $due : max(0, $received);
        $allocations = [];

        if (
            strtolower($paymentMethod) === 'split'
            && Schema::hasColumn('penjualan', 'payment_breakdown')
            && is_array($penjualan->payment_breakdown)
        ) {
            $breakdown = $penjualan->payment_breakdown;
            $allocations = [
                'Cash' => max(0, (float) ($breakdown['cash'] ?? 0)),
                'Mpesa' => max(0, (float) ($breakdown['mpesa'] ?? 0)),
                'Card' => max(0, (float) ($breakdown['card'] ?? 0)),
            ];

            return $allocations;
        }

        if ($creditAmount <= 0.009) {
            return [];
        }

        $allocations[$paymentMethod] = $creditAmount;
        return $allocations;
    }

    // visit "codeastro" for more projects!
    public function destroy($id)
    {
        // Only admins can delete sales
        if (!auth()->user()->hasRole('admin')) {
            return response()->json(['message' => 'Unauthorized. Only administrators can delete sales.'], 403);
        }
        
        $penjualan = Penjualan::find($id);
        
        // Deduct sale amount from corresponding account if sale was completed
        if ($penjualan && Schema::hasColumn('penjualan', 'status') && $penjualan->status === 'completed') {
            try {
                if (\App\Models\CustomerPayment::tableReady()) {
                    $payments = \App\Models\CustomerPayment::where('id_penjualan', $penjualan->id_penjualan)->get();
                    if ($payments->isNotEmpty()) {
                        foreach ($payments as $payment) {
                            app(CustomerCreditService::class)->reverseAccount(
                                (string) $payment->payment_method,
                                (float) $payment->amount
                            );
                        }
                    } else {
                        $accountAllocations = $this->resolveAccountAllocationsForSale($penjualan);
                        foreach ($accountAllocations as $accountName => $amount) {
                            if ($amount <= 0.009) {
                                continue;
                            }
                            $account = Account::getByName($accountName);
                            if ($account) {
                                $account->deductAmount($amount);
                            }
                        }
                    }
                    \App\Models\CustomerPayment::where('id_penjualan', $penjualan->id_penjualan)->delete();
                } else {
                    $accountAllocations = $this->resolveAccountAllocationsForSale($penjualan);
                    foreach ($accountAllocations as $accountName => $amount) {
                        if ($amount <= 0.009) {
                            continue;
                        }
                        $account = Account::getByName($accountName);
                        if ($account) {
                            $account->deductAmount($amount);
                            \Log::info('Sale amount deducted from account:', [
                                'account' => $accountName,
                                'amount' => $amount,
                                'new_balance' => $account->balance,
                                'penjualan_id' => $penjualan->id_penjualan
                            ]);
                        }
                    }
                }
            } catch (\Exception $e) {
                \Log::error('Error deducting sale amount from account: ' . $e->getMessage());
                // Continue with deletion even if account update fails
            }
        }
        
        $detail    = PenjualanDetail::where('id_penjualan', $penjualan->id_penjualan)->get();
        foreach ($detail as $item) {
            $produk = Produk::find($item->id_produk);
            if ($produk) {
                // Restore stock - handle packs vs units
                $saleType = $item->sale_type ?? 'pack'; // Default to pack for backward compatibility
                $unitsPerPack = intval($produk->units_per_pack ?? 1);
                
                if ($saleType === 'loose') {
                    // Loose sale: item->jumlah is in units, convert to fractional packs for restoration
                    // Calculate exact fractional packs (e.g., 1 unit / 10 units_per_pack = 0.1 packs)
                    $packsToRestore = $item->jumlah / $unitsPerPack;
                    $produk->stok += $packsToRestore;
                } else {
                    // Pack sale: item->jumlah is in packs, restore directly
                    $produk->stok += $item->jumlah;
                }
                
                $produk->update();
            }

            $item->delete();
        }

        $penjualan->delete();

        return response(null, 204);
    }

    public function selesai()
    {
        $setting = Setting::first();

        return view('penjualan.selesai', compact('setting'));
    }

    public function notaKecil()
    {
        $setting = Setting::first();
        $penjualan = Penjualan::with(['shop', 'member', 'user'])->find(session('id_penjualan'));
        if (! $penjualan) {
            abort(404);
        }
        $detail = PenjualanDetail::with('produk')
            ->where('id_penjualan', session('id_penjualan'))
            ->get();
        
        return view('penjualan.nota_kecil', compact('setting', 'penjualan', 'detail'));
    }

    /**
     * Reprint receipt for a specific sale
     */
    public function reprintReceipt($id)
    {
        $setting = Setting::first();
        $penjualan = Penjualan::with(['shop', 'member', 'user'])->find($id);
        
        if (!$penjualan) {
            abort(404, 'Sale not found');
        }

        $this->authorizePosSaleAccess($penjualan);
        
        $detail = PenjualanDetail::with('produk')
            ->where('id_penjualan', $id)
            ->get();
        
        if ($detail->isEmpty()) {
            abort(404, 'Sale details not found');
        }
        
        return view('penjualan.nota_kecil', compact('setting', 'penjualan', 'detail'));
    }

    /**
     * List receipts for quick reprint selection in POS.
     */
    public function reprintReceipts(Request $request)
    {
        $user = auth()->user();
        $isAdminLike = $user && ($user->hasRole('admin') || $user->isSuperAdmin());
        $shopId = Shop::effectivePosShopId();
        $search = trim((string) $request->get('q', ''));
        $branchId = $request->get('branch_id');
        $fromDate = $request->get('from_date');
        $toDate = $request->get('to_date');
        $perPage = max(5, min(50, (int) $request->get('per_page', 20)));

        $query = Penjualan::with(['user:id,name', 'shop:id,shop_name,shop_code'])
            ->where('total_item', '>', 0)
            ->where('total_harga', '>', 0)
            ->orderByDesc('id_penjualan');

        if (Schema::hasColumn('penjualan', 'status')) {
            $query->where('status', 'completed');
        }

        if (Schema::hasColumn('penjualan', 'sale_type')) {
            $query->where(function ($q) {
                $q->where('sale_type', 'normal')->orWhereNull('sale_type');
            });
        }

        // Non-admin users: only current branch receipts
        if (!$isAdminLike && $shopId) {
            $query->where('shop_id', $shopId);
        }

        // Cashiers and other staff: only their own receipts (managers see all in branch)
        if ($user && !$isAdminLike && !$user->hasRole('manager')) {
            $query->where('id_user', (int) $user->id);
        }
        
        // Admin can filter any branch, non-admin always stays in current branch context.
        if ($isAdminLike && !empty($branchId) && $branchId !== 'all') {
            $query->where('shop_id', (int) $branchId);
        }

        if (!empty($fromDate)) {
            $query->whereDate('saledate', '>=', $fromDate);
        }
        if (!empty($toDate)) {
            $query->whereDate('saledate', '<=', $toDate);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('receiptno', 'like', '%' . $search . '%')
                    ->orWhereDate('saledate', $search)
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', '%' . $search . '%');
                    });
            });
        }

        $paginator = $query->paginate($perPage);
        $rows = $paginator->getCollection()->map(function ($sale) {
            return [
                'id' => $sale->id_penjualan,
                'receiptno' => $sale->receiptno,
                'date' => $sale->saledate
                    ? date('Y-m-d', strtotime($sale->saledate))
                    : optional($sale->created_at)->format('Y-m-d'),
                'cashier' => optional($sale->user)->name ?? 'N/A',
                'branch' => optional($sale->shop)->shop_name ?? 'N/A',
                'total' => (float) ($sale->bayar ?? $sale->total_harga ?? 0),
                'reprint_url' => route('penjualan.reprint', $sale->id_penjualan),
            ];
        })->values()->all();

        $branchOptions = [];
        if ($isAdminLike) {
            $branchOptions = Shop::orderBy('shop_name')
                ->get(['id', 'shop_name', 'shop_code'])
                ->map(function ($s) {
                    return [
                        'id' => $s->id,
                        'name' => $s->shop_name,
                        'code' => $s->shop_code,
                    ];
                })->values();
        }

        return response()->json([
            'receipts' => $rows,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'is_admin_like' => $isAdminLike,
            'branches' => $branchOptions,
        ]);
    }

    public function notaBesar()
    {
        $setting = Setting::first();
        $penjualan = Penjualan::with(['shop', 'member', 'user'])->find(session('id_penjualan'));
        if (! $penjualan) {
            abort(404);
        }
        $detail = PenjualanDetail::with('produk')
            ->where('id_penjualan', session('id_penjualan'))
            ->get();

        $pdf = PDF::loadView('penjualan.nota_besar', compact('setting', 'penjualan', 'detail'));
        $pdf->setPaper(0,0,609,440, 'potrait');
        return $pdf->stream('Transaction-'. date('Y-m-d-his') .'.pdf');
    }

    public function loadForm($diskon, $total, $diterima, $tax, $subtotal)
    {
        $bayar = $total; // Total after tax
        $kembali = ($diterima != 0) ? $diterima - $bayar : 0;

        $data = [
            'totalrp' => format_uang($total),
            'bayar' => $bayar,
            'bayarrp' => format_uang($bayar),
            'terbilang' => ucwords(terbilang($bayar). ' Shillings'),
            'kembalirp' => format_uang($kembali),
            'kembali_terbilang' => ucwords(terbilang($kembali). ' Shillings'),
            'taxrp' => format_uang($tax),
            'subtotalBeforeTaxrp' => format_uang($subtotal),
        ];

        return response()->json($data);
    }

    /**
     * Display detailed sales report page (Admin only)
     */
    public function detailedReport()
    {
        // Only admins can access the Detailed Sales Report
        if (!auth()->user()->hasRole('admin')) {
            abort(403, 'Unauthorized. Only administrators can access the Detailed Sales Report.');
        }

        return view('penjualan.detailed_report');
    }

    /**
     * Export detailed sales report as PDF
     */
    public function exportDetailedReportPdf(Request $request)
    {
        if (!auth()->user()->hasRole('admin')) {
            abort(403, 'Unauthorized. Only administrators can export reports.');
        }

        $period = $request->input('period', 'today');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $range = app(SalesItemProfitReport::class)->periodRange($period, $startDate, $endDate);
        $startDate = $range['start'];
        $endDate = $range['end'];

        if ($period === 'custom' && (!$request->input('start_date') || !$request->input('end_date'))) {
            return redirect()->back()->withErrors(['error' => 'Please select start date and end date for custom period.']);
        }

        $report = app(SalesItemProfitReport::class)->build($startDate, $endDate);
        $setting = Setting::first();

        $periodLabel = ucfirst($period);
        if ($period === 'custom') {
            $periodLabel = Carbon::parse($startDate)->format('d/m/Y') . ' - ' . Carbon::parse($endDate)->format('d/m/Y');
        } elseif ($period === 'today') {
            $periodLabel = Carbon::parse($startDate)->format('d F Y');
        } elseif ($period === 'week') {
            $periodLabel = Carbon::parse($startDate)->format('d/m/Y') . ' - ' . Carbon::parse($endDate)->format('d/m/Y');
        } elseif ($period === 'month') {
            $periodLabel = Carbon::parse($startDate)->format('F Y');
        } elseif ($period === 'annual') {
            $periodLabel = Carbon::parse($startDate)->format('Y');
        }

        $pdf = PDF::loadView('penjualan.detailed_report_pdf', [
            'reportRows' => $report['rows'],
            'totalQtySold' => $report['totals']['qty_sold'],
            'totalProfit' => $report['totals']['total_profit'],
            'totalSales' => $report['totals']['total_sales'],
            'cashSales' => $report['totals']['cash_sales'],
            'mpesaSales' => $report['totals']['mpesa_sales'],
            'periodLabel' => $periodLabel,
            'setting' => $setting,
        ]);

        $pdf->setPaper('a4', 'portrait');

        $filename = 'sales_report_' . $period . '_' . date('Y-m-d', strtotime($startDate)) . '.pdf';

        if ($request->get('download')) {
            return $pdf->download($filename);
        }
        return $pdf->stream($filename);
    }

    /**
     * Get detailed sales report data for DataTables
     */
    public function detailedReportData(Request $request)
    {
        if (!auth()->user()->hasRole('admin')) {
            abort(403, 'Unauthorized. Only administrators can access the Detailed Sales Report.');
        }

        $period = $request->input('period', 'today');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        if ($period === 'custom' && (!$startDate || !$endDate)) {
            return response()->json(['error' => 'Please select start date and end date for custom period.'], 400);
        }

        $range = app(SalesItemProfitReport::class)->periodRange($period, $startDate, $endDate);
        $report = app(SalesItemProfitReport::class)->build($range['start'], $range['end']);

        return DataTables::of($report['rows'])
            ->addIndexColumn()
            ->addColumn('item_name', fn ($row) => $row['item_name'])
            ->addColumn('qty_sold', fn ($row) => format_uang($row['qty_sold']))
            ->addColumn('buying_price', fn ($row) => format_uang($row['buying_price']))
            ->addColumn('selling_price', fn ($row) => format_uang($row['selling_price']))
            ->addColumn('profit_per_unit', fn ($row) => format_uang($row['profit_per_unit']))
            ->addColumn('total_profit', fn ($row) => format_uang($row['total_profit']))
            ->with([
                'totals' => [
                    'qty_sold' => format_uang($report['totals']['qty_sold']),
                    'total_profit' => format_uang($report['totals']['total_profit']),
                    'total_sales' => format_uang($report['totals']['total_sales']),
                    'cash_sales' => format_uang($report['totals']['cash_sales']),
                    'mpesa_sales' => format_uang($report['totals']['mpesa_sales']),
                ],
            ])
            ->rawColumns([])
            ->make(true);
    }

    /**
     * Create Jumia/Kilimall delivery-tracking rows when sales_channel is jumia/kilimall (legacy: payment_method).
     */
    private function syncMarketplaceSaleItemsFromPenjualan(Penjualan $penjualan): void
    {
        try {
            if (!Schema::hasTable('marketplace_sale_items')) {
                return;
            }

            $saleType = $penjualan->sale_type ?? 'normal';
            if ($saleType === 'management') {
                return;
            }

            $platform = null;
            if (Schema::hasColumn('penjualan', 'sales_channel')) {
                $sc = strtolower(trim((string) ($penjualan->sales_channel ?? '')));
                if ($sc === 'kilimall' || strpos($sc, 'kilimall') !== false) {
                    $platform = 'kilimall';
                } elseif ($sc === 'jumia' || strpos($sc, 'jumia') !== false) {
                    $platform = 'jumia';
                }
            }
            if ($platform === null) {
                $method = strtolower(trim((string) ($penjualan->payment_method ?? '')));
                if (strpos($method, 'kilimall') !== false) {
                    $platform = 'kilimall';
                } elseif (strpos($method, 'jumia') !== false) {
                    $platform = 'jumia';
                }
            }
            if ($platform === null) {
                return;
            }

            $user = auth()->user();
            $orderRef = $penjualan->marketplace_order_ref ?? null;
            $shopIdForRow = $penjualan->shop_id ?? session('current_shop_id');

            $details = PenjualanDetail::with('produk')->where('id_penjualan', $penjualan->id_penjualan)->get();

            foreach ($details as $detail) {
                if (!$detail->produk) {
                    continue;
                }

                if (Schema::hasColumn('marketplace_sale_items', 'id_penjualan_detail')
                    && $detail->id_penjualan_detail !== null
                    && MarketplaceSaleItem::where('id_penjualan_detail', $detail->id_penjualan_detail)->exists()) {
                    continue;
                }

                $lineRef = $orderRef;
                if (Schema::hasColumn('penjualan_detail', 'channel_order_reference')) {
                    $lr = trim((string) ($detail->channel_order_reference ?? ''));
                    if ($lr !== '') {
                        $lineRef = $lr;
                    }
                }

                $row = new MarketplaceSaleItem();
                $row->shop_id = $shopIdForRow;
                $row->vendor_id = $user && !$user->isSuperAdmin() ? $user->vendor_id : null;
                $row->product_name = $detail->produk->nama_produk;
                $row->id_produk = $detail->id_produk;
                $row->platform = $platform;
                $row->quantity = $detail->jumlah;
                $row->order_reference = $lineRef;
                $row->notes = 'POS receipt ' . ($penjualan->receiptno ?? '');
                $row->delivery_status = MarketplaceSaleItem::DELIVERY_PENDING;

                if (Schema::hasColumn('marketplace_sale_items', 'id_penjualan')) {
                    $row->id_penjualan = $penjualan->id_penjualan;
                }
                if (Schema::hasColumn('marketplace_sale_items', 'id_penjualan_detail')) {
                    $row->id_penjualan_detail = $detail->id_penjualan_detail;
                }

                $row->created_by = $penjualan->id_user;
                $row->save();
            }
        } catch (\Throwable $e) {
            \Log::error('syncMarketplaceSaleItemsFromPenjualan failed: ' . $e->getMessage(), [
                'penjualan_id' => $penjualan->id_penjualan ?? null,
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }
}
// visit "codeastro" for more projects!