<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin Panel — Dantzy Store')</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        (function () {
            const saved = localStorage.getItem('dantzy_theme');
            if (saved === 'light') {
                document.documentElement.classList.remove('dark');
                document.documentElement.classList.add('light');
            }
        })();
    </script>
</head>
<body class="min-h-screen flex flex-col md:flex-row font-sans antialiased">
    <!-- Sidebar -->
    <aside class="w-full md:w-64 shrink-0 border-b md:border-b-0 md:border-r border-[var(--border-subtle)] bg-[var(--bg-surface)] flex flex-col">
        <div class="p-4 border-b border-[var(--border-subtle)] flex items-center justify-between">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-yellow-400 flex items-center justify-center">
                    <svg class="w-4 h-4 text-zinc-950" viewBox="0 0 24 24" fill="currentColor"><path d="M13 2L4 14h6l-1 8 9-12h-6l1-8z"/></svg>
                </div>
                <div>
                    <span class="font-extrabold text-sm">Dantzy<span class="text-amber-600 dark:text-yellow-400">Admin</span></span>
                    <span class="block text-[10px] text-[var(--text-muted)] uppercase">{{ auth()->user()?->role }}</span>
                </div>
            </a>
            <a href="{{ route('home') }}" class="text-xs font-semibold text-amber-700 dark:text-yellow-400 hover:underline">Toko &rarr;</a>
        </div>

        <nav class="p-3 flex md:flex-col gap-1 overflow-x-auto text-sm flex-1">
            @php
                $nav = [
                    ['route' => 'admin.dashboard', 'label' => 'Ringkasan'],
                    ['route' => 'admin.transactions', 'label' => 'Transaksi'],
                    ['route' => 'admin.products', 'label' => 'Produk & Margin'],
                    ['route' => 'admin.reports', 'label' => 'Laporan Keuangan'],
                    ['route' => 'admin.cms', 'label' => 'CMS & Metode Bayar'],
                    ['route' => 'admin.settings', 'label' => 'Pengaturan & Audit'],
                ];
            @endphp
            @foreach($nav as $item)
                <a href="{{ route($item['route']) }}" class="px-3 py-2 rounded-lg font-medium whitespace-nowrap transition {{ request()->routeIs($item['route'].'*') ? 'bg-yellow-400 text-zinc-950 font-bold' : 'text-[var(--text-muted)] hover:text-[var(--text-primary)] hover:bg-[var(--bg-elevated)]' }}">
                    {{ $item['label'] }}
                </a>
            @endforeach
            @if(config('topup.is_demo'))
                <a href="{{ route('simulator.index') }}" class="px-3 py-2 rounded-lg font-medium whitespace-nowrap transition text-[var(--text-muted)] hover:text-[var(--text-primary)] hover:bg-[var(--bg-elevated)]">
                    Simulator Callback
                </a>
            @endif
        </nav>

        <div class="p-3 border-t border-[var(--border-subtle)] hidden md:block">
            <div class="text-xs text-[var(--text-muted)] mb-2 truncate">{{ auth()->user()?->email }}</div>
            <form action="{{ route('admin.logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full py-2 rounded-lg elevated-card text-xs font-semibold hover:border-rose-500 hover:text-rose-600 dark:hover:text-rose-400 transition cursor-pointer">Keluar</button>
            </form>
        </div>
    </aside>

    <!-- Main -->
    <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto space-y-6">
        @if(session('success'))
            <div class="p-3.5 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-700 dark:text-emerald-400 text-sm font-medium">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="p-3.5 rounded-xl bg-rose-500/15 border border-rose-500/30 text-rose-700 dark:text-rose-400 text-sm font-medium">{{ session('error') }}</div>
        @endif
        @yield('content')
    </main>
</body>
</html>
