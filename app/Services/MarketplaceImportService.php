<?php

namespace App\Services;

use App\Marketplace\JumiaStatementAggregator;
use App\Marketplace\KilimallSheetSelector;
use App\Marketplace\MarketplaceImportResult;
use App\Models\ImportError;
use App\Models\InventoryLog;
use App\Models\MarketplaceOrder;
use App\Models\Produk;
use App\Models\Sale;
use App\Models\Shop;
use App\Support\MarketplaceImportDateParser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

class MarketplaceImportService
{
    /** @var MarketplaceImportResult|null */
    protected $result;

    public function beginImport(MarketplaceImportResult $result): void
    {
        $this->result = $result;
    }

    /**
     * Kilimall workbooks have many worksheets; Maatwebsite only reads the first sheet by default.
     * This loads the workbook with PhpSpreadsheet and processes the bill_details (or detected) tab.
     */
    public function processKilimallSpreadsheet(string $path): void
    {
        if (! $this->result || ! Schema::hasTable('marketplace_orders')) {
            return;
        }

        $spreadsheet = IOFactory::load($path);
        $sheet = KilimallSheetSelector::pick($spreadsheet);
        $data = $sheet->toArray(null, true, true, false);
        $rows = collect($data);

        $headingRow = (int) config('marketplace_import.heading_row', 1);
        $startIndex = max(0, $headingRow - 1);

        if ($rows->count() <= $startIndex) {
            return;
        }

        $headerCells = array_map(function ($c) {
            return $c;
        }, (array) $rows->get($startIndex));

        for ($i = $startIndex + 1; $i < $rows->count(); $i++) {
            $dataCells = array_map(function ($c) {
                return $c;
            }, (array) $rows->get($i));
            if ($this->isBlankExcelRow($dataCells)) {
                continue;
            }

            $assoc = $this->mapRow('kilimall', $headerCells, $dataCells);
            $assoc = $this->applyKilimallRowEnrichment($assoc);

            $this->processMappedRow('kilimall', $assoc, $i + 1, true);
        }
    }

    /**
     * Normalises Kilimall bill_details cells (scientific IDs, negative qty, commission sign).
     *
     * @param  array<string, mixed>  $assoc
     * @return array<string, mixed>
     */
    protected function applyKilimallRowEnrichment(array $assoc): array
    {
        if (isset($assoc['order_id'])) {
            $assoc['order_id'] = $this->normalizeKilimallOrderId($assoc['order_id']);
        }

        if (isset($assoc['sku']) && trim((string) $assoc['sku']) === '' && ! empty($assoc['goods_id'])) {
            $assoc['sku'] = $this->normalizeKilimallIdCell($assoc['goods_id']);
        }

        if (isset($assoc['commission'])) {
            $assoc['commission'] = abs($this->parseDecimal($assoc['commission']));
        }

        $qtyRaw = $this->parseDecimal($assoc['quantity'] ?? 0);
        $statusRaw = trim((string) ($assoc['status'] ?? ''));

        if ($statusRaw === '') {
            if ($qtyRaw < -0.00001) {
                $assoc['status'] = 'returned';
            } else {
                $assoc['status'] = 'delivered';
            }
        }

        $assoc['quantity'] = max(0.00001, abs($qtyRaw));

        return $assoc;
    }

    /**
     * @param  mixed  $value
     */
    protected function normalizeKilimallOrderId($value): string
    {
        $s = preg_replace('/^[,\s\'"]+/', '', trim((string) $value));

        if ($s === '' || $s === '-') {
            return $s;
        }

        if (is_numeric($s)) {
            $f = (float) $s;
            if (is_finite($f) && abs($f - round($f)) < 0.00001) {
                return (string) (int) round($f);
            }
        }

        return $s;
    }

    /**
     * @param  mixed  $value
     */
    protected function normalizeKilimallIdCell($value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        if (is_numeric($value)) {
            $f = (float) $value;
            if (abs($f) >= 1e9 || str_contains(strtolower((string) $value), 'e')) {
                return number_format($f, 0, '.', '');
            }

            return trim((string) ((int) $f === $f ? (int) $f : $f));
        }

        return trim((string) $value);
    }

