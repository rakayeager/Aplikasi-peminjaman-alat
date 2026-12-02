@extends('layouts.app')

@section('content')
<div x-data="{
    search: '',
    selectedCategory: 'semua',
    addModalOpen: false,
    kategoriModalOpen: false,
    editModalOpen: false,
    addPreview: null,
    editPreview: null,
    editAlat: {
        id_alat: '',
        kode_alat: '',
        barcode: '',
        id_kategori: '',
        nama_alat: '',
        stok: 0,
        kondisi: 'baik',
        keterangan: '',
        gambar_url: ''
    },
    matchesFilter(nama, kode, barcode, kategori) {
        const q = this.search.trim().toLowerCase();
        const catMatch = this.selectedCategory === 'semua' || kategori === this.selectedCategory;
        if (!q) return catMatch;
        return catMatch && (
            nama.toLowerCase().includes(q) ||
            kode.toLowerCase().includes(q) ||
            barcode.toLowerCase().includes(q)
        );
    }
}">
    <!-- Page Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="text-[11px] uppercase tracking-[0.18em] text-[#D95D24] font-bold">Master Inventaris</span>
            <h1 class="text-2xl font-extrabold text-[#111A16] tracking-tight mt-0.5">Katalog & Barcode Alat</h1>
            <p class="text-xs text-[#78756E] mt-0.5">Sumber data real-time dari <code>v_inventaris_alat</code></p>
        </div>

        @if(in_array(Auth::user()->role, ['admin', 'petugas']))
        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" @click="kategoriModalOpen = true"
                    class="px-4 py-2.5 rounded-full bg-white hover:bg-[#F2F0EA] border border-[#E6E2D8] text-[#111A16] text-xs font-bold transition">
                Kelola Kategori
            </button>
            <button type="button" @click="addModalOpen = true; addPreview = null"
                    class="px-5 py-2.5 rounded-full bg-[#D95D24] hover:bg-[#BF4E1B] text-white text-xs font-bold shadow-md shadow-[#D95D24]/20 transition">
                + Tambah Alat Baru
            </button>
        </div>
        @endif
    </div>

    <!-- Search & Category Filter Bar -->
    <div class="bg-white p-4 rounded-2xl border border-[#E6E2D8] mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="relative w-full md:w-80">
            <svg class="w-4 h-4 text-[#78756E] absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
            </svg>
            <input type="text" x-model="search" placeholder="Cari nama, kode, atau barcode..."
                   class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-full pl-10 pr-4 py-2 text-xs focus:bg-white focus:border-[#D95D24] outline-none transition">
        </div>

        <div class="flex flex-wrap items-center gap-1.5 text-xs">
            <button type="button" @click="selectedCategory = 'semua'"
                    :class="selectedCategory === 'semua' ? 'bg-[#111A16] text-white' : 'bg-[#F7F6F2] text-[#585650] hover:text-[#111A16]'"
                    class="px-3.5 py-1.5 rounded-full font-semibold border border-[#E6E2D8] transition">
                Semua
            </button>
            @foreach($kategori as $k)
            <button type="button" @click="selectedCategory = '{{ $k->nama_kategori }}'"
                    :class="selectedCategory === '{{ $k->nama_kategori }}' ? 'bg-[#111A16] text-white' : 'bg-[#F7F6F2] text-[#585650] hover:text-[#111A16]'"
                    class="px-3.5 py-1.5 rounded-full font-semibold border border-[#E6E2D8] transition">
                {{ $k->nama_kategori }}
            </button>
            @endforeach
        </div>
    </div>

    <!-- Catalog Card Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
        @foreach($inventaris as $inv)
        @php
            $detail = $alatMap->get($inv->id_alat);
            $gambarUrl = !empty($inv->gambar) ? asset($inv->gambar) : '';
        @endphp
        <div x-show="matchesFilter({{ json_encode($inv->nama_alat) }}, {{ json_encode($inv->kode_alat) }}, {{ json_encode($inv->barcode ?? '') }}, {{ json_encode($inv->nama_kategori) }})"
             class="bg-white rounded-3xl border border-[#E6E2D8] overflow-hidden flex flex-col justify-between hover:shadow-lg hover:border-[#D5CFC2] transition duration-200">
            <div>
                <!-- Tool Image Area -->
                <div class="aspect-[4/3] bg-[#F2F0EA] relative overflow-hidden flex items-center justify-center">
                    @if($gambarUrl)
                        <img src="{{ $gambarUrl }}" alt="{{ $inv->nama_alat }}" class="w-full h-full object-cover">
                    @else
                        <div class="text-center px-4">
                            <div class="w-12 h-12 rounded-2xl bg-white border border-[#E6E2D8] flex items-center justify-center mx-auto mb-2 text-[#78756E]">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                            </div>
                            <p class="text-[11px] font-mono font-bold text-[#78756E]">{{ $inv->kode_alat }}</p>
                        </div>
                    @endif

                    <!-- Top Overlays -->
                    <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full text-[10px] font-bold capitalize shadow-sm
                        {{ $inv->kondisi === 'baik' ? 'bg-emerald-600 text-white' : '' }}
                        {{ $inv->kondisi === 'rusak ringan' ? 'bg-amber-500 text-white' : '' }}
                        {{ $inv->kondisi === 'rusak berat' ? 'bg-rose-600 text-white' : '' }}">
                        {{ $inv->kondisi }}
                    </span>
                    <span class="absolute top-3 right-3 px-2.5 py-1 rounded-full text-[10px] font-bold bg-[#111A16]/85 text-white backdrop-blur-sm">
                        {{ $inv->nama_kategori }}
                    </span>
                </div>

                <!-- Card Details -->
                <div class="p-4">
                    <div class="flex items-center justify-between gap-2 text-[11px] font-mono text-[#78756E]">
                        <span class="font-bold text-[#111A16]">{{ $inv->kode_alat }}</span>
                        <span class="text-[#D95D24] font-semibold truncate">|||| {{ $inv->barcode }}</span>
                    </div>

                    <h3 class="font-bold text-[#111A16] text-base mt-1 leading-snug">{{ $inv->nama_alat }}</h3>

                    @if($detail && $detail->keterangan)
                        <p class="text-xs text-[#78756E] mt-1 line-clamp-2">{{ $detail->keterangan }}</p>
                    @endif

                    <!-- Stock Strip -->
                    <div class="grid grid-cols-3 gap-2 mt-4 p-2.5 rounded-2xl bg-[#F7F6F2] border border-[#E6E2D8] text-center">
                        <div>
                            <p class="text-[10px] text-[#78756E] font-medium">Tersedia</p>
                            <p class="text-sm font-extrabold {{ $inv->stok_tersedia > 0 ? 'text-emerald-700' : 'text-rose-600' }}">{{ $inv->stok_tersedia }}</p>
                        </div>
                        <div class="border-x border-[#E6E2D8]">
                            <p class="text-[10px] text-[#78756E] font-medium">Dipinjam</p>
                            <p class="text-sm font-extrabold text-[#D95D24]">{{ $inv->sedang_dipinjam }}</p>
                        </div>
                        <div>
                            <p class="text-[10px] text-[#78756E] font-medium">Total</p>
                            <p class="text-sm font-extrabold text-[#111A16]">{{ $inv->total_aset }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Admin / Petugas Actions -->
            @if(in_array(Auth::user()->role, ['admin', 'petugas']))
            <div class="px-4 pb-4 pt-1 flex items-center justify-between gap-2 border-t border-[#F2F0EA]">
                <form action="{{ route('alat.updateStok', $inv->id_alat) }}" method="POST" class="flex items-center gap-1">
                    @csrf
                    @method('PUT')
                    <input type="number" name="stok" value="{{ $inv->stok_tersedia }}"
                           class="w-14 bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-2 py-1 text-xs text-center font-bold outline-none focus:border-[#D95D24]">
                    <button class="bg-[#111A16] hover:bg-[#23322B] text-white text-[11px] px-2.5 py-1.5 rounded-xl font-bold transition" title="Simpan Stok">
                        Stok
                    </button>
                </form>

                <div class="flex items-center gap-1.5">
                    <button type="button"
                        @click="editAlat = {{ json_encode([
                            'id_alat' => $inv->id_alat,
                            'kode_alat' => $inv->kode_alat,
                            'barcode' => $inv->barcode ?? '',
                            'id_kategori' => $detail ? $detail->id_kategori : '',
                            'nama_alat' => $inv->nama_alat,
                            'stok' => $inv->stok_tersedia,
                            'kondisi' => $inv->kondisi,
                            'keterangan' => $detail ? ($detail->keterangan ?? '') : '',
                            'gambar_url' => $gambarUrl,
                        ]) }}; editPreview = null; editModalOpen = true"
                        class="bg-[#D95D24]/15 hover:bg-[#D95D24] text-[#D95D24] hover:text-white text-[11px] px-3 py-1.5 rounded-xl font-bold transition">
                        Edit
                    </button>
                    <form action="{{ route('alat.destroy', $inv->id_alat) }}" method="POST" onsubmit="return confirm('Hapus alat {{ $inv->nama_alat }}?')">
                        @csrf
                        @method('DELETE')
                        <button class="bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white text-[11px] px-2.5 py-1.5 rounded-xl font-bold transition">
                            Hapus
                        </button>
                    </form>
                </div>
            </div>
            @elseif(Auth::user()->role === 'peminjam')
            <!-- Siswa Quick Cart Action with Fly-to-Cart Animation -->
            <div class="px-4 pb-4 pt-2 border-t border-[#F2F0EA]">
                <form action="{{ route('keranjang.tambah') }}" method="POST" onsubmit="return handleAddToCart(event, this)">
                    @csrf
                    <input type="hidden" name="id_alat" value="{{ $inv->id_alat }}">
                    <input type="hidden" name="jumlah" value="1">
                    <button type="submit"
                            {{ $inv->stok_tersedia <= 0 ? 'disabled' : '' }}
                            class="w-full inline-flex items-center justify-center gap-2 py-2 px-4 rounded-full text-xs font-bold transition {{ $inv->stok_tersedia > 0 ? 'bg-[#D95D24] hover:bg-[#BF4E1B] text-white shadow-sm' : 'bg-slate-200 text-slate-500 cursor-not-allowed' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                        <span>{{ $inv->stok_tersedia > 0 ? '+ Masukkan Keranjang' : 'Stok Habis' }}</span>
                    </button>
                </form>
            </div>
            @endif
        </div>
        @endforeach
    </div>

    @if(in_array(Auth::user()->role, ['admin', 'petugas']))
    <!-- Modal Tambah Alat Baru -->
    <div x-show="addModalOpen" x-cloak class="fixed inset-0 bg-[#111A16]/60 backdrop-blur-sm flex items-center justify-center z-50 p-4 overflow-y-auto">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-7 shadow-2xl border border-[#E6E2D8] my-8" @click.away="addModalOpen = false">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="font-bold text-[#111A16] text-lg">Tambah Alat Baru</h3>
                    <p class="text-xs text-[#78756E]">Kosongkan barcode untuk uji Trigger otomatis</p>
                </div>
                <button type="button" @click="addModalOpen = false" class="w-8 h-8 rounded-full bg-[#F7F6F2] text-[#585650] hover:text-[#111A16] font-bold">✕</button>
            </div>

            <form action="{{ route('alat.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3.5 text-sm">
                @csrf
                <div>
                    <label class="text-xs font-semibold text-[#585650]">Gambar Alat (Opsional)</label>
                    <div class="mt-1 flex items-center gap-4">
                        <div class="w-20 h-16 rounded-xl bg-[#F7F6F2] border border-[#E6E2D8] overflow-hidden flex items-center justify-center shrink-0">
                            <template x-if="addPreview">
                                <img :src="addPreview" class="w-full h-full object-cover">
                            </template>
                            <template x-if="!addPreview">
                                <span class="text-[10px] text-[#78756E]">Preview</span>
                            </template>
                        </div>
                        <input type="file" name="gambar" accept="image/*"
                               @change="const f = $event.target.files[0]; addPreview = f ? URL.createObjectURL(f) : null"
                               class="w-full text-xs text-[#585650] file:mr-3 file:py-1.5 file:px-3 file:rounded-full file:border-0 file:text-xs file:font-bold file:bg-[#111A16] file:text-white hover:file:bg-[#23322B]">
                    </div>
                </div>
                <div>
                    <label class="text-xs font-semibold text-[#585650]">Kategori</label>
                    <select name="id_kategori" required class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-3.5 py-2.5 mt-1 outline-none focus:border-[#D95D24]">
                        @foreach($kategori as $k)
                            <option value="{{ $k->id_kategori }}" {{ old('id_kategori') == $k->id_kategori ? 'selected' : '' }}>
                                {{ $k->nama_kategori }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs font-semibold text-[#585650]">Kode Alat</label>
                        <input type="text" name="kode_alat" value="{{ old('kode_alat') }}" placeholder="ALT-010" required class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-3.5 py-2.5 mt-1 outline-none focus:border-[#D95D24]">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-[#585650]">Barcode (Opsional)</label>
                        <input type="text" name="barcode" value="{{ old('barcode') }}" placeholder="Auto" class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-3.5 py-2.5 mt-1 outline-none focus:border-[#D95D24]">
                    </div>
                </div>
                <div>
                    <label class="text-xs font-semibold text-[#585650]">Nama Alat</label>
                    <input type="text" name="nama_alat" value="{{ old('nama_alat') }}" required class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-3.5 py-2.5 mt-1 outline-none focus:border-[#D95D24]">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs font-semibold text-[#585650]">Stok Awal</label>
                        <input type="number" name="stok" value="{{ old('stok', 5) }}" min="0" required class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-3.5 py-2.5 mt-1 outline-none focus:border-[#D95D24]">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-[#585650]">Kondisi</label>
                        <select name="kondisi" class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-3.5 py-2.5 mt-1 outline-none focus:border-[#D95D24]">
                            <option value="baik">Baik</option>
                            <option value="rusak ringan">Rusak Ringan</option>
                            <option value="rusak berat">Rusak Berat</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="text-xs font-semibold text-[#585650]">Keterangan (Opsional)</label>
                    <input type="text" name="keterangan" value="{{ old('keterangan') }}" placeholder="Lokasi / spesifikasi singkat" class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-3.5 py-2.5 mt-1 outline-none focus:border-[#D95D24]">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addModalOpen = false" class="px-4 py-2.5 rounded-full bg-[#F7F6F2] text-[#585650] text-xs font-bold">Batal</button>
                    <button type="submit" class="px-6 py-2.5 rounded-full bg-[#D95D24] hover:bg-[#BF4E1B] text-white text-xs font-bold shadow-md">Simpan Alat</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Alat (dengan Upload Gambar & Barcode) -->
    <div x-show="editModalOpen" x-cloak class="fixed inset-0 bg-[#111A16]/60 backdrop-blur-sm flex items-center justify-center z-50 p-4 overflow-y-auto">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-7 shadow-2xl border border-[#E6E2D8] my-8" @click.away="editModalOpen = false">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="font-bold text-[#111A16] text-lg">Edit Alat <span x-text="editAlat.kode_alat" class="text-[#D95D24]"></span></h3>
                    <p class="text-xs text-[#78756E]">Perbarui detail, barcode, atau gambar alat</p>
                </div>
                <button type="button" @click="editModalOpen = false" class="w-8 h-8 rounded-full bg-[#F7F6F2] text-[#585650] hover:text-[#111A16] font-bold">✕</button>
            </div>

            <form :action="'{{ url('/inventaris') }}/' + editAlat.id_alat" method="POST" enctype="multipart/form-data" class="space-y-3.5 text-sm">
                @csrf
                @method('PUT')
                <div>
                    <label class="text-xs font-semibold text-[#585650]">Gambar Alat</label>
                    <div class="mt-1 flex items-center gap-4">
                        <div class="w-24 h-18 aspect-[4/3] rounded-xl bg-[#F7F6F2] border border-[#E6E2D8] overflow-hidden flex items-center justify-center shrink-0">
                            <template x-if="editPreview || editAlat.gambar_url">
                                <img :src="editPreview || editAlat.gambar_url" class="w-full h-full object-cover">
                            </template>
                            <template x-if="!editPreview && !editAlat.gambar_url">
                                <span class="text-[10px] text-[#78756E]">Belum ada</span>
                            </template>
                        </div>
                        <div class="flex-1 space-y-1.5">
                            <input type="file" name="gambar" accept="image/*"
                                   @change="const f = $event.target.files[0]; editPreview = f ? URL.createObjectURL(f) : null"
                                   class="w-full text-xs text-[#585650] file:mr-3 file:py-1.5 file:px-3 file:rounded-full file:border-0 file:text-xs file:font-bold file:bg-[#111A16] file:text-white hover:file:bg-[#23322B]">
                            <label x-show="editAlat.gambar_url && !editPreview" class="inline-flex items-center gap-1.5 text-[11px] text-rose-600 font-semibold cursor-pointer">
                                <input type="checkbox" name="hapus_gambar" value="1" class="rounded">
                                Hapus gambar saat ini
                            </label>
                        </div>
                    </div>
                </div>
                <div>
                    <label class="text-xs font-semibold text-[#585650]">Kategori</label>
                    <select name="id_kategori" x-model="editAlat.id_kategori" required class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-3.5 py-2.5 mt-1 outline-none focus:border-[#D95D24]">
                        @foreach($kategori as $k)
                            <option value="{{ $k->id_kategori }}">{{ $k->nama_kategori }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-xs font-semibold text-[#585650]">Nama Alat</label>
                    <input type="text" name="nama_alat" x-model="editAlat.nama_alat" required class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-3.5 py-2.5 mt-1 outline-none focus:border-[#D95D24]">
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="text-xs font-semibold text-[#585650]">Barcode (Opsional)</label>
                        <input type="text" name="barcode" x-model="editAlat.barcode" placeholder="Kosongkan = Kode Alat" class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-3.5 py-2.5 mt-1 outline-none focus:border-[#D95D24]">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-[#585650]">Stok Tersedia</label>
                        <input type="number" name="stok" x-model="editAlat.stok" min="0" required class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-3.5 py-2.5 mt-1 outline-none focus:border-[#D95D24]">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-[#585650]">Kondisi</label>
                        <select name="kondisi" x-model="editAlat.kondisi" required class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-3.5 py-2.5 mt-1 outline-none focus:border-[#D95D24]">
                            <option value="baik">Baik</option>
                            <option value="rusak ringan">Rusak Ringan</option>
                            <option value="rusak berat">Rusak Berat</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="text-xs font-semibold text-[#585650]">Keterangan</label>
                    <input type="text" name="keterangan" x-model="editAlat.keterangan" class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-3.5 py-2.5 mt-1 outline-none focus:border-[#D95D24]">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editModalOpen = false" class="px-4 py-2.5 rounded-full bg-[#F7F6F2] text-[#585650] text-xs font-bold">Batal</button>
                    <button type="submit" class="px-6 py-2.5 rounded-full bg-[#D95D24] hover:bg-[#BF4E1B] text-white text-xs font-bold shadow-md">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Kelola Kategori -->
    <div x-show="kategoriModalOpen" x-cloak class="fixed inset-0 bg-[#111A16]/60 backdrop-blur-sm flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-[#E6E2D8]" @click.away="kategoriModalOpen = false">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-[#111A16] text-lg">Kelola Kategori</h3>
                <button type="button" @click="kategoriModalOpen = false" class="w-8 h-8 rounded-full bg-[#F7F6F2] text-[#585650] hover:text-[#111A16] font-bold">✕</button>
            </div>
            <form action="{{ route('kategori.store') }}" method="POST" class="space-y-2.5 text-sm mb-4">
                @csrf
                <input type="text" name="nama_kategori" placeholder="Nama kategori baru" required class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-3.5 py-2 outline-none focus:border-[#D95D24]">
                <input type="text" name="deskripsi" placeholder="Deskripsi singkat (opsional)" class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-3.5 py-2 outline-none focus:border-[#D95D24]">
                <button class="w-full bg-[#111A16] hover:bg-[#23322B] text-white font-bold py-2.5 rounded-full text-xs transition">+ Tambah Kategori</button>
            </form>
            <div class="space-y-2 max-h-56 overflow-y-auto text-xs">
                @foreach($kategori as $k)
                <div class="flex items-center justify-between px-3.5 py-2.5 bg-[#F7F6F2] border border-[#E6E2D8] rounded-2xl">
                    <div>
                        <p class="font-bold text-[#111A16]">{{ $k->nama_kategori }}</p>
                        @if($k->deskripsi)
                            <p class="text-[11px] text-[#78756E]">{{ $k->deskripsi }}</p>
                        @endif
                    </div>
                    <form action="{{ route('kategori.destroy', $k->id_kategori) }}" method="POST" onsubmit="return confirm('Hapus kategori {{ $k->nama_kategori }}?')">
                        @csrf
                        @method('DELETE')
                        <button class="text-rose-600 hover:text-rose-800 font-bold">Hapus</button>
                    </form>
                </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    <!-- Toast Notifikasi Keranjang -->
    <div id="cart-toast" class="hidden fixed bottom-5 right-5 z-50 max-w-sm px-4 py-3 rounded-2xl shadow-xl border text-xs font-bold flex items-center gap-2.5 transition-all duration-300"></div>
</div>

@if(Auth::user()->role === 'peminjam')
<script>
    function showCartToast(message, isError = false) {
        const toast = document.getElementById('cart-toast');
        if (!toast) return;

        toast.className = 'fixed bottom-5 right-5 z-50 max-w-sm px-4 py-3 rounded-2xl shadow-xl border text-xs font-bold flex items-center gap-2.5 transition-all duration-300 ' +
            (isError
                ? 'bg-rose-50 border-rose-200 text-rose-900'
                : 'bg-emerald-50 border-emerald-200 text-emerald-900');

        toast.innerHTML = (isError
            ? '<span class="w-5 h-5 rounded-full bg-rose-600 text-white flex items-center justify-center text-[10px] shrink-0">!</span>'
            : '<span class="w-5 h-5 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[10px] shrink-0">✓</span>') +
            '<span>' + message + '</span>';

        clearTimeout(window._cartToastTimer);
        window._cartToastTimer = setTimeout(() => {
            toast.classList.add('hidden');
        }, 3000);
    }

    function animateFlyToCart(sourceBtn, onLanded) {
        const cartBtn = document.getElementById('navbar-cart-btn');
        if (!cartBtn || !sourceBtn) {
            if (onLanded) onLanded();
            return;
        }

        const startRect = sourceBtn.getBoundingClientRect();
        const endRect = cartBtn.getBoundingClientRect();

        const flyer = document.createElement('div');
        flyer.className = 'fixed z-50 w-10 h-10 rounded-full bg-[#D95D24] text-white shadow-lg flex items-center justify-center pointer-events-none';
        flyer.innerHTML = '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>';

        const startX = startRect.left + startRect.width / 2 - 20;
        const startY = startRect.top + startRect.height / 2 - 20;
        const deltaX = (endRect.left + endRect.width / 2) - (startRect.left + startRect.width / 2);
        const deltaY = (endRect.top + endRect.height / 2) - (startRect.top + startRect.height / 2);

        flyer.style.left = startX + 'px';
        flyer.style.top = startY + 'px';
        flyer.style.transition = 'transform 0.65s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.65s ease';
        flyer.style.transform = 'translate(0px, 0px) scale(1)';
        flyer.style.opacity = '1';

        document.body.appendChild(flyer);

        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                flyer.style.transform = 'translate(' + deltaX + 'px, ' + deltaY + 'px) scale(0.45)';
                flyer.style.opacity = '0.25';
            });
        });

        setTimeout(() => {
            flyer.remove();
            cartBtn.classList.add('scale-125', 'bg-[#D95D24]', 'text-white');
            setTimeout(() => {
                cartBtn.classList.remove('scale-125', 'bg-[#D95D24]', 'text-white');
            }, 220);
            if (onLanded) onLanded();
        }, 650);
    }

    async function handleAddToCart(event, form) {
        event.preventDefault();
        const btn = form.querySelector('button[type="submit"]');
        if (btn) btn.disabled = true;

        try {
            const formData = new FormData(form);
            const res = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: formData,
            });
            const data = await res.json();

            if (!res.ok) {
                showCartToast(data.message || 'Gagal menambahkan ke keranjang.', true);
                return false;
            }

            animateFlyToCart(btn, () => {
                const badge = document.getElementById('navbar-cart-badge');
                if (badge && typeof data.cart_count !== 'undefined') {
                    badge.textContent = data.cart_count;
                    if (data.cart_count > 0) {
                        badge.classList.remove('hidden');
                    } else {
                        badge.classList.add('hidden');
                    }
                }
                showCartToast(data.message, false);
            });
        } catch (err) {
            form.submit();
        } finally {
            if (btn) btn.disabled = false;
        }

        return false;
    }
</script>
@endif
@endsection
