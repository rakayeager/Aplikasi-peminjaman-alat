# LabRPL Inventory — Sistem Peminjaman Alat Laboratorium

Sistem informasi peminjaman dan inventaris alat praktik Laboratorium Rekayasa Perangkat Lunak (RPL) **SMK PGRI 2 Ponorogo** berbasis **Laravel 9** dan **MySQL** (`db_peminjaman_alat`), lengkap dengan integrasi **Stored Procedure**, **Stored Function**, **Trigger**, **View**, **Barcode unik per unit (`CODE128`)**, **Kartu RFID Siswa**, **Keranjang Peminjaman**, serta **Laporan & Backup/Restore SQL**.

---

## 1. Teknologi yang Digunakan

- **Backend**: PHP ^8.0.2, Laravel Framework 9
- **Database**: MySQL / MariaDB (`db_peminjaman_alat`)
- **Frontend**: Blade Templates, Tailwind CSS (CDN), Alpine.js (CDN)
- **Barcode Generator**: JsBarcode (`CODE128`)
- **Payment Gateway (Simulasi)**: Duitku Sandbox API v2 (`Tunai`, `Transfer VA`, `QRIS`)

---

## 2. Akun Uji Cepat (Untuk Penguji)

Pada halaman `/login`, tersedia tombol isi cepat untuk akun demo berikut:

| Role | Username | Password | Hak Akses Utama |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin` | `admin123` | Akses penuh: Dashboard, Peminjaman, Katalog & Inventaris, Cetak Label, Laporan & Backup/Restore SQL, Manajemen Pengguna & RFID |
| **Petugas** | `petugas1` | `petugas123` | Dashboard, Peminjaman & Pengembalian (scan barcode unit & cari siswa/RFID), Katalog & Inventaris (kelola alat, gambar, stok, kategori) |
| **Peminjam (Siswa 1)** | `siswa1` | `siswa123` | Dashboard, Katalog & Keranjang (*fly-to-cart*), Peminjaman (cari nama barang & ajukan banyak barang sekaligus) |
| **Peminjam (Siswa 2)** | `siswa2` | `siswa123` | Sama seperti Siswa 1 |

> **Catatan Login RFID**: Siswa yang telah didaftarkan kode kartu **RFID**-nya oleh Admin di menu **Pengguna** dapat langsung login melalui tab **Tap Kartu RFID** di `/login` dan otomatis mendapatkan peningkatan batas kuota pinjaman aktif dari **3 unit menjadi 5 unit**.

---

## 3. Fitur Utama Berdasarkan Role

### A. Role Admin (`admin`)
1. **Dashboard & Log Aktivitas (`/`)**
   - Kartu KPI real-time (Total Aset Alat, Sedang Dipinjam, Menunggu Persetujuan, Total Kas Denda).
   - Ringkasan ketersediaan alat dari view `v_inventaris_alat` dan log aktivitas otomatis hasil trigger database.
2. **Peminjaman & Pengembalian (`/peminjaman`)**
   - Wajib memilih siswa peminjam (dilengkapi fitur **Cari Siswa / Scan RFID**).
   - **Cari / Scan Barcode Alat** mendukung barcode umum maupun barcode unik per unit (misal `ALT-001-U02` akan mendeteksi **Laptop Praktik — Unit #2** dan mencegah peminjaman ganda pada unit yang sama).
   - Persetujuan (`Setujui`), penolakan dengan alasan (`Tolak`), dan pengembalian (`Terima`) dengan perhitungan denda keterlambatan otomatis `Rp 2.000 / hari / unit`.
   - **Pembayaran Denda (`Tunai`, `Transfer VA`, `QRIS`) via Duitku Sandbox**: jika terdapat denda, sistem menahan pengembalian dan membuka halaman checkout `/peminjaman/{id}/pembayaran-denda`. Setelah pembayaran lunas (atau simulasi lunas sandbox), barang resmi diterima (`dikembalikan`).
   - **Cetak Struk (`/peminjaman/{id}/struk`)**:
     - *Struk Awal (`disetujui`)*: bertajuk **STRUK PEMINJAMAN ALAT** tanpa stempel selesai.
     - *Struk Pengembalian (`dikembalikan`)*: bertajuk **STRUK PENGEMBALIAN ALAT**, memuat detail denda, metode/referensi pembayaran, serta **stempel `SELESAI MEMINJAM`**.
3. **Katalog & Inventaris (`/inventaris`)**
   - Pencarian & filter kategori alat.
   - Tambah & Edit alat (termasuk unggah/ganti/hapus **gambar alat**, **barcode**, **stok**, **kondisi**, dan **keterangan**).
   - Update stok inline (dilindungi trigger `trg_alat_bu_cek_stok` agar stok tidak bisa negatif).
   - Kelola kategori alat (tambah & hapus).
4. **Cetak Label Produk (`/label`)**
   - Halaman khusus cetak label stiker barcode `CODE128` (via JsBarcode).
   - Menghasilkan barcode unik untuk setiap unit fisik (`{BARCODE}-U01`, `{BARCODE}-U02`, dst.).
   - Mendukung pilih alat tertentu, mode **1 Label / Alat** atau **Sesuai Jumlah Stok**, serta **Cetak / Simpan PDF** dengan tata letak **grid 3 kolom A4 landscape** yang rapi.
5. **Laporan & Manajemen Database (`/laporan`)**
   - Filter laporan transaksi berdasarkan **Tanggal Mulai**, **Tanggal Selesai**, dan **Status**.
   - **Print / Simpan PDF** dengan format laporan resmi.
   - **Download SQL** & **Simpan Backup** (`.sql`) di server (`storage/app/backups/`).
   - **Restore Database** dari file `.sql` upload maupun dari daftar backup server.
   - **Delete All Data** (dilindungi konfirmasi ketik `HAPUS`; menghapus data transaksi, log, alat, kategori, dan akun non-admin sambil tetap mempertahankan akun admin aktif).
6. **Manajemen Pengguna & RFID (`/users`)**
   - Tambah akun pengguna baru (password otomatis di-hash `SHA-256`).
   - Pasang/ubah/hapus kode kartu **RFID** pada pengguna.
   - Aktifkan / nonaktifkan status akun (`aktif` / `nonaktif`).

### B. Role Petugas (`petugas`)
- Mengakses **Dashboard**, **Peminjaman & Pengembalian** (wajib memilih siswa, cari siswa/RFID, scan barcode unit unik, setujui/tolak/terima pengembalian), dan **Katalog & Inventaris** (tambah/edit alat & gambar, update stok, kelola kategori).
- Tidak memiliki akses ke halaman **Cetak Label**, **Laporan & Backup/Restore**, dan **Manajemen Pengguna**.

### C. Role Peminjam / Siswa (`peminjam`)
- Login menggunakan **Username & Password** atau **Tap Kartu RFID**.
- Kuota peminjaman aktif: **3 unit** (atau **5 unit** jika memiliki kartu RFID).
- Di **Katalog & Inventaris (`/inventaris`)**, siswa dapat mencari alat, memfilter kategori, dan menekan **+ Masukkan Keranjang** (dengan animasi *fly-to-cart* menuju ikon keranjang di navbar) tanpa langsung tercatat sebelum dikirim.
- Di **Peminjaman (`/peminjaman`)**, siswa dapat melihat keranjang, mengatur jumlah unit tiap barang, dan menekan **Kirim Pengajuan** sekaligus (serta mencari barang berdasarkan **Nama Barang**).

---

## 4. Arsitektur Database (`db_peminjaman_alat`)

| Kategori | Nama Objek | Keterangan |
| :--- | :--- | :--- |
| **Tabel Utama (7)** | `users`, `kategori`, `alat`, `peminjaman`, `pengembalian`, `pembayaran_denda`, `log_aktivitas` | Ditambah tabel `migrations` bawaan Laravel |
| **View (2)** | `v_inventaris_alat`, `v_laporan_peminjaman` | Ringkasan stok/aset real-time & laporan gabungan peminjaman |
| **Stored Function (2)** | `fn_hitung_denda`, `fn_pinjam_aktif` | Hitung denda keterlambatan (`hari * jumlah * 2000`) & hitung transaksi aktif user |
| **Stored Procedure (4)** | `sp_ajukan_peminjaman`, `sp_setujui_peminjaman`, `sp_tolak_peminjaman`, `sp_proses_pengembalian` | Transaksi pengajuan (validasi kuota 3/5), persetujuan (potong stok atomik), penolakan, dan pengembalian |
| **Trigger (5)** | `trg_alat_bi_barcode`, `trg_alat_bu_cek_stok`, `trg_peminjaman_ai_log`, `trg_peminjaman_au_log`, `trg_pengembalian_ai` | Auto-isi barcode dari `kode_alat`, cegah stok negatif, catat log aktivitas otomatis, dan pulihkan stok saat pengembalian |

---

## 5. Struktur File Penting

- `routes/web.php` — Definisi seluruh rute aplikasi dengan middleware `guest`, `auth`, dan `role`
- `app/Http/Middleware/RoleMiddleware.php` — Pembatasan hak akses berdasarkan role (`admin`, `petugas`, `peminjam`)
- `app/Http/Controllers/` — `AuthController`, `DashboardController`, `AlatController`, `KategoriController`, `PeminjamanController`, `LaporanController`, `UserController`
- `app/Services/DuitkuService.php` — Integrasi Duitku Sandbox v2 (buat tagihan VA/QRIS, cek status transaksi, & verifikasi signature callback)
- `app/Models/` — `User`, `Kategori`, `Alat`, `Peminjaman`, `Pengembalian`, `PembayaranDenda`, `LogAktivitas`
- `resources/views/` — `layouts/app.blade.php`, `auth/login.blade.php`, `dashboard.blade.php`, `alat/index.blade.php`, `alat/label.blade.php`, `peminjaman/index.blade.php`, `peminjaman/pembayaran-denda.blade.php`, `peminjaman/struk.blade.php`, `laporan/index.blade.php`, `users/index.blade.php`
- `database/migrations/` & `database/seeders/DatabaseSeeder.php` — Skema tabel, view, function, trigger, stored procedure, dan data awal
- `tests/Feature/AppFlowTest.php` — Pengujian fitur otomatis untuk seluruh role

---

## 6. Cara Instalasi & Menjalankan Aplikasi

1. **Pastikan Apache & MySQL (XAMPP) berjalan**, lalu buat database `db_peminjaman_alat` (jika belum ada).
2. **Konfigurasi `.env`** (sesuaikan koneksi database):
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=db_peminjaman_alat
   DB_USERNAME=root
   DB_PASSWORD=

   DUITKU_SANDBOX=true
   DUITKU_MERCHANT_CODE=DS38918
   DUITKU_API_KEY=91999e6bd9ab21caeb3d8d1429d468b3
   DUITKU_RETURN_URL=https://sterida.my.id/raka
   DUITKU_CALLBACK_URL=https://sterida.my.id/raka/callback.php
   ```