    /**
     * @param  array<int, mixed>  $headerCells
     * @param  array<int, mixed>  $dataCells
     */
    public function mapRow(string $marketplaceKey, array $headerCells, array $dataCells): array
    {
        $aliases = config('marketplace_import.marketplaces.' . $marketplaceKey, []);
        $headers = array_map(function ($h) {
            return $this->normalizeHeaderLabel((string) $h);
        }, $headerCells);

        $assoc = [];
        foreach ($aliases as $field => $labels) {
            $idx = $this->findColumnIndex($headers, (array) $labels);
            if ($idx === null) {
                continue;
            }
            $assoc[$field] = $dataCells[$idx] ?? null;
        }

        return $assoc;
    }

    protected function normalizeHeaderLabel(string $h): string
    {
        $h = trim($h);

        return strtolower(preg_replace('/\s+/', ' ', $h));
    }

    /**
     * @param  array<int, string>  $headersNormalized
     */
    protected function findColumnIndex(array $headersNormalized, array $labels): ?int
    {
        foreach ($labels as $label) {
            $want = $this->normalizeHeaderLabel((string) $label);
            foreach ($headersNormalized as $i => $h) {
                if ($h === $want) {
                    return (int) $i;
                }
            }
        }
        foreach ($labels as $label) {
            $want = $this->normalizeHeaderLabel((string) $label);
            foreach ($headersNormalized as $i => $h) {
                if ($want !== '' && Str::contains($h, $want)) {
                    return (int) $i;
                }
            }
        }

        return null;
    }

    /**
     * Jumia statement file: one sheet row per transaction slice (Item Price / Commission / Shipping).
     * Rows are grouped by Order No + Order Item ID, then merged into one logical order line.
     *
     * @param  \Illuminate\Support\Collection|array<mixed>  $rows
     */
    public function processJumiaStatementSheet(array $headerCells, $rows, int $startIndex): void
    {
        if (! $this->result || ! Schema::hasTable('marketplace_orders')) {
            return;
        }

        $rows = $rows instanceof \Illuminate\Support\Collection ? $rows : collect($rows);
        $indexes = JumiaStatementAggregator::resolveColumnIndexes($headerCells);
        $groups = [];
        $dataRowCount = 0;

        $buffer = [];
        for ($i = $startIndex + 1; $i < $rows->count(); $i++) {
            $dataRowCount++;
            $cells = $this->excelRowToArray($rows->get($i));
            if ($this->isBlankExcelRow($cells)) {
                continue;
            }

            $data = JumiaStatementAggregator::extractRow($headerCells, $cells, $indexes);
            $orderId = trim((string) ($data['order_id'] ?? ''));
            if ($orderId === '') {
                continue;
            }

            $buffer[] = [
                'line' => $i + 1,
                'data' => $data,
                'raw_cells' => $cells,
                'order_id' => $orderId,
            ];
        }

        JumiaStatementAggregator::fillMissingOrderItemIds($buffer);

        foreach ($buffer as $entry) {
            $data = $entry['data'];
            $orderId = $entry['order_id'];
            $itemId = trim((string) ($data['order_item_id'] ?? ''));
            $sku = trim((string) ($data['seller_sku'] ?? ''));
            $excelLine = $entry['line'];
            $groupKey = $orderId . '|' . ($itemId !== '' ? $itemId : ($sku !== '' ? 'sku:' . $sku : 'row:' . $excelLine));

            if (! isset($groups[$groupKey])) {
                $groups[$groupKey] = [];
            }
            $groups[$groupKey][] = [
                'line' => $entry['line'],
                'data' => $data,
                'raw_cells' => $entry['raw_cells'],
            ];
        }

        $this->result->totalRows = $dataRowCount;

        foreach ($groups as $bundle) {
            $consolidated = JumiaStatementAggregator::consolidateGroup($bundle);
            $lineNums = array_column($bundle, 'line');
            $minLine = $lineNums !== [] ? min($lineNums) : 1;

            if ($consolidated === null) {
                $this->logImportError(
                    'jumia',
                    $minLine,
                    'jumia_no_item_price',
                    'Jumia: could not determine item line (no Item Price match and no positive Amount). Check Amount column mapping in config/marketplace_import.php (jumia_column_indexes), or set MARKETPLACE_JUMIA_USE_FIXED_INDEXES=false.',
                    ['excel_rows' => $lineNums]
                );
                $this->result->skippedInvalid++;

                continue;
            }

            $this->processMappedRow('jumia', $consolidated, $minLine, false);
        }
    }

