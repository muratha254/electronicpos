<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('purchase_order_batch_items')) {
            return;
        }

        if (!Schema::hasColumn('purchase_order_batch_items', 'approved_quantity')) {
            Schema::table('purchase_order_batch_items', function (Blueprint $table) {
                $table->unsignedInteger('approved_quantity')->nullable()->after('quantity');
            });
        }

        // Backfill: align approved qty with historical batch status
        if (Schema::hasTable('purchase_order_batches')) {
            DB::statement('
                UPDATE purchase_order_batch_items bi
                INNER JOIN purchase_order_batches b ON b.id = bi.batch_id
                SET bi.approved_quantity = bi.quantity
                WHERE b.status IN (\'approved\', \'approved_with_edit\', \'partially_received\', \'completed\')
                  AND bi.approved_quantity IS NULL
            ');
            DB::statement('
                UPDATE purchase_order_batch_items bi
                INNER JOIN purchase_order_batches b ON b.id = bi.batch_id
                SET bi.approved_quantity = 0
                WHERE b.status = \'rejected\'
                  AND bi.approved_quantity IS NULL
            ');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('purchase_order_batch_items') && Schema::hasColumn('purchase_order_batch_items', 'approved_quantity')) {
            Schema::table('purchase_order_batch_items', function (Blueprint $table) {
                $table->dropColumn('approved_quantity');
            });
        }
    }
};