3. **Install dependensi & generate key** *(jika kloning baru)*:
   ```bash
   composer install
   php artisan key:generate
   ```
4. **Jalankan migrasi & seeder** *(jika memulai dari database kosong)*:
   ```bash
   php artisan migrate --seed
   ```
5. **Jalankan server lokal Laravel**:
   ```bash
   php artisan serve
   ```
   Buka browser dan akses: `http://127.0.0.1:8000`

---

## 7. Checklist Pengujian untuk Penguji

1. **Trigger Barcode Otomatis**: Login sebagai `admin` / `petugas1` -> buka **Katalog & Inventaris** -> **+ Tambah Alat Baru** dengan mengosongkan kolom **Barcode** -> barcode otomatis terisi sama dengan **Kode Alat**.
2. **Trigger Cek Stok Negatif**: Pada **Katalog & Inventaris**, ubah stok alat menjadi `-1` -> klik **Stok** -> sistem menolak dengan pesan error dari trigger.
3. **Upload Gambar Alat**: Klik **Edit** pada salah satu alat -> unggah gambar -> gambar langsung tampil di Katalog dan Dashboard.
4. **Cetak Label Barcode Unik**: Login sebagai `admin` -> buka **Cetak Label** -> pilih **Sesuai Jumlah Stok** -> setiap unit memiliki barcode unik (`ALT-001-U01`, `ALT-001-U02`, dst.).
5. **Keranjang Siswa & Batas Kuota**: Login sebagai `siswa1` -> klik **+ Masukkan Keranjang** pada beberapa alat -> perhatikan animasi ikon keranjang terbang ke navbar -> buka ikon keranjang -> kirim semua pengajuan sekaligus.
6. **RFID Siswa (Kuota 5 & Login RFID)**: Login sebagai `admin` -> buka **Pengguna** -> isi UID RFID pada salah satu siswa -> logout dan coba login di tab **Tap Kartu RFID** -> kuota pinjam siswa menjadi `5`.
7. **Persetujuan, Pembayaran Denda (Duitku Sandbox), & Cetak Struk**: Login sebagai `petugas1` -> setujui pengajuan -> cek tombol **🖨️ Struk** (struk awal tanpa stempel) -> klik **Terima** dengan tanggal kembali melewati tanggal rencana -> pilih metode pembayaran (**Tunai**, **Transfer VA**, atau **QRIS** Duitku Sandbox) -> selesaikan pembayaran -> sistem menerima pengembalian, mengembalikan stok, dan menampilkan **Struk Pengembalian** berstempel **SELESAI MEMINJAM**.
8. **Laporan, Print PDF, & Backup SQL**: Login sebagai `admin` -> buka **Laporan** -> filter tanggal -> uji **Print / Simpan PDF** dan **Download SQL**.
9. **Pengujian Otomatis (PHPUnit)**:
   ```bash
   php artisan test --filter=AppFlowTest
   ```
