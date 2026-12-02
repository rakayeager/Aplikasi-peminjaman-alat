<?php

namespace App\Http\Controllers;

use App\Models\Peminjaman;
use App\Models\User;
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

    // Petugas/Admin memproses pengembalian -> CALL sp_proses_pengembalian
    public function kembalikan(Request $request, $id)
    {
        $request->validate([
            'tgl_kembali' => 'required|date',
            'kondisi_kembali' => 'required|in:baik,rusak ringan,rusak berat',
        ]);

        try {
            $res = DB::select("CALL sp_proses_pengembalian(?, ?, ?, ?)", [
                $id,
                Auth::id(),
                $request->tgl_kembali,
                $request->kondisi_kembali,
            ]);

            if (isset($res[0]->denda)) {
                $denda = number_format($res[0]->denda, 0, ',', '.');
                $hari = $res[0]->hari_terlambat;
                return back()->with('success', "Alat dikembalikan! Terlambat: {$hari} hari | Denda: Rp {$denda}");
            }

            return back()->with('error', $res[0]->hasil ?? 'Gagal memproses pengembalian.');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal memproses pengembalian: ' . $e->getMessage());
        }
    }
}
