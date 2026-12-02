@extends('layouts.app')

@section('content')
<style>
    @media print {
        .struk-box {
            border: 1px solid #334155 !important;
            box-shadow: none !important;
            max-width: 100% !important;
        }
    }
</style>

@php
    $isReturned = $peminjaman->status === 'dikembalikan';
    $pg = $peminjaman->pengembalian;
@endphp

<div class="max-w-xl mx-auto">
    <!-- Toolbar (Hidden on Print) -->
    <div class="no-print mb-5 flex items-center justify-between gap-3">
        <a href="{{ route('peminjaman.index') }}" class="px-4 py-2 rounded-full bg-white border border-[#E6E2D8] text-xs font-bold text-[#111A16] hover:bg-[#F2F0EA] transition">
            ← Kembali ke Peminjaman
        </a>
        <button type="button" onclick="window.print()"
                class="px-5 py-2.5 rounded-full bg-[#D95D24] hover:bg-[#BF4E1B] text-white text-xs font-bold shadow-md transition">
            🖨️ Cetak Struk / PDF
        </button>
    </div>

    <!-- Kartu Struk -->
    <div class="struk-box bg-white rounded-3xl border border-[#E6E2D8] p-7 sm:p-8 shadow-sm relative overflow-hidden">
        {{-- Stempel hanya muncul saat sudah dikembalikan --}}
        @if($isReturned)
        <div class="pointer-events-none select-none absolute top-16 right-6 sm:right-10 -rotate-12 border-4 border-emerald-600/80 text-emerald-700/85 px-4 py-1.5 rounded-xl text-center">
            <p class="text-xs sm:text-sm font-extrabold tracking-widest uppercase">SELESAI MEMINJAM</p>
            <p class="text-[9px] font-bold tracking-wider uppercase">{{ $pg->tgl_kembali ?? date('Y-m-d') }}</p>
        </div>
        @endif

        <!-- Header Struk -->
        <div class="text-center border-b border-dashed border-[#C8C3B8] pb-5 mb-5">
            <div class="w-11 h-11 rounded-full bg-[#111A16] text-[#D95D24] font-extrabold text-sm flex items-center justify-center mx-auto mb-2">
                RPL
            </div>
            <h1 class="text-base font-extrabold text-[#111A16] tracking-tight uppercase">
                {{ $isReturned ? 'STRUK PENGEMBALIAN ALAT' : 'STRUK PEMINJAMAN ALAT' }}
            </h1>
            <p class="text-xs text-[#78756E]">Laboratorium RPL • SMK PGRI 2 Ponorogo</p>
            <p class="text-[11px] font-mono text-[#78756E] mt-1">No. Transaksi: <strong class="text-[#111A16]">#{{ str_pad((string) $peminjaman->id_peminjaman, 5, '0', STR_PAD_LEFT) }}</strong></p>
        </div>

        <!-- Detail Peminjaman -->
        <div class="space-y-2.5 text-xs border-b border-dashed border-[#C8C3B8] pb-5 mb-5">
            <div class="flex justify-between gap-4">
                <span class="text-[#78756E]">Status Transaksi</span>
                <span class="font-extrabold uppercase px-2.5 py-0.5 rounded-full text-[10px] {{ $isReturned ? 'bg-emerald-100 text-emerald-800' : 'bg-sky-100 text-sky-800' }}">
                    {{ $isReturned ? 'DIKEMBALIKAN (SELESAI)' : 'DISETUJUI (SEDANG DIPINJAM)' }}
                </span>
            </div>
            <div class="flex justify-between gap-4">
                <span class="text-[#78756E]">Peminjam</span>
                <span class="font-bold text-[#111A16] text-right">{{ $peminjaman->user->nama_lengkap ?? '-' }} ({{ $peminjaman->user->username ?? '-' }})</span>
            </div>
            <div class="flex justify-between gap-4">
                <span class="text-[#78756E]">Petugas Menyetujui</span>
                <span class="font-semibold text-[#111A16]">{{ $peminjaman->petugas->nama_lengkap ?? 'Petugas Lab' }}</span>
            </div>
            <div class="flex justify-between gap-4">
                <span class="text-[#78756E]">Alat Praktik</span>
                <span class="font-bold text-[#111A16] text-right">{{ $peminjaman->alat->nama_alat ?? '-' }} ({{ $peminjaman->alat->kode_alat ?? '-' }})</span>
            </div>
            <div class="flex justify-between gap-4">
                <span class="text-[#78756E]">Kategori & Jumlah</span>
                <span class="font-semibold text-[#111A16]">{{ $peminjaman->alat->kategori->nama_kategori ?? '-' }} • {{ $peminjaman->jumlah }} unit</span>
            </div>
            @if($peminjaman->catatan)
            <div class="flex justify-between gap-4">
                <span class="text-[#78756E]">Unit / Catatan</span>
                <span class="font-mono font-semibold text-[#D95D24] text-right">{{ $peminjaman->catatan }}</span>
            </div>
            @endif
            <div class="flex justify-between gap-4">
                <span class="text-[#78756E]">Tanggal Pinjam</span>
                <span class="font-semibold text-[#111A16]">{{ $peminjaman->tgl_pinjam }}</span>
            </div>
            <div class="flex justify-between gap-4">
                <span class="text-[#78756E]">Rencana Kembali</span>
                <span class="font-semibold text-[#111A16]">{{ $peminjaman->tgl_kembali_rencana }}</span>
            </div>
        </div>

        @if($isReturned && $pg)
        <!-- Detail Pengembalian & Pembayaran Denda -->
        <div class="space-y-2.5 text-xs border-b border-dashed border-[#C8C3B8] pb-5 mb-5">
            <div class="flex justify-between gap-4">
                <span class="text-[#78756E]">Tanggal Kembali Aktual</span>
                <span class="font-bold text-emerald-700">{{ $pg->tgl_kembali }}</span>
            </div>
            <div class="flex justify-between gap-4">
                <span class="text-[#78756E]">Petugas Penerima</span>
                <span class="font-semibold text-[#111A16]">{{ $pg->petugas->nama_lengkap ?? '-' }}</span>
            </div>
            <div class="flex justify-between gap-4">
                <span class="text-[#78756E]">Kondisi Alat Kembali</span>
                <span class="font-semibold capitalize text-[#111A16]">{{ $pg->kondisi_kembali }}</span>
            </div>
            <div class="flex justify-between gap-4">
                <span class="text-[#78756E]">Keterlambatan</span>
                <span class="font-semibold text-[#111A16]">{{ $pg->hari_terlambat }} hari</span>
            </div>
            <div class="flex justify-between gap-4">
                <span class="text-[#78756E]">Total Denda</span>
                <span class="font-extrabold {{ $pg->denda > 0 ? 'text-[#D95D24]' : 'text-emerald-700' }}">
                    Rp {{ number_format($pg->denda, 0, ',', '.') }}
                </span>
            </div>
            @if($pg->denda > 0)
            <div class="flex justify-between gap-4">
                <span class="text-[#78756E]">Metode Pembayaran</span>
                <span class="font-bold uppercase text-[#111A16]">{{ $pg->metode_pembayaran ?? 'TUNAI' }} • LUNAS</span>
            </div>
            @if($pg->referensi_pembayaran)
            <div class="flex justify-between gap-4">
                <span class="text-[#78756E]">Referensi Bayar</span>
                <span class="font-mono text-[11px] text-[#585650]">{{ $pg->referensi_pembayaran }}</span>
            </div>
            @endif
            @else
            <div class="flex justify-between gap-4">
                <span class="text-[#78756E]">Status Denda</span>
                <span class="font-bold text-emerald-700">BEBAS DENDA</span>
            </div>
            @endif
        </div>
        @endif

        <!-- Footer Struk -->
        <div class="text-center text-[11px] text-[#78756E]">
            @if($isReturned)
                <p class="font-semibold text-[#111A16]">Terima kasih telah mengembalikan alat dengan tertib.</p>
            @else
                <p class="font-semibold text-[#111A16]">Harap simpan struk ini & kembalikan alat tepat waktu.</p>
                <p class="mt-0.5">Denda keterlambatan: Rp 2.000 / hari / unit</p>
            @endif
            <p class="mt-2 text-[10px]">Dicetak pada {{ date('d/m/Y H:i') }}</p>
        </div>
    </div>
</div>
@endsection
