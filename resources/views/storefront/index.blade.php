@extends('layouts.app')

@section('title', 'Dantzy Store — Top Up Game Cepat & Otomatis')

@section('content')
<!-- Framed Hero Stage with Diagonal Accent Lines -->
@if($banners->isNotEmpty() && $search === '' && $category === '')
    <div class="hero-backdrop py-5 sm:py-7">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 space-y-4">
            <section aria-label="Banner Promo" class="relative rounded-2xl overflow-hidden border-2 border-slate-300 dark:border-zinc-700 bg-zinc-900 shadow-lg">
                <div id="banner-track" class="flex transition-transform duration-500 ease-out">
                    @foreach($banners as $banner)
                        <a href="{{ $banner->link ?: '#' }}" class="w-full shrink-0 relative block aspect-[16/6] sm:aspect-[16/5] max-h-[340px] bg-zinc-900">
                            <img src="{{ $banner->image }}?v=2" alt="{{ $banner->title }}" class="w-full h-full object-cover">
                        </a>
                    @endforeach
                </div>

                @if($banners->count() > 1)
                    <button type="button" id="banner-prev" aria-label="Banner sebelumnya" class="absolute left-3 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-zinc-950/75 border border-white/20 hover:bg-yellow-400 hover:text-zinc-950 text-white flex items-center justify-center transition cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
                    </button>
                    <button type="button" id="banner-next" aria-label="Banner berikutnya" class="absolute right-3 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-zinc-950/75 border border-white/20 hover:bg-yellow-400 hover:text-zinc-950 text-white flex items-center justify-center transition cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg>
                    </button>

                    <!-- Slide Indicator Dots -->
                    <div id="banner-dots" class="absolute bottom-3 left-1/2 -translate-x-1/2 flex items-center gap-2 px-3 py-1.5 rounded-full bg-zinc-950/60 backdrop-blur-xs">
                        @foreach($banners as $bIdx => $b)
                            <button type="button" data-slide="{{ $bIdx }}" aria-label="Slide {{ $bIdx + 1 }}" class="banner-dot h-2 rounded-full transition-all cursor-pointer {{ $bIdx === 0 ? 'w-6 bg-yellow-400' : 'w-2 bg-white/45 hover:bg-white/75' }}"></button>
                        @endforeach
                    </div>
                @endif
            </section>

            <!-- Feature / Trust Strip with Hairline Dividers -->
            <div class="surface-card rounded-xl grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-[var(--border-subtle)] text-xs sm:text-sm">
                <div class="p-3 sm:px-4 flex items-center gap-3">
                    <span class="w-8 h-8 rounded-lg bg-amber-100 text-amber-700 dark:bg-yellow-400/15 dark:text-yellow-400 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/></svg>
                    </span>
                    <div>
                        <div class="font-bold leading-tight">Proses Instan</div>
                        <div class="text-[11px] text-[var(--text-muted)]">Otomatis 1–5 detik</div>
                    </div>
                </div>
                <div class="p-3 sm:px-4 flex items-center gap-3">
                    <span class="w-8 h-8 rounded-lg bg-amber-100 text-amber-700 dark:bg-yellow-400/15 dark:text-yellow-400 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                    </span>
                    <div>
                        <div class="font-bold leading-tight">Pembayaran Lengkap</div>
                        <div class="text-[11px] text-[var(--text-muted)]">QRIS, VA, E-Wallet &amp; Saldo</div>
                    </div>
                </div>
                <div class="p-3 sm:px-4 flex items-center gap-3">
                    <span class="w-8 h-8 rounded-lg bg-amber-100 text-amber-700 dark:bg-yellow-400/15 dark:text-yellow-400 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    </span>
                    <div>
                        <div class="font-bold leading-tight">Aman &amp; Terpercaya</div>
                        <div class="text-[11px] text-[var(--text-muted)]">Cek ID &amp; Struk WhatsApp</div>
                    </div>
                </div>
                <div class="p-3 sm:px-4 flex items-center gap-3">
                    <span class="w-8 h-8 rounded-lg bg-amber-100 text-amber-700 dark:bg-yellow-400/15 dark:text-yellow-400 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    </span>
                    <div>
                        <div class="font-bold leading-tight">Layanan 24 Jam</div>
                        <div class="text-[11px] text-[var(--text-muted)]">Aktif nonstop setiap hari</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif

