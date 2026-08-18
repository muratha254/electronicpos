<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddShopIdToCoreTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Add shop_id to penjualan table
        if (!Schema::hasColumn('penjualan', 'shop_id')) {
            Schema::table('penjualan', function (Blueprint $table) {
                $table->unsignedBigInteger('shop_id')->nullable()->after('id_penjualan');
                $table->foreign('shop_id')->references('id')->on('shops')->onDelete('set null');
            });
        }

        // Add shop_id to pembelian table
        if (!Schema::hasColumn('pembelian', 'shop_id')) {
            Schema::table('pembelian', function (Blueprint $table) {
                $table->unsignedBigInteger('shop_id')->nullable()->after('id_pembelian');
                $table->foreign('shop_id')->references('id')->on('shops')->onDelete('set null');
            });
        }

        // Add shop_id to supplier table
        if (!Schema::hasColumn('supplier', 'shop_id')) {
            Schema::table('supplier', function (Blueprint $table) {
                $table->unsignedBigInteger('shop_id')->nullable()->after('id_supplier');
                $table->foreign('shop_id')->references('id')->on('shops')->onDelete('set null');
            });
        }

        // Add shop_id to kategori table
        if (!Schema::hasColumn('kategori', 'shop_id')) {
            Schema::table('kategori', function (Blueprint $table) {
                $table->unsignedBigInteger('shop_id')->nullable()->after('id_kategori');
                $table->foreign('shop_id')->references('id')->on('shops')->onDelete('set null');
            });
        }

        // Add shop_id to users table
        if (!Schema::hasColumn('users', 'shop_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('shop_id')->nullable()->after('id');
                $table->foreign('shop_id')->references('id')->on('shops')->onDelete('set null');
            });
        }

        // Add shop_id to penjualan_detail table
        if (!Schema::hasColumn('penjualan_detail', 'shop_id')) {
            Schema::table('penjualan_detail', function (Blueprint $table) {
                $table->unsignedBigInteger('shop_id')->nullable()->after('id_penjualan_detail');
                $table->foreign('shop_id')->references('id')->on('shops')->onDelete('set null');
            });
        }

        // Add shop_id to pembelian_detail table
        if (!Schema::hasColumn('pembelian_detail', 'shop_id')) {
            Schema::table('pembelian_detail', function (Blueprint $table) {
                $table->unsignedBigInteger('shop_id')->nullable()->after('id_pembelian_detail');
                $table->foreign('shop_id')->references('id')->on('shops')->onDelete('set null');
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Remove shop_id from penjualan_detail
        if (Schema::hasColumn('penjualan_detail', 'shop_id')) {
            Schema::table('penjualan_detail', function (Blueprint $table) {
                $table->dropForeign(['shop_id']);
                $table->dropColumn('shop_id');
            });
        }

        // Remove shop_id from pembelian_detail
        if (Schema::hasColumn('pembelian_detail', 'shop_id')) {
            Schema::table('pembelian_detail', function (Blueprint $table) {
                $table->dropForeign(['shop_id']);
                $table->dropColumn('shop_id');
            });
        }

        // Remove shop_id from users
        if (Schema::hasColumn('users', 'shop_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropForeign(['shop_id']);
                $table->dropColumn('shop_id');
            });
        }

        // Remove shop_id from kategori
        if (Schema::hasColumn('kategori', 'shop_id')) {
            Schema::table('kategori', function (Blueprint $table) {
                $table->dropForeign(['shop_id']);
                $table->dropColumn('shop_id');
            });
        }

        // Remove shop_id from supplier
        if (Schema::hasColumn('supplier', 'shop_id')) {
            Schema::table('supplier', function (Blueprint $table) {
                $table->dropForeign(['shop_id']);
                $table->dropColumn('shop_id');
            });
        }

        // Remove shop_id from pembelian
        if (Schema::hasColumn('pembelian', 'shop_id')) {
            Schema::table('pembelian', function (Blueprint $table) {
                $table->dropForeign(['shop_id']);
                $table->dropColumn('shop_id');
            });
        }

        // Remove shop_id from penjualan
        if (Schema::hasColumn('penjualan', 'shop_id')) {
            Schema::table('penjualan', function (Blueprint $table) {
                $table->dropForeign(['shop_id']);
                $table->dropColumn('shop_id');
            });
        }
    }
}









