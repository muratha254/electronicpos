<?php

namespace App\Marketplace;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Kilimall workbooks ship multiple tabs (bill_details, fees, storage, …).
 * We pick the sheet that actually has line-item order data.
 */
class KilimallSheetSelector
{
    /**
     * Preferred sheet title substrings (lowercase), in order.
     *
     * @var array<int, array{0: string, 1?: string}>
     */
    protected static $titlePredicates = [
        ['bill', 'detail'],
        ['bill_detail'],
        ['billdetails'],
        ['settlement'],
        ['order', 'line'],
    ];

    public static function pick(Spreadsheet $spreadsheet): Worksheet
    {
        $preferredNames = config('marketplace_import.kilimall_preferred_sheet_names', []);
        if (is_array($preferredNames) && $preferredNames !== []) {
            foreach ($spreadsheet->getWorksheetIterator() as $sheet) {
                $t = self::normTitle($sheet->getTitle());
                foreach ($preferredNames as $name) {
                    if ($t === self::normTitle((string) $name)) {
                        return $sheet;
                    }
                }
            }
        }

        foreach (static::$titlePredicates as $pred) {
            foreach ($spreadsheet->getWorksheetIterator() as $sheet) {
                $t = self::normTitle($sheet->getTitle());
                if (! isset($pred[1])) {
                    if (str_contains($t, $pred[0])) {
                        return $sheet;
                    }
                } elseif (str_contains($t, $pred[0]) && str_contains($t, $pred[1])) {
                    return $sheet;
                }
            }
        }

        foreach ($spreadsheet->getWorksheetIterator() as $sheet) {
            if (self::headerLooksLikeBillDetails($sheet)) {
                return $sheet;
            }
        }

        return $spreadsheet->getSheet(0);
    }

    protected static function normTitle(string $title): string
    {
        $t = strtolower(trim($title));

        return (string) preg_replace('/[\s_\-]+/', '', $t);
    }

    protected static function headerLooksLikeBillDetails(Worksheet $sheet): bool
    {
        $row = $sheet->rangeToArray('A1:AZ1', null, true, false)[0] ?? [];
        $hay = strtolower(implode(' ', array_map(function ($c) {
            return (string) ($c ?? '');
        }, $row)));

        return (str_contains($hay, 'order_sn') || str_contains($hay, 'order sn'))
            && (str_contains($hay, 'goods') || str_contains($hay, 'sku'));
    }
}
