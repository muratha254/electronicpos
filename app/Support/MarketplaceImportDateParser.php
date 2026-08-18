<?php

namespace App\Support;

use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Parses marketplace spreadsheet date cells into Y-m-d for storage on marketplace_orders.order_date.
 */
class MarketplaceImportDateParser
{
    /**
     * @param  mixed  $value
     */
    public static function toDateString($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->format('Y-m-d');
        }

        if (is_numeric($value)) {
            $n = (float) $value;
            // Typical Excel serial range (days since 1900-01-01)
            if ($n > 20000 && $n < 120000) {
                try {
                    $dt = ExcelDate::excelToDateTimeObject($n);

                    return $dt->format('Y-m-d');
                } catch (\Throwable $e) {
                    // fall through
                }
            }
        }

        $s = trim((string) $value);
        if ($s === '' || $s === '-') {
            return null;
        }

        try {
            return Carbon::parse($s)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }
}
