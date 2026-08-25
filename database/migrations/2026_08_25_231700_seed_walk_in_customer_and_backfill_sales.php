<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SeedWalkInCustomerAndBackfillSales extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('member')) {
            return;
        }

        $walkInId = $this->ensureWalkInCustomer();
        if (!$walkInId) {
            return;
        }

        if (Schema::hasTable('penjualan') && Schema::hasColumn('penjualan', 'id_member')) {
            DB::table('penjualan')
                ->where(function ($query) {
                    $query->whereNull('id_member')->orWhere('id_member', 0);
                })
                ->update(['id_member' => $walkInId]);
        }

        if (Schema::hasTable('penjualan') && Schema::hasColumn('penjualan', 'payment_status')) {
            DB::table('penjualan')
                ->whereNull('payment_status')
                ->update([
                    'payment_status' => DB::raw("CASE
                        WHEN COALESCE(diterima, 0) + 0.009 >= COALESCE(bayar, 0) THEN 'paid'
                        WHEN COALESCE(diterima, 0) > 0.009 THEN 'partial'
                        ELSE 'credit'
                    END"),
                ]);
        }
    }

    public function down()
    {
        // Keep Walk-in Customer and historical sale links.
    }

    private function ensureWalkInCustomer(): ?int
    {
        $now = now();
        $hasWalkIn = Schema::hasColumn('member', 'is_walk_in');

        if ($hasWalkIn) {
            $existing = DB::table('member')->where('is_walk_in', 1)->orderBy('id_member')->first();
            if ($existing) {
                $this->markWalkIn((int) $existing->id_member);

                return (int) $existing->id_member;
            }
        }

        $byName = DB::table('member')->where('nama', 'Walk-in Customer')->orderBy('id_member')->first();
        if ($byName) {
            $this->markWalkIn((int) $byName->id_member);

            return (int) $byName->id_member;
        }

        $payload = [
            'kode_member' => $this->uniqueWalkInCode(),
            'nama' => 'Walk-in Customer',
            'alamat' => null,
            'telepon' => 'N/A',
            'created_at' => $now,
            'updated_at' => $now,
        ];

        if (Schema::hasColumn('member', 'email')) {
            $payload['email'] = null;
        }
        if (Schema::hasColumn('member', 'notes')) {
            $payload['notes'] = 'System default customer for cash / walk-in sales.';
        }
        if (Schema::hasColumn('member', 'status')) {
            $payload['status'] = 'active';
        }
        if (Schema::hasColumn('member', 'credit_limit')) {
            $payload['credit_limit'] = 0;
        }
        if (Schema::hasColumn('member', 'allow_credit')) {
            $payload['allow_credit'] = 0;
        }
        if ($hasWalkIn) {
            $payload['is_walk_in'] = 1;
        }

        return (int) DB::table('member')->insertGetId($payload);
    }

    private function markWalkIn(int $id): void
    {
        $update = [
            'nama' => 'Walk-in Customer',
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('member', 'is_walk_in')) {
            $update['is_walk_in'] = 1;
        }
        if (Schema::hasColumn('member', 'allow_credit')) {
            $update['allow_credit'] = 0;
        }
        if (Schema::hasColumn('member', 'status')) {
            $update['status'] = 'active';
        }

        DB::table('member')->where('id_member', $id)->update($update);
    }

    private function uniqueWalkInCode(): string
    {
        $code = 'WALKIN';
        $n = 0;
        while (DB::table('member')->where('kode_member', $code)->exists()) {
            $n++;
            $code = 'WALKIN' . $n;
        }

        return $code;
    }
}
