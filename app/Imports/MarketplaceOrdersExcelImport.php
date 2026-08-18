<?php

namespace App\Imports;

use App\Services\MarketplaceImportService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;

class MarketplaceOrdersExcelImport implements ToCollection
{
    /** @var MarketplaceImportService */
    protected $service;

    /** @var string */
    protected $marketplaceKey;

    public function __construct(MarketplaceImportService $service, string $marketplaceKey)
    {
        $this->service = $service;
        $this->marketplaceKey = $marketplaceKey;
    }

    public function collection(Collection $rows): void
    {
        $headingRow = (int) config('marketplace_import.heading_row', 1);
        $startIndex = max(0, $headingRow - 1);
        $rows = $rows->values();

        if ($rows->count() <= $startIndex) {
            return;
        }

        $headerSource = $rows->get($startIndex);
        $headerCells = $this->rowToArray($headerSource);

        if ($this->marketplaceKey === 'jumia') {
            $this->service->processJumiaStatementSheet($headerCells, $rows, $startIndex);

            return;
        }

        for ($i = $startIndex + 1; $i < $rows->count(); $i++) {
            $dataCells = $this->rowToArray($rows->get($i));
            $assoc = $this->service->mapRow($this->marketplaceKey, $headerCells, $dataCells);
            $rowNumber = $i + 1;
            $this->service->processMappedRow($this->marketplaceKey, $assoc, $rowNumber, true);
        }
    }

    /**
     * @param  mixed  $row
     */
    protected function rowToArray($row): array
    {
        if ($row instanceof Collection) {
            return $row->map(function ($cell) {
                return $cell;
            })->values()->all();
        }

        return is_array($row) ? array_values($row) : [];
    }
}
