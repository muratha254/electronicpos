<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('goods_received')) {
            return;
        }

        if (!Schema::hasColumn('goods_received', 'shop_id')) {
            Schema::table('goods_received', function (Blueprint $table) {
                $table->unsignedBigInteger('shop_id')->nullable()->after('batch_id');
                $table->foreign('shop_id')->references('id')->on('shops')->onDelete('set null');
            });
        }

        // Backfill shop_id from the parent purchase order batch
        if (Schema::hasColumn('goods_received', 'shop_id')) {
            DB::statement("
                UPDATE goods_received gr
                INNER JOIN purchase_order_batches pob ON pob.id = gr.batch_id
                SET gr.shop_id = pob.shop_id
                WHERE gr.shop_id IS NULL
            ");
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('goods_received') && Schema::hasColumn('goods_received', 'shop_id')) {
            Schema::table('goods_received', function (Blueprint $table) {
                $table->dropForeign(['shop_id']);
                $table->dropColumn('shop_id');
            });
        }
    }
};

