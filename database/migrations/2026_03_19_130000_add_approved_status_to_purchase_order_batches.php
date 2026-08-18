<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Add approval states used by admin approval workflow.
        // Keep backward compatibility with existing enum values.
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

    public function down(): void
    {
        // Remove approval states (falls back to existing enum).
        DB::statement("
            ALTER TABLE purchase_order_batches
            MODIFY COLUMN status ENUM(
                'pending',
                'partially_received',
                'completed',
                'cancelled',
                'rejected'
            ) DEFAULT 'pending'
        ");
    }
};

