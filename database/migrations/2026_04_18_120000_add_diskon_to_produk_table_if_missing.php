<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDiskonToProdukTableIfMissing extends Migration
{
    /**
     * Run the migrations.
     *
     * Some databases were created or altered without the legacy `diskon` column.
     */
    public function up()
    {
        if (! Schema::hasTable('produk') || Schema::hasColumn('produk', 'diskon')) {
            return;
        }

        Schema::table('produk', function (Blueprint $table) {
            if (Schema::hasColumn('produk', 'harga_beli')) {
                $table->tinyInteger('diskon')->default(0)->after('harga_beli');
            } else {
                $table->tinyInteger('diskon')->default(0);
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (! Schema::hasTable('produk') || ! Schema::hasColumn('produk', 'diskon')) {
            return;
        }

        Schema::table('produk', function (Blueprint $table) {
            $table->dropColumn('diskon');
        });
    }
}
