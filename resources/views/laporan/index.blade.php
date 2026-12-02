@extends('layouts.app')

@section('content')
<style>
    @media print {
        .print-card {
            border: none !important;
            padding: 0 !important;
            box-shadow: none !important;
        }
        table.print-table th,
        table.print-table td {
            border: 1px solid #CBD5E1 !important;
            padding: 6px 8px !important;
        }
    }
</style>

<div x-data="{ deleteModalOpen: false }">
    <!-- Header (Hidden on Print) -->
    <div class="no-print mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="text-[11px] uppercase tracking-[0.18em] text-[#D95D24] font-bold">Administrasi & Pelaporan</span>
            <h1 class="text-2xl font-extrabold text-[#111A16] tracking-tight mt-0.5">Laporan & Manajemen Database</h1>
            <p class="text-xs text-[#78756E] mt-0.5">Filter laporan peminjaman per tanggal, cetak PDF, backup/restore SQL, dan reset data.</p>
        </div>

        <button type="button" onclick="window.print()"
                class="px-6 py-3 rounded-full bg-[#D95D24] hover:bg-[#BF4E1B] text-white text-xs font-bold shadow-md shadow-[#D95D24]/20 transition">
            🖨️ Print / Simpan PDF
        </button>
    </div>

    <!-- Filter Tanggal & Status (Hidden on Print) -->
    <div class="no-print bg-white p-5 rounded-3xl border border-[#E6E2D8] mb-6">
        <form action="{{ route('laporan.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end text-sm">
            <div>
                <label class="block text-xs font-semibold text-[#585650] mb-1">Tanggal Mulai</label>
                <input type="date" name="tgl_mulai" value="{{ $tglMulai }}"
                       class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-3.5 py-2 text-xs focus:bg-white focus:border-[#D95D24] outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#585650] mb-1">Tanggal Selesai</label>
                <input type="date" name="tgl_selesai" value="{{ $tglSelesai }}"
                       class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-3.5 py-2 text-xs focus:bg-white focus:border-[#D95D24] outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#585650] mb-1">Status</label>
                <select name="status" class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-3.5 py-2 text-xs focus:bg-white focus:border-[#D95D24] outline-none">
                    <option value="semua" {{ $status === 'semua' ? 'selected' : '' }}>Semua Status</option>
                    <option value="menunggu" {{ $status === 'menunggu' ? 'selected' : '' }}>Menunggu</option>
                    <option value="disetujui" {{ $status === 'disetujui' ? 'selected' : '' }}>Disetujui</option>
                    <option value="dikembalikan" {{ $status === 'dikembalikan' ? 'selected' : '' }}>Dikembalikan</option>
                    <option value="ditolak" {{ $status === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                </select>
            </div>
            <button type="submit" class="bg-[#111A16] hover:bg-[#23322B] text-white font-bold py-2.5 px-4 rounded-full text-xs transition">
                Terapkan Filter
            </button>
            <a href="{{ route('laporan.index') }}" class="text-center bg-[#F7F6F2] hover:bg-[#E6E2D8] text-[#585650] font-bold py-2.5 px-4 rounded-full text-xs border border-[#E6E2D8] transition">
                Reset
            </a>
        </form>
    </div>

    <!-- Print-Only Formal Report Header -->
    <div class="hidden print:block mb-5 border-b-2 border-slate-800 pb-3">
        <h1 class="text-lg font-bold uppercase text-slate-900">Laporan Peminjaman Alat Laboratorium RPL</h1>
        <p class="text-xs text-slate-600">SMK PGRI 2 Ponorogo</p>
        <div class="mt-2 flex justify-between text-xs text-slate-700">
            <span>
                Periode:
                <strong>{{ $tglMulai ?: 'Awal' }}</strong> s/d <strong>{{ $tglSelesai ?: 'Sekarang' }}</strong>
                • Status: <strong class="uppercase">{{ $status }}</strong>
            </span>
            <span>Dicetak: {{ date('d/m/Y H:i') }}</span>
        </div>
    </div>

    <!-- KPI Ringkas -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white p-4 rounded-2xl border border-[#E6E2D8]">
            <p class="text-[11px] font-bold text-[#78756E] uppercase tracking-wider">Total Transaksi</p>
            <p class="text-2xl font-extrabold text-[#111A16] mt-1">{{ $totalTransaksi }}</p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-[#E6E2D8]">
            <p class="text-[11px] font-bold text-[#78756E] uppercase tracking-wider">Total Unit Dipinjam</p>
            <p class="text-2xl font-extrabold text-[#D95D24] mt-1">{{ $totalUnit }}</p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-[#E6E2D8]">
            <p class="text-[11px] font-bold text-[#78756E] uppercase tracking-wider">Dikembalikan</p>
            <p class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $totalDikembalikan }}</p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-[#E6E2D8]">
            <p class="text-[11px] font-bold text-[#78756E] uppercase tracking-wider">Total Denda</p>
            <p class="text-2xl font-extrabold text-rose-600 mt-1">Rp {{ number_format($totalDenda, 0, ',', '.') }}</p>
        </div>
    </div>

    <!-- Tabel Laporan -->
    <div class="print-card bg-white p-6 rounded-3xl border border-[#E6E2D8] mb-8">
        <div class="no-print flex items-center justify-between mb-4">
            <div>
                <h2 class="font-bold text-[#111A16] text-base">Data Laporan Peminjaman</h2>
                <p class="text-xs text-[#78756E]">Menampilkan {{ $laporan->count() }} transaksi sesuai filter</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="print-table w-full text-xs text-left">
                <thead class="bg-[#F7F6F2] text-[11px] uppercase text-[#585650]">
                    <tr>
                        <th class="py-3 px-3">ID</th>
                        <th class="py-3 px-3">Peminjam</th>
                        <th class="py-3 px-3">Alat & Kategori</th>
                        <th class="py-3 px-3 text-center">Qty</th>
                        <th class="py-3 px-3">Tgl Pinjam</th>
                        <th class="py-3 px-3">Rencana Kembali</th>
                        <th class="py-3 px-3">Tgl Kembali</th>
                        <th class="py-3 px-3 text-right">Denda</th>
                        <th class="py-3 px-3">Status</th>
                        <th class="py-3 px-3">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E6E2D8]">
                    @forelse($laporan as $row)
                    <tr>
                        <td class="py-2.5 px-3 font-mono font-bold">#{{ $row->id_peminjaman }}</td>
                        <td class="py-2.5 px-3 font-semibold text-[#111A16]">{{ $row->peminjam }}</td>
                        <td class="py-2.5 px-3">
                            <span class="font-semibold">{{ $row->nama_alat }}</span>
                            <span class="block text-[10px] text-[#78756E]">{{ $row->nama_kategori }}</span>
                        </td>
                        <td class="py-2.5 px-3 text-center font-bold">{{ $row->jumlah }}</td>
                        <td class="py-2.5 px-3">{{ $row->tgl_pinjam }}</td>
                        <td class="py-2.5 px-3">{{ $row->tgl_kembali_rencana }}</td>
                        <td class="py-2.5 px-3">{{ $row->tgl_kembali ?? '-' }}</td>
                        <td class="py-2.5 px-3 text-right font-semibold {{ $row->denda > 0 ? 'text-rose-600' : 'text-[#585650]' }}">
                            Rp {{ number_format($row->denda, 0, ',', '.') }}
                        </td>
                        <td class="py-2.5 px-3">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase
                                {{ $row->status == 'menunggu' ? 'bg-amber-100 text-amber-800' : '' }}
                                {{ $row->status == 'disetujui' ? 'bg-sky-100 text-sky-800' : '' }}
                                {{ $row->status == 'dikembalikan' ? 'bg-emerald-100 text-emerald-800' : '' }}
                                {{ $row->status == 'ditolak' ? 'bg-rose-100 text-rose-800' : '' }}">
                                {{ $row->status }}
                            </span>
                        </td>
                        <td class="py-2.5 px-3 text-[#78756E]">{{ $row->catatan ?? '-' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="py-8 text-center text-[#78756E]">Tidak ada data transaksi pada rentang tanggal ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Utilitas Database: Backup, Download SQL, Restore, & Delete All (Hidden on Print) -->
    <div class="no-print grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Backup & Download SQL -->
        <div class="bg-white p-6 rounded-3xl border border-[#E6E2D8] flex flex-col justify-between">
            <div>
                <h3 class="font-bold text-[#111A16] text-base">Backup & Download SQL</h3>
                <p class="text-xs text-[#78756E] mt-1 mb-4">Unduh salinan database (.sql) atau simpan cadangan di server.</p>

                <div class="flex flex-wrap gap-2 mb-4">
                    <a href="{{ route('laporan.downloadSql') }}"
                       class="flex-1 text-center bg-[#111A16] hover:bg-[#23322B] text-white text-xs font-bold py-2.5 px-4 rounded-full transition">
                        ⬇ Download SQL
                    </a>
                    <form action="{{ route('laporan.backupServer') }}" method="POST" class="flex-1">
                        @csrf
                        <button type="submit" class="w-full bg-[#F7F6F2] hover:bg-[#E6E2D8] text-[#111A16] border border-[#E6E2D8] text-xs font-bold py-2.5 px-4 rounded-full transition">
                            💾 Simpan Backup
                        </button>
                    </form>
                </div>

                @if(!empty($backups))
                <div class="border-t border-[#E6E2D8] pt-3">
                    <p class="text-[11px] font-bold uppercase text-[#78756E] mb-2">Backup Tersimpan di Server</p>
                    <div class="space-y-2 max-h-44 overflow-y-auto pr-1">
                        @foreach($backups as $b)
                        <div class="p-2.5 rounded-xl bg-[#F7F6F2] border border-[#E6E2D8] flex items-center justify-between gap-2 text-xs">
                            <div class="min-w-0">
                                <p class="font-mono font-bold text-[#111A16] truncate">{{ $b['name'] }}</p>
                                <p class="text-[10px] text-[#78756E]">{{ $b['modified'] }} • {{ number_format($b['size'] / 1024, 1) }} KB</p>
                            </div>
                            <div class="flex items-center gap-1 shrink-0">
                                <a href="{{ route('laporan.downloadBackupFile', $b['name']) }}" class="px-2.5 py-1 rounded-lg bg-white border border-[#E6E2D8] text-[10px] font-bold hover:bg-[#111A16] hover:text-white transition">Unduh</a>
                                <form action="{{ route('laporan.restoreSql') }}" method="POST" onsubmit="return confirm('Restore database dari {{ $b['name'] }}? Data saat ini akan ditimpa.')">
                                    @csrf
                                    <input type="hidden" name="server_backup" value="{{ $b['name'] }}">
                                    <button class="px-2.5 py-1 rounded-lg bg-[#D95D24]/15 text-[#D95D24] text-[10px] font-bold hover:bg-[#D95D24] hover:text-white transition">Restore</button>
                                </form>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>
        </div>

        <!-- Restore dari File SQL -->
        <div class="bg-white p-6 rounded-3xl border border-[#E6E2D8]">
            <h3 class="font-bold text-[#111A16] text-base">Restore Database (.sql)</h3>
            <p class="text-xs text-[#78756E] mt-1 mb-4">Unggah file backup <code>.sql</code> untuk memulihkan struktur dan data database.</p>

            <form action="{{ route('laporan.restoreSql') }}" method="POST" enctype="multipart/form-data"
                  onsubmit="return confirm('Yakin ingin me-restore database dari file SQL ini? Data saat ini akan ditimpa.')"
                  class="space-y-4">
                @csrf
                <div class="p-4 rounded-2xl bg-[#F7F6F2] border border-dashed border-[#C8C3B8]">
                    <input type="file" name="sql_file" accept=".sql" required
                           class="w-full text-xs text-[#585650] file:mr-3 file:py-1.5 file:px-3 file:rounded-full file:border-0 file:text-xs file:font-bold file:bg-[#111A16] file:text-white hover:file:bg-[#23322B]">
                </div>
                <button type="submit" class="w-full bg-[#D95D24] hover:bg-[#BF4E1B] text-white text-xs font-bold py-3 rounded-full shadow-md shadow-[#D95D24]/20 transition">
                    ↻ Restore Database Sekarang
                </button>
            </form>
        </div>

        <!-- Delete All Data -->
        <div class="bg-white p-6 rounded-3xl border border-rose-200 flex flex-col justify-between">
            <div>
                <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-rose-100 text-rose-700 mb-2">Zona Berbahaya</span>
                <h3 class="font-bold text-[#111A16] text-base">Delete All Data</h3>
                <p class="text-xs text-[#78756E] mt-1 mb-4">
                    Menghapus seluruh data peminjaman, pengembalian, log aktivitas, inventaris alat, kategori, dan akun non-admin (akun admin Anda tetap dipertahankan).
                </p>
            </div>
            <button type="button" @click="deleteModalOpen = true"
                    class="w-full bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold py-3 rounded-full transition">
                🗑️ Delete All Data
            </button>
        </div>
    </div>

    <!-- Modal Konfirmasi Delete All Data -->
    <div x-show="deleteModalOpen" x-cloak class="no-print fixed inset-0 bg-[#111A16]/60 backdrop-blur-sm flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-[#E6E2D8]" @click.away="deleteModalOpen = false">
            <h3 class="font-bold text-rose-700 text-lg mb-1">Konfirmasi Hapus Semua Data</h3>
            <p class="text-xs text-[#585650] mb-4">
                Tindakan ini tidak dapat dibatalkan. Disarankan untuk melakukan <strong>Download SQL</strong> terlebih dahulu. Ketik <code>HAPUS</code> untuk melanjutkan.
            </p>
            <form action="{{ route('laporan.deleteAll') }}" method="POST" class="space-y-4">
                @csrf
                <input type="text" name="konfirmasi" placeholder="Ketik HAPUS" required
                       class="w-full bg-[#F7F6F2] border border-rose-300 rounded-xl px-4 py-2.5 text-sm font-mono uppercase focus:bg-white focus:border-rose-600 outline-none">
                <div class="flex justify-end gap-2">
                    <button type="button" @click="deleteModalOpen = false" class="px-4 py-2.5 rounded-full bg-[#F7F6F2] text-[#585650] text-xs font-bold">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-full bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold">Ya, Hapus Semua</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
