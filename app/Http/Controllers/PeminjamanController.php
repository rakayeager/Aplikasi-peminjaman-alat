<?php

namespace App\Http\Controllers;

use App\Models\PembayaranDenda;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\User;
use App\Services\DuitkuService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PeminjamanController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        // Mengambil laporan lengkap dari VIEW v_laporan_peminjaman
        $query = DB::table('v_laporan_peminjaman as v')
            ->join('peminjaman as p', 'v.id_peminjaman', '=', 'p.id_peminjaman')
            ->select('v.*', 'p.id_user', 'p.catatan');

        // Jika role peminjam, tampilkan miliknya saja; jika admin/petugas tampilkan semua
        if ($user->role === 'peminjam') {
            $query->where('p.id_user', $user->id_user);
        }

        $peminjaman = $query->orderByDesc('v.id_peminjaman')->get();
        $alatTersedia = DB::table('v_inventaris_alat')->where('stok_tersedia', '>', 0)->orderBy('kode_alat')->get();
        $pinjamAktif = DB::select("SELECT fn_pinjam_aktif(?) AS aktif", [$user->id_user])[0]->aktif;
        $batasPinjam = $user->batasPinjam();

        $daftarSiswa = collect();
        if (in_array($user->role, ['admin', 'petugas'], true)) {
            $daftarSiswa = User::where('role', 'peminjam')
                ->where('status', 'aktif')
                ->orderBy('nama_lengkap')
                ->get()
                ->map(function ($siswa) {
                    $siswa->pinjam_aktif = (int) DB::select("SELECT fn_pinjam_aktif(?) AS aktif", [$siswa->id_user])[0]->aktif;
                    $siswa->batas_pinjam = $siswa->batasPinjam();
                    return $siswa;
                });
        }

        $keranjang = session('keranjang_peminjaman', []);

        return view('peminjaman.index', compact('peminjaman', 'alatTersedia', 'pinjamAktif', 'batasPinjam', 'user', 'daftarSiswa', 'keranjang'));
    }

    public function tambahKeranjang(Request $request)
    {
        $request->validate([
            'id_alat' => 'required|integer|exists:alat,id_alat',
            'jumlah' => 'nullable|integer|min:1',
        ]);

        $user = Auth::user();
        $alat = DB::table('v_inventaris_alat')->where('id_alat', (int) $request->id_alat)->first();

        if (! $alat || $alat->stok_tersedia <= 0) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Alat tidak tersedia atau stok habis.'], 422);
            }
            return back()->with('error', 'Alat tidak tersedia atau stok habis.');
        }

        $keranjang = session('keranjang_peminjaman', []);
        $idKey = (string) $alat->id_alat;
        $qtyToAdd = max(1, (int) $request->input('jumlah', 1));

        $pinjamAktif = (int) DB::select("SELECT fn_pinjam_aktif(?) AS aktif", [$user->id_user])[0]->aktif;
        $unitAktif = (int) DB::table('peminjaman')
            ->where('id_user', $user->id_user)
            ->whereIn('status', ['menunggu', 'disetujui'])
            ->sum('jumlah');
        $unitKeranjang = (int) collect($keranjang)->sum('jumlah');
        $batas = $user->batasPinjam();

        // Cek batas total unit (sedang dipinjam/menunggu + di keranjang + yang akan ditambah)
        if (($unitAktif + $unitKeranjang + $qtyToAdd) > $batas) {
            $msg = "Gagal: Total barang dipinjam & di keranjang sudah mencapai batas maksimal ({$batas} unit).";
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        // Jika barang belum ada di keranjang, cek juga batas jumlah baris transaksi aktif
        if (! isset($keranjang[$idKey])) {
            if (($pinjamAktif + count($keranjang)) >= $batas) {
                $msg = "Gagal: Kuota pinjaman aktif & keranjang Anda sudah mencapai batas maksimal ({$batas}).";
                if ($request->expectsJson()) {
                    return response()->json(['message' => $msg], 422);
                }
                return back()->with('error', $msg);
            }

            $keranjang[$idKey] = [
                'id_alat' => $alat->id_alat,
                'kode_alat' => $alat->kode_alat,
                'nama_alat' => $alat->nama_alat,
                'stok_tersedia' => (int) $alat->stok_tersedia,
                'jumlah' => min($qtyToAdd, (int) $alat->stok_tersedia),
            ];
        } else {
            $newQty = $keranjang[$idKey]['jumlah'] + $qtyToAdd;
            if ($newQty > (int) $alat->stok_tersedia) {
                $msg = "Gagal: Jumlah {$alat->nama_alat} di keranjang melebihi stok tersedia ({$alat->stok_tersedia}).";
                if ($request->expectsJson()) {
                    return response()->json(['message' => $msg], 422);
                }
                return back()->with('error', $msg);
            }
            $keranjang[$idKey]['jumlah'] = $newQty;
            $keranjang[$idKey]['stok_tersedia'] = (int) $alat->stok_tersedia;
        }

        session(['keranjang_peminjaman' => $keranjang]);

        $totalCartCount = (int) collect($keranjang)->sum('jumlah');
        $successMsg = "{$alat->nama_alat} dimasukkan ke keranjang peminjaman.";

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $successMsg,
                'cart_count' => $totalCartCount,
            ]);
        }

        return back()->with('success', $successMsg);
    }

    public function hapusKeranjang($idAlat)
    {
        $keranjang = session('keranjang_peminjaman', []);
        $idKey = (string) $idAlat;

        if (isset($keranjang[$idKey])) {
            unset($keranjang[$idKey]);
            session(['keranjang_peminjaman' => $keranjang]);
        }

        return back()->with('success', 'Alat dihapus dari keranjang.');
    }

    public function ajukanKeranjang(Request $request)
    {
        $request->validate([
            'tgl_pinjam' => 'required|date',
            'tgl_kembali_rencana' => 'required|date|after_or_equal:tgl_pinjam',
            'items' => 'required|array|min:1',
            'items.*' => 'required|integer|min:1',
        ]);

        $user = Auth::user();
        $keranjang = session('keranjang_peminjaman', []);

        if (empty($keranjang)) {
            return back()->with('error', 'Keranjang peminjaman masih kosong.');
        }

        $pinjamAktif = (int) DB::select("SELECT fn_pinjam_aktif(?) AS aktif", [$user->id_user])[0]->aktif;
        $unitAktif = (int) DB::table('peminjaman')
            ->where('id_user', $user->id_user)
            ->whereIn('status', ['menunggu', 'disetujui'])
            ->sum('jumlah');
        $batas = $user->batasPinjam();

        $totalUnitSubmit = 0;
        foreach ($keranjang as $idKey => $item) {
            $totalUnitSubmit += max(1, (int) ($request->input("items.{$idKey}") ?? $item['jumlah']));
        }

        if (($pinjamAktif + count($keranjang)) > $batas || ($unitAktif + $totalUnitSubmit) > $batas) {
            return back()->with('error', "Gagal: Total unit pengajuan melebihi batas maksimal {$batas} peminjaman aktif.");
        }

        try {
            $submitted = 0;
            foreach ($keranjang as $idKey => $item) {
                $qty = (int) ($request->input("items.{$idKey}") ?? $item['jumlah']);
                $qty = max(1, $qty);

                DB::statement("CALL sp_ajukan_peminjaman(?, ?, ?, ?, ?)", [
                    $user->id_user,
                    $item['id_alat'],
                    $qty,
                    $request->tgl_pinjam,
                    $request->tgl_kembali_rencana,
                ]);
                $submitted++;
            }

            session()->forget('keranjang_peminjaman');

            return back()->with('success', "Berhasil mengirim {$submitted} pengajuan peminjaman sekaligus!");
        } catch (\Exception $e) {
            $msg = str_contains($e->getMessage(), 'batas maksimal')
                ? "Gagal: Anda sudah mencapai batas maksimal {$batas} peminjaman aktif!"
                : 'Gagal mengajukan peminjaman: ' . $e->getMessage();

            return back()->withInput()->with('error', $msg);
        }
    }

    // Mengajukan peminjaman -> CALL sp_ajukan_peminjaman
    public function ajukan(Request $request)
    {
        $user = Auth::user();
        $isStaff = in_array($user->role, ['admin', 'petugas'], true);

        $rules = [
            'id_alat' => 'required|integer|exists:alat,id_alat',
            'jumlah' => 'required|integer|min:1',
            'tgl_pinjam' => 'required|date',
            'tgl_kembali_rencana' => 'required|date|after_or_equal:tgl_pinjam',
            'kode_unit' => 'nullable|string|max:60',
        ];

        if ($isStaff) {
            $rules['id_user'] = 'required|integer|exists:users,id_user';
        }

        $request->validate($rules, [
            'id_user.required' => 'Petugas/Admin wajib memilih siswa peminjam terlebih dahulu.',
        ]);

        $targetUser = $user;
        if ($isStaff) {
            $siswa = User::where('id_user', $request->id_user)
                ->where('role', 'peminjam')
                ->where('status', 'aktif')
                ->first();

            if (! $siswa) {
                return back()->withInput()->with('error', 'Siswa yang dipilih tidak valid atau sedang nonaktif.');
            }
            $targetUser = $siswa;
        }

        $kodeUnit = trim((string) $request->input('kode_unit', ''));

        if ($kodeUnit !== '') {
            $unitDipinjam = Peminjaman::where('id_alat', $request->id_alat)
                ->whereIn('status', ['menunggu', 'disetujui'])
                ->where('catatan', 'like', "%{$kodeUnit}%")
                ->exists();

            if ($unitDipinjam) {
                return back()->withInput()->with('error', "Gagal: Unit {$kodeUnit} sedang dipinjam atau menunggu persetujuan!");
            }
        }

        try {
            $res = DB::select("CALL sp_ajukan_peminjaman(?, ?, ?, ?, ?)", [
                $targetUser->id_user,
                $request->id_alat,
                $request->jumlah,
                $request->tgl_pinjam,
                $request->tgl_kembali_rencana,
            ]);

            if ($kodeUnit !== '' && isset($res[0]->id_peminjaman_baru)) {
                Peminjaman::where('id_peminjaman', $res[0]->id_peminjaman_baru)
                    ->update(['catatan' => "Unit: {$kodeUnit}"]);
            }

            return back()->with('success', 'Pengajuan peminjaman berhasil dikirim dan dicatat ke log!');
        } catch (\Exception $e) {
            // Menangkap pesan SIGNAL SQLSTATE '45000' (maksimal 3 atau 5 jika punya RFID)
            $batas = $targetUser->batasPinjam();
            $msg = str_contains($e->getMessage(), 'batas maksimal')
                ? "Gagal: Siswa sudah mencapai batas maksimal {$batas} peminjaman aktif!"
                : 'Gagal mengajukan peminjaman: ' . $e->getMessage();

            return back()->withInput()->with('error', $msg);
        }
    }

    // Petugas/Admin menyetujui -> CALL sp_setujui_peminjaman
    public function setujui($id)
    {
        try {
            $res = DB::select("CALL sp_setujui_peminjaman(?, ?)", [$id, Auth::id()]);
            $pesan = $res[0]->hasil ?? 'Proses selesai';

            if (str_starts_with($pesan, 'GAGAL')) {
                return back()->with('error', $pesan);
            }

            return back()->with('success', $pesan);
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menyetujui peminjaman: ' . $e->getMessage());
        }
    }

    // Petugas/Admin menolak -> CALL sp_tolak_peminjaman
    public function tolak(Request $request, $id)
    {
        $request->validate(['catatan' => 'required|string|max:255']);

        $peminjaman = Peminjaman::findOrFail($id);
        if ($peminjaman->status !== 'menunggu') {
            return back()->with('error', 'Gagal: Hanya pengajuan berstatus menunggu yang dapat ditolak.');
        }

        DB::statement("CALL sp_tolak_peminjaman(?, ?, ?)", [$id, Auth::id(), $request->catatan]);
        return back()->with('success', 'Pengajuan peminjaman telah ditolak.');
    }

    // Petugas/Admin memproses pengembalian -> Cek denda dulu sebelum benar-benar diterima
    public function kembalikan(Request $request, $id)
    {
        $request->validate([
            'tgl_kembali' => 'required|date',
            'kondisi_kembali' => 'required|in:baik,rusak ringan,rusak berat',
        ]);

        $peminjaman = Peminjaman::findOrFail($id);
        if ($peminjaman->status !== 'disetujui') {
            return back()->with('error', 'GAGAL: Peminjaman tidak dalam status disetujui.');
        }

        $denda = (float) DB::select("SELECT fn_hitung_denda(?, ?, ?) AS denda", [
            $peminjaman->tgl_kembali_rencana,
            $request->tgl_kembali,
            $peminjaman->jumlah,
        ])[0]->denda;

        // Jika ada denda, arahkan ke halaman pilih metode pembayaran (Tunai / Transfer / QRIS)
        if ($denda > 0) {
            return redirect()->route('peminjaman.pembayaranDenda', [
                'id' => $id,
                'tgl_kembali' => $request->tgl_kembali,
                'kondisi_kembali' => $request->kondisi_kembali,
            ]);
        }

        try {
            $res = $this->finalizePengembalian(
                $peminjaman,
                Auth::id(),
                $request->tgl_kembali,
                $request->kondisi_kembali,
                null,
                null,
                'bebas_denda'
            );

            if (isset($res[0]->denda)) {
                return back()
                    ->with('success', 'Alat dikembalikan tepat waktu (bebas denda)! Silakan cetak struk pengembalian.')
                    ->with('struk_id', $peminjaman->id_peminjaman);
            }

            return back()->with('error', $res[0]->hasil ?? 'Gagal memproses pengembalian.');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal memproses pengembalian: ' . $e->getMessage());
        }
    }

    public function pembayaranDenda(Request $request, $id)
    {
        $peminjaman = Peminjaman::with(['user', 'alat.kategori'])->findOrFail($id);
        if ($peminjaman->status !== 'disetujui') {
            return redirect()->route('peminjaman.index')->with('error', 'Peminjaman ini tidak dalam status disetujui.');
        }

        $tglKembali = $request->query('tgl_kembali', date('Y-m-d'));
        $kondisiKembali = $request->query('kondisi_kembali', 'baik');

        $hariTerlambat = max(0, (int) ((strtotime($tglKembali) - strtotime($peminjaman->tgl_kembali_rencana)) / 86400));
        $denda = (float) DB::select("SELECT fn_hitung_denda(?, ?, ?) AS denda", [
            $peminjaman->tgl_kembali_rencana,
            $tglKembali,
            $peminjaman->jumlah,
        ])[0]->denda;

        if ($denda <= 0) {
            return redirect()->route('peminjaman.index')->with('error', 'Transaksi ini tidak memiliki denda.');
        }

        $pendingTrx = PembayaranDenda::where('id_peminjaman', $id)
            ->where('status', 'pending')
            ->latest('id_pembayaran')
            ->first();

        return view('peminjaman.pembayaran-denda', compact(
            'peminjaman', 'tglKembali', 'kondisiKembali', 'hariTerlambat', 'denda', 'pendingTrx'
        ));
    }

    public function bayarDenda(Request $request, $id, DuitkuService $duitku)
    {
        $request->validate([
            'metode' => 'required|in:tunai,transfer,qris',
            'duitku_method' => 'nullable|string|max:10',
            'tgl_kembali' => 'required|date',
            'kondisi_kembali' => 'required|in:baik,rusak ringan,rusak berat',
        ]);

        $peminjaman = Peminjaman::with(['user', 'alat'])->findOrFail($id);
        if ($peminjaman->status !== 'disetujui') {
            return redirect()->route('peminjaman.index')->with('error', 'Peminjaman sudah diproses sebelumnya.');
        }

        $denda = (float) DB::select("SELECT fn_hitung_denda(?, ?, ?) AS denda", [
            $peminjaman->tgl_kembali_rencana,
            $request->tgl_kembali,
            $peminjaman->jumlah,
        ])[0]->denda;

        // 1. Pembayaran Tunai -> langsung selesai & cetak struk
        if ($request->metode === 'tunai') {
            $ref = 'TUNAI-' . $id . '-' . time();
            $this->finalizePengembalian(
                $peminjaman,
                Auth::id(),
                $request->tgl_kembali,
                $request->kondisi_kembali,
                'tunai',
                $ref,
                'lunas'
            );

            return redirect()->route('peminjaman.struk', $id)
                ->with('success', 'Pembayaran denda tunai berhasil & pengembalian diterima!');
        }

        // 2. Pembayaran Transfer VA / QRIS via Duitku Sandbox
        $duitkuMethod = $request->duitku_method ?: ($request->metode === 'qris' ? 'NQ' : 'BC');
        $merchantOrderId = 'DENDA-' . $id . '-' . time();

        $duitkuRes = $duitku->createTransaction([
            'merchant_order_id' => $merchantOrderId,
            'amount' => (int) $denda,
            'duitku_method' => $duitkuMethod,
            'product_details' => 'Denda Keterlambatan ' . ($peminjaman->alat->nama_alat ?? 'Alat Lab'),
            'id_peminjaman' => $peminjaman->id_peminjaman,
            'customer_name' => $peminjaman->user->nama_lengkap ?? 'Siswa',
            'phone' => $peminjaman->user->no_telp ?? '081234567890',
        ]);

        PembayaranDenda::create([
            'id_peminjaman' => $peminjaman->id_peminjaman,
            'id_petugas' => Auth::id(),
            'merchant_order_id' => $merchantOrderId,
            'reference' => $duitkuRes['reference'] ?? null,
            'metode' => $request->metode,
            'duitku_method' => $duitkuMethod,
            'jumlah_denda' => $denda,
            'tgl_kembali' => $request->tgl_kembali,
            'kondisi_kembali' => $request->kondisi_kembali,
            'payment_url' => $duitkuRes['payment_url'] ?? null,
            'va_number' => $duitkuRes['va_number'] ?? null,
            'qr_string' => $duitkuRes['qr_string'] ?? null,
            'status' => 'pending',
        ]);

        $redirectParams = [
            'id' => $id,
            'tgl_kembali' => $request->tgl_kembali,
            'kondisi_kembali' => $request->kondisi_kembali,
        ];

        if ($duitkuRes['ok']) {
            return redirect()->route('peminjaman.pembayaranDenda', $redirectParams)
                ->with('success', 'Tagihan Duitku Sandbox berhasil dibuat! Silakan selesaikan pembayaran lalu klik Konfirmasi Lunas.');
        }

        return redirect()->route('peminjaman.pembayaranDenda', $redirectParams)
            ->with('error', 'Info Duitku Sandbox: ' . ($duitkuRes['message'] ?? 'Tidak terhubung') . ' — Anda tetap dapat menggunakan tombol Simulasi Lunas Sandbox di bawah.');
    }

    public function konfirmasiDenda(Request $request, $id, DuitkuService $duitku)
    {
        $trx = PembayaranDenda::where('id_peminjaman', $id)
            ->where('id_pembayaran', $request->id_pembayaran)
            ->firstOrFail();

        $peminjaman = Peminjaman::findOrFail($id);
        if ($peminjaman->status === 'dikembalikan') {
            return redirect()->route('peminjaman.struk', $id);
        }

        $isSimulasi = $request->boolean('simulasi_lunas');
        $paid = $isSimulasi;

        if (! $isSimulasi) {
            $statusRes = $duitku->checkTransactionStatus($trx->merchant_order_id);
            $paid = $statusRes['ok'] && ($statusRes['status_code'] === '00');
            if (! $paid) {
                return back()->with('error', 'Status di Duitku Sandbox belum lunas (' . ($statusRes['status_message'] ?: 'Pending') . '). Jika menguji di localhost, gunakan tombol Simulasi Bayar Lunas.');
            }
        }

        if ($paid) {
            $trx->update(['status' => 'paid']);
            $this->finalizePengembalian(
                $peminjaman,
                Auth::id(),
                $trx->tgl_kembali,
                $trx->kondisi_kembali,
                $trx->metode,
                $trx->reference ?: $trx->merchant_order_id,
                'lunas'
            );

            return redirect()->route('peminjaman.struk', $id)
                ->with('success', 'Pembayaran denda berhasil dikonfirmasi & pengembalian alat diterima!');
        }

        return back()->with('error', 'Gagal mengonfirmasi pembayaran.');
    }

    public function duitkuCallback(Request $request, DuitkuService $duitku)
    {
        $merchantCode = (string) $request->input('merchantCode', '');
        $amount = (string) $request->input('amount', '');
        $merchantOrderId = (string) $request->input('merchantOrderId', '');
        $resultCode = (string) $request->input('resultCode', '');
        $signature = (string) $request->input('signature', '');
        $reference = (string) $request->input('reference', '');

        if (! $duitku->verifyCallbackSignature($merchantCode, $amount, $merchantOrderId, $signature)) {
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $trx = PembayaranDenda::where('merchant_order_id', $merchantOrderId)->first();
        if (! $trx) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        if ($resultCode === '00' && $trx->status !== 'paid') {
            $trx->update([
                'status' => 'paid',
                'reference' => $reference ?: $trx->reference,
            ]);

            $peminjaman = Peminjaman::find($trx->id_peminjaman);
            if ($peminjaman && $peminjaman->status === 'disetujui') {
                $this->finalizePengembalian(
                    $peminjaman,
                    $trx->id_petugas,
                    $trx->tgl_kembali,
                    $trx->kondisi_kembali,
                    $trx->metode,
                    $trx->reference ?: $trx->merchant_order_id,
                    'lunas'
                );
            }
        } elseif ($resultCode !== '00') {
            $trx->update(['status' => 'failed']);
        }

        return response()->json(['status' => 'OK']);
    }

    public function struk($id)
    {
        $peminjaman = Peminjaman::with(['user', 'petugas', 'alat.kategori', 'pengembalian.petugas'])
            ->findOrFail($id);

        $user = Auth::user();
        if ($user->role === 'peminjam' && $peminjaman->id_user !== $user->id_user) {
            return redirect()->route('peminjaman.index')->with('error', 'Anda tidak memiliki akses ke struk transaksi ini.');
        }

        if (! in_array($peminjaman->status, ['disetujui', 'dikembalikan'], true)) {
            return redirect()->route('peminjaman.index')->with('error', 'Struk hanya tersedia untuk peminjaman yang sudah disetujui atau dikembalikan.');
        }

        return view('peminjaman.struk', compact('peminjaman'));
    }

    private function finalizePengembalian(
        Peminjaman $peminjaman,
        int $idPetugas,
        string $tglKembali,
        string $kondisiKembali,
        ?string $metodePembayaran,
        ?string $referensi,
        string $statusPembayaran
    ) {
        $res = DB::select("CALL sp_proses_pengembalian(?, ?, ?, ?)", [
            $peminjaman->id_peminjaman,
            $idPetugas,
            $tglKembali,
            $kondisiKembali,
        ]);

        if (isset($res[0]->denda)) {
            Pengembalian::where('id_peminjaman', $peminjaman->id_peminjaman)->update([
                'metode_pembayaran' => $metodePembayaran,
                'status_pembayaran' => $statusPembayaran,
                'referensi_pembayaran' => $referensi,
            ]);
        }

        return $res;
    }
}
