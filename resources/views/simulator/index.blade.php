@extends('layouts.app')

@section('title', 'Simulator Sandbox — Dantzy Store')

@section('content')
<div class="max-w-7xl mx-auto px-3 sm:px-6 pt-6 space-y-6">
    <div class="surface-card rounded-2xl p-5 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <div>
                <span class="text-xs font-bold px-2.5 py-0.5 rounded bg-yellow-400 text-zinc-950">APP_MODE = DEMO</span>
                <h1 class="text-xl sm:text-2xl font-extrabold mt-2">Simulator Callback &amp; Supplier Internal</h1>
                <p class="text-xs sm:text-sm text-[var(--text-muted)]">Uji skenario pembayaran sukses, kedaluwarsa, callback ganda (idempotensi), signature tidak valid (HTTP 403), dan respons supplier.</p>
            </div>
        </div>

        @if(session('sim_result'))
            <div class="mb-4 p-4 rounded-xl bg-amber-100 border border-amber-300 text-amber-900 dark:bg-yellow-400/15 dark:border-yellow-400/30 dark:text-yellow-300 text-sm font-semibold">
                {{ session('sim_result') }}
            </div>
        @endif

        <form action="{{ route('simulator.trigger') }}" method="POST" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            @csrf
            <div class="md:col-span-5">
                <label class="block text-xs font-semibold mb-1.5">Pilih Invoice</label>
                <select name="invoice_no" required class="w-full px-3.5 py-2.5 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-sm font-mono">
                    @foreach($transactions as $tx)
                        <option value="{{ $tx->invoice_no }}" {{ $selectedInvoice === $tx->invoice_no ? 'selected' : '' }}>
                            {{ $tx->invoice_no }} — [{{ $tx->status }}] {{ $tx->game?->name }} ({{ number_format($tx->total, 0, ',', '.') }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-5">
                <label class="block text-xs font-semibold mb-1.5">Skenario Uji</label>
                <select name="scenario" required class="w-full px-3.5 py-2.5 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-sm">
                    <option value="payment_success">1. Pembayaran Valid → Supplier Sukses</option>
                    <option value="payment_pending_supplier">2. Pembayaran Valid → Supplier Pending (Diproses)</option>
                    <option value="payment_failed_supplier">3. Pembayaran Valid → Supplier Gagal</option>
                    <option value="supplier_complete_pending">4. Selesaikan Transaksi Diproses → Sukses</option>
                    <option value="duplicate_callback">5. Kirim Callback Ganda (Uji Idempotensi)</option>
                    <option value="invalid_signature">6. Kirim Callback Signature Salah (Uji HTTP 403)</option>
                    <option value="payment_expired">7. Callback Pembayaran Kedaluwarsa</option>
                </select>
            </div>

            <div class="md:col-span-2">
                <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-zinc-950 font-extrabold text-sm cursor-pointer">
                    Jalankan
                </button>
            </div>
        </form>
    </div>

    <!-- Live Logs Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="surface-card rounded-2xl p-5">
            <h2 class="font-bold text-sm mb-3">Log Callback Payment Gateway</h2>
            <div class="space-y-2 max-h-80 overflow-y-auto text-xs">
                @forelse($callbacks as $cb)
                    <div class="elevated-card rounded-xl p-3">
                        <div class="flex justify-between font-mono mb-1">
                            <span class="font-bold">{{ $cb->event_key }}</span>
                            <span class="{{ $cb->signature_valid ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400' }}">
                                {{ $cb->signature_valid ? 'SIG VALID' : 'SIG INVALID (403)' }}
                            </span>
                        </div>
                        <p class="text-[var(--text-muted)]">{{ $cb->status_message }}</p>
                    </div>
                @empty
                    <p class="text-[var(--text-muted)]">Belum ada callback tercatat.</p>
                @endforelse
            </div>
        </div>

        <div class="surface-card rounded-2xl p-5">
            <h2 class="font-bold text-sm mb-3">Log Panggilan Supplier H2H</h2>
            <div class="space-y-2 max-h-80 overflow-y-auto text-xs">
                @forelse($supplierLogs as $log)
                    <div class="elevated-card rounded-xl p-3">
                        <div class="flex justify-between font-mono mb-1">
                            <span class="font-bold">{{ $log->transaction?->invoice_no }} (Attempt #{{ $log->attempt }})</span>
                            <span class="{{ $log->http_status === 200 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400' }}">HTTP {{ $log->http_status }}</span>
                        </div>
                        <pre class="text-[11px] text-[var(--text-muted)] overflow-x-auto">{{ json_encode($log->response, JSON_UNESCAPED_SLASHES) }}</pre>
                    </div>
                @empty
                    <p class="text-[var(--text-muted)]">Belum ada log supplier.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
