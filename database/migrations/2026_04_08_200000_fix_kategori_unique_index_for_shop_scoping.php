<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FixKategoriUniqueIndexForShopScoping extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('kategori')) {
            return;
        }

        if ($this->indexExists('kategori', 'kategori_nama_kategori_unique')) {
            Schema::table('kategori', function (Blueprint $table) {
                $table->dropUnique('kategori_nama_kategori_unique');
            });
        }

        if (!$this->indexExists('kategori', 'kategori_shop_id_nama_kategori_unique')) {
            Schema::table('kategori', function (Blueprint $table) {
                $table->unique(['shop_id', 'nama_kategori'], 'kategori_shop_id_nama_kategori_unique');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('kategori')) {
            return;
        }

        if ($this->indexExists('kategori', 'kategori_shop_id_nama_kategori_unique')) {
            Schema::table('kategori', function (Blueprint $table) {
                $table->dropUnique('kategori_shop_id_nama_kategori_unique');
            });
        }

        if (!$this->indexExists('kategori', 'kategori_nama_kategori_unique')) {
            Schema::table('kategori', function (Blueprint $table) {
                $table->unique('nama_kategori', 'kategori_nama_kategori_unique');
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
