<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddChannelOrderReferenceToPenjualanDetailTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('penjualan_detail')) {
            return;
        }
        if (Schema::hasColumn('penjualan_detail', 'channel_order_reference')) {
            return;
        }

        Schema::table('penjualan_detail', function (Blueprint $table) {
            $table->string('channel_order_reference', 128)->nullable();
        });
    }

    public function down()
    {
        if (!Schema::hasTable('penjualan_detail') || !Schema::hasColumn('penjualan_detail', 'channel_order_reference')) {
            return;
        }

        Schema::table('penjualan_detail', function (Blueprint $table) {
            $table->dropColumn('channel_order_reference');
        });
    }
}
