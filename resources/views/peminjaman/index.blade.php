@extends('layouts.app')

@section('content')
@php
    $isStaff = in_array($user->role, ['admin', 'petugas'], true);
    $alatOptions = $alatTersedia->map(function ($a) {
        return [
            'id_alat' => (string) $a->id_alat,
            'kode_alat' => $a->kode_alat,
            'barcode' => $a->barcode ?? '',
            'nama_alat' => $a->nama_alat,
            'stok_tersedia' => $a->stok_tersedia,
        ];
    })->values();
    $siswaOptions = $daftarSiswa->map(function ($s) {
        return [
            'id_user' => (string) $s->id_user,
            'nama_lengkap' => $s->nama_lengkap,
            'username' => $s->username,
            'rfid' => $s->rfid ?? '',
            'pinjam_aktif' => $s->pinjam_aktif,
            'batas_pinjam' => $s->batas_pinjam,
        ];
    })->values();
@endphp

<div class="mb-6 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div>
        <span class="text-[11px] uppercase tracking-[0.18em] text-[#D95D24] font-bold">Transaksi Laboratorium</span>
        <h1 class="text-2xl font-extrabold text-[#111A16] tracking-tight mt-0.5">Peminjaman & Pengembalian</h1>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        @if(session('struk_id'))
            <a href="{{ route('peminjaman.struk', session('struk_id')) }}" target="_blank"
               class="px-4 py-2 rounded-full bg-[#111A16] hover:bg-[#23322B] text-white text-xs font-bold transition">
                🖨️ Cetak Struk Terakhir
            </a>
        @endif
        @if(! $isStaff)
        <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white border border-[#E6E2D8] text-xs font-bold">
            <span class="text-[#78756E]">Kuota Pinjam Aktif Anda:</span>
            <span class="{{ $pinjamAktif >= $batasPinjam ? 'text-rose-600' : 'text-[#D95D24]' }}">{{ $pinjamAktif }} / {{ $batasPinjam }}</span>
            @if($user->hasRfid())
                <span class="px-2 py-0.5 rounded-full text-[10px] bg-emerald-100 text-emerald-800">RFID Aktif</span>
            @endif
        </div>
        @endif
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start" x-data="{ statusFilter: 'semua' }">
    <!-- Kolom Kiri: Keranjang & Form Pengajuan Peminjaman (Tetap diam saat scroll) -->
    <div class="lg:col-span-4 space-y-5 h-fit lg:sticky lg:top-24">
        @if(! $isStaff && ! empty($keranjang))
        <!-- Keranjang Peminjaman Siswa (Multi-Item) -->
        <div class="bg-white p-6 rounded-3xl border-2 border-[#D95D24]/40 shadow-sm">
            <div class="flex items-center justify-between mb-1">
                <h2 class="font-bold text-[#111A16] text-base">Keranjang Peminjaman</h2>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#D95D24] text-white">
                    {{ count($keranjang) }} Barang
                </span>
            </div>
            <p class="text-xs text-[#78756E] mb-4">Atur jumlah unit lalu klik kirim pengajuan sekaligus.</p>

            <form id="form-keranjang" action="{{ route('peminjaman.ajukanKeranjang') }}" method="POST" class="space-y-3 text-sm">
                @csrf
                <div class="space-y-2 max-h-64 overflow-y-auto pr-1">
                    @foreach($keranjang as $idKey => $item)
                    <div class="p-3 rounded-2xl bg-[#F7F6F2] border border-[#E6E2D8] flex items-center justify-between gap-2">
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-bold text-[#111A16] truncate">{{ $item['nama_alat'] }}</p>
                            <p class="text-[11px] font-mono text-[#78756E]">{{ $item['kode_alat'] }} • Stok: {{ $item['stok_tersedia'] }}</p>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <input type="number" name="items[{{ $idKey }}]" value="{{ $item['jumlah'] }}" min="1" max="{{ $item['stok_tersedia'] }}" required
                                   class="w-14 bg-white border border-[#E6E2D8] rounded-xl px-2 py-1 text-xs text-center font-bold outline-none focus:border-[#D95D24]">
                            <button type="submit" form="hapus-keranjang-{{ $idKey }}"
                                    class="p-1.5 rounded-xl bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white text-xs font-bold transition" title="Hapus dari keranjang">
                                ✕
                            </button>
                        </div>
                    </div>
                    @endforeach
                </div>

                <div class="grid grid-cols-2 gap-3 pt-1">
                    <div>
                        <label class="block text-xs font-semibold text-[#585650] mb-1">Tgl Pinjam</label>
                        <input type="date" name="tgl_pinjam" value="{{ old('tgl_pinjam', date('Y-m-d')) }}" required
                               class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-3 py-2 text-xs focus:bg-white focus:border-[#D95D24] outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#585650] mb-1">Rencana Kembali</label>
                        <input type="date" name="tgl_kembali_rencana" value="{{ old('tgl_kembali_rencana', date('Y-m-d', strtotime('+2 days'))) }}" required
                               class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-3 py-2 text-xs focus:bg-white focus:border-[#D95D24] outline-none">
                    </div>
                </div>

                <button type="submit"
                        class="w-full bg-[#D95D24] hover:bg-[#BF4E1B] text-white font-bold py-3 rounded-full shadow-md shadow-[#D95D24]/20 transition text-sm">
                    Kirim Pengajuan ({{ count($keranjang) }} Barang) →
                </button>
            </form>

            @foreach($keranjang as $idKey => $item)
                <form id="hapus-keranjang-{{ $idKey }}" action="{{ route('keranjang.hapus', $idKey) }}" method="POST" class="hidden">
                    @csrf
                    @method('DELETE')
                </form>
            @endforeach
        </div>
        @endif

        <!-- Form Pengajuan Peminjaman / Tambah ke Keranjang -->
        <div class="bg-white p-6 rounded-3xl border border-[#E6E2D8]" x-data="peminjamanForm()">
        <script>
            function peminjamanForm() {
                return {
                    tools: @json($alatOptions),
                    students: @json($siswaOptions),
                    isStaff: @json($isStaff),
                    siswaQuery: "",
                    selectedSiswa: @json((string) old('id_user', '')),
                    siswaMatchMsg: "",
                    barcodeQuery: "",
                    selectedAlat: @json((string) old('id_alat', $alatTersedia->first()->id_alat ?? '')),
                    detectedUnit: @json((string) old('kode_unit', '')),
                    matchedMsg: "",
                    get filteredStudents() {
                        const q = this.siswaQuery.trim().toLowerCase();
                        if (!q) return this.students;
                        return this.students.filter(s =>
                            s.nama_lengkap.toLowerCase().includes(q) ||
                            s.username.toLowerCase().includes(q) ||
                            s.rfid.toLowerCase().includes(q)
                        );
                    },
                    onSiswaSearch() {
                        const q = this.siswaQuery.trim().toLowerCase();
                        if (!q) {
                            this.siswaMatchMsg = "";
                            return;
                        }
                        const exact = this.students.find(s =>
                            (s.rfid && s.rfid.toLowerCase() === q) ||
                            s.username.toLowerCase() === q
                        );
                        if (exact) {
                            this.selectedSiswa = exact.id_user;
                            this.siswaMatchMsg = "Terpilih: " + exact.nama_lengkap + (exact.rfid ? " (RFID)" : "");
                        } else if (this.filteredStudents.length === 1) {
                            this.selectedSiswa = this.filteredStudents[0].id_user;
                            this.siswaMatchMsg = "Terpilih: " + this.filteredStudents[0].nama_lengkap;
                        } else if (this.filteredStudents.length > 0) {
                            this.siswaMatchMsg = this.filteredStudents.length + " siswa cocok";
                        } else {
                            this.selectedSiswa = "";
                            this.siswaMatchMsg = "Siswa / RFID tidak ditemukan";
                        }
                    },
                    get currentSiswa() {
                        if (!this.selectedSiswa) return null;
                        return this.students.find(s => s.id_user === this.selectedSiswa) || null;
                    },
                    get filteredTools() {
                        const raw = this.barcodeQuery.trim().toLowerCase();
                        if (!raw) return this.tools;
                        if (this.isStaff) {
                            const unitMatch = raw.match(/^(.*)-u(\d+)$/i);
                            const q = unitMatch ? unitMatch[1] : raw;
                            return this.tools.filter(t =>
                                t.barcode.toLowerCase().includes(q) ||
                                t.kode_alat.toLowerCase().includes(q) ||
                                t.nama_alat.toLowerCase().includes(raw)
                            );
                        }
                        return this.tools.filter(t =>
                            t.nama_alat.toLowerCase().includes(raw)
                        );
                    },
                    onBarcodeInput() {
                        const raw = this.barcodeQuery.trim();
                        const lower = raw.toLowerCase();
                        if (!lower) {
                            this.detectedUnit = "";
                            this.matchedMsg = "";
                            return;
                        }
                        if (this.isStaff) {
                            const unitMatch = raw.match(/^(.*)-U(\d+)$/i);
                            const baseLower = unitMatch ? unitMatch[1].toLowerCase() : lower;
                            const unitNum = unitMatch ? parseInt(unitMatch[2], 10) : null;

                            const exact = this.tools.find(t =>
                                t.barcode.toLowerCase() === baseLower || t.kode_alat.toLowerCase() === baseLower
                            );
                            if (exact) {
                                this.selectedAlat = exact.id_alat;
                                if (unitNum !== null) {
                                    const baseCode = exact.barcode || exact.kode_alat;
                                    const padded = String(unitNum).padStart(2, '0');
                                    this.detectedUnit = baseCode + '-U' + padded + ' (Unit #' + unitNum + ')';
                                    this.matchedMsg = "Terdeteksi: " + exact.nama_alat + " — Unit #" + unitNum;
                                } else {
                                    this.detectedUnit = "";
                                    this.matchedMsg = "Ditemukan: " + exact.nama_alat + " (Stok: " + exact.stok_tersedia + ")";
                                }
                            } else if (this.filteredTools.length > 0) {
                                this.selectedAlat = this.filteredTools[0].id_alat;
                                this.detectedUnit = "";
                                this.matchedMsg = this.filteredTools.length + " alat cocok";
                            } else {
                                this.detectedUnit = "";
                                this.matchedMsg = "Barcode / alat tidak ditemukan";
                            }
                        } else {
                            this.detectedUnit = "";
                            if (this.filteredTools.length > 0) {
                                this.selectedAlat = this.filteredTools[0].id_alat;
                                this.matchedMsg = this.filteredTools.length + " barang cocok";
                            } else {
                                this.matchedMsg = "Nama barang tidak ditemukan";
                            }
                        }
                    }
                };
            }
        </script>
        <h2 class="font-bold text-[#111A16] text-base mb-1">Ajukan Peminjaman</h2>
        <p class="text-xs text-[#78756E] mb-4">
            {{ $isStaff ? 'Cari siswa (nama / RFID) lalu cari alat via barcode.' : 'Cari nama barang atau pilih dari daftar yang tersedia.' }}
        </p>

        <form action="{{ route('peminjaman.ajukan') }}" method="POST" class="space-y-3.5 text-sm">
            @csrf

            @if($isStaff)
            <!-- Pencarian Siswa / Scan RFID -->
            <div>
                <label class="block text-xs font-semibold text-[#585650] mb-1">Cari Siswa / Scan RFID</label>
                <div class="relative">
                    <svg class="w-4 h-4 text-[#78756E] absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    <input type="text" x-model="siswaQuery" @input="onSiswaSearch()" @keydown.enter.prevent="onSiswaSearch()"
                           placeholder="Ketik nama, username, atau scan RFID..."
                           class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl pl-10 pr-8 py-2.5 text-xs focus:bg-white focus:border-[#D95D24] outline-none">
                    <button type="button" x-show="siswaQuery" x-cloak @click="siswaQuery = ''; onSiswaSearch()"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-xs font-bold text-[#78756E] hover:text-[#111A16]">✕</button>
                </div>
                <p x-show="siswaMatchMsg" x-cloak x-text="siswaMatchMsg"
                   :class="filteredStudents.length > 0 ? 'text-emerald-700' : 'text-rose-600'"
                   class="text-[11px] font-semibold mt-1"></p>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="block text-xs font-semibold text-[#585650]">Pilih Siswa Peminjam <span class="text-rose-600">*</span></label>
                    <template x-if="currentSiswa">
                        <span class="text-[11px] font-bold px-2 py-0.5 rounded-full"
                              :class="currentSiswa.pinjam_aktif >= currentSiswa.batas_pinjam ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-800'">
                            Kuota: <span x-text="currentSiswa.pinjam_aktif"></span>/<span x-text="currentSiswa.batas_pinjam"></span>
                            <span x-show="currentSiswa.rfid">(RFID)</span>
                        </span>
                    </template>
                </div>
                <select name="id_user" x-model="selectedSiswa" required
                        class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-3.5 py-2.5 text-sm focus:bg-white focus:border-[#D95D24] outline-none">
                    <option value="">-- Pilih Siswa --</option>
                    <template x-for="s in filteredStudents" :key="s.id_user">
                        <option :value="s.id_user"
                                x-text="s.nama_lengkap + ' (' + s.username + ')' + (s.rfid ? ' [RFID]' : '') + ' — ' + s.pinjam_aktif + '/' + s.batas_pinjam"></option>
                    </template>
                </select>
                @if($daftarSiswa->isEmpty())
                    <p class="text-[11px] text-rose-600 mt-1">Belum ada akun siswa aktif.</p>
                @endif
            </div>
            @endif

            @if($isStaff)
            <input type="hidden" name="kode_unit" :value="detectedUnit">
            <!-- Pencarian / Scan Barcode (Petugas & Admin) -->
            <div>
                <label class="block text-xs font-semibold text-[#585650] mb-1">Cari / Scan Barcode Alat</label>
                <div class="relative">
                    <svg class="w-4 h-4 text-[#78756E] absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h2v16H3V4zm4 0h1v16H7V4zm3 0h2v16h-2V4zm4 0h1v16h-1V4zm3 0h2v16h-2V4zm4 0h1v16h-1V4z"/>
                    </svg>
                    <input type="text" x-model="barcodeQuery" @input="onBarcodeInput()" @keydown.enter.prevent="onBarcodeInput()"
                           placeholder="Scan barcode atau ketik kode/nama..."
                           class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl pl-10 pr-8 py-2.5 text-xs focus:bg-white focus:border-[#D95D24] outline-none">
                    <button type="button" x-show="barcodeQuery" x-cloak @click="barcodeQuery = ''; onBarcodeInput()"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-xs font-bold text-[#78756E] hover:text-[#111A16]">✕</button>
                </div>
                <p x-show="matchedMsg" x-cloak x-text="matchedMsg"
                   :class="filteredTools.length > 0 ? 'text-emerald-700' : 'text-rose-600'"
                   class="text-[11px] font-semibold mt-1"></p>
            </div>
            @else
            <!-- Pencarian Nama Barang (Siswa) -->
            <div>
                <label class="block text-xs font-semibold text-[#585650] mb-1">Cari Nama Barang</label>
                <div class="relative">
                    <svg class="w-4 h-4 text-[#78756E] absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                    </svg>
                    <input type="text" x-model="barcodeQuery" @input="onBarcodeInput()" @keydown.enter.prevent="onBarcodeInput()"
                           placeholder="Ketik nama barang..."
                           class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl pl-10 pr-8 py-2.5 text-xs focus:bg-white focus:border-[#D95D24] outline-none">
                    <button type="button" x-show="barcodeQuery" x-cloak @click="barcodeQuery = ''; onBarcodeInput()"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-xs font-bold text-[#78756E] hover:text-[#111A16]">✕</button>
                </div>
                <p x-show="matchedMsg" x-cloak x-text="matchedMsg"
                   :class="filteredTools.length > 0 ? 'text-emerald-700' : 'text-rose-600'"
                   class="text-[11px] font-semibold mt-1"></p>
            </div>
            @endif

            <div>
                <label class="block text-xs font-semibold text-[#585650] mb-1">Pilih Alat</label>
                <select name="id_alat" x-model="selectedAlat" @change="if (!barcodeQuery) detectedUnit = ''" required
                        class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-3.5 py-2.5 text-sm focus:bg-white focus:border-[#D95D24] outline-none"
                        {{ $alatTersedia->isEmpty() ? 'disabled' : '' }}>
                    <template x-for="tool in filteredTools" :key="tool.id_alat">
                        <option :value="tool.id_alat" x-text="tool.kode_alat + ' - ' + tool.nama_alat + ' (Stok: ' + tool.stok_tersedia + ')'"></option>
                    </template>
                    <template x-if="filteredTools.length === 0">
                        <option value="">Tidak ada alat yang cocok</option>
                    </template>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#585650] mb-1">Jumlah Unit</label>
                <input type="number" name="jumlah" value="{{ old('jumlah', 1) }}" min="1" required
                       class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-3.5 py-2.5 text-sm focus:bg-white focus:border-[#D95D24] outline-none">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-[#585650] mb-1">Tgl Pinjam</label>
                    <input type="date" name="tgl_pinjam" value="{{ old('tgl_pinjam', date('Y-m-d')) }}" required
                           class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-3 py-2 text-xs focus:bg-white focus:border-[#D95D24] outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#585650] mb-1">Rencana Kembali</label>
                    <input type="date" name="tgl_kembali_rencana" value="{{ old('tgl_kembali_rencana', date('Y-m-d', strtotime('+2 days'))) }}" required
                           class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-3 py-2 text-xs focus:bg-white focus:border-[#D95D24] outline-none">
                </div>
            </div>

            @if($isStaff)
            <button type="submit"
                    :disabled="{{ $alatTersedia->isEmpty() ? 'true' : 'false' }} || filteredTools.length === 0 || (!currentSiswa || currentSiswa.pinjam_aktif >= currentSiswa.batas_pinjam)"
                    class="w-full bg-[#D95D24] hover:bg-[#BF4E1B] disabled:bg-slate-300 disabled:cursor-not-allowed text-white font-bold py-3 rounded-full shadow-md shadow-[#D95D24]/20 transition text-sm mt-1">
                Kirim Pengajuan →
            </button>
            @else
            <div class="grid grid-cols-2 gap-2 pt-1">
                <button type="submit" formaction="{{ route('keranjang.tambah') }}"
                        :disabled="{{ $alatTersedia->isEmpty() ? 'true' : 'false' }} || filteredTools.length === 0"
                        class="w-full bg-[#111A16] hover:bg-[#23322B] disabled:bg-slate-300 text-white font-bold py-2.5 px-3 rounded-full transition text-xs">
                    + Keranjang
                </button>
                <button type="submit"
                        :disabled="{{ $alatTersedia->isEmpty() ? 'true' : 'false' }} || filteredTools.length === 0"
                        class="w-full bg-[#D95D24] hover:bg-[#BF4E1B] disabled:bg-slate-300 text-white font-bold py-2.5 px-3 rounded-full shadow-md shadow-[#D95D24]/20 transition text-xs">
                    Kirim Langsung →
                </button>
            </div>
            @endif
            <p class="text-[11px] text-[#78756E] text-center">Denda keterlambatan: Rp 2.000 / hari / unit</p>
        </form>
        </div>
    </div>

    <!-- Daftar Transaksi Peminjaman (Scroll internal hanya di daftar transaksi) -->
    <div class="lg:col-span-8 bg-white p-6 rounded-3xl border border-[#E6E2D8] flex flex-col">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5 shrink-0">
            <div>
                <h2 class="font-bold text-[#111A16] text-base">Daftar Transaksi Peminjaman</h2>
                <p class="text-xs text-[#78756E]">Sumber data: <code>v_laporan_peminjaman</code></p>
            </div>
            <div class="flex flex-wrap gap-1.5 text-xs">
                @foreach(['semua' => 'Semua', 'menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'dikembalikan' => 'Selesai', 'ditolak' => 'Ditolak'] as $key => $label)
                <button type="button" @click="statusFilter = '{{ $key }}'"
                        :class="statusFilter === '{{ $key }}' ? 'bg-[#111A16] text-white' : 'bg-[#F7F6F2] text-[#585650] hover:text-[#111A16]'"
                        class="px-3 py-1 rounded-full font-semibold transition border border-[#E6E2D8]">
                    {{ $label }}
                </button>
                @endforeach
            </div>
        </div>

        <div class="space-y-3 lg:max-h-[calc(100vh-15rem)] lg:overflow-y-auto lg:pr-2">
            @forelse($peminjaman as $p)
            <div x-show="statusFilter === 'semua' || statusFilter === '{{ $p->status }}'"
                 x-data="{ rejecting: false }"
                 class="p-4 rounded-2xl bg-[#F7F6F2] border border-[#E6E2D8] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-mono text-xs font-bold text-[#78756E]">#{{ $p->id_peminjaman }}</span>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase
                            {{ $p->status == 'menunggu' ? 'bg-amber-100 text-amber-800' : '' }}
                            {{ $p->status == 'disetujui' ? 'bg-sky-100 text-sky-800' : '' }}
                            {{ $p->status == 'dikembalikan' ? 'bg-emerald-100 text-emerald-800' : '' }}
                            {{ $p->status == 'ditolak' ? 'bg-rose-100 text-rose-800' : '' }}">
                            {{ $p->status }}
                        </span>
                        <span class="text-xs font-bold text-[#111A16]">{{ $p->peminjam }}</span>
                    </div>

                    <p class="text-sm font-bold text-[#111A16]">
                        {{ $p->nama_alat }}
                        <span class="text-[#D95D24]">({{ $p->jumlah }} unit)</span>
                        <span class="text-xs font-normal text-[#78756E]">• {{ $p->nama_kategori }}</span>
                    </p>

                    <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-[#585650]">
                        <span>Pinjam: <strong>{{ $p->tgl_pinjam }}</strong></span>
                        <span>Rencana: <strong>{{ $p->tgl_kembali_rencana }}</strong></span>
                        @if($p->tgl_kembali)
                            <span class="text-emerald-700">Kembali: <strong>{{ $p->tgl_kembali }}</strong></span>
                        @endif
                    </div>

                    @if($p->denda > 0)
                        <p class="text-xs font-bold text-rose-600">Denda: Rp {{ number_format($p->denda, 0, ',', '.') }}</p>
                    @endif
                    @if($p->catatan)
                        <p class="text-xs text-[#78756E] italic">Catatan: {{ $p->catatan }}</p>
                    @endif
                </div>

                @if($isStaff)
                <div class="shrink-0 flex flex-wrap items-center gap-2">
                    @if($p->status === 'menunggu')
                        <div x-show="!rejecting" class="flex items-center gap-2">
                            <form action="{{ route('peminjaman.setujui', $p->id_peminjaman) }}" method="POST">
                                @csrf
                                <button class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs px-3.5 py-2 rounded-full font-bold transition">Setujui</button>
                            </form>
                            <button type="button" @click="rejecting = true" class="bg-rose-600 hover:bg-rose-700 text-white text-xs px-3.5 py-2 rounded-full font-bold transition">Tolak</button>
                        </div>
                        <form x-show="rejecting" x-cloak action="{{ route('peminjaman.tolak', $p->id_peminjaman) }}" method="POST" class="flex flex-wrap items-center gap-1.5">
                            @csrf
                            <input type="text" name="catatan" placeholder="Alasan penolakan" value="Stok tidak mencukupi" required
                                   class="bg-white border border-[#E6E2D8] rounded-xl px-3 py-1.5 text-xs w-40 outline-none focus:border-[#D95D24]">
                            <button class="bg-rose-600 text-white text-xs px-3 py-1.5 rounded-full font-bold">Kirim</button>
                            <button type="button" @click="rejecting = false" class="bg-white border border-[#E6E2D8] text-[#585650] text-xs px-3 py-1.5 rounded-full font-semibold">Batal</button>
                        </form>
                    @elseif($p->status === 'disetujui')
                        <form action="{{ route('peminjaman.kembalikan', $p->id_peminjaman) }}" method="POST" class="flex flex-wrap items-center gap-1.5">
                            @csrf
                            <input type="date" name="tgl_kembali" value="{{ date('Y-m-d') }}" class="bg-white border border-[#E6E2D8] rounded-xl px-2.5 py-1.5 text-xs">
                            <select name="kondisi_kembali" class="bg-white border border-[#E6E2D8] rounded-xl px-2.5 py-1.5 text-xs">
                                <option value="baik">Baik</option>
                                <option value="rusak ringan">Rusak Ringan</option>
                                <option value="rusak berat">Rusak Berat</option>
                            </select>
                            <button class="bg-[#111A16] hover:bg-[#23322B] text-white text-xs px-3.5 py-1.5 rounded-full font-bold transition">Terima</button>
                        </form>
                        <a href="{{ route('peminjaman.struk', $p->id_peminjaman) }}" target="_blank"
                           class="text-xs px-3 py-1.5 rounded-full bg-white hover:bg-[#111A16] hover:text-white border border-[#E6E2D8] font-bold transition">
                            🖨️ Struk
                        </a>
                    @elseif($p->status === 'dikembalikan')
                        <a href="{{ route('peminjaman.struk', $p->id_peminjaman) }}" target="_blank"
                           class="text-xs px-3.5 py-1.5 rounded-full bg-white hover:bg-[#111A16] hover:text-white border border-[#E6E2D8] font-bold transition">
                            🖨️ Struk Selesai
                        </a>
                    @else
                        <span class="text-xs font-semibold text-[#78756E] px-3 py-1 rounded-full bg-white border border-[#E6E2D8]">Ditolak</span>
                    @endif
                </div>
                @elseif(in_array($p->status, ['disetujui', 'dikembalikan']))
                <div class="shrink-0">
                    <a href="{{ route('peminjaman.struk', $p->id_peminjaman) }}" target="_blank"
                       class="text-xs px-3.5 py-1.5 rounded-full bg-white hover:bg-[#111A16] hover:text-white border border-[#E6E2D8] font-bold transition">
                        {{ $p->status === 'dikembalikan' ? '🖨️ Struk Selesai' : '🖨️ Struk Pinjam' }}
                    </a>
                </div>
                @endif
            </div>
            @empty
            <div class="py-10 text-center text-[#78756E] text-sm">Belum ada transaksi peminjaman.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
