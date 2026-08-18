<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('setting')) {
            return;
        }

        Schema::table('setting', function (Blueprint $table) {
            if (! Schema::hasColumn('setting', 'receipt_title')) {
                $table->string('receipt_title', 50)->nullable()->after('receipt_policy_text');
            }
            if (! Schema::hasColumn('setting', 'receipt_tagline')) {
                $table->text('receipt_tagline')->nullable()->after('receipt_title');
            }
            if (! Schema::hasColumn('setting', 'receipt_whatsapp')) {
                $table->string('receipt_whatsapp', 50)->nullable()->after('receipt_tagline');
            }
            if (! Schema::hasColumn('setting', 'receipt_eoe_text')) {
                $table->string('receipt_eoe_text', 50)->nullable()->after('receipt_whatsapp');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('setting')) {
            return;
        }

        Schema::table('setting', function (Blueprint $table) {
            foreach (['receipt_eoe_text', 'receipt_whatsapp', 'receipt_tagline', 'receipt_title'] as $column) {
                if (Schema::hasColumn('setting', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
