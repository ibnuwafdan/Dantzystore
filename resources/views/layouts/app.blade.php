<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dantzy Store — Top Up Game Cepat & Otomatis')</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        (function () {
            const saved = localStorage.getItem('dantzy_theme');
            if (saved === 'light') {
                document.documentElement.classList.remove('dark');
                document.documentElement.classList.add('light');
            } else {
                document.documentElement.classList.remove('light');
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
</head>
<body class="min-h-screen flex flex-col font-sans antialiased selection:bg-yellow-400 selection:text-zinc-950">
    <!-- Top Header -->
    <header class="sticky top-0 z-40 border-t-[3px] border-t-amber-500 dark:border-t-yellow-400 border-b border-[var(--border-subtle)] bg-[var(--bg-surface)]/95 backdrop-blur shadow-sm">
        <div class="max-w-7xl mx-auto px-3 sm:px-6">
            <!-- Row 1: Logo, Search, Region & Theme Toggle -->
            <div class="flex items-center justify-between gap-3 py-3">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 shrink-0 group">
                    <div class="w-9 h-9 rounded-lg bg-yellow-400 flex items-center justify-center shadow-sm group-hover:bg-yellow-300 transition">
                        <svg class="w-5 h-5 text-zinc-950" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M13 2L4 14h6l-1 8 9-12h-6l1-8z"/>
                        </svg>
                    </div>
                    <div class="hidden sm:block leading-tight">
                        <span class="font-extrabold text-base tracking-tight text-[var(--text-primary)]">Dantzy<span class="text-amber-600 dark:text-yellow-400">Store</span></span>
                        <span class="block text-[11px] text-[var(--text-muted)]">Top Up Otomatis 24 Jam</span>
                    </div>
                </a>

                <form action="{{ route('home') }}" method="GET" class="flex-1 max-w-2xl">
                    <div class="relative">
                        <svg class="w-4 h-4 text-[var(--text-muted)] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>
                        </svg>
                        <input
                            type="search"
                            name="q"
                            value="{{ request('q') }}"
                            placeholder="Cari Game atau Voucher..."
                            aria-label="Cari Game atau Voucher"
                            class="w-full pl-10 pr-4 py-2 text-sm rounded-lg bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-[var(--text-primary)] placeholder:text-[var(--text-muted)] focus:outline-none focus:border-amber-500 dark:focus:border-yellow-400 transition"
                        >
                    </div>
                </form>

                <div class="flex items-center gap-2 shrink-0">
                    <span class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-[var(--text-primary)]">
                        <span class="w-3.5 h-3.5 rounded-full bg-red-600 inline-block relative overflow-hidden border border-black/10">
                            <span class="absolute bottom-0 inset-x-0 h-1/2 bg-white"></span>
                        </span>
                        ID / IDR
                    </span>

                    <button
                        type="button"
                        id="theme-toggle"
                        aria-label="Ganti tema terang atau gelap"
                        class="p-2 rounded-lg bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-[var(--text-muted)] hover:text-amber-600 dark:hover:text-yellow-400 transition cursor-pointer"
                    >
                        <svg id="icon-sun" class="w-4 h-4 hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>
                        </svg>
                        <svg id="icon-moon" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Row 2: Sub-Navbar -->
            <nav class="flex items-center justify-between gap-4 border-t border-[var(--border-subtle)] py-2 overflow-x-auto no-scrollbar text-sm">
                <div class="flex items-center gap-1 sm:gap-2 shrink-0">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md font-semibold whitespace-nowrap transition {{ request()->routeIs('home') || request()->routeIs('game.show') ? 'bg-yellow-400 text-zinc-950 shadow-xs' : 'text-[var(--text-muted)] hover:text-[var(--text-primary)]' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                        Topup
                    </a>
                    <a href="{{ route('check-transaction') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md font-semibold whitespace-nowrap transition {{ request()->routeIs('check-transaction') ? 'bg-yellow-400 text-zinc-950 shadow-xs' : 'text-[var(--text-muted)] hover:text-[var(--text-primary)]' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M16 13H8"/><path d="M16 17H8"/></svg>
                        Cek Transaksi
                    </a>
                    <a href="{{ route('leaderboard') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md font-semibold whitespace-nowrap transition {{ request()->routeIs('leaderboard') ? 'bg-yellow-400 text-zinc-950 shadow-xs' : 'text-[var(--text-muted)] hover:text-[var(--text-primary)]' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>
                        Leaderboard
                    </a>
                    <a href="{{ route('calculator') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md font-semibold whitespace-nowrap transition {{ request()->routeIs('calculator') ? 'bg-yellow-400 text-zinc-950 shadow-xs' : 'text-[var(--text-muted)] hover:text-[var(--text-primary)]' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect width="16" height="20" x="4" y="2" rx="2"/><line x1="8" x2="16" y1="6" y2="6"/><line x1="8" x2="8" y1="10" y2="10"/><line x1="12" x2="12" y1="10" y2="10"/><line x1="16" x2="16" y1="10" y2="10"/></svg>
                        Kalkulator
                    </a>
                    <a href="{{ route('reviews') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md font-semibold whitespace-nowrap transition {{ request()->routeIs('reviews') ? 'bg-yellow-400 text-zinc-950 shadow-xs' : 'text-[var(--text-muted)] hover:text-[var(--text-primary)]' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                        Ulasan
                    </a>
                </div>

                <!-- Right Side: Buyer Mode (Masuk / Daftar / Akun Saya) -->
                <div class="flex items-center gap-2 shrink-0">
                    @auth
                        @if(auth()->user()->canAccessAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md font-semibold whitespace-nowrap bg-amber-100 text-amber-900 dark:bg-yellow-400/15 dark:text-yellow-400">
                                Dashboard Admin
                            </a>
                        @else
                            <a href="{{ route('member.deposit') }}" class="hidden sm:inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-bold bg-amber-100 text-amber-900 dark:bg-yellow-400/15 dark:text-yellow-400 border border-amber-300 dark:border-yellow-400/30">
                                Saldo: Rp {{ number_format(auth()->user()->balance, 0, ',', '.') }}
                            </a>
                            <a href="{{ route('member.dashboard') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md font-semibold whitespace-nowrap transition {{ request()->routeIs('member.*') ? 'bg-yellow-400 text-zinc-950' : 'text-[var(--text-primary)] hover:text-amber-700 dark:hover:text-yellow-400' }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                {{ auth()->user()->name }}
                            </a>
                        @endif
                        <form action="{{ route('logout') }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="px-2.5 py-1.5 rounded-md text-xs font-semibold text-[var(--text-muted)] hover:text-rose-600 dark:hover:text-rose-400 cursor-pointer">
                                Keluar
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md font-semibold whitespace-nowrap text-[var(--text-muted)] hover:text-[var(--text-primary)] transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" x2="3" y1="12" y2="12"/></svg>
                            Masuk
                        </a>
                        <a href="{{ route('register') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md font-bold whitespace-nowrap bg-yellow-400 hover:bg-yellow-300 text-zinc-950 transition">
                            Daftar
                        </a>
                    @endauth
                </div>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="mt-16 border-t border-[var(--border-subtle)] bg-[var(--bg-surface)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-10">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div>
                    <div class="flex items-center gap-2 mb-3">
                        <div class="w-8 h-8 rounded-lg bg-yellow-400 flex items-center justify-center">
                            <svg class="w-4 h-4 text-zinc-950" viewBox="0 0 24 24" fill="currentColor"><path d="M13 2L4 14h6l-1 8 9-12h-6l1-8z"/></svg>
                        </div>
                        <span class="font-extrabold text-base">Dantzy<span class="text-amber-600 dark:text-yellow-400">Store</span></span>
                    </div>
                    <p class="text-sm text-[var(--text-muted)] leading-relaxed">
                        Platform top up game otomatis 24 jam dengan harga termurah, pembayaran lengkap, dan pengiriman instan langsung ke akun game Anda.
                    </p>
                </div>

                <div>
                    <h3 class="text-sm font-bold mb-3">Peta Situs</h3>
                    <ul class="space-y-2 text-sm text-[var(--text-muted)]">
                        <li><a href="{{ route('home') }}" class="hover:text-amber-700 dark:hover:text-yellow-400 transition">Beranda &amp; Katalog</a></li>
                        <li><a href="{{ route('check-transaction') }}" class="hover:text-amber-700 dark:hover:text-yellow-400 transition">Cek Transaksi</a></li>
                        <li><a href="{{ route('leaderboard') }}" class="hover:text-amber-700 dark:hover:text-yellow-400 transition">Leaderboard Sultan</a></li>
                        <li><a href="{{ route('calculator') }}" class="hover:text-amber-700 dark:hover:text-yellow-400 transition">Kalkulator Harga</a></li>
                        <li><a href="{{ route('reviews') }}" class="hover:text-amber-700 dark:hover:text-yellow-400 transition">Ulasan Pembeli</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-sm font-bold mb-3">Dukungan &amp; Akses</h3>
                    <ul class="space-y-2 text-sm text-[var(--text-muted)]">
                        <li><a href="{{ route('info.kontak') }}" class="hover:text-amber-700 dark:hover:text-yellow-400 transition">Hubungi Kami</a></li>
                        <li><a href="{{ route('info.terms') }}" class="hover:text-amber-700 dark:hover:text-yellow-400 transition">Syarat &amp; Ketentuan</a></li>
                        <li><a href="{{ route('info.privacy') }}" class="hover:text-amber-700 dark:hover:text-yellow-400 transition">Kebijakan Privasi</a></li>
                        <li><a href="{{ route('admin.dashboard') }}" class="hover:text-amber-700 dark:hover:text-yellow-400 transition">Portal Admin</a></li>
                    </ul>
                </div>
            </div>

            <div class="mt-8 pt-6 border-t border-[var(--border-subtle)] flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-[var(--text-muted)]">
                <span>&copy; {{ date('Y') }} Dantzy Store. All rights reserved.</span>
                <span>Layanan Top Up Game &amp; Voucher Digital Otomatis 24 Jam</span>
            </div>
        </div>
    </footer>

    <script>
        (function () {
            const btn = document.getElementById('theme-toggle');
            const sun = document.getElementById('icon-sun');
            const moon = document.getElementById('icon-moon');

            function syncIcons() {
                const isLight = document.documentElement.classList.contains('light');
                if (isLight) {
                    sun.classList.remove('hidden');
                    moon.classList.add('hidden');
                } else {
                    sun.classList.add('hidden');
                    moon.classList.remove('hidden');
                }
            }

            syncIcons();
            btn?.addEventListener('click', function () {
                const isLight = document.documentElement.classList.contains('light');
                if (isLight) {
                    document.documentElement.classList.remove('light');
                    document.documentElement.classList.add('dark');
                    localStorage.setItem('dantzy_theme', 'dark');
                } else {
                    document.documentElement.classList.remove('dark');
                    document.documentElement.classList.add('light');
                    localStorage.setItem('dantzy_theme', 'light');
                }
                syncIcons();
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>
