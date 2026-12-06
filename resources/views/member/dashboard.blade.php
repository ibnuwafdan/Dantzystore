@extends('layouts.app')

@section('title', 'Akun Saya — Dantzy Store')

@section('content')
<div class="max-w-7xl mx-auto px-3 sm:px-6 pt-6 space-y-6">
    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-700 dark:text-emerald-400 text-sm font-semibold">
            {{ session('success') }}
        </div>
    @endif

    <!-- Member Profile Header -->
    <div class="surface-card rounded-2xl p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-xl sm:text-2xl font-extrabold">{{ $user->name }}</h1>
                <span class="px-2.5 py-0.5 rounded-md text-xs font-bold bg-amber-100 text-amber-900 dark:bg-yellow-400/20 dark:text-yellow-400">
                    {{ $user->tierLabel() }}
                    @if($user->tierDiscountPercent() > 0)
                        (Diskon {{ $user->tierDiscountPercent() }}%)
                    @endif
                </span>
            </div>
            <p class="text-xs sm:text-sm text-[var(--text-muted)] mt-1">{{ $user->email }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('member.deposit') }}" class="px-4 py-2.5 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-zinc-950 font-extrabold text-xs sm:text-sm transition">
                + Deposit Saldo
            </a>
            <a href="{{ route('home') }}" class="px-4 py-2.5 rounded-xl elevated-card font-bold text-xs sm:text-sm hover:border-yellow-400 transition">
                Top Up Game
            </a>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="surface-card rounded-2xl p-5">
            <span class="text-xs text-[var(--text-muted)]">Saldo Akun</span>
            <p class="text-xl sm:text-2xl font-extrabold text-amber-700 dark:text-yellow-400 mt-1">Rp {{ number_format($user->balance, 0, ',', '.') }}</p>
        </div>
        <div class="surface-card rounded-2xl p-5">
            <span class="text-xs text-[var(--text-muted)]">Total Pesanan</span>
            <p class="text-xl sm:text-2xl font-extrabold mt-1">{{ $stats['total_orders'] }}</p>
        </div>
        <div class="surface-card rounded-2xl p-5">
            <span class="text-xs text-[var(--text-muted)]">Pesanan Sukses</span>
            <p class="text-xl sm:text-2xl font-extrabold text-emerald-700 dark:text-emerald-400 mt-1">{{ $stats['success_orders'] }}</p>
        </div>
        <div class="surface-card rounded-2xl p-5">
            <span class="text-xs text-[var(--text-muted)]">Total Belanja</span>
            <p class="text-xl sm:text-2xl font-extrabold mt-1">Rp {{ number_format($stats['total_spent'], 0, ',', '.') }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Transaction History -->
        <div class="lg:col-span-8 surface-card rounded-2xl p-5">
            <h2 class="font-bold text-base mb-4">Riwayat Transaksi Saya</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead class="text-[var(--text-muted)] border-b border-[var(--border-subtle)]">
                        <tr>
                            <th class="py-2 pr-3">Invoice</th>
                            <th class="py-2 pr-3">Game &amp; Item</th>
                            <th class="py-2 pr-3">Total</th>
                            <th class="py-2">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--border-subtle)]">
                        @forelse($transactions as $tx)
                            <tr>
                                <td class="py-3 pr-3 font-mono text-xs">
                                    <a href="{{ route('invoice.show', $tx->invoice_no) }}" class="font-semibold text-amber-700 dark:text-yellow-400 hover:underline">{{ $tx->invoice_no }}</a>
                                </td>
                                <td class="py-3 pr-3">
                                    <div class="font-semibold">{{ $tx->game?->name }}</div>
                                    <div class="text-xs text-[var(--text-muted)]">{{ $tx->product?->name }} &bull; {{ $tx->nickname ?? $tx->target_id }}</div>
                                </td>
                                <td class="py-3 pr-3 font-bold">Rp {{ number_format($tx->total, 0, ',', '.') }}</td>
                                <td class="py-3"><x-status-badge :status="$tx->status" /></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-8 text-center text-[var(--text-muted)]">
                                    Anda belum memiliki transaksi. <a href="{{ route('home') }}" class="font-bold text-amber-700 dark:text-yellow-400 hover:underline">Mulai top up sekarang</a>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $transactions->links() }}</div>
        </div>

        <!-- Recent Balance Mutations -->
        <div class="lg:col-span-4 surface-card rounded-2xl p-5">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-bold text-base">Mutasi Saldo</h2>
                <a href="{{ route('member.deposit') }}" class="text-xs font-bold text-amber-700 dark:text-yellow-400 hover:underline">Deposit &rarr;</a>
            </div>
            <div class="space-y-2.5">
                @forelse($mutations as $mut)
                    <div class="elevated-card rounded-xl p-3 text-xs">
                        <div class="flex justify-between font-bold">
                            <span class="uppercase">{{ $mut->type }}</span>
                            <span class="{{ $mut->amount >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400' }}">
                                {{ $mut->amount >= 0 ? '+' : '' }}Rp {{ number_format($mut->amount, 0, ',', '.') }}
                            </span>
                        </div>
                        <p class="text-[var(--text-muted)] mt-1">{{ $mut->description }}</p>
                    </div>
                @empty
                    <p class="text-xs text-[var(--text-muted)]">Belum ada mutasi saldo.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
