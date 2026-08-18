<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('pembelian', 'invoice_number')) {
            Schema::table('pembelian', function (Blueprint $table) {
                $table->string('invoice_number', 191)->nullable()->after('purchasedate2');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pembelian', 'invoice_number')) {
            Schema::table('pembelian', function (Blueprint $table) {
                $table->dropColumn('invoice_number');
            });
        }
    }
};