    /**
     * @param  array<string, mixed>  $assoc
     */
    public function processMappedRow(string $marketplaceKey, array $assoc, int $excelRowNumber, $incrementTotalRowCounter = true): void
    {
        if (! $this->result || ! Schema::hasTable('marketplace_orders')) {
            return;
        }

        if ($incrementTotalRowCounter) {
            $this->result->totalRows++;
        }

        $rawForLog = $assoc;

        $orderDateStr = MarketplaceImportDateParser::toDateString($assoc['order_date'] ?? null);

        $orderId = isset($assoc['order_id']) ? trim((string) $assoc['order_id']) : '';
        $sku = isset($assoc['sku']) ? trim((string) $assoc['sku']) : '';
        $productName = isset($assoc['product_name']) ? trim((string) $assoc['product_name']) : '';
        $qty = $this->parseDecimal($assoc['quantity'] ?? 0);
        $price = $this->parseDecimal($assoc['price'] ?? 0);
        $commission = $this->parseDecimal($assoc['commission'] ?? 0);
        $statusRaw = $assoc['status'] ?? '';

        if ($orderId === '' && $sku === '' && $productName === '' && abs($qty) < 0.00001 && abs($price) < 0.00001) {
            $this->result->skippedEmpty++;

            return;
        }

        if ($orderId === '') {
            $this->logImportError($marketplaceKey, $excelRowNumber, 'missing_order_id', 'Order ID is required.', $rawForLog);
            $this->result->skippedInvalid++;

            return;
        }

        if ($sku === '' && $productName === '') {
            $this->logImportError($marketplaceKey, $excelRowNumber, 'missing_identifier', 'Provide SKU or product name.', $rawForLog);
            $this->result->skippedInvalid++;

            return;
        }

        $status = $this->normalizeStatus((string) $statusRaw);
        if ($status === null) {
            $this->logImportError($marketplaceKey, $excelRowNumber, 'bad_status', 'Status must be delivered, returned, or cancelled.', $rawForLog);
            $this->result->skippedInvalid++;

            return;
        }

        if ($qty <= 0) {
            $this->logImportError($marketplaceKey, $excelRowNumber, 'bad_quantity', 'Quantity must be greater than zero.', $rawForLog);
            $this->result->skippedInvalid++;

            return;
        }

        $lineKey = $this->lineKey($marketplaceKey, $orderId, $sku, $productName);
        $displayName = $productName !== '' ? $productName : $sku;

        $product = $this->findProduct($sku !== '' ? $sku : null, $productName);
        if ($product === null && $productName === '' && $sku !== '') {
            $product = $this->findProduct($sku, '');
        }

        $matched = $product !== null;
        if (! $matched) {
            $this->logImportError($marketplaceKey, $excelRowNumber, 'unmatched_product', 'No product matched by SKU or name (item_code / kode_produk / nama_produk).', $rawForLog);
        }

        $totalSales = round($price * $qty, 4);
        $netIncome = round(max(0, $totalSales - $commission), 4);

        try {
            $txMeta = DB::transaction(function () use (
                $marketplaceKey,
                $orderId,
                $lineKey,
                $sku,
                $displayName,
                $qty,
                $price,
                $commission,
                $totalSales,
                $netIncome,
                $status,
                $product,
                $matched,
                $excelRowNumber,
                $rawForLog,
                $orderDateStr
            ) {
                $existing = MarketplaceOrder::query()
                    ->where('marketplace_name', $marketplaceKey)
                    ->where('order_id', $orderId)
                    ->where('line_key', $lineKey)
                    ->first();

                $prevCommitted = $existing ? (float) $existing->stock_units_committed : 0.0;
                $targetReserved = ($status === 'delivered') ? $qty : 0.0;
                $deltaReserved = $matched ? ($targetReserved - $prevCommitted) : 0.0;

                $stockDeduct = false;
                $stockReturn = false;
                $unchanged = false;

                if (abs($deltaReserved) < 0.00001 && $existing !== null) {
                    $unchanged = true;
                }

                if ($matched && $deltaReserved > 0.00001) {
                    /** @var Produk $product */
                    $stockAvail = (float) ($product->stok ?? 0);
                    if ($stockAvail + 0.00001 < $deltaReserved) {
                        throw new RuntimeException('insufficient_stock');
                    }
                    $product->stok = $stockAvail - $deltaReserved;
                    $product->save();
                    $stockDeduct = true;
                } elseif ($matched && $deltaReserved < -0.00001) {
                    /** @var Produk $product */
                    $addBack = abs($deltaReserved);
                    $product->stok = ((float) ($product->stok ?? 0)) + $addBack;
                    $product->save();
                    $stockReturn = true;
                }

                $retailShopId = $this->marketplaceRetailShopIdForStock();
                $shopId = $matched && $product ? (int) $product->shop_id : $retailShopId;
                $vendorId = auth()->user() ? auth()->user()->vendor_id : null;
                $productId = $matched ? $product->id_produk : null;

                $newCommitted = $matched ? $targetReserved : 0.0;

                $orderPayload = [
                    'shop_id' => $shopId,
                    'vendor_id' => $vendorId,
                    'product_id' => $productId,
                    'product_name' => $displayName,
                    'sku' => $sku !== '' ? $sku : null,
                    'quantity' => $qty,
                    'price' => $price,
                    'commission' => $commission,
                    'total_sales' => $totalSales,
                    'net_income' => $netIncome,
                    'status' => $status,
                    'stock_units_committed' => $newCommitted,
                    'raw_row_json' => $rawForLog,
                    'imported_at' => now(),
                ];
                if (Schema::hasColumn('marketplace_orders', 'order_date')) {
                    $orderPayload['order_date'] = $orderDateStr;
                }

                $order = MarketplaceOrder::query()->updateOrCreate(
                    [
                        'marketplace_name' => $marketplaceKey,
                        'order_id' => $orderId,
                        'line_key' => $lineKey,
                    ],
                    $orderPayload
                );

                if ($matched && abs($deltaReserved) > 0.00001) {
                    /** @var Produk $product */
                    $stockChange = -1 * $deltaReserved;
                    // reason: sale = stock out (delivered), return = stock in (return/cancel reversing a delivery)
                    $reason = $deltaReserved > 0 ? 'sale' : 'return';
                    $note = $reason === 'sale'
                        ? 'Marketplace import row #' . $excelRowNumber . ' — delivery (deduct stock)'
                        : 'Marketplace import row #' . $excelRowNumber . ' — return/cancel (restore stock)';
                    if (Schema::hasTable('inventory_logs')) {
                        InventoryLog::query()->create([
                            'product_id' => $product->id_produk,
                            'marketplace_order_id' => $order->id,
                            'stock_change' => $stockChange,
                            'reason' => $reason,
                            'source' => $marketplaceKey,
                            'note' => $note,
                        ]);
                    }
                }

                $this->syncSaleRecord($order, $totalSales, $netIncome, $commission, $status, $qty);

                return [
                    'stock_deduct' => $stockDeduct,
                    'stock_return' => $stockReturn,
                    'unchanged' => $unchanged,
                ];
            });

            if (! empty($txMeta['stock_deduct'])) {
                $this->result->stockDeductEvents++;
            }
            if (! empty($txMeta['stock_return'])) {
                $this->result->stockReturnEvents++;
            }
            if (! empty($txMeta['unchanged'])) {
                $this->result->unchangedRows++;
            }
        } catch (RuntimeException $e) {
            if ($e->getMessage() === 'insufficient_stock') {
                /** @var Produk $product */
                $stockAvail = (float) ($product->stok ?? 0);
                $prevCommitted = 0.0;
                $existing = MarketplaceOrder::query()
                    ->where('marketplace_name', $marketplaceKey)
                    ->where('order_id', $orderId)
                    ->where('line_key', $lineKey)
                    ->first();
                if ($existing) {
                    $prevCommitted = (float) $existing->stock_units_committed;
                }
                $targetReserved = ($status === 'delivered') ? $qty : 0.0;
                $deltaReserved = $targetReserved - $prevCommitted;

                $this->logImportError(
                    $marketplaceKey,
                    $excelRowNumber,
                    'insufficient_stock',
                    'Insufficient stock for "' . ($product->nama_produk ?? 'Product') . '": '
                    . $stockAvail . ' pack(s) available, ' . max(0, $deltaReserved) . ' required.',
                    $rawForLog
                );
                $this->result->skippedInvalid++;
            } else {
                throw $e;
            }

            return;
        }

        if ($matched) {
            $this->result->matchedRows++;
        } else {
            $this->result->unmatchedRows++;
        }

        $this->result->importedRows++;
    }

