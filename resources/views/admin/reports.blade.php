@extends('layouts.admin')

@section('title', 'Laporan Keuangan — Dantzy Admin')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-extrabold tracking-tight">Laporan Keuangan</h1>
        <p class="text-xs text-[var(--text-muted)]">Rekap transaksi berstatus Sukses: omzet, modal, dan profit bersih.</p>
    </div>
    <a href="{{ route('admin.reports.export', ['from' => $from, 'to' => $to]) }}" class="px-4 py-2 rounded-xl bg-yellow-400 text-zinc-950 font-bold text-xs self-start">Ekspor CSV</a>
</div>

<form method="GET" class="surface-card rounded-2xl p-4 flex flex-wrap items-end gap-3">
    <div>
        <label class="block text-xs text-[var(--text-muted)] mb-1">Dari Tanggal</label>
        <input type="date" name="from" value="{{ $from }}" class="px-3 py-2 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-xs">
    </div>
    <div>
        <label class="block text-xs text-[var(--text-muted)] mb-1">Sampai Tanggal</label>
        <input type="date" name="to" value="{{ $to }}" class="px-3 py-2 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-xs">
    </div>
    <button type="submit" class="px-4 py-2 rounded-xl bg-yellow-400 text-zinc-950 font-bold text-xs cursor-pointer">Tampilkan</button>
</form>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="surface-card rounded-2xl p-4">
        <span class="text-xs text-[var(--text-muted)]">Transaksi Sukses</span>
        <p class="text-xl font-extrabold mt-1">{{ $summary['count'] }}</p>
    </div>
    <div class="surface-card rounded-2xl p-4">
        <span class="text-xs text-[var(--text-muted)]">Total Omzet</span>
        <p class="text-xl font-extrabold text-amber-700 dark:text-yellow-400 mt-1">Rp {{ number_format($summary['omzet'], 0, ',', '.') }}</p>
    </div>
    <div class="surface-card rounded-2xl p-4">
        <span class="text-xs text-[var(--text-muted)]">Total Modal</span>
        <p class="text-xl font-extrabold mt-1">Rp {{ number_format($summary['modal'], 0, ',', '.') }}</p>
    </div>
    <div class="surface-card rounded-2xl p-4">
        <span class="text-xs text-[var(--text-muted)]">Profit Bersih</span>
        <p class="text-xl font-extrabold text-emerald-700 dark:text-emerald-400 mt-1">Rp {{ number_format($summary['profit'], 0, ',', '.') }}</p>
    </div>
</div>

<div class="surface-card rounded-2xl p-5">
    <h2 class="font-bold text-base mb-3">Rekap Harian</h2>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs sm:text-sm">
            <thead class="text-[var(--text-muted)] border-b border-[var(--border-subtle)]">
                <tr>
                    <th class="py-2 pr-3">Tanggal</th>
                    <th class="py-2 pr-3">Jumlah</th>
                    <th class="py-2 pr-3">Omzet</th>
                    <th class="py-2 pr-3">Modal</th>
                    <th class="py-2">Profit Bersih</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[var(--border-subtle)]">
                @forelse($dailyRows as $row)
                    <tr>
                        <td class="py-2.5 pr-3 font-mono">{{ $row->tanggal }}</td>
                        <td class="py-2.5 pr-3">{{ $row->jumlah_transaksi }}</td>
                        <td class="py-2.5 pr-3">Rp {{ number_format($row->omzet, 0, ',', '.') }}</td>
                        <td class="py-2.5 pr-3">Rp {{ number_format($row->modal, 0, ',', '.') }}</td>
                        <td class="py-2.5 font-bold text-emerald-700 dark:text-emerald-400">Rp {{ number_format($row->profit_bersih, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-6 text-center text-[var(--text-muted)]">Belum ada transaksi sukses pada rentang tanggal ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
