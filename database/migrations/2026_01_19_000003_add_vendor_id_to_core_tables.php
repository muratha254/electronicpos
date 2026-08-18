<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddVendorIdToCoreTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Add vendor_id to categories
        Schema::table('kategori', function (Blueprint $table) {
            $table->foreignId('vendor_id')->nullable()->after('id_kategori')->constrained()->onDelete('cascade');
        });

        // Add vendor_id to pack_types
        Schema::table('pack_types', function (Blueprint $table) {
            $table->foreignId('vendor_id')->nullable()->after('id_pack_type')->constrained()->onDelete('cascade');
        });

        // Add vendor_id to suppliers
        Schema::table('supplier', function (Blueprint $table) {
            $table->foreignId('vendor_id')->nullable()->after('id_supplier')->constrained()->onDelete('cascade');
        });

        // Add vendor_id to products
        Schema::table('produk', function (Blueprint $table) {
            $table->foreignId('vendor_id')->nullable()->after('id_produk')->constrained()->onDelete('cascade');
        });

        // Add vendor_id to shops
        Schema::table('shops', function (Blueprint $table) {
            $table->foreignId('vendor_id')->nullable()->after('id')->constrained()->onDelete('cascade');
        });

        // Add vendor_id to sales (penjualan)
        Schema::table('penjualan', function (Blueprint $table) {
            $table->foreignId('vendor_id')->nullable()->after('id_penjualan')->constrained()->onDelete('cascade');
        });

        // Add vendor_id to purchases (pembelian)
        Schema::table('pembelian', function (Blueprint $table) {
            $table->foreignId('vendor_id')->nullable()->after('id_pembelian')->constrained()->onDelete('cascade');
        });

        // Add vendor_id to expenses (pengeluaran)
        Schema::table('pengeluaran', function (Blueprint $table) {
            $table->foreignId('vendor_id')->nullable()->after('id_pengeluaran')->constrained()->onDelete('cascade');
        });

        // Add vendor_id to members
        Schema::table('member', function (Blueprint $table) {
            $table->foreignId('vendor_id')->nullable()->after('id_member')->constrained()->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('member', function (Blueprint $table) {
            $table->dropForeign(['vendor_id']);
            $table->dropColumn('vendor_id');
        });

        Schema::table('pengeluaran', function (Blueprint $table) {
            $table->dropForeign(['vendor_id']);
            $table->dropColumn('vendor_id');
        });

        Schema::table('pembelian', function (Blueprint $table) {
            $table->dropForeign(['vendor_id']);
            $table->dropColumn('vendor_id');
        });

        Schema::table('penjualan', function (Blueprint $table) {
            $table->dropForeign(['vendor_id']);
            $table->dropColumn('vendor_id');
        });

        Schema::table('shops', function (Blueprint $table) {
            $table->dropForeign(['vendor_id']);
            $table->dropColumn('vendor_id');
        });

        Schema::table('produk', function (Blueprint $table) {
            $table->dropForeign(['vendor_id']);
            $table->dropColumn('vendor_id');
        });

        Schema::table('supplier', function (Blueprint $table) {
            $table->dropForeign(['vendor_id']);
            $table->dropColumn('vendor_id');
        });

        Schema::table('pack_types', function (Blueprint $table) {
            $table->dropForeign(['vendor_id']);
            $table->dropColumn('vendor_id');
        });

        Schema::table('kategori', function (Blueprint $table) {
            $table->dropForeign(['vendor_id']);
            $table->dropColumn('vendor_id');
        });
    }
}













