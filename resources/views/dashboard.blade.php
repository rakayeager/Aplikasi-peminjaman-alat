@extends('layouts.app')

@section('content')
<!-- Forest Dark Hero Banner (Reference-inspired) -->
<div class="bg-[#111A16] text-white rounded-3xl p-6 sm:p-8 mb-7 relative overflow-hidden border border-[#24322B] shadow-sm">
    <div class="absolute -right-20 -top-20 w-72 h-72 rounded-full bg-[#D95D24]/15 blur-3xl pointer-events-none"></div>
    <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div class="max-w-xl">
            <span class="inline-block text-[11px] uppercase tracking-[0.18em] text-[#D95D24] font-bold mb-2">
                Laboratorium RPL • Status Real-Time
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-snug">
                Selamat Datang, {{ $user->nama_lengkap }}
            </h1>
            <p class="text-sm text-[#B8B4AA] mt-2">
                Pantau ketersediaan alat praktik dari <code>v_inventaris_alat</code> dan riwayat aktivitas otomatis dari trigger database.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-3 shrink-0">
            <a href="{{ route('alat.index') }}" class="px-5 py-2.5 rounded-full bg-white/10 hover:bg-white/20 text-white text-xs font-bold transition">
                Lihat Katalog Alat
            </a>
            <a href="{{ route('peminjaman.index') }}" class="px-5 py-2.5 rounded-full bg-[#D95D24] hover:bg-[#BF4E1B] text-white text-xs font-bold shadow-lg shadow-[#D95D24]/25 transition">
                + Ajukan / Kelola Peminjaman →
            </a>
        </div>
    </div>
</div>

<!-- 4 KPI Cards -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-7">
    <div class="bg-white p-5 rounded-2xl border border-[#E6E2D8]">
        <p class="text-[11px] font-bold text-[#78756E] uppercase tracking-wider">Total Aset Alat</p>
        <div class="flex items-baseline gap-1.5 mt-2">
            <h3 class="text-2xl sm:text-3xl font-extrabold text-[#111A16]">{{ $totalAlat }}</h3>
            <span class="text-xs font-medium text-[#78756E]">Unit</span>
        </div>
    </div>
    <div class="bg-white p-5 rounded-2xl border border-[#E6E2D8]">
        <p class="text-[11px] font-bold text-[#78756E] uppercase tracking-wider">Sedang Dipinjam</p>
        <div class="flex items-baseline gap-1.5 mt-2">
            <h3 class="text-2xl sm:text-3xl font-extrabold text-[#D95D24]">{{ $sedangDipinjam }}</h3>
            <span class="text-xs font-medium text-[#78756E]">Unit</span>
        </div>
    </div>
    <div class="bg-white p-5 rounded-2xl border border-[#E6E2D8]">
        <p class="text-[11px] font-bold text-[#78756E] uppercase tracking-wider">Menunggu Persetujuan</p>
        <div class="flex items-baseline gap-1.5 mt-2">
            <h3 class="text-2xl sm:text-3xl font-extrabold text-amber-600">{{ $menungguPersetujuan }}</h3>
            <span class="text-xs font-medium text-[#78756E]">Pengajuan</span>
        </div>
    </div>
    <div class="bg-white p-5 rounded-2xl border border-[#E6E2D8]">
        <p class="text-[11px] font-bold text-[#78756E] uppercase tracking-wider">
            {{ $user->role === 'peminjam' ? 'Kuota Pinjam Aktif' : 'Total Kas Denda' }}
        </p>
        <div class="flex items-baseline gap-1.5 mt-2">
            <h3 class="text-2xl sm:text-3xl font-extrabold text-emerald-700">
                {{ $user->role === 'peminjam' ? $pinjamAktifUser . ' / ' . $batasPinjamUser : 'Rp ' . number_format($totalDenda, 0, ',', '.') }}
            </h3>
            @if($user->role === 'peminjam' && $user->hasRfid())
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-[#D95D24]/15 text-[#D95D24]">RFID</span>
            @endif
        </div>
    </div>
</div>

<!-- Content Grid: Ketersediaan Alat & Log Aktivitas -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Ketersediaan Alat (Visual Mini-Card Grid) -->
    <div class="lg:col-span-7 bg-white p-6 rounded-3xl border border-[#E6E2D8]">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="font-bold text-[#111A16] text-base">Ketersediaan Alat Praktik</h2>
                <p class="text-xs text-[#78756E]">Ringkasan stok siap pakai di laboratorium</p>
            </div>
            <a href="{{ route('alat.index') }}" class="text-xs font-bold text-[#D95D24] hover:underline">Lihat semua →</a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            @foreach($inventaris as $inv)
            <div class="flex items-center gap-3.5 p-3 rounded-2xl bg-[#F7F6F2] border border-[#E6E2D8]">
                <div class="w-14 h-14 rounded-xl bg-white border border-[#E6E2D8] overflow-hidden flex items-center justify-center shrink-0">
                    @if(!empty($inv->gambar))
                        <img src="{{ asset($inv->gambar) }}" alt="{{ $inv->nama_alat }}" class="w-full h-full object-cover">
                    @else
                        <span class="text-[10px] font-mono font-bold text-[#78756E]">{{ $inv->kode_alat }}</span>
                    @endif
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-bold text-[#111A16] truncate">{{ $inv->nama_alat }}</p>
                    <p class="text-[11px] font-mono text-[#78756E]">{{ $inv->barcode }} • {{ $inv->nama_kategori }}</p>
                    <div class="flex items-center gap-2 mt-1.5">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $inv->stok_tersedia > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                            Tersedia: {{ $inv->stok_tersedia }}
                        </span>
                        @if($inv->sedang_dipinjam > 0)
                            <span class="text-[10px] font-semibold text-[#D95D24]">Dipinjam: {{ $inv->sedang_dipinjam }}</span>
                        @endif
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    <!-- Riwayat Aktivitas Trigger -->
    <div class="lg:col-span-5 bg-white p-6 rounded-3xl border border-[#E6E2D8]">
        <h2 class="font-bold text-[#111A16] text-base">Log Aktivitas Otomatis</h2>
        <p class="text-xs text-[#78756E] mb-4">Direkam otomatis oleh trigger <code>trg_peminjaman_ai_log</code> & <code>au_log</code></p>

        <div class="space-y-3 max-h-[420px] overflow-y-auto pr-1">
            @forelse($logs as $log)
            <div class="p-3.5 rounded-2xl bg-[#F7F6F2] border border-[#E6E2D8]">
                <div class="flex justify-between items-center gap-2">
                    <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-[#111A16] text-white">
                        {{ $log->aktivitas }}
                    </span>
                    <span class="text-[11px] text-[#78756E]">{{ $log->waktu }}</span>
                </div>
                <p class="text-xs text-[#161D19] mt-2 leading-relaxed">{{ $log->keterangan }}</p>
                <p class="text-[11px] text-[#78756E] mt-1 font-medium">Oleh: {{ $log->nama_lengkap ?? 'Sistem' }}</p>
            </div>
            @empty
            <p class="text-xs text-[#78756E] text-center py-6">Belum ada log aktivitas.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
