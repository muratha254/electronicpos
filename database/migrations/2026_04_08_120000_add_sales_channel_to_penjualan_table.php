<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSalesChannelToPenjualanTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('penjualan')) {
            return;
        }

        Schema::table('penjualan', function (Blueprint $table) {
            if (!Schema::hasColumn('penjualan', 'sales_channel')) {
                $table->string('sales_channel', 32)->nullable()->after('payment_method');
            }
        });
    }

    public function down()
    {
        if (!Schema::hasTable('penjualan') || !Schema::hasColumn('penjualan', 'sales_channel')) {
            return;
        }

        Schema::table('penjualan', function (Blueprint $table) {
            $table->dropColumn('sales_channel');
        });
    }
}
