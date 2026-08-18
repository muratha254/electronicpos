<?php

namespace App\Marketplace;

use App\Support\MarketplaceImportDateParser;
use Illuminate\Support\Str;

/**
 * Jumia seller statements use several rows per order line (Item Price, Commission, Shipping).
 * This class groups raw rows and builds a single logical line for inventory/sales.
 */
class JumiaStatementAggregator
{
    /**
     * Copy Order Item ID down and up within the same Order No. so fee rows group with the item line.
     *
     * @param  array<int, array{line:int,data:array,raw_cells:array,order_id:string}>  $buffer
     */
    public static function fillMissingOrderItemIds(array &$buffer): void
    {
        $last = [];
        foreach ($buffer as &$row) {
            $oid = $row['order_id'];
            $iid = trim((string) ($row['data']['order_item_id'] ?? ''));
            if ($iid !== '') {
                $last[$oid] = $iid;
            } elseif (isset($last[$oid])) {
                $row['data']['order_item_id'] = $last[$oid];
            }
        }
        unset($row);

        $next = [];
        for ($i = count($buffer) - 1; $i >= 0; $i--) {
            $oid = $buffer[$i]['order_id'];
            $iid = trim((string) ($buffer[$i]['data']['order_item_id'] ?? ''));
            if ($iid !== '') {
                $next[$oid] = $iid;
            } elseif (isset($next[$oid])) {
                $buffer[$i]['data']['order_item_id'] = $next[$oid];
            }
        }
    }

    /**
     * @param  array<int, mixed>  $headerCells
     * @param  array<int, mixed>  $dataCells
     * @param  array<string, int|null>  $indexes  column index (0-based) per field; null = missing
     */
    public static function extractRow(array $headerCells, array $dataCells, array $indexes): array
    {
        $g = function ($key) use ($indexes, $dataCells) {
            $i = $indexes[$key] ?? null;
            if ($i === null || ! isset($dataCells[$i])) {
                return null;
            }

            return $dataCells[$i];
        };

        return [
            'transaction_type' => $g('transaction_type'),
            'transaction_date' => $g('transaction_date'),
            'details' => $g('details'),
            'seller_sku' => $g('seller_sku'),
            'amount' => $g('amount'),
            'order_id' => $g('order_no'),
            'order_item_id' => $g('order_item_id'),
            'shipping_status' => $g('shipping_status'),
        ];
    }

    /**
     * Resolve 0-based column indexes. Prefer config; fall back to header name search.
     *
     * @param  array<int, mixed>  $headerCells
     * @return array<string, int|null>
     */
    public static function resolveColumnIndexes(array $headerCells): array
    {
        $defaults = config('marketplace_import.jumia_column_indexes', []);
        $useFixed = (bool) config('marketplace_import.jumia_use_fixed_column_indexes', true);

        $headers = [];
        foreach ($headerCells as $i => $h) {
            $headers[$i] = self::norm((string) $h);
        }

        if ($useFixed && ! empty($defaults) && is_array($defaults)) {
            $resolved = [];
            foreach ($defaults as $key => $idx) {
                if ($idx !== null && $idx !== '') {
                    $resolved[$key] = (int) $idx;
                }
            }
            if (isset($resolved['transaction_type'], $resolved['amount'], $resolved['order_no'])) {
                return array_merge([
                    'transaction_date' => null,
                    'transaction_type' => null,
                    'transaction_reference' => null,
                    'transaction_status_col' => null,
                    'details' => null,
                    'seller_sku' => null,
                    'jumia_sku' => null,
                    'amount' => null,
                    'statement_start' => null,
                    'statement_end' => null,
                    'paid_status' => null,
                    'order_no' => null,
                    'order_item_id' => null,
                    'shipping_status' => null,
                ], $resolved);
            }
        }

        return [
            'transaction_date' => self::findCol($headers, [
                'transaction date',
            ]),
            'transaction_type' => self::findCol($headers, [
                'transaction type',
                'transact',
            ], true),
            'details' => self::findCol($headers, ['details', 'detail', 'product description']),
            'seller_sku' => self::findCol($headers, ['seller sku', 'seller_sku', 'merchant sku']),
            'amount' => self::findCol($headers, ['amount']),
            'order_no' => self::findCol($headers, ['order no.', 'order no', 'order number', 'order id']),
            'order_item_id' => self::findCol($headers, ['order item id', 'order iter', 'order item']),
            'shipping_status' => self::findCol($headers, [
                'order status',
                'shipping status',
                'shipping i',
                'shipping stat',
            ]),
        ];
    }

