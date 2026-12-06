@extends('layouts.app')

@section('title', 'Cek Transaksi — Dantzy Store')

@section('content')
<div class="max-w-5xl mx-auto px-3 sm:px-6 pt-6 space-y-6">
    <div class="surface-card rounded-2xl p-5 sm:p-6">
        <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight">Cek Status Transaksi</h1>
        <p class="text-xs sm:text-sm text-[var(--text-muted)] mt-1">
            Masukkan nomor invoice untuk melacak pesanan Anda. Status diperbarui otomatis setiap 10 detik.
        </p>

        <form action="{{ route('check-transaction') }}" method="GET" class="mt-4 flex flex-col sm:flex-row gap-2.5">
            <input
                type="text"
                name="invoice"
                value="{{ $invoiceNo }}"
                placeholder="Contoh: INV20261206DEMO01"
                required
                class="flex-1 px-4 py-2.5 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-sm font-mono uppercase focus:outline-none focus:border-yellow-400"
            >
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-zinc-950 font-extrabold text-sm cursor-pointer">
                Cari Invoice
            </button>
        </form>
    </div>

    @if($invoiceNo !== '')
        @if($transaction)
            <div class="surface-card rounded-2xl p-5 sm:p-6 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[var(--border-subtle)] pb-4">
                    <div>
                        <span class="text-xs text-[var(--text-muted)]">Invoice</span>
                        <h2 class="text-lg font-extrabold font-mono">{{ $transaction->invoice_no }}</h2>
                    </div>
                    <x-status-badge :status="$transaction->status" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                    <div><span class="text-[var(--text-muted)]">Game:</span> <span class="font-semibold">{{ $transaction->game?->name }}</span></div>
                    <div><span class="text-[var(--text-muted)]">Item:</span> <span class="font-semibold">{{ $transaction->product?->name }}</span></div>
                    <div><span class="text-[var(--text-muted)]">Tujuan:</span> <span class="font-semibold">{{ $transaction->nickname }} ({{ $transaction->target_id }})</span></div>
                    <div><span class="text-[var(--text-muted)]">Total:</span> <span class="font-bold text-amber-700 dark:text-yellow-400">Rp {{ number_format($transaction->total, 0, ',', '.') }}</span></div>
                </div>

                <div class="pt-2">
                    <a href="{{ route('invoice.show', $transaction->invoice_no) }}" class="inline-block text-xs font-bold text-amber-700 dark:text-yellow-400 hover:underline">Lihat Instruksi &amp; Detail Lengkap &rarr;</a>
                </div>
            </div>
        @else
            <div class="surface-card rounded-2xl p-6 text-center">
                <p class="text-sm font-bold text-rose-700 dark:text-rose-400">Invoice "{{ $invoiceNo }}" tidak ditemukan.</p>
                <p class="text-xs text-[var(--text-muted)] mt-1">Periksa kembali nomor invoice Anda.</p>
            </div>
        @endif
    @endif

    <!-- Recent Transactions Table -->
    <div class="surface-card rounded-2xl p-5 sm:p-6">
        <h2 class="font-bold text-base mb-4">Transaksi Terbaru (Live)</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="text-[var(--text-muted)] border-b border-[var(--border-subtle)]">
                    <tr>
                        <th class="py-2.5 pr-3">Invoice</th>
                        <th class="py-2.5 pr-3">Game &amp; Item</th>
                        <th class="py-2.5 pr-3">Total</th>
                        <th class="py-2.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--border-subtle)]">
                    @foreach($recentTransactions as $tx)
                        <tr>
                            <td class="py-3 pr-3 font-mono text-xs">
                                <a href="{{ route('check-transaction', ['invoice' => $tx->invoice_no]) }}" class="font-semibold text-amber-700 dark:text-yellow-400 hover:underline">{{ $tx->invoice_no }}</a>
                            </td>
                            <td class="py-3 pr-3">
                                <div class="font-semibold">{{ $tx->game?->name }}</div>
                                <div class="text-xs text-[var(--text-muted)]">{{ $tx->product?->name }}</div>
                            </td>
                            <td class="py-3 pr-3 font-semibold">Rp {{ number_format($tx->total, 0, ',', '.') }}</td>
                            <td class="py-3"><x-status-badge :status="$tx->status" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@if($transaction && in_array($transaction->status, ['Pending', 'Dibayar', 'Diproses'], true))
@push('scripts')
<script>
    setInterval(async () => {
        try {
            const res = await fetch('{{ route("api.invoice.status", $transaction->invoice_no) }}');
            const data = await res.json();
            if (data.status && data.status !== @json($transaction->status)) {
                window.location.reload();
            }
        } catch (e) {}
    }, 10000);
</script>
@endpush
@endif
