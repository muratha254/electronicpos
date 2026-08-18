<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Main warehouse display name is "Main Store"; branch names (e.g. Clickmart) stay on non-main shops.
 */
class SetMainWarehouseShopNameToMainStore extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('shops')) {
            return;
        }

        if (Schema::hasColumn('shops', 'is_main_warehouse')) {
            DB::table('shops')->where('is_main_warehouse', 1)->update(['shop_name' => 'Main Store']);
        }
    }

    public function down()
    {
        // Business data; no automatic revert.
    }
}
