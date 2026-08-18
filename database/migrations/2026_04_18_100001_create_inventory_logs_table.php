<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateInventoryLogsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('inventory_logs')) {
            return;
        }

        Schema::create('inventory_logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('product_id')->index();
            $table->unsignedBigInteger('marketplace_order_id')->nullable()->index();
            /** Signed stock change in pack units (negative = deduction). */
            $table->decimal('stock_change', 14, 4);
            $table->string('reason', 64)->index();
            $table->string('source', 32)->index();
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('inventory_logs');
    }
}
