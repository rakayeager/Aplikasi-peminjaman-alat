<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        // Views
        DB::unprepared("
            CREATE OR REPLACE VIEW v_inventaris_alat AS
            SELECT
                a.id_alat,
                a.kode_alat,
                a.barcode,
                a.nama_alat,
                k.nama_kategori,
                a.kondisi,
                a.stok AS stok_tersedia,
                COALESCE(SUM(CASE WHEN p.status = 'disetujui' THEN p.jumlah ELSE 0 END), 0) AS sedang_dipinjam,
                a.stok + COALESCE(SUM(CASE WHEN p.status = 'disetujui' THEN p.jumlah ELSE 0 END), 0) AS total_aset
            FROM alat a
            JOIN kategori k ON a.id_kategori = k.id_kategori
            LEFT JOIN peminjaman p ON a.id_alat = p.id_alat
            GROUP BY a.id_alat, a.kode_alat, a.barcode, a.nama_alat, k.nama_kategori, a.kondisi, a.stok;
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW v_laporan_peminjaman AS
            SELECT
                p.id_peminjaman,
                u.nama_lengkap AS peminjam,
                a.nama_alat,
                k.nama_kategori,
                p.jumlah,
                p.tgl_pinjam,
                p.tgl_kembali_rencana,
                pg.tgl_kembali,
                COALESCE(pg.denda, 0) AS denda,
                p.status
            FROM peminjaman p
            JOIN users u ON p.id_user = u.id_user
            JOIN alat a ON p.id_alat = a.id_alat
            JOIN kategori k ON a.id_kategori = k.id_kategori
            LEFT JOIN pengembalian pg ON p.id_peminjaman = pg.id_peminjaman;
        ");

        // Stored Functions
        DB::unprepared("DROP FUNCTION IF EXISTS fn_hitung_denda;");
        DB::unprepared("
            CREATE FUNCTION fn_hitung_denda(p_rencana DATE, p_kembali DATE, p_jumlah INT)
            RETURNS DECIMAL(10,2)
            DETERMINISTIC
            BEGIN
                DECLARE v_hari INT;
                SET v_hari = DATEDIFF(p_kembali, p_rencana);
                IF v_hari > 0 THEN
                    RETURN v_hari * p_jumlah * 2000;
                ELSE
                    RETURN 0;
                END IF;
            END
        ");

        DB::unprepared("DROP FUNCTION IF EXISTS fn_pinjam_aktif;");
        DB::unprepared("
            CREATE FUNCTION fn_pinjam_aktif(p_id_user INT)
            RETURNS INT
            READS SQL DATA
            BEGIN
                DECLARE v_total INT;
                SELECT COUNT(*) INTO v_total
                FROM peminjaman
                WHERE id_user = p_id_user
                  AND status IN ('menunggu', 'disetujui');
                RETURN v_total;
            END
        ");

        // Triggers
        DB::unprepared("DROP TRIGGER IF EXISTS trg_alat_bi_barcode;");
        DB::unprepared("
            CREATE TRIGGER trg_alat_bi_barcode
            BEFORE INSERT ON alat
            FOR EACH ROW
            BEGIN
                IF NEW.barcode IS NULL OR TRIM(NEW.barcode) = '' THEN
                    SET NEW.barcode = NEW.kode_alat;
                END IF;
            END
        ");

        DB::unprepared("DROP TRIGGER IF EXISTS trg_alat_bu_cek_stok;");
        DB::unprepared("
            CREATE TRIGGER trg_alat_bu_cek_stok
            BEFORE UPDATE ON alat
            FOR EACH ROW
            BEGIN
                IF NEW.stok < 0 THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Stok alat tidak boleh negatif';
                END IF;
            END
        ");

        DB::unprepared("DROP TRIGGER IF EXISTS trg_peminjaman_ai_log;");
        DB::unprepared("
            CREATE TRIGGER trg_peminjaman_ai_log
            AFTER INSERT ON peminjaman
            FOR EACH ROW
            BEGIN
                INSERT INTO log_aktivitas (id_user, aktivitas, keterangan)
                VALUES (
                    NEW.id_user,
                    'PENGAJUAN PEMINJAMAN',
                    CONCAT('Pengajuan peminjaman ID ', NEW.id_peminjaman, ' sejumlah ', NEW.jumlah, ' unit')
                );
            END
        ");

        DB::unprepared("DROP TRIGGER IF EXISTS trg_peminjaman_au_log;");
        DB::unprepared("
            CREATE TRIGGER trg_peminjaman_au_log
            AFTER UPDATE ON peminjaman
            FOR EACH ROW
            BEGIN
                IF OLD.status <> NEW.status THEN
                    INSERT INTO log_aktivitas (id_user, aktivitas, keterangan)
                    VALUES (
                        COALESCE(NEW.id_petugas, NEW.id_user),
                        CONCAT('STATUS ', UPPER(NEW.status)),
                        CONCAT('Peminjaman ID ', NEW.id_peminjaman, ' berubah dari ', OLD.status, ' menjadi ', NEW.status)
                    );
                END IF;
            END
        ");

        DB::unprepared("DROP TRIGGER IF EXISTS trg_pengembalian_ai;");
        DB::unprepared("
            CREATE TRIGGER trg_pengembalian_ai
            AFTER INSERT ON pengembalian
            FOR EACH ROW
            BEGIN
                DECLARE v_id_alat INT;
                DECLARE v_jumlah INT;

                SELECT id_alat, jumlah INTO v_id_alat, v_jumlah
                FROM peminjaman
                WHERE id_peminjaman = NEW.id_peminjaman;

                UPDATE alat
                SET stok = stok + v_jumlah
                WHERE id_alat = v_id_alat;

                UPDATE peminjaman
                SET status = 'dikembalikan'
                WHERE id_peminjaman = NEW.id_peminjaman;
            END
        ");

        // Stored Procedures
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
                IF fn_pinjam_aktif(p_id_user) >= 3 THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Gagal: Peminjam sudah mencapai batas maksimal 3 peminjaman aktif';
                ELSE
                    INSERT INTO peminjaman (id_user, id_alat, jumlah, tgl_pinjam, tgl_kembali_rencana, status)
                    VALUES (p_id_user, p_id_alat, p_jumlah, p_tgl_pinjam, p_tgl_kembali, 'menunggu');
                    SELECT LAST_INSERT_ID() AS id_peminjaman_baru;
                END IF;
            END
        ");

        DB::unprepared("DROP PROCEDURE IF EXISTS sp_setujui_peminjaman;");
        DB::unprepared("
            CREATE PROCEDURE sp_setujui_peminjaman(
                IN p_id_peminjaman INT,
                IN p_id_petugas INT
            )
            BEGIN
                DECLARE v_status VARCHAR(20);
                DECLARE v_id_alat INT;
                DECLARE v_jumlah INT;
                DECLARE v_stok INT;

                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    SELECT 'GAGAL: Terjadi kesalahan transaksi saat menyetujui peminjaman' AS hasil;
                END;

                START TRANSACTION;

                SELECT status, id_alat, jumlah INTO v_status, v_id_alat, v_jumlah
                FROM peminjaman
                WHERE id_peminjaman = p_id_peminjaman
                FOR UPDATE;

                SELECT stok INTO v_stok
                FROM alat
                WHERE id_alat = v_id_alat
                FOR UPDATE;

                IF v_status <> 'menunggu' OR v_stok < v_jumlah THEN
                    ROLLBACK;
                    SELECT 'GAGAL: Status bukan menunggu atau stok alat tidak mencukupi' AS hasil;
                ELSE
                    UPDATE alat
                    SET stok = stok - v_jumlah
                    WHERE id_alat = v_id_alat;

                    UPDATE peminjaman
                    SET status = 'disetujui', id_petugas = p_id_petugas
                    WHERE id_peminjaman = p_id_peminjaman;

                    COMMIT;
                    SELECT 'BERHASIL: Peminjaman disetujui dan stok dikurangi' AS hasil;
                END IF;
            END
        ");

        DB::unprepared("DROP PROCEDURE IF EXISTS sp_tolak_peminjaman;");
        DB::unprepared("
            CREATE PROCEDURE sp_tolak_peminjaman(
                IN p_id_peminjaman INT,
                IN p_id_petugas INT,
                IN p_catatan VARCHAR(255)
            )
            BEGIN
                UPDATE peminjaman
                SET status = 'ditolak',
                    id_petugas = p_id_petugas,
                    catatan = p_catatan
                WHERE id_peminjaman = p_id_peminjaman
                  AND status = 'menunggu';
            END
        ");

        DB::unprepared("DROP PROCEDURE IF EXISTS sp_proses_pengembalian;");
        DB::unprepared("
            CREATE PROCEDURE sp_proses_pengembalian(
                IN p_id_peminjaman INT,
                IN p_id_petugas INT,
                IN p_tgl_kembali DATE,
                IN p_kondisi ENUM('baik','rusak ringan','rusak berat')
            )
            BEGIN
                DECLARE v_status VARCHAR(20);
                DECLARE v_tgl_rencana DATE;
                DECLARE v_jumlah INT;
                DECLARE v_terlambat INT;
                DECLARE v_denda DECIMAL(10,2);

                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    SELECT 'GAGAL: Proses pengembalian dibatalkan (ROLLBACK)' AS hasil;
                END;

                START TRANSACTION;

                SELECT status, tgl_kembali_rencana, jumlah
                INTO v_status, v_tgl_rencana, v_jumlah
                FROM peminjaman
                WHERE id_peminjaman = p_id_peminjaman
                FOR UPDATE;

                IF v_status <> 'disetujui' THEN
                    ROLLBACK;
                    SELECT 'GAGAL: Peminjaman tidak dalam status disetujui' AS hasil;
                ELSE
                    SET v_terlambat = GREATEST(DATEDIFF(p_tgl_kembali, v_tgl_rencana), 0);
                    SET v_denda = fn_hitung_denda(v_tgl_rencana, p_tgl_kembali, v_jumlah);

                    INSERT INTO pengembalian (id_peminjaman, id_petugas, tgl_kembali, kondisi_kembali, hari_terlambat, denda)
                    VALUES (p_id_peminjaman, p_id_petugas, p_tgl_kembali, p_kondisi, v_terlambat, v_denda);

                    COMMIT;
                    SELECT v_terlambat AS hari_terlambat, v_denda AS denda;
                END IF;
            END
        ");
    }

    public function down()
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::unprepared("DROP PROCEDURE IF EXISTS sp_ajukan_peminjaman;");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_setujui_peminjaman;");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_tolak_peminjaman;");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_proses_pengembalian;");
        DB::unprepared("DROP TRIGGER IF EXISTS trg_alat_bi_barcode;");
        DB::unprepared("DROP TRIGGER IF EXISTS trg_alat_bu_cek_stok;");
        DB::unprepared("DROP TRIGGER IF EXISTS trg_peminjaman_ai_log;");
        DB::unprepared("DROP TRIGGER IF EXISTS trg_peminjaman_au_log;");
        DB::unprepared("DROP TRIGGER IF EXISTS trg_pengembalian_ai;");
        DB::unprepared("DROP FUNCTION IF EXISTS fn_hitung_denda;");
        DB::unprepared("DROP FUNCTION IF EXISTS fn_pinjam_aktif;");
        DB::unprepared("DROP VIEW IF EXISTS v_inventaris_alat;");
        DB::unprepared("DROP VIEW IF EXISTS v_laporan_peminjaman;");
    }
};
