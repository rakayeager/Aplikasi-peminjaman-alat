@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="mb-6 flex items-center justify-between gap-4">
        <div>
            <span class="text-[11px] uppercase tracking-[0.18em] text-[#D95D24] font-bold">Penyelesaian Pengembalian</span>
            <h1 class="text-2xl font-extrabold text-[#111A16] tracking-tight mt-0.5">Pembayaran Denda Keterlambatan</h1>
            <p class="text-xs text-[#78756E] mt-0.5">Selesaikan pembayaran denda terlebih dahulu agar pengembalian alat dapat diterima.</p>
        </div>
        <a href="{{ route('peminjaman.index') }}" class="px-4 py-2 rounded-full bg-white border border-[#E6E2D8] text-xs font-bold text-[#111A16] hover:bg-[#F2F0EA] transition">
            ← Kembali
        </a>
    </div>

    <!-- Ringkasan Denda -->
    <div class="bg-[#111A16] text-white rounded-3xl p-6 mb-6 relative overflow-hidden">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <p class="text-[11px] uppercase tracking-wider text-[#A8A49B] font-bold">Transaksi #{{ $peminjaman->id_peminjaman }}</p>
                <h2 class="text-lg font-extrabold mt-0.5">{{ $peminjaman->alat->nama_alat ?? '-' }} ({{ $peminjaman->jumlah }} unit)</h2>
                <p class="text-xs text-[#B8B4AA] mt-1">
                    Peminjam: <strong class="text-white">{{ $peminjaman->user->nama_lengkap ?? '-' }}</strong> •
                    Terlambat: <strong class="text-[#D95D24]">{{ $hariTerlambat }} hari</strong> •
                    Kondisi: <strong class="capitalize text-white">{{ $kondisiKembali }}</strong>
                </p>
            </div>
            <div class="sm:text-right">
                <p class="text-[11px] uppercase text-[#A8A49B] font-bold">Total Denda</p>
                <p class="text-3xl font-extrabold text-[#D95D24]">Rp {{ number_format($denda, 0, ',', '.') }}</p>
            </div>
        </div>
    </div>

    @if($pendingTrx)
    <!-- Tagihan Duitku Sandbox Aktif -->
    <div class="bg-white rounded-3xl border-2 border-[#D95D24] p-6 mb-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-amber-100 text-amber-800">Menunggu Pembayaran (Duitku Sandbox)</span>
                <h3 class="font-bold text-[#111A16] text-base mt-1">Order ID: <span class="font-mono">{{ $pendingTrx->merchant_order_id }}</span></h3>
            </div>
            <span class="text-xs font-bold uppercase px-3 py-1 rounded-full bg-[#F7F6F2] border border-[#E6E2D8]">
                Metode: {{ strtoupper($pendingTrx->metode) }} ({{ $pendingTrx->duitku_method }})
            </span>
        </div>

        <div class="p-4 rounded-2xl bg-[#F7F6F2] border border-[#E6E2D8] space-y-2 text-xs mb-4">
            @if($pendingTrx->reference)
                <p>No. Referensi Duitku: <strong class="font-mono text-[#111A16]">{{ $pendingTrx->reference }}</strong></p>
            @endif
            @if($pendingTrx->va_number)
                <p>Nomor Virtual Account: <strong class="font-mono text-base text-[#D95D24]">{{ $pendingTrx->va_number }}</strong></p>
            @endif
            @if($pendingTrx->qr_string)
                <p class="break-all">QRIS String: <code class="text-[11px]">{{ $pendingTrx->qr_string }}</code></p>
            @endif
            @if($pendingTrx->payment_url)
                <div class="pt-1">
                    <a href="{{ $pendingTrx->payment_url }}" target="_blank"
                       class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#111A16] hover:bg-[#23322B] text-white font-bold text-xs transition">
                        Buka Halaman Pembayaran Duitku Sandbox ↗
                    </a>
                </div>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <form action="{{ route('peminjaman.konfirmasiDenda', $peminjaman->id_peminjaman) }}" method="POST">
                @csrf
                <input type="hidden" name="id_pembayaran" value="{{ $pendingTrx->id_pembayaran }}">
                <button type="submit" class="px-5 py-2.5 rounded-full bg-[#111A16] hover:bg-[#23322B] text-white text-xs font-bold transition">
                    ↻ Cek Status Duitku
                </button>
            </form>

            <form action="{{ route('peminjaman.konfirmasiDenda', $peminjaman->id_peminjaman) }}" method="POST">
                @csrf
                <input type="hidden" name="id_pembayaran" value="{{ $pendingTrx->id_pembayaran }}">
                <input type="hidden" name="simulasi_lunas" value="1">
                <button type="submit" class="px-5 py-2.5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-md transition">
                    ✓ Simulasi Bayar Lunas (Sandbox) & Terima Barang →
                </button>
            </form>
        </div>
    </div>
    @endif

    <!-- Pilihan Metode Pembayaran -->
    <div class="bg-white rounded-3xl border border-[#E6E2D8] p-6" x-data="{ metode: 'tunai', duitkuChannel: 'BC' }">
        <h3 class="font-bold text-[#111A16] text-base mb-1">Pilih Metode Pembayaran Denda</h3>
        <p class="text-xs text-[#78756E] mb-5">Merchant Duitku Sandbox: <code>{{ config('services.duitku.merchant_code') }}</code></p>

        <form action="{{ route('peminjaman.bayarDenda', $peminjaman->id_peminjaman) }}" method="POST" class="space-y-5">
            @csrf
            <input type="hidden" name="tgl_kembali" value="{{ $tglKembali }}">
            <input type="hidden" name="kondisi_kembali" value="{{ $kondisiKembali }}">

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
                <label @click="metode = 'tunai'"
                       :class="metode === 'tunai' ? 'border-[#D95D24] bg-[#D95D24]/5 ring-2 ring-[#D95D24]/20' : 'border-[#E6E2D8] bg-[#F7F6F2]'"
                       class="p-4 rounded-2xl border cursor-pointer transition">
                    <input type="radio" name="metode" value="tunai" x-model="metode" class="sr-only">
                    <p class="font-bold text-[#111A16]">💵 Tunai (Cash)</p>
                    <p class="text-[11px] text-[#78756E] mt-1">Bayar langsung ke petugas lab & langsung cetak struk.</p>
                </label>

                <label @click="metode = 'transfer'; duitkuChannel = 'BC'"
                       :class="metode === 'transfer' ? 'border-[#D95D24] bg-[#D95D24]/5 ring-2 ring-[#D95D24]/20' : 'border-[#E6E2D8] bg-[#F7F6F2]'"
                       class="p-4 rounded-2xl border cursor-pointer transition">
                    <input type="radio" name="metode" value="transfer" x-model="metode" class="sr-only">
                    <p class="font-bold text-[#111A16]">🏦 Transfer VA</p>
                    <p class="text-[11px] text-[#78756E] mt-1">Virtual Account via Duitku Sandbox.</p>
                </label>

                <label @click="metode = 'qris'; duitkuChannel = 'NQ'"
                       :class="metode === 'qris' ? 'border-[#D95D24] bg-[#D95D24]/5 ring-2 ring-[#D95D24]/20' : 'border-[#E6E2D8] bg-[#F7F6F2]'"
                       class="p-4 rounded-2xl border cursor-pointer transition">
                    <input type="radio" name="metode" value="qris" x-model="metode" class="sr-only">
                    <p class="font-bold text-[#111A16]">📱 QRIS</p>
                    <p class="text-[11px] text-[#78756E] mt-1">Scan QRIS via Duitku Sandbox.</p>
                </label>
            </div>

            <!-- Pilihan Bank VA jika Transfer -->
            <div x-show="metode === 'transfer'" x-cloak class="p-4 rounded-2xl bg-[#F7F6F2] border border-[#E6E2D8]">
                <label class="block text-xs font-semibold text-[#585650] mb-1.5">Pilih Bank Virtual Account (Duitku)</label>
                <select name="duitku_method" x-model="duitkuChannel" :disabled="metode !== 'transfer'"
                        class="w-full bg-white border border-[#E6E2D8] rounded-xl px-3.5 py-2.5 text-xs font-semibold outline-none focus:border-[#D95D24]">
                    <option value="BC">BCA Virtual Account (BC)</option>
                    <option value="M2">Mandiri Virtual Account (M2)</option>
                    <option value="I1">BNI Virtual Account (I1)</option>
                    <option value="BR">BRI Virtual Account (BR)</option>
                </select>
            </div>

            <!-- Pilihan Channel QRIS -->
            <div x-show="metode === 'qris'" x-cloak class="p-4 rounded-2xl bg-[#F7F6F2] border border-[#E6E2D8]">
                <label class="block text-xs font-semibold text-[#585650] mb-1.5">Channel QRIS (Duitku)</label>
                <select name="duitku_method" x-model="duitkuChannel" :disabled="metode !== 'qris'"
                        class="w-full bg-white border border-[#E6E2D8] rounded-xl px-3.5 py-2.5 text-xs font-semibold outline-none focus:border-[#D95D24]">
                    <option value="NQ">QRIS Nobu (NQ)</option>
                    <option value="SP">QRIS ShopeePay (SP)</option>
                </select>
            </div>

            <button type="submit" class="w-full bg-[#D95D24] hover:bg-[#BF4E1B] text-white font-bold py-3.5 rounded-full shadow-md shadow-[#D95D24]/20 transition text-sm">
                <span x-show="metode === 'tunai'">Konfirmasi Bayar Tunai & Terima Barang →</span>
                <span x-show="metode !== 'tunai'" x-cloak>Buat Tagihan Duitku Sandbox →</span>
            </button>
        </form>
    </div>
</div>
@endsection
