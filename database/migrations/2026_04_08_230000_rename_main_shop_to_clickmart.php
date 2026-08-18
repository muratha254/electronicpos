<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RenameMainShopToClickmart extends Migration
{
    /**
     * Main warehouse (central store) is named "Main Store". Branch/retail names
     * (e.g. Clickmart) are set per shop in Shop settings, not here.
     */
    public function up()
    {
        if (! Schema::hasTable('shops')) {
            return;
        }

        if (Schema::hasColumn('shops', 'is_main_warehouse')) {
            $updated = DB::table('shops')->where('is_main_warehouse', 1)->update(['shop_name' => 'Main Store']);
            if ($updated === 0) {
                $first = DB::table('shops')->orderBy('id')->first();
                if ($first) {
                    DB::table('shops')->where('id', $first->id)->update([
                        'shop_name' => 'Main Store',
                        'is_main_warehouse' => 1,
                    ]);
                }
            }
        } else {
            $first = DB::table('shops')->orderBy('id')->first();
            if ($first) {
                DB::table('shops')->where('id', $first->id)->update(['shop_name' => 'Main Store']);
            }
        }
    }

    public function down()
    {
        // Name is business data; do not revert automatically.
    }
}
