<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — LabRPL Inventory System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #F7F6F2;
        }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 sm:p-6">
    <div class="max-w-4xl w-full bg-white rounded-3xl shadow-xl border border-[#E6E2D8] overflow-hidden grid grid-cols-1 md:grid-cols-12">
        <!-- Left Hero Panel (Forest Dark Editorial) -->
        <div class="md:col-span-6 bg-[#111A16] text-white p-8 sm:p-10 flex flex-col justify-between relative overflow-hidden">
            <div class="absolute -right-16 -top-16 w-56 h-56 rounded-full bg-[#D95D24]/15 blur-2xl pointer-events-none"></div>
            <div class="relative z-10">
                <div class="w-14 h-14 rounded-full bg-[#1C2822] border border-[#2E3E35] flex items-center justify-center mb-6">
                    <span class="text-lg font-extrabold text-[#D95D24]">RPL</span>
                </div>
                <p class="text-[11px] uppercase tracking-[0.2em] text-[#A8A49B] font-semibold mb-2">SMK PGRI 2 PONOROGO</p>
                <h1 class="text-3xl font-extrabold leading-tight tracking-tight">
                    Kelola Alat Praktik.<br>
                    <span class="text-[#D95D24]">Tertib & Terukur.</span>
                </h1>
                <p class="text-sm text-[#B8B4AA] mt-4 leading-relaxed">
                    Sistem peminjaman dan inventaris laboratorium RPL dengan pelacakan stok real-time, barcode, kartu RFID siswa, dan audit log otomatis.
                </p>
            </div>

            <div class="relative z-10 grid grid-cols-3 gap-3 pt-8 mt-8 border-t border-white/10 text-center">
                <div class="p-2.5 rounded-2xl bg-white/5">
                    <p class="text-xs font-bold text-white">Katalog</p>
                    <p class="text-[10px] text-[#A8A49B] mt-0.5">Visual & Barcode</p>
                </div>
                <div class="p-2.5 rounded-2xl bg-white/5">
                    <p class="text-xs font-bold text-white">Kartu RFID</p>
                    <p class="text-[10px] text-[#A8A49B] mt-0.5">Kuota s/d 5 Unit</p>
                </div>
                <div class="p-2.5 rounded-2xl bg-white/5">
                    <p class="text-xs font-bold text-white">Audit Log</p>
                    <p class="text-[10px] text-[#A8A49B] mt-0.5">Trigger DB</p>
                </div>
            </div>
        </div>

        <!-- Right Login Form -->
        <div class="md:col-span-6 p-8 sm:p-10 flex flex-col justify-center"
             x-data="{ tab: '{{ session('login_tab', old('rfid') ? 'rfid' : 'akun') }}' }">
            <div class="mb-5">
                <h2 class="text-2xl font-bold text-[#111A16]">Masuk ke Sistem</h2>
                <p class="text-xs text-[#78756E] mt-1">Gunakan akun Anda atau tap kartu RFID siswa.</p>
            </div>

            <!-- Mode Tabs -->
            <div class="grid grid-cols-2 gap-1.5 p-1 rounded-full bg-[#F2F0EA] border border-[#E6E2D8] mb-5 text-xs font-bold">
                <button type="button" @click="tab = 'akun'"
                        :class="tab === 'akun' ? 'bg-[#111A16] text-white shadow-sm' : 'text-[#585650] hover:text-[#111A16]'"
                        class="py-2 rounded-full transition">
                    Login Akun
                </button>
                <button type="button" @click="tab = 'rfid'; $nextTick(() => $refs.rfidInput.focus())"
                        :class="tab === 'rfid' ? 'bg-[#111A16] text-white shadow-sm' : 'text-[#585650] hover:text-[#111A16]'"
                        class="py-2 rounded-full transition">
                    Tap Kartu RFID
                </button>
            </div>

            @if(session('error'))
                <div class="mb-4 p-3 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs font-semibold">{{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div class="mb-4 p-3 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs">
                    @foreach($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <!-- Form Login Akun -->
            <form x-show="tab === 'akun'" action="{{ route('login.post') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-[#585650] mb-1.5">Username</label>
                    <input type="text" id="username" name="username" value="{{ old('username') }}" placeholder="Masukkan username" required
                           class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-4 py-2.5 text-sm focus:bg-white focus:ring-2 focus:ring-[#D95D24]/30 focus:border-[#D95D24] outline-none transition">
                </div>
                <div x-data="{ showPassword: false }">
                    <label class="block text-xs font-semibold text-[#585650] mb-1.5">Password</label>
                    <div class="relative">
                        <input :type="showPassword ? 'text' : 'password'" id="password" name="password" placeholder="Masukkan password" required
                               class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl pl-4 pr-11 py-2.5 text-sm focus:bg-white focus:ring-2 focus:ring-[#D95D24]/30 focus:border-[#D95D24] outline-none transition">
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
                <button type="submit" class="w-full bg-[#D95D24] hover:bg-[#BF4E1B] text-white font-bold py-3 rounded-full shadow-md shadow-[#D95D24]/20 transition text-sm">
                    Masuk Sekarang →
                </button>
            </form>

            <!-- Form Login RFID Siswa -->
            <form x-show="tab === 'rfid'" x-cloak action="{{ route('login.rfid') }}" method="POST" class="space-y-4">
                @csrf
                <div class="p-4 rounded-2xl bg-[#F7F6F2] border border-[#E6E2D8] text-center">
                    <div class="w-12 h-12 rounded-2xl bg-[#111A16] text-[#D95D24] flex items-center justify-center mx-auto mb-2">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                        </svg>
                    </div>
                    <p class="text-xs font-bold text-[#111A16]">Tempelkan Kartu RFID Siswa</p>
                    <p class="text-[11px] text-[#78756E] mt-0.5">Siswa dengan kartu RFID mendapat kuota 5 pinjaman aktif.</p>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#585650] mb-1.5">Kode / UID RFID</label>
                    <input type="text" x-ref="rfidInput" name="rfid" value="{{ old('rfid') }}" placeholder="Scan atau ketik UID RFID..." required
                           class="w-full bg-[#F7F6F2] border border-[#E6E2D8] rounded-xl px-4 py-2.5 text-sm font-mono focus:bg-white focus:ring-2 focus:ring-[#D95D24]/30 focus:border-[#D95D24] outline-none transition">
                </div>
                <button type="submit" class="w-full bg-[#D95D24] hover:bg-[#BF4E1B] text-white font-bold py-3 rounded-full shadow-md shadow-[#D95D24]/20 transition text-sm">
                    Masuk dengan RFID →
                </button>
            </form>

            <!-- Akun Demo Cepat -->
            <div x-show="tab === 'akun'" class="mt-7 pt-5 border-t border-[#E6E2D8]">
                <p class="text-[11px] text-center text-[#78756E] font-semibold uppercase tracking-wider mb-2.5">Isi Akun Uji Cepat</p>
                <div class="grid grid-cols-3 gap-2 text-xs">
                    <button type="button" onclick="fillLogin('admin','admin123')" class="py-2 px-3 rounded-xl bg-[#F7F6F2] hover:bg-[#111A16] hover:text-white border border-[#E6E2D8] text-[#111A16] font-semibold transition">Admin</button>
                    <button type="button" onclick="fillLogin('petugas1','petugas123')" class="py-2 px-3 rounded-xl bg-[#F7F6F2] hover:bg-[#111A16] hover:text-white border border-[#E6E2D8] text-[#111A16] font-semibold transition">Petugas</button>
                    <button type="button" onclick="fillLogin('siswa1','siswa123')" class="py-2 px-3 rounded-xl bg-[#F7F6F2] hover:bg-[#111A16] hover:text-white border border-[#E6E2D8] text-[#111A16] font-semibold transition">Siswa 1</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function fillLogin(u, p) {
            document.getElementById('username').value = u;
            document.getElementById('password').value = p;
        }
    </script>
</body>
</html>
