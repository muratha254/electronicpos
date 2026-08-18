<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddReturnApprovalToPenjualanReturns extends Migration
{
    public function up()
    {
        if (Schema::hasTable('penjualan_returns')) {
            Schema::table('penjualan_returns', function (Blueprint $table) {
                if (!Schema::hasColumn('penjualan_returns', 'status')) {
                    $table->string('status', 20)->default('pending')->after('processed_by');
                }
                if (!Schema::hasColumn('penjualan_returns', 'approved_by')) {
                    $table->unsignedBigInteger('approved_by')->nullable()->after('status');
                }
                if (!Schema::hasColumn('penjualan_returns', 'approved_at')) {
                    $table->timestamp('approved_at')->nullable()->after('approved_by');
                }
                if (!Schema::hasColumn('penjualan_returns', 'rejected_by')) {
                    $table->unsignedBigInteger('rejected_by')->nullable()->after('approved_at');
                }
                if (!Schema::hasColumn('penjualan_returns', 'rejected_at')) {
                    $table->timestamp('rejected_at')->nullable()->after('rejected_by');
                }
            });

            if (Schema::hasColumn('penjualan_returns', 'status')) {
                DB::table('penjualan_returns')->update([
                    'status' => 'approved',
                    'approved_at' => DB::raw('COALESCE(approved_at, created_at)'),
                    'approved_by' => DB::raw('COALESCE(approved_by, processed_by)'),
                ]);
            }
        }

        if (Schema::hasTable('marketplace_returns') && !Schema::hasColumn('marketplace_returns', 'id_penjualan_return')) {
            Schema::table('marketplace_returns', function (Blueprint $table) {
                $table->unsignedBigInteger('id_penjualan_return')->nullable()->after('id_penjualan')->index();
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('marketplace_returns') && Schema::hasColumn('marketplace_returns', 'id_penjualan_return')) {
            Schema::table('marketplace_returns', function (Blueprint $table) {
                $table->dropColumn('id_penjualan_return');
            });
        }

        if (Schema::hasTable('penjualan_returns')) {
            Schema::table('penjualan_returns', function (Blueprint $table) {
                foreach (['rejected_at', 'rejected_by', 'approved_at', 'approved_by', 'status'] as $col) {
                    if (Schema::hasColumn('penjualan_returns', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
}
