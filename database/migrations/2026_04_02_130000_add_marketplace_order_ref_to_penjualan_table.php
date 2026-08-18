<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMarketplaceOrderRefToPenjualanTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('penjualan')) {
            return;
        }
        if (Schema::hasColumn('penjualan', 'marketplace_order_ref')) {
            return;
        }

        Schema::table('penjualan', function (Blueprint $table) {
            if (Schema::hasColumn('penjualan', 'payment_method')) {
                $table->string('marketplace_order_ref', 128)->nullable()->after('payment_method');
            } else {
                $table->string('marketplace_order_ref', 128)->nullable();
            }
        });
    }

    public function down()
    {
        if (Schema::hasTable('penjualan') && Schema::hasColumn('penjualan', 'marketplace_order_ref')) {
            Schema::table('penjualan', function (Blueprint $table) {
                $table->dropColumn('marketplace_order_ref');
            });
        }
    }
}
