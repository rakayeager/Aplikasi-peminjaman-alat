<?php

namespace Tests\Feature;

use App\Models\Alat;
use App\Models\Kategori;
use App\Models\PembayaranDenda;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AppFlowTest extends TestCase
{
    public function test_guest_is_redirected_to_login()
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/peminjaman')->assertRedirect('/login');
        $this->get('/inventaris')->assertRedirect('/login');
        $this->get('/users')->assertRedirect('/login');
    }

    public function test_login_page_renders()
    {
        $this->get('/login')->assertStatus(200)->assertSee('Masuk ke Sistem');
    }

    public function test_admin_can_login_and_access_all_pages()
    {
        $response = $this->post('/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticated();

        $this->get('/')->assertStatus(200)->assertSee('Selamat Datang, Administrator');
        $this->get('/peminjaman')->assertStatus(200)->assertSee('Daftar Transaksi Peminjaman');
        $this->get('/inventaris')->assertStatus(200)->assertSee('Katalog & Barcode Alat', false);
        $this->get('/label')->assertStatus(200)
            ->assertSee('Cetak Label Produk')
            ->assertSee('ALT-001-U01')
            ->assertSee('ALT-001-U02');
        $this->get('/laporan')->assertStatus(200)
            ->assertSee('Laporan & Manajemen Database', false)
            ->assertSee('Download SQL');
        $this->get('/users')->assertStatus(200)->assertSee('Daftar Pengguna Sistem');
    }

    public function test_peminjam_cannot_access_admin_or_petugas_routes()
    {
        $siswa = User::where('username', 'siswa1')->firstOrFail();

        $this->actingAs($siswa)->get('/')->assertStatus(200);
        $this->actingAs($siswa)->get('/peminjaman')->assertStatus(200)
            ->assertSee('Cari Nama Barang')
            ->assertDontSee('Scan Barcode');
        $this->actingAs($siswa)->get('/inventaris')->assertStatus(200)
            ->assertSee('Masukkan Keranjang');

        $this->actingAs($siswa)->get('/users')->assertRedirect('/');
        $this->actingAs($siswa)->get('/label')->assertRedirect('/');
        $this->actingAs($siswa)->get('/laporan')->assertRedirect('/');

        $petugas = User::where('username', 'petugas1')->firstOrFail();
        $this->actingAs($petugas)->get('/label')->assertRedirect('/');
        $this->actingAs($petugas)->get('/laporan')->assertRedirect('/');
        $this->actingAs($petugas)->get('/laporan/download-sql')->assertRedirect('/');
        $this->actingAs($siswa)->post('/inventaris', [
            'id_kategori' => 1,
            'kode_alat' => 'TST-999',
            'nama_alat' => 'Test',
            'stok' => 1,
            'kondisi' => 'baik',
        ])->assertRedirect('/');
        $this->actingAs($siswa)->post('/peminjaman/3/setujui')->assertRedirect('/');
    }

    public function test_admin_crud_alat_with_image_and_kategori_and_triggers()
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $this->actingAs($admin);

        // Clean up any leftover test data from previous interrupted runs
        Alat::where('kode_alat', 'TST-001')->delete();
        Kategori::where('nama_kategori', 'Kategori Uji Sementara')->delete();

        // Create temporary kategori
        $this->post('/kategori', [
            'nama_kategori' => 'Kategori Uji Sementara',
            'deskripsi' => 'Untuk pengujian',
        ])->assertSessionHas('success');

        $kat = Kategori::where('nama_kategori', 'Kategori Uji Sementara')->firstOrFail();

        // Valid 1x1 PNG binary (works without PHP GD extension)
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        // Create temporary alat with image and empty barcode -> trg_alat_bi_barcode fills barcode = kode_alat
        $img1 = UploadedFile::fake()->createWithContent('alat1.png', $pngBytes);
        $this->post('/inventaris', [
            'id_kategori' => $kat->id_kategori,
            'kode_alat' => 'TST-001',
            'barcode' => '',
            'nama_alat' => 'Alat Uji Sementara',
            'stok' => 5,
            'kondisi' => 'baik',
            'gambar' => $img1,
        ])->assertSessionHas('success');

        $alat = Alat::where('kode_alat', 'TST-001')->firstOrFail();
        $this->assertEquals('TST-001', $alat->barcode);
        $this->assertNotNull($alat->gambar);
        $this->assertTrue(File::exists(public_path($alat->gambar)));
        $oldImagePath = $alat->gambar;

        // Edit alat with new image and custom barcode
        $img2 = UploadedFile::fake()->createWithContent('alat2.png', $pngBytes);
        $this->put("/inventaris/{$alat->id_alat}", [
            'id_kategori' => $kat->id_kategori,
            'barcode' => 'BRC-TST-001',
            'nama_alat' => 'Alat Uji Updated',
            'kondisi' => 'rusak ringan',
            'keterangan' => 'Rak B2',
            'gambar' => $img2,
        ])->assertSessionHas('success');

        $alat->refresh();
        $this->assertEquals('BRC-TST-001', $alat->barcode);
        $this->assertEquals('Alat Uji Updated', $alat->nama_alat);
        $this->assertNotEquals($oldImagePath, $alat->gambar);
        $this->assertFalse(File::exists(public_path($oldImagePath)));
        $this->assertTrue(File::exists(public_path($alat->gambar)));
        $newImagePath = $alat->gambar;

        // Negative stock -> caught by trg_alat_bu_cek_stok
        $this->put("/inventaris/{$alat->id_alat}/stok", ['stok' => -1])
            ->assertSessionHas('error');

        // Valid stock update
        $this->put("/inventaris/{$alat->id_alat}/stok", ['stok' => 7])
            ->assertSessionHas('success');
        $this->assertEquals(7, $alat->fresh()->stok);

        // Cleanup temporary alat (also deletes image file) and kategori
        $this->delete("/inventaris/{$alat->id_alat}")->assertSessionHas('success');
        $this->assertFalse(File::exists(public_path($newImagePath)));
        $this->delete("/kategori/{$kat->id_kategori}")->assertSessionHas('success');
    }

    public function test_petugas_must_select_siswa_when_submitting_peminjaman()
    {
        $petugas = User::where('username', 'petugas1')->firstOrFail();
        $siswa = User::where('username', 'siswa1')->firstOrFail();
        $alat = Alat::firstOrFail();

        // Petugas without selecting siswa -> validation error
        $this->actingAs($petugas)->post('/peminjaman/ajukan', [
            'id_alat' => $alat->id_alat,
            'jumlah' => 1,
            'tgl_pinjam' => date('Y-m-d'),
            'tgl_kembali_rencana' => date('Y-m-d', strtotime('+2 days')),
        ])->assertSessionHasErrors('id_user');

        // Petugas selecting active siswa -> succeeds under siswa's id_user
        $this->actingAs($petugas)->post('/peminjaman/ajukan', [
            'id_user' => $siswa->id_user,
            'id_alat' => $alat->id_alat,
            'jumlah' => 1,
            'tgl_pinjam' => date('Y-m-d'),
            'tgl_kembali_rencana' => date('Y-m-d', strtotime('+2 days')),
        ])->assertSessionHas('success');

        $created = Peminjaman::where('id_user', $siswa->id_user)
            ->where('id_alat', $alat->id_alat)
            ->where('status', 'menunggu')
            ->latest('id_peminjaman')
            ->first();

        $this->assertNotNull($created);
        $created->delete();
    }

    public function test_siswa_rfid_login_and_5_loan_quota()
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $siswa = User::where('username', 'siswa2')->firstOrFail();
        $alat = Alat::firstOrFail();
        $originalRfid = $siswa->rfid;

        // Admin assigns RFID to siswa2
        $this->actingAs($admin)->patch("/users/{$siswa->id_user}/rfid", [
            'rfid' => 'RFID-TEST-12345',
        ])->assertSessionHas('success');

        $siswa->refresh();
        $this->assertEquals(5, $siswa->batasPinjam());

        // Logout admin, then login siswa2 via RFID
        $this->post('/logout');
        $this->post('/login/rfid', [
            'rfid' => 'RFID-TEST-12345',
        ])->assertRedirect('/');
        $this->assertAuthenticatedAs($siswa);

        // Create 4 active loans (exceeds old limit of 3, allowed because RFID = 5)
        $createdIds = [];
        for ($i = 0; $i < 4; $i++) {
            $this->post('/peminjaman/ajukan', [
                'id_alat' => $alat->id_alat,
                'jumlah' => 1,
                'tgl_pinjam' => date('Y-m-d'),
                'tgl_kembali_rencana' => date('Y-m-d', strtotime('+2 days')),
            ])->assertSessionHas('success');

            $latest = Peminjaman::where('id_user', $siswa->id_user)
                ->latest('id_peminjaman')
                ->first();
            $createdIds[] = $latest->id_peminjaman;
        }

        // Cleanup test loans and restore original RFID
        Peminjaman::whereIn('id_peminjaman', $createdIds)->delete();
        $siswa->update(['rfid' => $originalRfid]);
    }

    public function test_siswa_cart_flow_and_batch_submission()
    {
        $siswa = User::where('username', 'siswa2')->firstOrFail();
        $tools = Alat::where('stok', '>', 0)->take(4)->get();
        $this->assertGreaterThanOrEqual(4, $tools->count());

        // Clear any existing active loans for siswa2 if needed? No, just check current count:
        $this->actingAs($siswa);

        // Add 3 items to session cart (not yet saved to peminjaman table)
        $beforeCount = Peminjaman::where('id_user', $siswa->id_user)->count();

        $this->post('/keranjang/tambah', ['id_alat' => $tools[0]->id_alat, 'jumlah' => 1])->assertSessionHas('success');
        $this->post('/keranjang/tambah', ['id_alat' => $tools[1]->id_alat, 'jumlah' => 1])->assertSessionHas('success');
        $this->post('/keranjang/tambah', ['id_alat' => $tools[2]->id_alat, 'jumlah' => 1])->assertSessionHas('success');

        $this->assertCount(3, session('keranjang_peminjaman'));
        $this->assertEquals($beforeCount, Peminjaman::where('id_user', $siswa->id_user)->count());

        // 4th distinct item exceeds 3-loan quota for siswa without RFID
        $this->post('/keranjang/tambah', ['id_alat' => $tools[3]->id_alat, 'jumlah' => 1])->assertSessionHas('error');
        // Clicking an already-in-cart item again when at 3-unit limit also fails
        $this->post('/keranjang/tambah', ['id_alat' => $tools[1]->id_alat, 'jumlah' => 1])->assertSessionHas('error');
        $this->assertCount(3, session('keranjang_peminjaman'));

        // Submit all 3 items at once -> recorded in DB and cart cleared
        $this->post('/peminjaman/ajukan-keranjang', [
            'tgl_pinjam' => date('Y-m-d'),
            'tgl_kembali_rencana' => date('Y-m-d', strtotime('+2 days')),
            'items' => [
                $tools[0]->id_alat => 1,
                $tools[1]->id_alat => 1,
                $tools[2]->id_alat => 1,
            ],
        ])->assertSessionHas('success');

        $this->assertEmpty(session('keranjang_peminjaman'));
        $this->assertEquals($beforeCount + 3, Peminjaman::where('id_user', $siswa->id_user)->count());

        // Cleanup the 3 test rows
        Peminjaman::where('id_user', $siswa->id_user)
            ->orderByDesc('id_peminjaman')
            ->limit(3)
            ->delete();
    }

    public function test_unique_unit_barcode_tracking_and_double_borrow_prevention()
    {
        $petugas = User::where('username', 'petugas1')->firstOrFail();
        $siswa = User::where('username', 'siswa2')->firstOrFail();
        $laptop = Alat::where('kode_alat', 'ALT-001')->firstOrFail();

        // Petugas scans ALT-001-U02 (Laptop Praktik Unit #2)
        $this->actingAs($petugas)->post('/peminjaman/ajukan', [
            'id_user' => $siswa->id_user,
            'id_alat' => $laptop->id_alat,
            'kode_unit' => 'ALT-001-U02 (Unit #2)',
            'jumlah' => 1,
            'tgl_pinjam' => date('Y-m-d'),
            'tgl_kembali_rencana' => date('Y-m-d', strtotime('+2 days')),
        ])->assertSessionHas('success');

        $loan = Peminjaman::where('id_user', $siswa->id_user)
            ->where('id_alat', $laptop->id_alat)
            ->latest('id_peminjaman')
            ->firstOrFail();

        $this->assertStringContainsString('ALT-001-U02', $loan->catatan);

        // Scanning the exact same unit ALT-001-U02 again while active is rejected
        $this->actingAs($petugas)->post('/peminjaman/ajukan', [
            'id_user' => $siswa->id_user,
            'id_alat' => $laptop->id_alat,
            'kode_unit' => 'ALT-001-U02 (Unit #2)',
            'jumlah' => 1,
            'tgl_pinjam' => date('Y-m-d'),
            'tgl_kembali_rencana' => date('Y-m-d', strtotime('+2 days')),
        ])->assertSessionHas('error');

        $loan->delete();
    }

    public function test_admin_laporan_filter_download_sql_and_delete_all_validation()
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $this->actingAs($admin);

        // Filter by date
        $this->get('/laporan?tgl_mulai=2026-01-01&tgl_selesai=2026-12-31&status=semua')
            ->assertStatus(200)
            ->assertSee('Data Laporan Peminjaman');

        // Download SQL dump
        $res = $this->get('/laporan/download-sql');
        $res->assertStatus(200);
        $sqlContent = $res->streamedContent();
        $this->assertStringContainsString('CREATE TABLE', $sqlContent);
        $this->assertStringContainsString('peminjaman', $sqlContent);

        // Delete all requires exact confirmation 'HAPUS'
        $this->post('/laporan/delete-all', ['konfirmasi' => 'SALAH'])
            ->assertSessionHasErrors('konfirmasi');
    }

    public function test_petugas_approve_reject_and_return_with_fine_and_struk()
    {
        $petugas = User::where('username', 'petugas1')->firstOrFail();
        $siswa = User::where('username', 'siswa2')->firstOrFail();
        $alat = Alat::where('kode_alat', 'ALT-001')->firstOrFail();
        $stokAwal = $alat->stok;

        // 1. Submit loan 1 & reject it
        $this->actingAs($petugas)->post('/peminjaman/ajukan', [
            'id_user' => $siswa->id_user,
            'id_alat' => $alat->id_alat,
            'jumlah' => 1,
            'tgl_pinjam' => '2026-11-20',
            'tgl_kembali_rencana' => '2026-11-22',
        ])->assertSessionHas('success');

        $loanReject = Peminjaman::where('id_user', $siswa->id_user)->latest('id_peminjaman')->firstOrFail();
        $this->actingAs($petugas)->post("/peminjaman/{$loanReject->id_peminjaman}/tolak", [
            'catatan' => 'Uji tolak',
        ])->assertSessionHas('success');
        $this->assertEquals('ditolak', $loanReject->fresh()->status);

        // 2. Submit loan 2 & approve it
        $this->actingAs($petugas)->post('/peminjaman/ajukan', [
            'id_user' => $siswa->id_user,
            'id_alat' => $alat->id_alat,
            'jumlah' => 1,
            'tgl_pinjam' => '2026-11-20',
            'tgl_kembali_rencana' => '2026-11-22',
        ])->assertSessionHas('success');

        $loanApprove = Peminjaman::where('id_user', $siswa->id_user)->latest('id_peminjaman')->firstOrFail();
        $this->actingAs($petugas)->post("/peminjaman/{$loanApprove->id_peminjaman}/setujui")
            ->assertSessionHas('success');
        $this->assertEquals('disetujui', $loanApprove->fresh()->status);
        $this->assertEquals($stokAwal - 1, $alat->fresh()->stok);

        // Initial Struk (approved, not yet returned -> no SELESAI MEMINJAM stamp)
        $this->actingAs($petugas)->get("/peminjaman/{$loanApprove->id_peminjaman}/struk")
            ->assertStatus(200)
            ->assertSee('STRUK PEMINJAMAN ALAT')
            ->assertDontSee('SELESAI MEMINJAM');

        // Return 2 days late -> redirects to pembayaran-denda, loan still disetujui
        $returnRes = $this->actingAs($petugas)->post("/peminjaman/{$loanApprove->id_peminjaman}/kembalikan", [
            'tgl_kembali' => '2026-11-24',
            'kondisi_kembali' => 'baik',
        ]);
        $returnRes->assertRedirect();
        $this->assertStringContainsString('/pembayaran-denda', $returnRes->headers->get('Location'));
        $this->assertEquals('disetujui', $loanApprove->fresh()->status);

        // Pay fine via Tunai -> finalizes return & redirects to Struk with SELESAI MEMINJAM stamp
        $this->actingAs($petugas)->post("/peminjaman/{$loanApprove->id_peminjaman}/bayar-denda", [
            'metode' => 'tunai',
            'tgl_kembali' => '2026-11-24',
            'kondisi_kembali' => 'baik',
        ])->assertRedirect("/peminjaman/{$loanApprove->id_peminjaman}/struk");

        $this->assertEquals('dikembalikan', $loanApprove->fresh()->status);
        $this->assertEquals($stokAwal, $alat->fresh()->stok);

        $this->actingAs($petugas)->get("/peminjaman/{$loanApprove->id_peminjaman}/struk")
            ->assertStatus(200)
            ->assertSee('STRUK PENGEMBALIAN ALAT')
            ->assertSee('SELESAI MEMINJAM');

        $pengembalian = Pengembalian::where('id_peminjaman', $loanApprove->id_peminjaman)->firstOrFail();
        $this->assertEquals(2, $pengembalian->hari_terlambat);
        $this->assertEquals(4000.00, (float) $pengembalian->denda);
        $this->assertEquals('tunai', $pengembalian->metode_pembayaran);

        // Cleanup test records
        $pengembalian->delete();
        $loanApprove->delete();
        $loanReject->delete();
    }

    public function test_duitku_callback_signature_and_completion()
    {
        $petugas = User::where('username', 'petugas1')->firstOrFail();
        $siswa = User::where('username', 'siswa2')->firstOrFail();
        $alat = Alat::where('kode_alat', 'ALT-001')->firstOrFail();

        $this->actingAs($petugas)->post('/peminjaman/ajukan', [
            'id_user' => $siswa->id_user,
            'id_alat' => $alat->id_alat,
            'jumlah' => 1,
            'tgl_pinjam' => '2026-11-20',
            'tgl_kembali_rencana' => '2026-11-22',
        ])->assertSessionHas('success');

        $loan = Peminjaman::where('id_user', $siswa->id_user)->latest('id_peminjaman')->firstOrFail();
        $this->actingAs($petugas)->post("/peminjaman/{$loan->id_peminjaman}/setujui")->assertSessionHas('success');

        $orderId = 'DENDA-' . $loan->id_peminjaman . '-TESTCB';
        $trx = PembayaranDenda::create([
            'id_peminjaman' => $loan->id_peminjaman,
            'id_petugas' => $petugas->id_user,
            'merchant_order_id' => $orderId,
            'metode' => 'qris',
            'duitku_method' => 'NQ',
            'jumlah_denda' => 4000,
            'tgl_kembali' => '2026-11-24',
            'kondisi_kembali' => 'baik',
            'status' => 'pending',
        ]);

        $merchantCode = config('services.duitku.merchant_code');
        $apiKey = config('services.duitku.api_key');
        $amount = '4000';
        $sig = md5($merchantCode . $amount . $orderId . $apiKey);

        $this->post('/duitku/callback', [
            'merchantCode' => $merchantCode,
            'amount' => $amount,
            'merchantOrderId' => $orderId,
            'resultCode' => '00',
            'reference' => 'DUITKU-REF-999',
            'signature' => $sig,
        ])->assertStatus(200);

        $this->assertEquals('paid', $trx->fresh()->status);
        $this->assertEquals('dikembalikan', $loan->fresh()->status);

        // Cleanup
        Pengembalian::where('id_peminjaman', $loan->id_peminjaman)->delete();
        $trx->delete();
        $loan->delete();
    }
}
