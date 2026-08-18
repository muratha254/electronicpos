<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddOrderDateToMarketplaceOrdersTable extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('marketplace_orders')) {
            return;
        }

        Schema::table('marketplace_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('marketplace_orders', 'order_date')) {
                $table->date('order_date')->nullable()->after('status');
            }
        });
    }

    public function down()
    {
        if (! Schema::hasTable('marketplace_orders')) {
            return;
        }

        Schema::table('marketplace_orders', function (Blueprint $table) {
            if (Schema::hasColumn('marketplace_orders', 'order_date')) {
                $table->dropColumn('order_date');
            }
        });
    }
}
