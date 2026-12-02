<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LabRPL — Sistem Peminjaman Alat</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #F7F6F2;
            color: #161D19;
        }
        [x-cloak] { display: none !important; }
        @media print {
            body { background-color: #FFFFFF !important; }
            .no-print { display: none !important; }
            main { padding: 0 !important; max-width: 100% !important; }
        }
    </style>
</head>
<body class="min-h-screen flex flex-col antialiased" x-data="{ mobileMenu: false }">

    <!-- Top Navigation Bar -->
    <header class="no-print sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-[#E6E2D8]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <!-- Brand -->
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 shrink-0">
                <div class="w-10 h-10 rounded-full bg-[#111A16] border border-[#2A3830] flex items-center justify-center shadow-sm">
                    <span class="text-sm font-extrabold tracking-tight text-[#D95D24]">RPL</span>
                </div>
                <div class="leading-tight">
                    <span class="block text-sm font-bold text-[#111A16] tracking-tight">LAB RPL INVENTORY</span>
                    <span class="block text-[11px] text-[#78756E] font-medium">SMK PGRI 2 Ponorogo</span>
                </div>
            </a>

            <!-- Desktop Navigation -->
            <nav class="hidden md:flex items-center gap-1 bg-[#F2F0EA] p-1 rounded-full border border-[#E6E2D8]">
                <a href="{{ route('dashboard') }}"
                   class="px-4 py-1.5 rounded-full text-xs font-semibold transition {{ request()->routeIs('dashboard') ? 'bg-[#111A16] text-white shadow-sm' : 'text-[#585650] hover:text-[#111A16]' }}">
                    Dashboard
                </a>
                <a href="{{ route('peminjaman.index') }}"
                   class="px-4 py-1.5 rounded-full text-xs font-semibold transition {{ request()->routeIs('peminjaman.*') ? 'bg-[#111A16] text-white shadow-sm' : 'text-[#585650] hover:text-[#111A16]' }}">
                    Peminjaman
                </a>
                <a href="{{ route('alat.index') }}"
                   class="px-4 py-1.5 rounded-full text-xs font-semibold transition {{ request()->routeIs('alat.index') ? 'bg-[#111A16] text-white shadow-sm' : 'text-[#585650] hover:text-[#111A16]' }}">
                    Katalog & Inventaris
                </a>
                @if(Auth::user()->role === 'admin')
                <a href="{{ route('alat.label') }}"
                   class="px-4 py-1.5 rounded-full text-xs font-semibold transition {{ request()->routeIs('alat.label') ? 'bg-[#111A16] text-white shadow-sm' : 'text-[#585650] hover:text-[#111A16]' }}">
                    Cetak Label
                </a>
                <a href="{{ route('laporan.index') }}"
                   class="px-4 py-1.5 rounded-full text-xs font-semibold transition {{ request()->routeIs('laporan.*') ? 'bg-[#111A16] text-white shadow-sm' : 'text-[#585650] hover:text-[#111A16]' }}">
                    Laporan
                </a>
                <a href="{{ route('users.index') }}"
                   class="px-4 py-1.5 rounded-full text-xs font-semibold transition {{ request()->routeIs('users.*') ? 'bg-[#111A16] text-white shadow-sm' : 'text-[#585650] hover:text-[#111A16]' }}">
                    Pengguna
                </a>
                @endif
            </nav>

            <!-- User & Logout -->
            <div class="flex items-center gap-3">
                @if(Auth::user()->role === 'peminjam')
                @php
                    $keranjangCount = (int) collect(session('keranjang_peminjaman', []))->sum('jumlah');
                @endphp
                <a id="navbar-cart-btn" href="{{ route('peminjaman.index') }}"
                   title="Lihat Keranjang Peminjaman"
                   class="relative p-2 rounded-full bg-[#F7F6F2] hover:bg-[#111A16] text-[#111A16] hover:text-white border border-[#E6E2D8] transition duration-200">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                    <span id="navbar-cart-badge"
                          class="{{ $keranjangCount > 0 ? '' : 'hidden' }} absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-[#D95D24] text-white text-[10px] font-bold flex items-center justify-center">
                        {{ $keranjangCount }}
                    </span>
                </a>
                @endif

                <div class="hidden sm:flex items-center gap-2.5 bg-[#F7F6F2] border border-[#E6E2D8] rounded-full pl-3 pr-2 py-1">
                    <div class="text-right leading-tight">
                        <p class="text-xs font-bold text-[#111A16]">{{ Auth::user()->nama_lengkap }}</p>
                    </div>
                    <span class="text-[10px] uppercase tracking-wider px-2 py-0.5 rounded-full bg-[#D95D24]/15 text-[#D95D24] font-bold">
                        {{ Auth::user()->role }}
                    </span>
                </div>

                <form action="{{ route('logout') }}" method="POST" class="hidden md:block">
                    @csrf
                    <button class="px-3.5 py-1.5 rounded-full text-xs font-semibold text-[#585650] hover:text-rose-600 hover:bg-rose-50 border border-[#E6E2D8] transition">
                        Keluar
                    </button>
                </form>

                <!-- Mobile menu toggle -->
                <button type="button" @click="mobileMenu = !mobileMenu" class="md:hidden p-2 rounded-xl border border-[#E6E2D8] text-[#111A16]">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile Menu -->
        <div x-show="mobileMenu" x-cloak class="md:hidden border-t border-[#E6E2D8] bg-white px-4 py-3 space-y-1.5 text-sm">
            <a href="{{ route('dashboard') }}" class="block px-3 py-2 rounded-xl {{ request()->routeIs('dashboard') ? 'bg-[#111A16] text-white font-semibold' : 'text-[#585650]' }}">Dashboard</a>
            <a href="{{ route('peminjaman.index') }}" class="block px-3 py-2 rounded-xl {{ request()->routeIs('peminjaman.*') ? 'bg-[#111A16] text-white font-semibold' : 'text-[#585650]' }}">Peminjaman</a>
            <a href="{{ route('alat.index') }}" class="block px-3 py-2 rounded-xl {{ request()->routeIs('alat.index') ? 'bg-[#111A16] text-white font-semibold' : 'text-[#585650]' }}">Katalog & Inventaris</a>
            @if(Auth::user()->role === 'admin')
                <a href="{{ route('alat.label') }}" class="block px-3 py-2 rounded-xl {{ request()->routeIs('alat.label') ? 'bg-[#111A16] text-white font-semibold' : 'text-[#585650]' }}">Cetak Label</a>
                <a href="{{ route('laporan.index') }}" class="block px-3 py-2 rounded-xl {{ request()->routeIs('laporan.*') ? 'bg-[#111A16] text-white font-semibold' : 'text-[#585650]' }}">Laporan</a>
                <a href="{{ route('users.index') }}" class="block px-3 py-2 rounded-xl {{ request()->routeIs('users.*') ? 'bg-[#111A16] text-white font-semibold' : 'text-[#585650]' }}">Pengguna</a>
            @endif
            <div class="pt-2 border-t border-[#E6E2D8] flex items-center justify-between">
                <span class="text-xs font-semibold text-[#585650]">{{ Auth::user()->nama_lengkap }} ({{ Auth::user()->role }})</span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button class="text-xs font-bold text-rose-600">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-7">
        @if(session('success'))
            <div class="mb-5 p-4 bg-emerald-50 border border-emerald-200 text-emerald-900 rounded-2xl text-sm font-medium flex items-center gap-2.5 shadow-sm">
                <span class="w-6 h-6 rounded-full bg-emerald-600 text-white flex items-center justify-center text-xs font-bold shrink-0">✓</span>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="mb-5 p-4 bg-rose-50 border border-rose-200 text-rose-900 rounded-2xl text-sm font-medium flex items-center gap-2.5 shadow-sm">
                <span class="w-6 h-6 rounded-full bg-rose-600 text-white flex items-center justify-center text-xs font-bold shrink-0">!</span>
                <span>{{ session('error') }}</span>
            </div>
        @endif
        @if($errors->any())
            <div class="mb-5 p-4 bg-rose-50 border border-rose-200 text-rose-900 rounded-2xl text-sm shadow-sm">
                <p class="font-bold mb-1">Terjadi kesalahan validasi:</p>
                <ul class="list-disc list-inside text-xs space-y-0.5 text-rose-800">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

</body>
</html>
