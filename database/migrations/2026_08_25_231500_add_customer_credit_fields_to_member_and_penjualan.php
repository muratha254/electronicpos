<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCustomerCreditFieldsToMemberAndPenjualan extends Migration
{
    public function up()
    {
        if (Schema::hasTable('member')) {
            Schema::table('member', function (Blueprint $table) {
                if (!Schema::hasColumn('member', 'email')) {
                    $table->string('email')->nullable()->after('telepon');
                }
                if (!Schema::hasColumn('member', 'notes')) {
                    $table->text('notes')->nullable();
                }
                if (!Schema::hasColumn('member', 'status')) {
                    $table->string('status', 20)->default('active');
                }
                if (!Schema::hasColumn('member', 'credit_limit')) {
                    $table->decimal('credit_limit', 15, 2)->default(0);
                }
                if (!Schema::hasColumn('member', 'allow_credit')) {
                    $table->boolean('allow_credit')->default(true);
                }
                if (!Schema::hasColumn('member', 'is_walk_in')) {
                    $table->boolean('is_walk_in')->default(false);
                    $table->index('is_walk_in');
                }
            });
        }

        if (Schema::hasTable('penjualan') && !Schema::hasColumn('penjualan', 'payment_status')) {
            Schema::table('penjualan', function (Blueprint $table) {
                $table->string('payment_status', 20)->nullable()->after('diterima');
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('member')) {
            Schema::table('member', function (Blueprint $table) {
                foreach (['email', 'notes', 'status', 'credit_limit', 'allow_credit', 'is_walk_in'] as $column) {
                    if (Schema::hasColumn('member', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('penjualan') && Schema::hasColumn('penjualan', 'payment_status')) {
            Schema::table('penjualan', function (Blueprint $table) {
                $table->dropColumn('payment_status');
            });
        }
    }
}