    protected function syncSaleRecord(
        MarketplaceOrder $order,
        float $totalSales,
        float $netIncome,
        float $commission,
        string $status,
        float $qty
    ): void {
        if (! Schema::hasTable('sales')) {
            return;
        }

        Sale::query()->updateOrCreate(
            ['marketplace_order_id' => $order->id],
            [
                'source_type' => Sale::SOURCE_MARKETPLACE,
                'shop_id' => $order->shop_id,
                'vendor_id' => $order->vendor_id,
                'product_id' => $order->product_id,
                'order_id' => $order->order_id,
                'marketplace_name' => $order->marketplace_name,
                'quantity' => $qty,
                'commission' => $commission,
                'total_sales' => $totalSales,
                'net_income' => $netIncome,
                'status' => $status,
                'imported_at' => $order->imported_at,
            ]
        );
    }

    protected function lineKey(string $marketplaceKey, string $orderId, string $sku, string $productName): string
    {
        return sha1(
            strtolower($marketplaceKey) . '|' . trim($orderId) . '|'
            . strtolower(trim($sku)) . '|' . strtolower(trim($productName))
        );
    }

    protected function parseDecimal($value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }
        if (is_numeric($value)) {
            return (float) $value;
        }
        $s = preg_replace('/[^0-9\.\-]/', '', str_replace(',', '', (string) $value));

