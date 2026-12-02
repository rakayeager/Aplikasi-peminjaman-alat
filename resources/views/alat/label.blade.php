@extends('layouts.app')

@section('content')
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<style>
    @media print {
        @page {
            size: A4 landscape;
            margin: 10mm;
        }
        .label-grid {
            display: grid !important;
            grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
            gap: 5mm !important;
            width: 100% !important;
        }
        .label-card {
            break-inside: avoid;
            page-break-inside: avoid;
            border: 1px dashed #64748B !important;
            border-radius: 10px !important;
            padding: 8px 10px !important;
            box-shadow: none !important;
            background-color: #FFFFFF !important;
        }
        .label-card .barcode-svg {
            width: 100% !important;
            height: auto !important;
            max-height: 44px !important;
        }
    }
</style>

@php
    $allIds = $items->pluck('id_alat')->map(fn($id) => (string) $id)->values();
@endphp

<div x-data='{
    search: "",
    selectedCategory: "semua",
    mode: "single",
    selectedIds: @json($allIds),
    allIds: @json($allIds),
    selectAll() {
        this.selectedIds = [...this.allIds];
    },
    clearAll() {
        this.selectedIds = [];
    },
    isSelected(id) {
        return this.selectedIds.includes(String(id));
    },
    matchesFilter(nama, kode, barcode, kategori) {
        const q = this.search.trim().toLowerCase();
        const catMatch = this.selectedCategory === "semua" || kategori === this.selectedCategory;
        if (!q) return catMatch;
        return catMatch && (
            nama.toLowerCase().includes(q) ||
            kode.toLowerCase().includes(q) ||
            barcode.toLowerCase().includes(q)
        );
    }
}'>
    <!-- Header (Hidden on Print) -->
    <div class="no-print mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="text-[11px] uppercase tracking-[0.18em] text-[#D95D24] font-bold">Administrasi Inventaris</span>
            <h1 class="text-2xl font-extrabold text-[#111A16] tracking-tight mt-0.5">Cetak Label Produk</h1>
            <p class="text-xs text-[#78756E] mt-0.5">Pilih alat dan jumlah label barcode CODE 128 yang ingin dicetak.</p>
        </div>

        <button type="button" onclick="window.print()"
                :disabled="selectedIds.length === 0"
                class="px-6 py-3 rounded-full bg-[#D95D24] hover:bg-[#BF4E1B] disabled:bg-slate-300 text-white text-xs font-bold shadow-md shadow-[#D95D24]/20 transition">
            🖨️ Cetak / Simpan PDF (<span x-text="selectedIds.length"></span> Alat)
        </button>
    </div>

    <!-- Filter & Selection Controls (Hidden on Print) -->
    <div class="no-print bg-white p-5 rounded-3xl border border-[#E6E2D8] mb-6 space-y-4">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="relative w-full md:w-80">
                <svg class="w-4 h-4 text-[#78756E] absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                </svg>
                <input type="text" x-model="search" placeholder="Cari alat, kode, atau barcode..."
                       class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-full pl-10 pr-4 py-2 text-xs focus:bg-white focus:border-[#D95D24] outline-none">
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs">
                <button type="button" @click="mode = 'single'"
                        :class="mode === 'single' ? 'bg-[#111A16] text-white' : 'bg-[#F7F6F2] text-[#585650]'"
                        class="px-3.5 py-1.5 rounded-full font-bold border border-[#E6E2D8] transition">
                    1 Label / Alat
                </button>
                <button type="button" @click="mode = 'stok'"
                        :class="mode === 'stok' ? 'bg-[#111A16] text-white' : 'bg-[#F7F6F2] text-[#585650]'"
                        class="px-3.5 py-1.5 rounded-full font-bold border border-[#E6E2D8] transition">
                    Sesuai Jumlah Stok
                </button>
                <span class="text-[#E6E2D8]">|</span>
                <button type="button" @click="selectAll()" class="px-3 py-1.5 rounded-full bg-[#F7F6F2] hover:bg-[#E6E2D8] text-[#111A16] font-semibold">
                    Pilih Semua
                </button>
                <button type="button" @click="clearAll()" class="px-3 py-1.5 rounded-full bg-[#F7F6F2] hover:bg-[#E6E2D8] text-[#585650] font-semibold">
                    Kosongkan
                </button>
            </div>
        </div>

        <!-- Category Filter Pills -->
        <div class="flex flex-wrap items-center gap-1.5 text-xs">
            <button type="button" @click="selectedCategory = 'semua'"
                    :class="selectedCategory === 'semua' ? 'bg-[#111A16] text-white' : 'bg-[#F7F6F2] text-[#585650]'"
                    class="px-3.5 py-1 rounded-full font-semibold border border-[#E6E2D8] transition">
                Semua
            </button>
            @foreach($kategori as $k)
            <button type="button" @click="selectedCategory = '{{ $k->nama_kategori }}'"
                    :class="selectedCategory === '{{ $k->nama_kategori }}' ? 'bg-[#111A16] text-white' : 'bg-[#F7F6F2] text-[#585650]'"
                    class="px-3.5 py-1 rounded-full font-semibold border border-[#E6E2D8] transition">
                {{ $k->nama_kategori }}
            </button>
            @endforeach
        </div>

        <!-- Tool Selection Pills -->
        <div class="pt-3 border-t border-[#E6E2D8] flex flex-wrap gap-2">
            @foreach($items as $item)
            <label x-show="matchesFilter({{ json_encode($item->nama_alat) }}, {{ json_encode($item->kode_alat) }}, {{ json_encode($item->barcode ?? '') }}, {{ json_encode($item->nama_kategori) }})"
                   class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-[#F7F6F2] border border-[#E6E2D8] text-xs cursor-pointer hover:border-[#D95D24] transition">
                <input type="checkbox" value="{{ $item->id_alat }}" x-model="selectedIds" class="rounded text-[#D95D24] focus:ring-[#D95D24]">
                <span class="font-mono font-bold text-[#111A16]">{{ $item->kode_alat }}</span>
                <span class="text-[#585650]">{{ $item->nama_alat }}</span>
                <span class="text-[10px] text-[#78756E]">(Stok: {{ $item->stok_tersedia }})</span>
            </label>
            @endforeach
        </div>
    </div>

    <!-- Printable Label Sticker Grid -->
    <div class="label-grid grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach($items as $item)
            @php
                $stokCount = max(1, (int) $item->stok_tersedia);
                $baseBarcode = $item->barcode ?: $item->kode_alat;
            @endphp
            @for($c = 1; $c <= $stokCount; $c++)
            @php
                $unitSuffix = '-U' . str_pad((string) $c, 2, '0', STR_PAD_LEFT);
                $unitBarcode = $baseBarcode . $unitSuffix;
            @endphp
            <div x-show="isSelected('{{ $item->id_alat }}') && ({{ $c }} === 1 || mode === 'stok')"
                 class="label-card bg-white rounded-2xl border border-dashed border-[#C8C3B8] p-4 flex flex-col justify-between shadow-sm">
                <div class="flex items-center justify-between gap-2 border-b border-[#E6E2D8] pb-2 mb-2">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#111A16]">
                        LAB RPL • SMK PGRI 2
                    </span>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-[#F7F6F2] text-[#D95D24] border border-[#E6E2D8]">
                        {{ $item->nama_kategori }}
                    </span>
                </div>

                <div class="text-center my-1">
                    <p class="text-sm font-extrabold text-[#111A16] leading-tight">{{ $item->nama_alat }}</p>
                    <p class="text-[11px] font-mono text-[#78756E] mt-0.5">
                        Kode: <strong class="text-[#111A16]">{{ $item->kode_alat }}</strong>
                        • <span class="text-[#D95D24] font-bold">Unit #{{ $c }}/{{ $stokCount }}</span>
                    </p>
                </div>

                <div class="mt-2 flex flex-col items-center justify-center bg-white py-1">
                    <svg class="barcode-svg max-w-full"
                         jsbarcode-format="CODE128"
                         jsbarcode-value="{{ $unitBarcode }}"
                         jsbarcode-width="1.6"
                         jsbarcode-height="42"
                         jsbarcode-fontSize="11"
                         jsbarcode-margin="2"
                         jsbarcode-displayValue="true">
                    </svg>
                </div>
            </div>
            @endfor
        @endforeach
    </div>

    <div x-show="selectedIds.length === 0" x-cloak class="bg-white p-10 rounded-3xl border border-[#E6E2D8] text-center text-sm text-[#78756E]">
        Pilih minimal satu alat di atas untuk menampilkan pratinjau label.
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof JsBarcode !== 'undefined') {
            JsBarcode('.barcode-svg').init();
        }
    });
</script>
@endsection
