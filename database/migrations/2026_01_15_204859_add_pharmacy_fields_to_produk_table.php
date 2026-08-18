<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPharmacyFieldsToProdukTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('produk', function (Blueprint $table) {
            $table->string('generic_name')->nullable()->after('nama_produk');
            $table->string('dosage_strength')->nullable()->after('generic_name');
            $table->string('pack_type')->nullable()->after('dosage_strength');
            $table->integer('units_per_pack')->nullable()->default(1)->after('pack_type');
            $table->boolean('allow_loose_sale')->default(false)->after('units_per_pack');
            $table->decimal('price_per_unit', 10, 2)->nullable()->after('allow_loose_sale');
            $table->decimal('price_per_pack', 10, 2)->nullable()->after('price_per_unit');
            $table->decimal('last_purchase_price_per_pack', 10, 2)->nullable()->after('price_per_pack');
            $table->string('manufacturer_name')->nullable()->after('last_purchase_price_per_pack');
            $table->string('batch_number')->nullable()->after('manufacturer_name');
            $table->date('expiry_date')->nullable()->after('batch_number');
            $table->string('status')->default('active')->after('expiry_date');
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
            $table->dropColumn([
                'generic_name',
                'dosage_strength',
                'pack_type',
                'units_per_pack',
                'allow_loose_sale',
                'price_per_unit',
                'price_per_pack',
                'last_purchase_price_per_pack',
                'manufacturer_name',
                'batch_number',
                'expiry_date',
                'status'
            ]);
        });
    }
}
