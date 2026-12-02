@extends('layouts.app')

@section('content')
<div class="mb-6">
    <span class="text-[11px] uppercase tracking-[0.18em] text-[#D95D24] font-bold">Administrasi Akun</span>
    <h1 class="text-2xl font-extrabold text-[#111A16] tracking-tight mt-0.5">Manajemen Pengguna & RFID</h1>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-4 bg-white p-6 rounded-3xl border border-[#E6E2D8] h-fit">
        <h2 class="font-bold text-[#111A16] text-base mb-1">Tambah Pengguna Baru</h2>
        <p class="text-xs text-[#78756E] mb-4">Siswa dengan kartu RFID otomatis mendapat kuota 5 pinjaman.</p>

        <form action="{{ route('users.store') }}" method="POST" class="space-y-3.5 text-sm">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-[#585650] mb-1">Nama Lengkap</label>
                <input type="text" name="nama_lengkap" value="{{ old('nama_lengkap') }}" required
                       class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-3.5 py-2.5 text-sm focus:bg-white focus:border-[#D95D24] outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#585650] mb-1">Username</label>
                <input type="text" name="username" value="{{ old('username') }}" required
                       class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-3.5 py-2.5 text-sm focus:bg-white focus:border-[#D95D24] outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#585650] mb-1">Kartu RFID (Opsional)</label>
                <input type="text" name="rfid" value="{{ old('rfid') }}" placeholder="Scan atau ketik UID RFID..."
                       class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-3.5 py-2.5 text-sm font-mono focus:bg-white focus:border-[#D95D24] outline-none">
            </div>
            <div x-data="{ showPassword: false }">
                <label class="block text-xs font-semibold text-[#585650] mb-1">Password</label>
                <div class="relative">
                    <input :type="showPassword ? 'text' : 'password'" name="password" required minlength="6"
                           class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl pl-3.5 pr-10 py-2.5 text-sm focus:bg-white focus:border-[#D95D24] outline-none">
                    <button type="button" @click="showPassword = !showPassword"
                            :aria-label="showPassword ? 'Sembunyikan password' : 'Lihat password'"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-[#78756E] hover:text-[#111A16] p-1 rounded-lg transition">
                        <svg x-show="!showPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        <svg x-show="showPassword" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                        </svg>
                    </button>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-[#585650] mb-1">Role</label>
                    <select name="role" class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-3 py-2.5 text-sm focus:bg-white focus:border-[#D95D24] outline-none">
                        <option value="peminjam" {{ old('role') == 'peminjam' ? 'selected' : '' }}>Peminjam</option>
                        <option value="petugas" {{ old('role') == 'petugas' ? 'selected' : '' }}>Petugas</option>
                        <option value="admin" {{ old('role') == 'admin' ? 'selected' : '' }}>Admin</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#585650] mb-1">No. Telp</label>
                    <input type="text" name="no_telp" value="{{ old('no_telp') }}" placeholder="08..."
                           class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-3 py-2.5 text-sm focus:bg-white focus:border-[#D95D24] outline-none">
                </div>
            </div>
            <button class="w-full bg-[#D95D24] hover:bg-[#BF4E1B] text-white font-bold py-3 rounded-full shadow-md shadow-[#D95D24]/20 transition text-sm">
                + Tambah Pengguna
            </button>
        </form>
    </div>

    <div class="lg:col-span-8 bg-white p-6 rounded-3xl border border-[#E6E2D8]">
        <h2 class="font-bold text-[#111A16] text-base mb-1">Daftar Pengguna Sistem</h2>
        <p class="text-xs text-[#78756E] mb-4">Kelola akun, kartu RFID, dan status aktif/nonaktif</p>

        <div class="space-y-2.5">
            @foreach($users as $u)
            <div class="p-4 rounded-2xl bg-[#F7F6F2] border border-[#E6E2D8] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-mono text-xs font-bold text-[#78756E]">#{{ $u->id_user }}</span>
                        <p class="font-bold text-sm text-[#111A16]">{{ $u->nama_lengkap }}</p>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-[#111A16] text-white">{{ $u->role }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $u->status === 'aktif' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                            {{ $u->status }}
                        </span>
                        @if($u->role === 'peminjam')
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $u->hasRfid() ? 'bg-[#D95D24]/15 text-[#D95D24]' : 'bg-white border border-[#E6E2D8] text-[#78756E]' }}">
                                Kuota: {{ $u->batasPinjam() }}
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-[#585650] mt-1 font-mono">
                        @<span>{{ $u->username }}</span>
                        @if($u->no_telp) • {{ $u->no_telp }} @endif
                        @if($u->rfid) • RFID: <strong class="text-[#D95D24]">{{ $u->rfid }}</strong> @endif
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <form action="{{ route('users.updateRfid', $u->id_user) }}" method="POST" class="flex items-center gap-1">
                        @csrf
                        @method('PATCH')
                        <input type="text" name="rfid" value="{{ $u->rfid }}" placeholder="UID RFID"
                               class="w-28 bg-white border border-[#E6E2D8] rounded-xl px-2.5 py-1 text-xs font-mono outline-none focus:border-[#D95D24]">
                        <button class="bg-[#111A16] hover:bg-[#23322B] text-white text-[11px] px-2.5 py-1.5 rounded-xl font-bold transition">
                            RFID
                        </button>
                    </form>

                    @if($u->id_user !== Auth::id())
                    <form action="{{ route('users.toggleStatus', $u->id_user) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <button class="text-xs px-3.5 py-1.5 rounded-full font-bold transition {{ $u->status === 'aktif' ? 'bg-rose-100 text-rose-700 hover:bg-rose-200' : 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200' }}">
                            {{ $u->status === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' }}
                        </button>
                    </form>
                    @else
                        <span class="text-xs font-semibold text-[#78756E] px-3 py-1 rounded-full bg-white border border-[#E6E2D8]">Akun Anda</span>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
