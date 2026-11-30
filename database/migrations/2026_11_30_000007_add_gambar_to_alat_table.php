<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('alat') && ! Schema::hasColumn('alat', 'gambar')) {
            Schema::table('alat', function (Blueprint $table) {
                $table->string('gambar', 255)->nullable()->after('keterangan');
            });
        }

        if (DB::getDriverName() === 'mysql') {
            DB::unprepared("
                CREATE OR REPLACE VIEW v_inventaris_alat AS
                SELECT
                    a.id_alat,
                    a.kode_alat,
                    a.barcode,
                    a.nama_alat,
                    k.nama_kategori,
                    a.kondisi,
                    a.gambar,
                    a.stok AS stok_tersedia,
                    COALESCE(SUM(CASE WHEN p.status = 'disetujui' THEN p.jumlah ELSE 0 END), 0) AS sedang_dipinjam,
                    a.stok + COALESCE(SUM(CASE WHEN p.status = 'disetujui' THEN p.jumlah ELSE 0 END), 0) AS total_aset
                FROM alat a
                JOIN kategori k ON a.id_kategori = k.id_kategori
                LEFT JOIN peminjaman p ON a.id_alat = p.id_alat
                GROUP BY a.id_alat, a.kode_alat, a.barcode, a.nama_alat, k.nama_kategori, a.kondisi, a.gambar, a.stok;
            ");
        }
    }

    public function down()
    {
        if (Schema::hasTable('alat') && Schema::hasColumn('alat', 'gambar')) {
            Schema::table('alat', function (Blueprint $table) {
                $table->dropColumn('gambar');
            });
        }
    }
};
