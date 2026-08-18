<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddRestockLossToPenjualanReturnsAndPenjualanToMarketplaceReturns extends Migration
{
    public function up()
    {
        if (Schema::hasTable('penjualan_returns')) {
            Schema::table('penjualan_returns', function (Blueprint $table) {
                if (!Schema::hasColumn('penjualan_returns', 'restocks_inventory')) {
                    $table->boolean('restocks_inventory')->default(true)->after('return_condition');
                }
                if (!Schema::hasColumn('penjualan_returns', 'loss_amount')) {
                    $table->decimal('loss_amount', 14, 2)->default(0)->after('restocks_inventory');
                }
                if (!Schema::hasColumn('penjualan_returns', 'reason_code')) {
                    $table->string('reason_code', 64)->nullable()->after('reason');
                }
            });
        }

        if (Schema::hasTable('marketplace_returns')) {
            Schema::table('marketplace_returns', function (Blueprint $table) {
                if (!Schema::hasColumn('marketplace_returns', 'id_penjualan')) {
                    $table->unsignedBigInteger('id_penjualan')->nullable()->after('vendor_id')->index();
                }
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('penjualan_returns')) {
            Schema::table('penjualan_returns', function (Blueprint $table) {
                if (Schema::hasColumn('penjualan_returns', 'reason_code')) {
                    $table->dropColumn('reason_code');
                }
                if (Schema::hasColumn('penjualan_returns', 'loss_amount')) {
                    $table->dropColumn('loss_amount');
                }
                if (Schema::hasColumn('penjualan_returns', 'restocks_inventory')) {
                    $table->dropColumn('restocks_inventory');
                }
            });
        }

        if (Schema::hasTable('marketplace_returns') && Schema::hasColumn('marketplace_returns', 'id_penjualan')) {
            Schema::table('marketplace_returns', function (Blueprint $table) {
                $table->dropColumn('id_penjualan');
            });
        }
    }
}