    protected static function norm(string $h): string
    {
        $h = trim($h);

        return strtolower(preg_replace('/\s+/', ' ', $h));
    }

    /**
     * @param  array<int, string>  $headersNormalized  index => normalized header
     * @param  array<int, string>  $candidates
     * @param  bool  $preferFirstTransact  first "transact*" column wins (Transaction Type)
     */
    protected static function findCol(
        array $headersNormalized,
        array $candidates,
        $preferFirstTransact = false
    ): ?int {
        foreach ($candidates as $want) {
            $want = self::norm($want);
            foreach ($headersNormalized as $i => $h) {
                if ($want !== '' && $h === $want) {
                    return (int) $i;
                }
            }
        }
        foreach ($candidates as $want) {
            $want = self::norm($want);
            foreach ($headersNormalized as $i => $h) {
                if ($want !== '' && Str::contains($h, $want)) {
                    return (int) $i;
                }
            }
        }

        if ($preferFirstTransact) {
            foreach ($headersNormalized as $i => $h) {
                if (Str::startsWith($h, 'transact') && ! Str::contains($h, 'reference')) {
                    return (int) $i;
                }
            }
        }

        return null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $groupRows  list of ['line' => int, 'data' => array, 'raw_cells' => array]
     * @return array<string, mixed>|null  consolidated assoc for processMappedRow
     */
    public static function consolidateGroup(array $groupRows): ?array
    {
        if ($groupRows === []) {
            return null;
        }

        $itemPrice = null;
        $commissionSum = 0.0;
        $shippingSum = 0.0;
        $orderId = '';
        $orderItemId = '';
        $sku = '';
        $name = '';
        $statusRaw = '';
        $lines = [];

        foreach ($groupRows as $entry) {
            $d = $entry['data'];
            $lines[] = $entry['line'];
            $t = strtolower(trim((string) ($d['transaction_type'] ?? '')));
            $amt = self::parseDecimalLocal($d['amount'] ?? 0);

            if ($orderId === '' && ! empty($d['order_id'])) {
                $orderId = trim((string) $d['order_id']);
            }
            if ($orderItemId === '' && ! empty($d['order_item_id'])) {
                $orderItemId = trim((string) $d['order_item_id']);
            }

            if ($statusRaw === '' && ! empty($d['shipping_status'])) {
                $statusRaw = trim((string) $d['shipping_status']);
            }

            if (self::isItemPriceTransactionType($t)) {
                $itemPrice = abs($amt);
                $sku = trim((string) ($d['seller_sku'] ?? ''));
                $name = trim((string) ($d['details'] ?? ''));
                if ($statusRaw === '' && ! empty($d['shipping_status'])) {
                    $statusRaw = trim((string) $d['shipping_status']);
                }
            } elseif ($t !== '' && Str::contains($t, 'commission')) {
                $commissionSum += abs($amt);
            } elseif ($t !== '' && Str::contains($t, 'shipping') && ! Str::contains($t, 'status')) {
                $shippingSum += abs($amt);
            }

            if (($sku === '' || $name === '') && ! empty($d['seller_sku'])) {
                $sku = $sku !== '' ? $sku : trim((string) $d['seller_sku']);
            }
            if ($name === '' && ! empty($d['details'])) {
                $name = trim((string) $d['details']);
            }
        }

        if ($orderId === '') {
            return null;
        }

        if ($itemPrice === null) {
            $inferred = self::inferItemPriceFromAmounts($groupRows);
            if ($inferred !== null) {
                $itemPrice = $inferred['item_price'];
                if ($sku === '') {
                    $sku = $inferred['sku'];
                }
                if ($name === '') {
                    $name = $inferred['name'];
                }
                if ($statusRaw === '' && $inferred['shipping_status'] !== '') {
                    $statusRaw = $inferred['shipping_status'];
                }
            }
        }

        if ($itemPrice === null) {
            return null;
        }

        if (trim((string) $statusRaw) === '') {
            $statusRaw = 'DELIVERED';
        }

        $qty = 1.0;
        $price = $itemPrice / max(1e-8, $qty);
        $commission = $commissionSum + $shippingSum;

        $minLine = min($lines);

        $orderDateStrings = [];
        foreach ($groupRows as $entry) {
            $td = $entry['data']['transaction_date'] ?? null;
            $ds = MarketplaceImportDateParser::toDateString($td);
            if ($ds !== null) {
                $orderDateStrings[] = $ds;
            }
        }
        $orderDate = $orderDateStrings !== [] ? min($orderDateStrings) : null;

        return [
            'order_id' => $orderId,
            'order_date' => $orderDate,
            'product_name' => $name,
            'sku' => $sku,
            'quantity' => $qty,
            'price' => $price,
            'commission' => $commission,
            'status' => $statusRaw,
            '_jumia_group' => [
                'order_item_id' => $orderItemId,
                'item_price_total' => $itemPrice,
                'commission_rows_total' => $commissionSum,
                'shipping_rows_total' => $shippingSum,
                'excel_rows' => $lines,
            ],
        ];
    }

    protected static function parseDecimalLocal($value): float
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

    protected static function isItemPriceTransactionType(string $t): bool
    {
        $t = strtolower(trim($t));
        if ($t === '') {
            return false;
        }
        if (Str::contains($t, 'item') && Str::contains($t, 'price')) {
            return true;
        }
        if ($t === 'itemprice' || preg_match('/^item\s*price$/', $t)) {
            return true;
        }
        if (Str::contains($t, 'product') && Str::contains($t, 'price')) {
            return true;
        }

        return false;
    }

    /**
     * When Transaction Type is blank or non-standard, pick the line with the largest
     * positive Amount (Jumia: item price is typically positive; fees are negative).
     *
     * @param  array<int, array<string, mixed>>  $groupRows
     * @return array{item_price: float, sku: string, name: string, shipping_status: string}|null
     */
    protected static function inferItemPriceFromAmounts(array $groupRows): ?array
    {
        $bestAmt = 0.0;
        $best = null;

        foreach ($groupRows as $entry) {
            $d = $entry['data'];
            $raw = $d['amount'] ?? 0;
            $parsed = self::parseDecimalLocal($raw);
            $t = strtolower(trim((string) ($d['transaction_type'] ?? '')));

            if ($parsed <= 0) {
                continue;
            }
            if ($t !== '') {
                if (Str::contains($t, 'commission')) {
                    continue;
                }
                if ((Str::contains($t, 'shipping') || $t === 'shipping') && ! Str::contains($t, 'status')) {
                    continue;
                }
            }

            if ($parsed > $bestAmt) {
                $bestAmt = $parsed;
                $best = $d;
            }
        }

        if ($best === null || $bestAmt <= 0) {
            return null;
        }

        return [
            'item_price' => $bestAmt,
            'sku' => trim((string) ($best['seller_sku'] ?? '')),
            'name' => trim((string) ($best['details'] ?? '')),
            'shipping_status' => trim((string) ($best['shipping_status'] ?? '')),
        ];
    }
}
