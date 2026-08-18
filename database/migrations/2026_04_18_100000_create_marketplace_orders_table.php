<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMarketplaceOrdersTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('marketplace_orders')) {
            return;
        }

        Schema::create('marketplace_orders', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('shop_id')->nullable()->index();
            $table->unsignedBigInteger('vendor_id')->nullable()->index();
            $table->string('marketplace_name', 64)->index();
            $table->string('order_id', 128);
            $table->string('line_key', 64)->index();
            $table->unsignedBigInteger('product_id')->nullable()->index();
            $table->string('product_name');
            $table->string('sku', 128)->nullable();
            $table->decimal('quantity', 14, 4);
            $table->decimal('price', 14, 4);
            $table->decimal('commission', 14, 4)->default(0);
            $table->decimal('total_sales', 14, 4)->default(0);
            $table->decimal('net_income', 14, 4)->default(0);
            $table->string('status', 32)->index();
            /** Net units currently deducted from inventory for this row (packs). */
            $table->decimal('stock_units_committed', 14, 4)->default(0);
            $table->json('raw_row_json')->nullable();
            $table->timestamp('imported_at')->nullable();
            $table->timestamps();

            $table->unique(['marketplace_name', 'order_id', 'line_key'], 'marketplace_orders_unique_line');
        });
    }

    public function down()
    {
        Schema::dropIfExists('marketplace_orders');
    }
}
