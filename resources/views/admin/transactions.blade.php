@extends('layouts.admin')

@section('title', 'Monitoring Transaksi — Dantzy Admin')

@section('content')
<div>
    <h1 class="text-2xl font-extrabold tracking-tight">Monitoring Transaksi</h1>
    <p class="text-xs text-[var(--text-muted)]">Filter berdasarkan status, tanggal, atau nomor invoice. Klik Detail untuk melihat respons supplier dan melakukan retry/refund.</p>
</div>

<form method="GET" class="surface-card rounded-2xl p-4 flex flex-wrap items-end gap-3">
    <div>
        <label class="block text-xs text-[var(--text-muted)] mb-1">Nomor Invoice</label>
        <input type="text" name="invoice" value="{{ request('invoice') }}" placeholder="INV..." class="px-3 py-2 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-xs font-mono">
    </div>
    <div>
        <label class="block text-xs text-[var(--text-muted)] mb-1">Status</label>
        <select name="status" class="px-3 py-2 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-xs">
            <option value="">Semua Status</option>
            @foreach(\App\Models\Transaction::ALL_STATUSES as $st)
                <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-xs text-[var(--text-muted)] mb-1">Tanggal</label>
        <input type="date" name="date" value="{{ request('date') }}" class="px-3 py-2 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-xs">
    </div>
    <button type="submit" class="px-4 py-2 rounded-xl bg-yellow-400 text-zinc-950 font-bold text-xs cursor-pointer">Filter</button>
    <a href="{{ route('admin.transactions') }}" class="px-3 py-2 rounded-xl elevated-card text-xs">Reset</a>
</form>

<div class="surface-card rounded-2xl p-5">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs sm:text-sm">
            <thead class="text-[var(--text-muted)] border-b border-[var(--border-subtle)]">
                <tr>
                    <th class="py-2 pr-3">Invoice</th>
                    <th class="py-2 pr-3">Game &amp; Produk</th>
                    <th class="py-2 pr-3">ID Tujuan</th>
                    <th class="py-2 pr-3">Metode</th>
                    <th class="py-2 pr-3">Total</th>
                    <th class="py-2 pr-3">Status</th>
                    <th class="py-2">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[var(--border-subtle)]">
                @foreach($transactions as $tx)
                    <tr>
                        <td class="py-3 pr-3 font-mono text-xs">{{ $tx->invoice_no }}</td>
                        <td class="py-3 pr-3">
                            <div class="font-semibold">{{ $tx->game?->name }}</div>
                            <div class="text-xs text-[var(--text-muted)]">{{ $tx->product?->name }}</div>
                        </td>
                        <td class="py-3 pr-3 text-xs">{{ $tx->target_id }} ({{ $tx->nickname ?? '-' }})</td>
                        <td class="py-3 pr-3 text-xs">{{ $tx->payment_method }}</td>
                        <td class="py-3 pr-3 font-bold">Rp {{ number_format($tx->total, 0, ',', '.') }}</td>
                        <td class="py-3 pr-3"><x-status-badge :status="$tx->status" /></td>
                        <td class="py-3">
                            <a href="{{ route('admin.transactions.show', $tx) }}" class="px-3 py-1 rounded-lg bg-amber-100 text-amber-800 dark:bg-yellow-400/15 dark:text-yellow-400 hover:bg-yellow-400 hover:text-zinc-950 font-bold text-xs transition">Detail</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $transactions->links() }}</div>
</div>
@endsection
