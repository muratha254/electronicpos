<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMarketplaceSalesAndImportErrorsTables extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('sales')) {
            Schema::create('sales', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('shop_id')->nullable()->index();
                $table->unsignedBigInteger('vendor_id')->nullable()->index();
                $table->string('source_type', 32)->index();
                $table->unsignedBigInteger('marketplace_order_id')->nullable()->unique();
                $table->unsignedBigInteger('product_id')->nullable()->index();
                $table->string('order_id', 128)->nullable()->index();
                $table->string('marketplace_name', 64)->nullable()->index();
                $table->decimal('quantity', 14, 4)->default(0);
                $table->decimal('commission', 14, 4)->default(0);
                $table->decimal('total_sales', 14, 4)->default(0);
                $table->decimal('net_income', 14, 4)->default(0);
                $table->string('status', 32)->nullable();
                $table->timestamp('imported_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('import_errors')) {
            Schema::create('import_errors', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('shop_id')->nullable()->index();
                $table->string('marketplace_name', 64)->index();
                $table->unsignedInteger('row_number')->nullable();
                $table->string('error_type', 64)->index();
                $table->text('message')->nullable();
                $table->json('raw_row_json')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('import_errors');
        Schema::dropIfExists('sales');
    }
}
