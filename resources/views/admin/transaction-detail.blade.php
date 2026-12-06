@extends('layouts.admin')

@section('title', "Detail {$transaction->invoice_no} — Dantzy Admin")

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <a href="{{ route('admin.transactions') }}" class="text-xs font-semibold text-amber-700 dark:text-yellow-400 hover:underline">&larr; Kembali ke Daftar Transaksi</a>
        <h1 class="text-2xl font-extrabold font-mono mt-1">{{ $transaction->invoice_no }}</h1>
    </div>
    <div class="flex items-center gap-2">
        <x-status-badge :status="$transaction->status" />

        @if(in_array($transaction->status, ['Gagal', 'Dibayar', 'Diproses'], true))
            <form action="{{ route('admin.transactions.retry', $transaction) }}" method="POST">
                @csrf
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-sky-500 hover:bg-sky-400 text-white font-bold text-xs cursor-pointer">Retry Supplier</button>
            </form>
        @endif

        @if($transaction->status === 'Gagal')
            <form action="{{ route('admin.transactions.refund', $transaction) }}" method="POST" onsubmit="return confirm('Tandai transaksi ini sebagai Refund?')">
                @csrf
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-purple-500 hover:bg-purple-400 text-white font-bold text-xs cursor-pointer">Tandai Refund</button>
            </form>
        @endif
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <div class="surface-card rounded-2xl p-5 space-y-2.5 text-sm">
        <h2 class="font-bold text-base border-b border-[var(--border-subtle)] pb-2">Informasi Transaksi</h2>
        <div class="flex justify-between"><span class="text-[var(--text-muted)]">Game / Produk</span><span class="font-semibold">{{ $transaction->game?->name }} — {{ $transaction->product?->name }}</span></div>
        <div class="flex justify-between"><span class="text-[var(--text-muted)]">Target ID</span><span>{{ $transaction->target_id }}{{ $transaction->target_zone ? " ({$transaction->target_zone})" : '' }}</span></div>
        <div class="flex justify-between"><span class="text-[var(--text-muted)]">Nickname</span><span>{{ $transaction->nickname ?? '-' }}</span></div>
        <div class="flex justify-between"><span class="text-[var(--text-muted)]">Modal / Jual</span><span>Rp {{ number_format($transaction->cost_price, 0, ',', '.') }} / Rp {{ number_format($transaction->sell_price, 0, ',', '.') }}</span></div>
        <div class="flex justify-between"><span class="text-[var(--text-muted)]">Total Bayar</span><span class="font-bold text-amber-700 dark:text-yellow-400">Rp {{ number_format($transaction->total, 0, ',', '.') }}</span></div>
        <div class="flex justify-between"><span class="text-[var(--text-muted)]">Payment Ref</span><span class="font-mono text-xs">{{ $transaction->payment_ref ?? '-' }}</span></div>
        <div class="flex justify-between"><span class="text-[var(--text-muted)]">Supplier Ref</span><span class="font-mono text-xs">{{ $transaction->supplier_ref ?? '-' }}</span></div>
    </div>

    <div class="surface-card rounded-2xl p-5 space-y-3">
        <h2 class="font-bold text-base border-b border-[var(--border-subtle)] pb-2">Log Callback Payment Gateway</h2>
        @forelse($transaction->callbacks as $cb)
            <div class="elevated-card rounded-xl p-3 text-xs space-y-1">
                <div class="flex justify-between font-mono">
                    <span class="font-bold">{{ $cb->event_key }}</span>
                    <span class="{{ $cb->signature_valid ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400' }}">{{ $cb->signature_valid ? 'VALID' : 'INVALID' }}</span>
                </div>
                <p class="text-[var(--text-muted)]">{{ $cb->status_message }}</p>
            </div>
        @empty
            <p class="text-xs text-[var(--text-muted)]">Belum ada callback.</p>
        @endforelse
    </div>
</div>

<div class="surface-card rounded-2xl p-5 space-y-3">
    <h2 class="font-bold text-base">Log Respons Supplier H2H</h2>
    @forelse($transaction->supplierLogs as $log)
        <div class="elevated-card rounded-xl p-3 text-xs space-y-1">
            <div class="flex justify-between font-mono">
                <span>Attempt #{{ $log->attempt }} — HTTP {{ $log->http_status }}</span>
                <span class="text-[var(--text-muted)]">{{ $log->created_at?->format('d M Y H:i:s') }}</span>
            </div>
            <pre class="text-[11px] text-[var(--text-muted)] overflow-x-auto">{{ json_encode(['request' => $log->request, 'response' => $log->response], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
        </div>
    @empty
        <p class="text-xs text-[var(--text-muted)]">Belum ada panggilan ke supplier.</p>
    @endforelse
</div>
@endsection
