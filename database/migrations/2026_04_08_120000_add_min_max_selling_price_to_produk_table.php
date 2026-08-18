<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMinMaxSellingPriceToProdukTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('produk', function (Blueprint $table) {
            if (!Schema::hasColumn('produk', 'min_selling_price')) {
                $table->decimal('min_selling_price', 10, 2)->nullable()->after('harga_jual');
            }
            if (!Schema::hasColumn('produk', 'max_selling_price')) {
                $table->decimal('max_selling_price', 10, 2)->nullable()->after('min_selling_price');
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
        Schema::table('produk', function (Blueprint $table) {
            if (Schema::hasColumn('produk', 'max_selling_price')) {
                $table->dropColumn('max_selling_price');
            }
            if (Schema::hasColumn('produk', 'min_selling_price')) {
                $table->dropColumn('min_selling_price');
            }
        });
    }
}
