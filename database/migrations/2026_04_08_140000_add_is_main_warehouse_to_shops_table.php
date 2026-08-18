<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddIsMainWarehouseToShopsTable extends Migration
{
    public function up()
    {
        Schema::table('shops', function (Blueprint $table) {
            if (!Schema::hasColumn('shops', 'is_main_warehouse')) {
                $table->boolean('is_main_warehouse')->default(false)->after('email');
            }
        });
    }

    public function down()
    {
        Schema::table('shops', function (Blueprint $table) {
            if (Schema::hasColumn('shops', 'is_main_warehouse')) {
                $table->dropColumn('is_main_warehouse');
            }
        });
    }
}
