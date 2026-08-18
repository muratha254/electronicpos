<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePenjualanReturnsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('penjualan_returns')) {
            Schema::create('penjualan_returns', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('id_penjualan');
                $table->unsignedBigInteger('id_penjualan_detail');
                $table->unsignedBigInteger('id_produk');
                $table->decimal('returned_quantity', 15, 3)->default(0);
                $table->string('sale_type', 10)->nullable();
                $table->string('platform', 50)->nullable();
                $table->string('return_condition', 30)->default('customer_return');
                $table->string('reason')->nullable();
                $table->unsignedBigInteger('processed_by')->nullable();
                $table->timestamps();

                $table->index('id_penjualan');
                $table->index('id_penjualan_detail');
                $table->index('id_produk');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('penjualan_returns');
    }
}
