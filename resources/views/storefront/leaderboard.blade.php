@extends('layouts.app')

@section('title', 'Leaderboard Top Pembeli — Dantzy Store')

@section('content')
<div class="max-w-6xl mx-auto px-3 sm:px-6 pt-6 space-y-6">
    <div>
        <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight">Leaderboard Pembeli &amp; Game Terlaris</h1>
        <p class="text-xs sm:text-sm text-[var(--text-muted)] mt-1">Peringkat transaksi sukses tertinggi di Dantzy Store.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 surface-card rounded-2xl p-5">
            <h2 class="font-bold text-base mb-4">Top Pembeli</h2>
            <div class="space-y-2.5">
                @forelse($topBuyers as $idx => $buyer)
                    <div class="elevated-card rounded-xl p-3.5 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="w-8 h-8 rounded-lg font-extrabold text-sm flex items-center justify-center {{ $idx === 0 ? 'bg-yellow-400 text-zinc-950' : 'bg-[var(--bg-surface)] border border-[var(--border-subtle)]' }}">
                                #{{ $idx + 1 }}
                            </span>
                            <div>
                                <div class="font-bold text-sm">{{ $buyer->nickname ?: ('Player #' . substr($buyer->target_id, -4)) }}</div>
                                <div class="text-xs text-[var(--text-muted)]">{{ $buyer->total_orders }} transaksi sukses</div>
                            </div>
                        </div>
                        <span class="font-extrabold text-sm text-amber-700 dark:text-yellow-400">
                            Rp {{ number_format($buyer->total_spent, 0, ',', '.') }}
                        </span>
                    </div>
                @empty
                    <p class="text-sm text-[var(--text-muted)]">Belum ada data transaksi sukses.</p>
                @endforelse
            </div>
        </div>

        <div class="lg:col-span-5 surface-card rounded-2xl p-5">
            <h2 class="font-bold text-base mb-4">Game Terlaris</h2>
            <div class="space-y-2.5">
                @foreach($topGames as $item)
                    @if($item->game)
                        <a href="{{ route('game.show', $item->game->slug) }}" class="elevated-card rounded-xl p-3 flex items-center justify-between gap-3 hover:border-yellow-400 transition">
                            <div class="flex items-center gap-3">
                                <img src="{{ $item->game->image }}" alt="{{ $item->game->name }}" class="w-11 h-11 rounded-lg object-cover object-top">
                                <div>
                                    <div class="font-bold text-sm">{{ $item->game->name }}</div>
                                    <div class="text-xs text-[var(--text-muted)]">{{ $item->total_orders }} pesanan</div>
                                </div>
                            </div>
                            <span class="text-xs font-bold text-amber-700 dark:text-yellow-400">Topup &rarr;</span>
                        </a>
                    @endif
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
