<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('purchase_order_batches') || !Schema::hasColumn('purchase_order_batches', 'shop_id')) {
            return;
        }

        // If a PO batch mixes products from multiple shops, set batch.shop_id = NULL
        // so it never shows up under any branch.
        DB::statement("
            UPDATE purchase_order_batches pob
            SET pob.shop_id = (
                SELECT MIN(p.shop_id)
                FROM purchase_order_batch_items poi
                INNER JOIN produk p ON p.id_produk = poi.produk_id
                WHERE poi.batch_id = pob.id
            )
            WHERE (
                SELECT COUNT(DISTINCT p.shop_id)
                FROM purchase_order_batch_items poi
                INNER JOIN produk p ON p.id_produk = poi.produk_id
                WHERE poi.batch_id = pob.id
            ) = 1
        ");

        DB::statement("
            UPDATE purchase_order_batches pob
            SET pob.shop_id = NULL
            WHERE (
                SELECT COUNT(DISTINCT p.shop_id)
                FROM purchase_order_batch_items poi
                INNER JOIN produk p ON p.id_produk = poi.produk_id
                WHERE poi.batch_id = pob.id
            ) <> 1
        ");

        // Keep goods_received in sync with its batch
        if (Schema::hasTable('goods_received') && Schema::hasColumn('goods_received', 'shop_id')) {
            DB::statement("
                UPDATE goods_received gr
                INNER JOIN purchase_order_batches pob ON pob.id = gr.batch_id
                SET gr.shop_id = pob.shop_id
            ");
        }
    }

    public function down(): void
    {
        // Intentionally no-op: mixed batches cannot be safely reconstructed.
    }
};

