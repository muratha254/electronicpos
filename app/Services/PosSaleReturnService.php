<?php

namespace App\Services;

use App\Models\MarketplaceReturn;
use App\Models\Penjualan;
use App\Models\PenjualanDetail;
use App\Models\PenjualanReturn;
use App\Models\Produk;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PosSaleReturnService
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public const REASON_DAMAGED = 'damaged_item';
    public const REASON_WRONG = 'wrong_item';
    public const REASON_NOT_AS_DESCRIBED = 'not_as_described';
    public const REASON_CHANGED_MIND = 'customer_changed_mind';
    public const REASON_OTHER = 'other';

    /** Reasons that put quantity back into sellable stock when approved. */
    public static function reasonRestocksInventory(string $reasonCode): bool
    {
        return in_array($reasonCode, [
            self::REASON_NOT_AS_DESCRIBED,
            self::REASON_CHANGED_MIND,
            self::REASON_OTHER,
            self::REASON_WRONG,
        ], true);
    }

    /**
     * Quantities reserved against a line while waiting for approval.
     */
    public static function statusesThatReserveReturnQuantity(): array
    {
        return [self::STATUS_PENDING, self::STATUS_APPROVED];
    }

    /**
     * @param  array<int, array{id_penjualan_detail: int, qty: float, reason?: string}>  $items
     * @return Collection<int, PenjualanReturn> keyed by id_penjualan_detail
     */
    public function processReturnLines(Penjualan $sale, array $items, ?string $defaultReasonCode, int $processedById): Collection
    {
        $created = collect();

        DB::transaction(function () use ($sale, $items, $defaultReasonCode, $processedById, &$created) {
            $merged = [];
            foreach ($items as $row) {
                $qty = round((float) ($row['qty'] ?? 0), 3);
                if ($qty <= 0) {
                    continue;
                }
                $detailId = (int) ($row['id_penjualan_detail'] ?? 0);
                if ($detailId < 1) {
                    throw new \InvalidArgumentException('Each returned line must include a valid sale line id.');
                }
                $reasonCode = $row['reason'] ?? $defaultReasonCode;
                if ($reasonCode === null || $reasonCode === '') {
                    throw new \InvalidArgumentException('Each returned line must have a return reason.');
                }
                if (!isset($merged[$detailId])) {
                    $merged[$detailId] = ['qty' => 0.0, 'reason' => $reasonCode];
                }
                $merged[$detailId]['qty'] += $qty;
                $merged[$detailId]['reason'] = $reasonCode;
            }

            if (count($merged) === 0) {
                throw new \InvalidArgumentException('No return quantities to process.');
            }

            foreach ($merged as $detailId => $bundle) {
                $qty = round((float) $bundle['qty'], 3);
                $reasonCode = $bundle['reason'];

                $detail = PenjualanDetail::where('id_penjualan', $sale->id_penjualan)
                    ->where('id_penjualan_detail', $detailId)
                    ->firstOrFail();

                $sumQuery = PenjualanReturn::where('id_penjualan_detail', $detail->id_penjualan_detail);
                if (Schema::hasColumn('penjualan_returns', 'status')) {
                    $sumQuery->whereIn('status', self::statusesThatReserveReturnQuantity());
                }
                $alreadyReturned = (float) $sumQuery->sum('returned_quantity');

                $soldQty = round((float) $detail->jumlah, 3);
                $remainingQty = max(0.0, $soldQty - $alreadyReturned);

                if ($qty > $remainingQty + 0.0001) {
                    throw new \InvalidArgumentException('Returned quantity for one or more items exceeds returnable quantity.');
                }

                $restocks = self::reasonRestocksInventory($reasonCode);

                $returnPlatform = $sale->resolvedMarketplacePlatform();

                $payload = [
                    'id_penjualan' => $sale->id_penjualan,
                    'id_penjualan_detail' => $detail->id_penjualan_detail,
                    'id_produk' => $detail->id_produk,
                    'returned_quantity' => $qty,
                    'sale_type' => $detail->sale_type ?? 'pack',
                    'platform' => $returnPlatform === 'kilimall' ? 'Kilimall' : ($returnPlatform === 'jumia' ? 'Jumia' : 'Direct Sale'),
                    'return_condition' => $reasonCode,
                    'reason' => $reasonCode,
                    'processed_by' => $processedById,
                ];

                if (Schema::hasColumn('penjualan_returns', 'reason_code')) {
                    $payload['reason_code'] = $reasonCode;
                }
                if (Schema::hasColumn('penjualan_returns', 'restocks_inventory')) {
                    $payload['restocks_inventory'] = $restocks;
                }
                if (Schema::hasColumn('penjualan_returns', 'loss_amount')) {
                    $payload['loss_amount'] = 0;
                }
                if (Schema::hasColumn('penjualan_returns', 'status')) {
                    $payload['status'] = self::STATUS_PENDING;
                }

                /** @var PenjualanReturn $model */
                $model = PenjualanReturn::create($payload);
                $created->put((int) $detailId, $model);
            }
        });

        return $created;
    }

    /**
     * Apply stock restock and/or loss to sales history (admin approval only).
     */
    public function approveReturn(PenjualanReturn $return, int $approvedById): void
    {
        DB::transaction(function () use ($return, $approvedById) {
            $return->refresh();

            if (Schema::hasColumn('penjualan_returns', 'status') && $return->status !== self::STATUS_PENDING) {
                throw new \InvalidArgumentException('Only pending returns can be approved.');
            }

            $detail = PenjualanDetail::where('id_penjualan', $return->id_penjualan)
                ->where('id_penjualan_detail', $return->id_penjualan_detail)
                ->firstOrFail();

            $reasonCode = $return->reason_code ?? $return->return_condition ?? $return->reason ?? self::REASON_CHANGED_MIND;
            $restocks = self::reasonRestocksInventory((string) $reasonCode);
            $qty = round((float) $return->returned_quantity, 3);

            $jumlahRaw = (float) $detail->jumlah;
            $unitValue = ($jumlahRaw > 0) ? ((float) $detail->subtotal / $jumlahRaw) : 0.0;
            // Reduce the sale line by the value of returned units for every approved return (restock and non-restock).
            // Restock reasons also put quantity back on hand; damaged-only does not restock but still deducts sale value.
            $lossAmount = round($qty * $unitValue, 2);

            $produk = Produk::findOrFail($detail->id_produk);
            $saleType = $detail->sale_type ?? 'pack';
            $unitsPerPack = max(1, (int) ($produk->units_per_pack ?? 1));

            if ($restocks) {
                if ($saleType === 'loose') {
                    $packsToRestore = $qty / $unitsPerPack;
                    $produk->stok += $packsToRestore;
                } else {
                    $produk->stok += $qty;
                }
                $produk->save();
            }

            if (Schema::hasColumn('penjualan_returns', 'loss_amount')) {
                $return->loss_amount = $lossAmount;
            }
            if (Schema::hasColumn('penjualan_returns', 'status')) {
                $return->status = self::STATUS_APPROVED;
            }
            if (Schema::hasColumn('penjualan_returns', 'approved_by')) {
                $return->approved_by = $approvedById;
            }
            if (Schema::hasColumn('penjualan_returns', 'approved_at')) {
                $return->approved_at = now();
            }
            $return->save();

            // Keep marketplace log in sync (approved = inventory/sale line adjusted; refunded is a separate step on Returns UI)
            if (Schema::hasTable('marketplace_returns') && Schema::hasColumn('marketplace_returns', 'id_penjualan_return')) {
                $mrUpdate = [
                    'status' => MarketplaceReturn::STATUS_APPROVED,
                    'processed_at' => now(),
                    'processed_by' => $approvedById,
                ];
                if (Schema::hasColumn('marketplace_returns', 'refund_amount')) {
                    $mrUpdate['refund_amount'] = $lossAmount;
                }
                MarketplaceReturn::where('id_penjualan_return', $return->id)->update($mrUpdate);
            }
        });
    }

    public function rejectReturn(PenjualanReturn $return, int $rejectedById): void
    {
        DB::transaction(function () use ($return, $rejectedById) {
            $return->refresh();

            if (Schema::hasColumn('penjualan_returns', 'status') && $return->status !== self::STATUS_PENDING) {
                throw new \InvalidArgumentException('Only pending returns can be rejected.');
            }

            if (Schema::hasColumn('penjualan_returns', 'status')) {
                $return->status = self::STATUS_REJECTED;
            }
            if (Schema::hasColumn('penjualan_returns', 'rejected_by')) {
                $return->rejected_by = $rejectedById;
            }
            if (Schema::hasColumn('penjualan_returns', 'rejected_at')) {
                $return->rejected_at = now();
            }
            $return->save();

            if (Schema::hasTable('marketplace_returns') && Schema::hasColumn('marketplace_returns', 'id_penjualan_return')) {
                MarketplaceReturn::where('id_penjualan_return', $return->id)->update([
                    'status' => MarketplaceReturn::STATUS_REJECTED,
                    'processed_at' => now(),
                    'processed_by' => $rejectedById,
                ]);
            }
        });
    }
}