        return $s === '' || $s === '-' ? 0.0 : (float) $s;
    }

    protected function normalizeStatus(string $raw): ?string
    {
        $s = strtolower(trim(preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', (string) $raw)));
        if ($s === '') {
            return null;
        }
        if (Str::startsWith($s, 'deliver')) {
            return 'delivered';
        }
        if (Str::startsWith($s, 'ship')) {
            return 'delivered';
        }
        if (Str::startsWith($s, 'return')) {
            return 'returned';
        }
        if (Str::startsWith($s, 'cancel')) {
            return 'cancelled';
        }
        if (Str::startsWith($s, 'complete') || Str::startsWith($s, 'success') || $s === 'closed') {
            return 'delivered';
        }
        if (in_array($s, ['delivered', 'returned', 'cancelled'], true)) {
            return $s;
        }

        return null;
    }

    /**
     * Retail shop whose `produk` rows are reduced (Clickmart / branch — not Main Store).
     *
     * @see Shop::marketplaceInventoryShopId()
     */
    protected function marketplaceRetailShopIdForStock(): ?int
    {
        return Shop::marketplaceInventoryShopId();
    }

    /**
     * Match SKU/name only against retail shop inventory (never main-warehouse stock when
     * a separate retail branch exists — same rule as POS).
     */
    protected function findProduct(?string $sku, string $productName): ?Produk
    {
        if (! Schema::hasColumn('produk', 'shop_id')) {
            return $this->findProductOnQuery(Produk::query(), $sku, $productName);
        }

        $retailShopId = $this->marketplaceRetailShopIdForStock();
        if ($retailShopId !== null) {
            $p = $this->findProductOnQuery(
                Produk::query()->where('shop_id', $retailShopId),
                $sku,
                $productName
            );
            if ($p !== null) {
                return $p;
            }
        }

        return $this->findProductOnQuery(Produk::query()->whereNull('shop_id'), $sku, $productName);
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\Produk>  $q
     */
    protected function findProductOnQuery($q, ?string $sku, string $productName): ?Produk
    {
        if ($sku !== null && trim($sku) !== '') {
            $s = trim($sku);
            $found = (clone $q)->where(function ($w) use ($s) {
                $w->where('item_code', $s)->orWhere('kode_produk', $s);
            })->first();
            if ($found) {
                return $found;
            }
        }

        if (trim($productName) !== '') {
            $name = trim($productName);
            $byExact = (clone $q)->where('nama_produk', $name)->first();
            if ($byExact) {
                return $byExact;
            }

            return (clone $q)->whereRaw('LOWER(TRIM(nama_produk)) = LOWER(?)', [$name])->first();
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $rawRow
     */
    protected function logImportError(
        string $marketplaceKey,
        int $rowNumber,
        string $errorType,
        string $message,
        array $rawRow
    ): void {
        if (! Schema::hasTable('import_errors')) {
            return;
        }

        ImportError::query()->create([
            'shop_id' => $this->marketplaceRetailShopIdForStock() ?? session('current_shop_id'),
            'marketplace_name' => $marketplaceKey,
            'row_number' => $rowNumber,
            'error_type' => $errorType,
            'message' => $message,
            'raw_row_json' => $rawRow,
        ]);
    }

    /**
     * @param  mixed  $row
     * @return array<int, mixed>
     */
    protected function excelRowToArray($row): array
    {
        if ($row instanceof \Illuminate\Support\Collection) {
            return $row->values()->all();
        }

        return is_array($row) ? array_values($row) : [];
    }

    /**
     * @param  array<int, mixed>  $cells
     */
    protected function isBlankExcelRow(array $cells): bool
    {
        foreach ($cells as $c) {
            if ($c !== null && $c !== '' && trim((string) $c) !== '') {
                return false;
            }
        }

        return true;
    }
}
