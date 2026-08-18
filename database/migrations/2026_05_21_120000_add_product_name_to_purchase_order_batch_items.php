<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('purchase_order_batch_items') && ! Schema::hasColumn('purchase_order_batch_items', 'product_name')) {
            Schema::table('purchase_order_batch_items', function (Blueprint $table) {
                $table->string('product_name', 255)->nullable()->after('produk_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('purchase_order_batch_items', 'product_name')) {
            Schema::table('purchase_order_batch_items', function (Blueprint $table) {
                $table->dropColumn('product_name');
            });
        }
    }
};
