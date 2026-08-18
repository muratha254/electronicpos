<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPosLinkToMarketplaceSaleItems extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('marketplace_sale_items')) {
            return;
        }

        Schema::table('marketplace_sale_items', function (Blueprint $table) {
            if (!Schema::hasColumn('marketplace_sale_items', 'id_penjualan')) {
                $table->unsignedBigInteger('id_penjualan')->nullable()->after('created_by')->index();
            }
            if (!Schema::hasColumn('marketplace_sale_items', 'id_penjualan_detail')) {
                $table->unsignedBigInteger('id_penjualan_detail')->nullable()->after('id_penjualan')->index();
            }
        });
    }

    public function down()
    {
        if (!Schema::hasTable('marketplace_sale_items')) {
            return;
        }

        Schema::table('marketplace_sale_items', function (Blueprint $table) {
            if (Schema::hasColumn('marketplace_sale_items', 'id_penjualan_detail')) {
                $table->dropColumn('id_penjualan_detail');
            }
            if (Schema::hasColumn('marketplace_sale_items', 'id_penjualan')) {
                $table->dropColumn('id_penjualan');
            }
        });
    }
}
