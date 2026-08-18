<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMarketplaceSaleItemsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('marketplace_sale_items')) {
            return;
        }

        Schema::create('marketplace_sale_items', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('shop_id')->nullable()->index();
            $table->unsignedBigInteger('vendor_id')->nullable()->index();
            $table->string('product_name');
            $table->unsignedBigInteger('id_produk')->nullable()->index();
            $table->string('platform', 32);
            $table->decimal('quantity', 12, 3);
            $table->string('order_reference', 128)->nullable();
            $table->text('notes')->nullable();
            $table->string('delivery_status', 24)->default('pending')->index();
            $table->timestamp('delivered_at')->nullable();
            $table->string('issue_type', 64)->nullable();
            $table->text('issue_notes')->nullable();
            $table->timestamp('issue_reported_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('marketplace_sale_items');
    }
}
