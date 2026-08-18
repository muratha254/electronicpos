<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddEmailToSupplierTable extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('supplier', 'email')) {
            Schema::table('supplier', function (Blueprint $table) {
                $table->string('email')->nullable()->after('telepon');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('supplier', 'email')) {
            Schema::table('supplier', function (Blueprint $table) {
                $table->dropColumn('email');
            });
        }
    }
}
