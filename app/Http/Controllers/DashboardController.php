<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        // Data inventaris dari VIEW v_inventaris_alat
        $inventaris = DB::table('v_inventaris_alat')->get();

        // Statistik ringkas
        $totalAlat = $inventaris->sum('total_aset');
        $sedangDipinjam = $inventaris->sum('sedang_dipinjam');
        $menungguPersetujuan = DB::table('peminjaman')->where('status', 'menunggu')->count();
        $totalDenda = DB::table('pengembalian')->sum('denda');

        // Jumlah peminjaman aktif user saat ini memakai Stored Function fn_pinjam_aktif
        $pinjamAktifUser = DB::select("SELECT fn_pinjam_aktif(?) AS aktif", [$user->id_user])[0]->aktif;
        $batasPinjamUser = $user->batasPinjam();

        // Log aktivitas terbaru dari hasil Trigger
        $logs = DB::table('log_aktivitas as l')
            ->leftJoin('users as u', 'l.id_user', '=', 'u.id_user')
            ->select('l.*', 'u.nama_lengkap')
            ->orderByDesc('l.waktu')
            ->limit(8)
            ->get();

        return view('dashboard', compact(
            'user', 'inventaris', 'totalAlat', 'sedangDipinjam',
            'menungguPersetujuan', 'totalDenda', 'pinjamAktifUser', 'batasPinjamUser', 'logs'
        ));
    }
}
