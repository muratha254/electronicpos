<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FixProdukUniqueNamePerShop extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('produk')) {
            return;
        }

        if ($this->indexExists('produk', 'produk_nama_produk_unique')) {
            Schema::table('produk', function (Blueprint $table) {
                $table->dropUnique('produk_nama_produk_unique');
            });
        }

        if (Schema::hasColumn('produk', 'shop_id') && !$this->indexExists('produk', 'produk_shop_id_nama_produk_unique')) {
            Schema::table('produk', function (Blueprint $table) {
                $table->unique(['shop_id', 'nama_produk'], 'produk_shop_id_nama_produk_unique');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('produk')) {
            return;
        }

        if ($this->indexExists('produk', 'produk_shop_id_nama_produk_unique')) {
            Schema::table('produk', function (Blueprint $table) {
                $table->dropUnique('produk_shop_id_nama_produk_unique');
            });
        }

        if (!$this->indexExists('produk', 'produk_nama_produk_unique')) {
            Schema::table('produk', function (Blueprint $table) {
                $table->unique('nama_produk', 'produk_nama_produk_unique');
            });
        }
    }

    private function indexExists(string $table, string $indexName): bool
    {
        $connection = Schema::getConnection();
        $dbName = $connection->getDatabaseName();
        $result = DB::select(
            'SELECT COUNT(1) AS c FROM information_schema.statistics WHERE table_schema = ? AND table_name = ? AND index_name = ?',
            [$dbName, $table, $indexName]
        );

        return !empty($result[0]) && (int) $result[0]->c > 0;
    }
}
