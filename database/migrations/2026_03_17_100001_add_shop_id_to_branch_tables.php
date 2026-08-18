<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Add shop_id (branch) to all branch-scoped tables for data isolation.
     */
    public function up(): void
    {
        // Prescriptions - branch-scoped
        if (Schema::hasTable('prescriptions') && !Schema::hasColumn('prescriptions', 'shop_id')) {
            Schema::table('prescriptions', function (Blueprint $table) {
                $table->unsignedBigInteger('shop_id')->nullable()->after('id');
                $table->foreign('shop_id')->references('id')->on('shops')->onDelete('set null');
            });
        }

        // Members (customers) - can be per branch or global; isolate per branch
        if (Schema::hasTable('member') && !Schema::hasColumn('member', 'shop_id')) {
            Schema::table('member', function (Blueprint $table) {
                $table->unsignedBigInteger('shop_id')->nullable()->after('id_member');
                $table->foreign('shop_id')->references('id')->on('shops')->onDelete('set null');
            });
        }

        // Daily cash - one opening/closing per branch per date
        if (Schema::hasTable('daily_cash')) {
            if (!Schema::hasColumn('daily_cash', 'shop_id')) {
                Schema::table('daily_cash', function (Blueprint $table) {
                    $table->unsignedBigInteger('shop_id')->nullable()->after('id');
                    $table->foreign('shop_id')->references('id')->on('shops')->onDelete('cascade');
                });
            }
            // Change unique from date to (shop_id, date): drop old date-only unique if present, add composite
            if (Schema::hasColumn('daily_cash', 'shop_id')) {
                $allIndexes = DB::select("SHOW INDEX FROM daily_cash");
                $byKey = collect($allIndexes)->groupBy('Key_name');
                foreach ($byKey as $keyName => $keyColumns) {
                    $columns = $keyColumns->pluck('Column_name')->sort()->values()->toArray();
                    $isUnique = $keyColumns->first()->Non_unique == 0;
                    if ($isUnique && $columns === ['date']) {
                        DB::statement("ALTER TABLE daily_cash DROP INDEX `{$keyName}`");
                        break;
                    }
                }
                // Add composite unique only if not already present
                $hasComposite = collect($allIndexes)->contains(fn ($i) => $i->Key_name === 'daily_cash_shop_id_date_unique');
                if (!$hasComposite) {
                    Schema::table('daily_cash', function (Blueprint $table) {
                        $table->unique(['shop_id', 'date']);
                    });
                }
            }
        }

        // Pengeluaran (expenses) - branch-scoped
        if (Schema::hasTable('pengeluaran') && !Schema::hasColumn('pengeluaran', 'shop_id')) {
            Schema::table('pengeluaran', function (Blueprint $table) {
                $table->unsignedBigInteger('shop_id')->nullable()->after('id_pengeluaran');
                $table->foreign('shop_id')->references('id')->on('shops')->onDelete('set null');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('daily_cash') && Schema::hasColumn('daily_cash', 'shop_id')) {
            Schema::table('daily_cash', function (Blueprint $table) {
                $table->dropUnique(['shop_id', 'date']);
                $table->dropForeign(['shop_id']);
                $table->dropColumn('shop_id');
            });
        }

        if (Schema::hasTable('prescriptions') && Schema::hasColumn('prescriptions', 'shop_id')) {
            Schema::table('prescriptions', function (Blueprint $table) {
                $table->dropForeign(['shop_id']);
                $table->dropColumn('shop_id');
            });
        }

        if (Schema::hasTable('member') && Schema::hasColumn('member', 'shop_id')) {
            Schema::table('member', function (Blueprint $table) {
                $table->dropForeign(['shop_id']);
                $table->dropColumn('shop_id');
            });
        }

        if (Schema::hasTable('pengeluaran') && Schema::hasColumn('pengeluaran', 'shop_id')) {
            Schema::table('pengeluaran', function (Blueprint $table) {
                $table->dropForeign(['shop_id']);
                $table->dropColumn('shop_id');
            });
        }
    }
};
