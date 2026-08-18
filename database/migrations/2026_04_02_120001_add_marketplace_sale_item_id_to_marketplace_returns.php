<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMarketplaceSaleItemIdToMarketplaceReturns extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('marketplace_returns')) {
            return;
        }
        if (Schema::hasColumn('marketplace_returns', 'marketplace_sale_item_id')) {
            return;
        }

        Schema::table('marketplace_returns', function (Blueprint $table) {
            $table->unsignedBigInteger('marketplace_sale_item_id')->nullable()->after('vendor_id')->index();
        });
    }

    public function down()
    {
        if (Schema::hasTable('marketplace_returns') && Schema::hasColumn('marketplace_returns', 'marketplace_sale_item_id')) {
            Schema::table('marketplace_returns', function (Blueprint $table) {
                $table->dropColumn('marketplace_sale_item_id');
            });
        }
    }
}
