@extends('layouts.admin')

@section('title', 'Ringkasan Dashboard — Dantzy Admin')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-extrabold tracking-tight">Ringkasan Operasional</h1>
        <p class="text-xs text-[var(--text-muted)]">Pantau omzet, status transaksi, dan saldo supplier hari ini.</p>
    </div>
    <a href="{{ route('admin.transactions') }}" class="px-4 py-2 rounded-xl bg-yellow-400 text-zinc-950 font-bold text-xs self-start">Monitoring Transaksi</a>
</div>

<!-- Low Balance Alert (FR-A06) -->
@if($lowBalanceSuppliers->isNotEmpty())
    <div class="rounded-2xl bg-rose-500/15 border border-rose-500/40 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="text-sm">
            <strong class="text-rose-700 dark:text-rose-400">Peringatan Saldo Supplier Menipis!</strong>
            <p class="text-xs text-rose-800 dark:text-rose-200/80 mt-0.5">
                @foreach($lowBalanceSuppliers as $s)
                    {{ $s->name }} (Rp {{ number_format($s->balance, 0, ',', '.') }} &lt; ambang Rp {{ number_format($s->low_balance_threshold, 0, ',', '.') }}){{ !$loop->last ? ', ' : '' }}
                @endforeach
            </p>
        </div>
        <form action="{{ route('admin.products.sync') }}" method="POST">
            @csrf
            <button type="submit" class="px-3.5 py-2 rounded-lg bg-rose-500 text-white text-xs font-bold cursor-pointer">Top Up Saldo Sandbox</button>
        </form>
    </div>
@endif

<!-- KPI Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="surface-card rounded-2xl p-5">
        <span class="text-xs text-[var(--text-muted)]">Omzet Sukses Hari Ini</span>
        <p class="text-2xl font-extrabold text-amber-700 dark:text-yellow-400 mt-1">Rp {{ number_format($todayRevenue, 0, ',', '.') }}</p>
    </div>
    <div class="surface-card rounded-2xl p-5">
        <span class="text-xs text-[var(--text-muted)]">Profit Bersih Hari Ini</span>
        <p class="text-2xl font-extrabold text-emerald-700 dark:text-emerald-400 mt-1">Rp {{ number_format($todayProfit, 0, ',', '.') }}</p>
    </div>
    <div class="surface-card rounded-2xl p-5">
        <span class="text-xs text-[var(--text-muted)]">Sedang Diproses / Pending</span>
        <p class="text-2xl font-extrabold mt-1">{{ ($statusCounts['Diproses'] ?? 0) + ($statusCounts['Pending'] ?? 0) }}</p>
    </div>
    <div class="surface-card rounded-2xl p-5">
        <span class="text-xs text-[var(--text-muted)]">Transaksi Gagal (Perlu Aksi)</span>
        <p class="text-2xl font-extrabold text-rose-700 dark:text-rose-400 mt-1">{{ $statusCounts['Gagal'] ?? 0 }}</p>
    </div>
</div>

<!-- Supplier Balances -->
<div class="surface-card rounded-2xl p-5">
    <h2 class="font-bold text-base mb-3">Saldo Supplier H2H</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        @foreach($suppliers as $sup)
            <div class="elevated-card rounded-xl p-4 flex items-center justify-between">
                <div>
                    <div class="font-bold text-sm">{{ $sup->name }}</div>
                    <div class="text-xs text-[var(--text-muted)]">Ambang Alert: Rp {{ number_format($sup->low_balance_threshold, 0, ',', '.') }}</div>
                </div>
                <div class="text-right">
                    <div class="font-extrabold text-base {{ $sup->isLowBalance() ? 'text-rose-700 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-400' }}">
                        Rp {{ number_format($sup->balance, 0, ',', '.') }}
                    </div>
                    <span class="text-[11px] {{ $sup->isLowBalance() ? 'text-rose-700 dark:text-rose-400 font-bold' : 'text-[var(--text-muted)]' }}">
                        {{ $sup->isLowBalance() ? 'Di Bawah Ambang!' : 'Aman' }}
                    </span>
                </div>
            </div>
        @endforeach
    </div>
</div>

<!-- Recent Transactions -->
<div class="surface-card rounded-2xl p-5">
    <h2 class="font-bold text-base mb-4">Transaksi Terbaru</h2>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs sm:text-sm">
            <thead class="text-[var(--text-muted)] border-b border-[var(--border-subtle)]">
                <tr>
                    <th class="py-2 pr-3">Invoice</th>
                    <th class="py-2 pr-3">Produk</th>
                    <th class="py-2 pr-3">Total</th>
                    <th class="py-2 pr-3">Status</th>
                    <th class="py-2">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[var(--border-subtle)]">
                @foreach($recentTransactions as $tx)
                    <tr>
                        <td class="py-2.5 pr-3 font-mono text-xs">{{ $tx->invoice_no }}</td>
                        <td class="py-2.5 pr-3">{{ $tx->game?->name }} — {{ $tx->product?->name }}</td>
                        <td class="py-2.5 pr-3 font-semibold">Rp {{ number_format($tx->total, 0, ',', '.') }}</td>
                        <td class="py-2.5 pr-3"><x-status-badge :status="$tx->status" /></td>
                        <td class="py-2.5"><a href="{{ route('admin.transactions.show', $tx) }}" class="text-xs font-bold text-amber-700 dark:text-yellow-400 hover:underline">Detail</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
