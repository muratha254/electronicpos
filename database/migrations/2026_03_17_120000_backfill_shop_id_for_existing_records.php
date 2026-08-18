<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Backfill shop_id for existing records.
     *
     * When multi-branch is introduced after data already exists, many rows will have
     * shop_id = NULL. That makes them effectively "global" unless every query is
     * strictly filtered. We assign those old rows to the first (original) shop so
     * newly created branches start empty.
     */
    public function up(): void
    {
        if (!Schema::hasTable('shops')) {
            return;
        }

        $defaultShopId = DB::table('shops')->orderBy('id')->value('id');
        if (!$defaultShopId) {
            return;
        }

        $tables = [
            'penjualan',
            'penjualan_detail',
            'pembelian',
            'pembelian_detail',
            'supplier',
            'kategori',
            'users',
            'prescriptions',
            'member',
            'daily_cash',
            'pengeluaran',
            // add more here as you migrate other modules
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'shop_id')) {
                DB::table($table)->whereNull('shop_id')->update(['shop_id' => $defaultShopId]);
            }
        }
    }

    public function down(): void
    {
        // Intentionally no-op: we cannot safely "un-assign" historical data.
    }
};