<div class="max-w-7xl mx-auto px-3 sm:px-6 pt-8 space-y-10">
    <!-- Popular Games Section (Takapedia-style angled yellow bar) -->
    @if($popularGames->isNotEmpty() && $search === '' && $category === '')
        <section class="surface-card rounded-2xl p-4 sm:p-6">
            <div class="flex items-center justify-between gap-4 pb-4 mb-5 border-b border-[var(--border-subtle)]">
                <div>
                    <h2 class="text-lg sm:text-xl font-extrabold tracking-tight flex items-center gap-2.5">
                        <span class="inline-block w-2 h-6 rounded-sm bg-amber-500 dark:bg-yellow-400"></span>
                        POPULER SEKARANG!
                    </h2>
                    <p class="text-xs sm:text-sm text-[var(--text-muted)] mt-0.5">
                        Game favorit dengan pengiriman otomatis instan dalam hitungan detik.
                    </p>
                </div>
                <span class="hidden sm:inline-block text-xs font-bold px-3 py-1 rounded-full bg-amber-100 text-amber-800 border border-amber-300 dark:bg-yellow-400/15 dark:text-yellow-400 dark:border-yellow-400/30">
                    {{ $popularGames->count() }} Game Unggulan
                </span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4">
                @foreach($popularGames as $game)
                    <a href="{{ route('game.show', $game->slug) }}" class="group relative rounded-xl overflow-hidden border-2 border-slate-300 dark:border-zinc-700 bg-[var(--bg-elevated)] hover:border-amber-500 dark:hover:border-yellow-400 hover:ring-2 hover:ring-amber-500/40 dark:hover:ring-yellow-400/40 active:scale-[0.98] transition shadow-sm">
                        <div class="aspect-[4/3] overflow-hidden bg-slate-100 dark:bg-zinc-900 border-b border-slate-200 dark:border-zinc-800">
                            <img src="{{ $game->image }}" alt="{{ $game->name }}" class="w-full h-full object-cover object-top group-hover:scale-105 transition duration-300">
                        </div>
                        <div class="relative -mt-5 pt-4 pb-2.5 px-3 bg-yellow-400 text-zinc-950 game-card-bar flex items-end justify-between gap-2">
                            <span class="font-extrabold text-xs sm:text-sm truncate">{{ $game->name }}</span>
                            <span class="text-[10px] sm:text-xs font-bold opacity-85 shrink-0">{{ $game->publisher }}</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <!-- Full Catalog + Category Filter -->
    <section class="surface-card rounded-2xl p-4 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 mb-5 border-b border-[var(--border-subtle)]">
            <div>
                <h2 class="text-lg sm:text-xl font-extrabold tracking-tight flex items-center gap-2.5">
                    <span class="inline-block w-2 h-6 rounded-sm bg-amber-500 dark:bg-yellow-400"></span>
                    @if($search !== '')
                        Hasil Pencarian: "{{ $search }}"
                    @else
                        Katalog Game &amp; Voucher
                    @endif
                </h2>
                <p class="text-xs sm:text-sm text-[var(--text-muted)] mt-0.5">Pilih game untuk memulai top up tanpa perlu daftar akun.</p>
            </div>

            <div class="flex items-center gap-1.5 overflow-x-auto pb-1">
                @foreach($categories as $cat)
                    @php
                        $isActive = ($category === '' && $cat === 'Semua') || $category === $cat;
                        $href = $cat === 'Semua' ? route('home') : route('home', ['category' => $cat]);
                    @endphp
                    <a href="{{ $href }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap active:scale-95 transition {{ $isActive ? 'bg-yellow-400 text-zinc-950 font-bold ring-2 ring-amber-500 dark:ring-yellow-300 shadow-xs' : 'elevated-card text-[var(--text-muted)] hover:text-[var(--text-primary)] hover:border-amber-500 dark:hover:border-yellow-400' }}">
                        {{ $cat }}
                    </a>
                @endforeach
            </div>
        </div>

        @if($games->isEmpty())
            <div class="elevated-card rounded-xl p-10 text-center">
                <p class="text-sm font-semibold">Game tidak ditemukan.</p>
                <p class="text-xs text-[var(--text-muted)] mt-1">Coba kata kunci lain atau lihat seluruh katalog.</p>
                <a href="{{ route('home') }}" class="inline-block mt-4 px-4 py-2 rounded-lg bg-yellow-400 text-zinc-950 text-xs font-bold">Lihat Semua Game</a>
            </div>
        @else
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3 sm:gap-4">
                @foreach($games as $game)
                    <a href="{{ route('game.show', $game->slug) }}" class="group elevated-card rounded-xl overflow-hidden hover:border-amber-500 dark:hover:border-yellow-400 hover:ring-2 hover:ring-amber-500/40 dark:hover:ring-yellow-400/40 active:scale-[0.98] transition flex flex-col shadow-xs">
                        <div class="aspect-[3/4] bg-slate-100 dark:bg-zinc-900 overflow-hidden border-b border-[var(--border-subtle)]">
                            <img src="{{ $game->image }}" alt="{{ $game->name }}" class="w-full h-full object-cover object-top group-hover:scale-105 transition duration-300">
                        </div>
                        <div class="p-3 flex-1 flex flex-col justify-between bg-[var(--bg-surface)]">
                            <div>
                                <span class="inline-block text-[10px] font-bold px-2 py-0.5 rounded bg-amber-100 text-amber-800 border border-amber-200 dark:border-transparent dark:bg-yellow-400/10 dark:text-yellow-400 mb-1.5">{{ $game->category }}</span>
                                <h3 class="font-bold text-sm leading-snug group-hover:text-amber-700 dark:group-hover:text-yellow-400 transition">{{ $game->name }}</h3>
                            </div>
                            <p class="text-[11px] text-[var(--text-muted)] mt-1">{{ $game->publisher }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    <!-- Popup Announcement if configured -->
    @if($popupBanner)
        <div id="popup-announcement" class="fixed inset-0 z-50 bg-black/70 flex items-center justify-center p-4">
            <div class="surface-card rounded-2xl max-w-md w-full p-6 shadow-2xl">
                <div class="flex items-start justify-between gap-3 mb-3">
                    <h3 class="font-extrabold text-base text-amber-700 dark:text-yellow-400">{{ $popupBanner->title }}</h3>
                    <button type="button" onclick="document.getElementById('popup-announcement').remove()" class="text-[var(--text-muted)] hover:text-[var(--text-primary)] cursor-pointer">&times;</button>
                </div>
                <p class="text-sm text-[var(--text-muted)] leading-relaxed">{{ $popupBanner->subtitle }}</p>
                <button type="button" onclick="document.getElementById('popup-announcement').remove()" class="mt-5 w-full py-2 rounded-lg bg-yellow-400 text-zinc-950 font-bold text-sm cursor-pointer">Mengerti</button>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const track = document.getElementById('banner-track');
        if (!track) return;
        const slides = track.children.length;
        if (slides <= 1) return;
        const dots = document.querySelectorAll('.banner-dot');
        let idx = 0;

        function go(n) {
            idx = (n + slides) % slides;
            track.style.transform = `translateX(-${idx * 100}%)`;
            dots.forEach((d, i) => {
                if (i === idx) {
                    d.className = 'banner-dot h-2 w-6 rounded-full transition-all cursor-pointer bg-yellow-400';
                } else {
                    d.className = 'banner-dot h-2 w-2 rounded-full transition-all cursor-pointer bg-white/45 hover:bg-white/75';
                }
            });
        }

        document.getElementById('banner-prev')?.addEventListener('click', () => go(idx - 1));
        document.getElementById('banner-next')?.addEventListener('click', () => go(idx + 1));
        dots.forEach(d => d.addEventListener('click', () => go(parseInt(d.dataset.slide || '0', 10))));
        setInterval(() => go(idx + 1), 4500);
    })();
</script>
@endpush
