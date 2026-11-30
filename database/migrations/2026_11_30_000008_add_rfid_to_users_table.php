<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'rfid')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('rfid', 50)->nullable()->unique()->after('username');
            });
        }

        if (DB::getDriverName() === 'mysql') {
            DB::unprepared("DROP PROCEDURE IF EXISTS sp_ajukan_peminjaman;");
            DB::unprepared("
                CREATE PROCEDURE sp_ajukan_peminjaman(
                    IN p_id_user INT,
                    IN p_id_alat INT,
                    IN p_jumlah INT,
                    IN p_tgl_pinjam DATE,
                    IN p_tgl_kembali DATE
                )
                BEGIN
                    DECLARE v_batas INT DEFAULT 3;

                    SELECT IF(rfid IS NOT NULL AND TRIM(rfid) <> '', 5, 3) INTO v_batas
                    FROM users
                    WHERE id_user = p_id_user;

                    IF fn_pinjam_aktif(p_id_user) >= v_batas THEN
                        SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'Gagal: Peminjam sudah mencapai batas maksimal peminjaman aktif';
                    ELSE
                        INSERT INTO peminjaman (id_user, id_alat, jumlah, tgl_pinjam, tgl_kembali_rencana, status)
                        VALUES (p_id_user, p_id_alat, p_jumlah, p_tgl_pinjam, p_tgl_kembali, 'menunggu');
                        SELECT LAST_INSERT_ID() AS id_peminjaman_baru;
                    END IF;
                END
            ");
        }
    }

    public function down()
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'rfid')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique(['rfid']);
                $table->dropColumn('rfid');
            });
        }
    }
};
