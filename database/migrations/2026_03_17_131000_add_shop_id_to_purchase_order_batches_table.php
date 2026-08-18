<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('purchase_order_batches')) {
            return;
        }

        if (!Schema::hasColumn('purchase_order_batches', 'shop_id')) {
            Schema::table('purchase_order_batches', function (Blueprint $table) {
                $table->unsignedBigInteger('shop_id')->nullable()->after('supplier_id');
                $table->foreign('shop_id')->references('id')->on('shops')->onDelete('set null');
            });
        }

        // Backfill shop_id from products in the batch (only when shop_id is NULL)
        // If a batch mixes products from multiple shops, we pick MIN(shop_id).
        if (Schema::hasColumn('purchase_order_batches', 'shop_id')) {
            DB::statement("
                UPDATE purchase_order_batches pob
                SET pob.shop_id = (
                    SELECT MIN(p.shop_id)
                    FROM purchase_order_batch_items poi
                    INNER JOIN produk p ON p.id_produk = poi.produk_id
                    WHERE poi.batch_id = pob.id
                )
                WHERE pob.shop_id IS NULL
            ");
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('purchase_order_batches') && Schema::hasColumn('purchase_order_batches', 'shop_id')) {
            Schema::table('purchase_order_batches', function (Blueprint $table) {
                $table->dropForeign(['shop_id']);
                $table->dropColumn('shop_id');
            });
        }
    }
};

