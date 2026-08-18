<?php

namespace App\Marketplace;

class MarketplaceImportResult
{
    /** @var int */
    public $totalRows = 0;

    /** @var int */
    public $importedRows = 0;

    /** @var int */
    public $matchedRows = 0;

    /** @var int */
    public $unmatchedRows = 0;

    /** @var int */
    public $stockDeductEvents = 0;

    /** @var int */
    public $stockReturnEvents = 0;

    /** @var int */
    public $skippedEmpty = 0;

    /** @var int */
    public $skippedInvalid = 0;

    /** @var int */
    public $unchangedRows = 0;

    public function toArray(): array
    {
        return [
            'total_rows' => $this->totalRows,
            'imported_rows' => $this->importedRows,
            'matched_rows' => $this->matchedRows,
            'unmatched_rows' => $this->unmatchedRows,
            'stock_deduct_events' => $this->stockDeductEvents,
            'stock_return_events' => $this->stockReturnEvents,
            'skipped_empty' => $this->skippedEmpty,
            'skipped_invalid' => $this->skippedInvalid,
            'unchanged_rows' => $this->unchangedRows,
            /** Rows that matched DB state with no stock movement (idempotent) */
            'duplicate_skipped' => $this->unchangedRows,
        ];
    }
}
