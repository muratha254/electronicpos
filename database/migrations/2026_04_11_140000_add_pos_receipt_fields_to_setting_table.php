<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('setting')) {
            return;
        }

        Schema::table('setting', function (Blueprint $table) {
            if (!Schema::hasColumn('setting', 'receipt_location')) {
                $table->text('receipt_location')->nullable()->after('alamat');
            }
            if (!Schema::hasColumn('setting', 'receipt_telephone')) {
                $table->string('receipt_telephone', 255)->nullable()->after('receipt_location');
            }
            if (!Schema::hasColumn('setting', 'receipt_policy_text')) {
                $table->text('receipt_policy_text')->nullable()->after('receipt_telephone');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('setting')) {
            return;
        }

        Schema::table('setting', function (Blueprint $table) {
            if (Schema::hasColumn('setting', 'receipt_policy_text')) {
                $table->dropColumn('receipt_policy_text');
            }
            if (Schema::hasColumn('setting', 'receipt_telephone')) {
                $table->dropColumn('receipt_telephone');
            }
            if (Schema::hasColumn('setting', 'receipt_location')) {
                $table->dropColumn('receipt_location');
            }
        });
    }
};
