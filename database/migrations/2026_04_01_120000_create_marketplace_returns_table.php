<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMarketplaceReturnsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('marketplace_returns')) {
            return;
        }

        Schema::create('marketplace_returns', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('shop_id')->nullable()->index();
            $table->unsignedBigInteger('vendor_id')->nullable()->index();
            $table->string('product_name');
            $table->unsignedBigInteger('id_produk')->nullable()->index();
            $table->string('platform', 32);
            $table->decimal('quantity', 12, 3);
            $table->string('reason', 64);
            $table->decimal('refund_amount', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->string('status', 24)->default('pending')->index();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('processed_by')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('marketplace_returns');
    }
}
