<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('purchase_order_batches', 'received_date')) {
            Schema::table('purchase_order_batches', function (Blueprint $table) {
                $table->date('received_date')->nullable()->after('order_date');
            });
        }

        DB::statement("
            ALTER TABLE purchase_order_batches
            MODIFY COLUMN status ENUM(
                'pending',
                'on_transit',
                'received',
                'approved',
                'approved_with_edit',
                'partially_received',
                'completed',
                'cancelled',
                'rejected'
            ) DEFAULT 'on_transit'
        ");

        // Map legacy workflow statuses to the simplified flow.
        DB::table('purchase_order_batches')
            ->whereIn('status', ['pending', 'approved', 'approved_with_edit'])
            ->update(['status' => 'on_transit']);

        DB::table('purchase_order_batches')
            ->whereIn('status', ['completed', 'partially_received'])
            ->update(['status' => 'received']);

        // Backfill received_date from latest goods receipt per batch.
        if (Schema::hasTable('goods_received')) {
            $batches = DB::table('purchase_order_batches')
                ->where('status', 'received')
                ->whereNull('received_date')
                ->pluck('id');

            foreach ($batches as $batchId) {
                $latest = DB::table('goods_received')
                    ->where('batch_id', $batchId)
                    ->orderByDesc('received_date')
                    ->value('received_date');

                if ($latest) {
                    DB::table('purchase_order_batches')
                        ->where('id', $batchId)
                        ->update(['received_date' => $latest]);
                }
            }
        }

        // Ensure open PO lines are receivable without admin approval step.
        DB::statement('
            UPDATE purchase_order_batch_items i
            INNER JOIN purchase_order_batches b ON b.id = i.batch_id
            SET i.approved_quantity = i.quantity
            WHERE b.status = \'on_transit\'
              AND i.approved_quantity IS NULL
        ');
    }

    public function down(): void
    {
        if (Schema::hasColumn('purchase_order_batches', 'received_date')) {
            Schema::table('purchase_order_batches', function (Blueprint $table) {
                $table->dropColumn('received_date');
            });
        }

        DB::statement("
            ALTER TABLE purchase_order_batches
            MODIFY COLUMN status ENUM(
                'pending',
                'approved',
                'approved_with_edit',
                'partially_received',
                'completed',
                'cancelled',
                'rejected'
            ) DEFAULT 'pending'
        ");
    }
};
