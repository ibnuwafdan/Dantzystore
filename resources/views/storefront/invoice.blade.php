@extends('layouts.app')

@section('title', "Invoice {$transaction->invoice_no} — Dantzy Store")

@section('content')
<div class="max-w-4xl mx-auto px-3 sm:px-6 pt-6 space-y-6">
    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-700 dark:text-emerald-400 text-sm font-semibold">
            {{ session('success') }}
        </div>
    @endif

    <!-- Status Banner -->
    <div class="surface-card rounded-2xl p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="text-xs text-[var(--text-muted)]">Nomor Invoice</span>
            <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight font-mono">{{ $transaction->invoice_no }}</h1>
            <p class="text-xs text-[var(--text-muted)] mt-1">Dibuat pada {{ $transaction->created_at->format('d M Y, H:i') }} WIB</p>
        </div>
        <div class="flex flex-col sm:items-end gap-2">
            <div id="invoice-status-badge">
                <x-status-badge :status="$transaction->status" />
            </div>
            @if($transaction->status === 'Pending' && $transaction->expired_at)
                <p class="text-xs text-amber-700 dark:text-yellow-400 font-semibold">
                    Batas bayar: <span id="countdown-timer">--:--:--</span>
                </p>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-12 gap-6">
        <!-- Payment Instructions -->
        <div class="md:col-span-7 surface-card rounded-2xl p-5 sm:p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-base">Instruksi Pembayaran ({{ $instructions['type'] }})</h2>
                <span class="text-xs font-bold px-2.5 py-1 rounded bg-amber-100 text-amber-800 dark:bg-yellow-400/15 dark:text-yellow-400">{{ $transaction->payment_method }}</span>
            </div>

            <div class="elevated-card rounded-xl p-4 text-center space-y-3">
                <p class="text-xs text-[var(--text-muted)]">Total Pembayaran</p>
                <p class="text-2xl font-extrabold text-amber-700 dark:text-yellow-400">Rp {{ number_format($transaction->total, 0, ',', '.') }}</p>

                @if($transaction->payment_method === 'QRIS' && $transaction->status === 'Pending')
                    <div class="mx-auto w-40 h-40 bg-white p-2.5 rounded-xl border border-slate-200 flex items-center justify-center">
                        <!-- Crisp QRIS visual pattern -->
                        <svg viewBox="0 0 100 100" class="w-full h-full text-zinc-900" fill="currentColor" aria-label="Kode QRIS">
                            <rect x="6" y="6" width="26" height="26" rx="2" fill="none" stroke="currentColor" stroke-width="5"/>
                            <rect x="13" y="13" width="12" height="12"/>
                            <rect x="68" y="6" width="26" height="26" rx="2" fill="none" stroke="currentColor" stroke-width="5"/>
                            <rect x="75" y="13" width="12" height="12"/>
                            <rect x="6" y="68" width="26" height="26" rx="2" fill="none" stroke="currentColor" stroke-width="5"/>
                            <rect x="13" y="75" width="12" height="12"/>
                            <rect x="40" y="10" width="6" height="6"/><rect x="52" y="10" width="6" height="6"/>
                            <rect x="40" y="22" width="12" height="6"/><rect x="46" y="34" width="8" height="8"/>
                            <rect x="10" y="42" width="12" height="6"/><rect x="28" y="42" width="10" height="6"/>
                            <rect x="62" y="42" width="14" height="6"/><rect x="82" y="42" width="10" height="6"/>
                            <rect x="10" y="54" width="6" height="6"/><rect x="24" y="54" width="12" height="6"/>
                            <rect x="44" y="52" width="12" height="12"/><rect x="64" y="54" width="8" height="8"/>
                            <rect x="80" y="54" width="12" height="6"/><rect x="40" y="70" width="8" height="8"/>
                            <rect x="54" y="70" width="10" height="6"/><rect x="72" y="68" width="6" height="10"/>
                            <rect x="84" y="70" width="8" height="8"/><rect x="42" y="84" width="14" height="8"/>
                            <rect x="64" y="82" width="12" height="10"/><rect x="82" y="84" width="10" height="8"/>
                        </svg>
                    </div>
                @endif

                <div class="pt-2 border-t border-[var(--border-subtle)]">
                    <p class="text-[11px] text-[var(--text-muted)]">Kode / Nomor Pembayaran</p>
                    <div class="flex items-center justify-center gap-2 mt-1">
                        <p id="pay-code" class="font-mono text-xs sm:text-sm font-bold break-all select-all">{{ $instructions['code'] }}</p>
                        <button type="button" onclick="navigator.clipboard?.writeText(document.getElementById('pay-code').textContent); this.textContent='Disalin!';" class="px-2 py-1 rounded bg-yellow-400/20 text-amber-800 dark:text-yellow-400 text-[11px] font-bold shrink-0 cursor-pointer">
                            Salin
                        </button>
                    </div>
                </div>
            </div>

            <ol class="space-y-2 text-xs sm:text-sm text-[var(--text-muted)] list-decimal list-inside">
                @foreach($instructions['steps'] as $step)
                    <li>{{ $step }}</li>
                @endforeach
            </ol>

            @if($transaction->status === 'Pending')
                <div class="pt-3 border-t border-[var(--border-subtle)] flex flex-wrap items-center gap-3">
                    <form action="{{ route('invoice.confirm', $transaction->invoice_no) }}" method="POST">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-zinc-950 font-extrabold text-xs sm:text-sm transition cursor-pointer">
                            Konfirmasi Pembayaran Sekarang
                        </button>
                    </form>
                    <span class="text-xs text-[var(--text-muted)]">Klik setelah menyelesaikan pembayaran untuk verifikasi instan.</span>
                </div>
            @elseif($transaction->status === 'Sukses')
                <div class="pt-3 border-t border-[var(--border-subtle)] flex flex-wrap gap-3">
                    <a href="{{ route('reviews') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 border border-emerald-500/30 font-bold text-xs">
                        Beri Ulasan Transaksi Ini &rarr;
                    </a>
                </div>
            @endif
        </div>

        <!-- Order Details -->
        <div class="md:col-span-5 surface-card rounded-2xl p-5 sm:p-6 space-y-3 text-sm">
            <h2 class="font-bold text-base border-b border-[var(--border-subtle)] pb-3">Detail Pesanan</h2>
            <div class="flex justify-between gap-2">
                <span class="text-[var(--text-muted)]">Game</span>
                <span class="font-semibold text-right">{{ $transaction->game?->name }}</span>
            </div>
            <div class="flex justify-between gap-2">
                <span class="text-[var(--text-muted)]">Item</span>
                <span class="font-semibold text-right">{{ $transaction->product?->name }}</span>
            </div>
            <div class="flex justify-between gap-2">
                <span class="text-[var(--text-muted)]">ID Tujuan</span>
                <span class="font-semibold text-right">{{ $transaction->target_id }}{{ $transaction->target_zone ? " ({$transaction->target_zone})" : '' }}</span>
            </div>
            <div class="flex justify-between gap-2">
                <span class="text-[var(--text-muted)]">Nickname</span>
                <span class="font-semibold text-emerald-700 dark:text-emerald-400 text-right">{{ $transaction->nickname ?? '-' }}</span>
            </div>
            <div class="flex justify-between gap-2">
                <span class="text-[var(--text-muted)]">WhatsApp</span>
                <span class="font-semibold text-right">{{ $transaction->buyer_whatsapp }}</span>
            </div>
            <div class="pt-3 border-t border-[var(--border-subtle)] space-y-1.5">
                <div class="flex justify-between text-xs">
                    <span class="text-[var(--text-muted)]">Harga Item</span>
                    <span>Rp {{ number_format($transaction->sell_price, 0, ',', '.') }}</span>
                </div>
                @if($transaction->discount_amount > 0)
                    <div class="flex justify-between text-xs text-emerald-700 dark:text-emerald-400">
                        <span>Diskon ({{ $transaction->promo_code }})</span>
                        <span>- Rp {{ number_format($transaction->discount_amount, 0, ',', '.') }}</span>
                    </div>
                @endif
                <div class="flex justify-between text-xs">
                    <span class="text-[var(--text-muted)]">Biaya Layanan</span>
                    <span>Rp {{ number_format($transaction->payment_fee, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- WhatsApp Notification History -->
    @if($transaction->whatsappLogs->isNotEmpty())
        <div class="surface-card rounded-2xl p-5 sm:p-6">
            <h2 class="font-bold text-sm mb-3">Riwayat Notifikasi WhatsApp</h2>
            <div class="space-y-2">
                @foreach($transaction->whatsappLogs as $log)
                    <div class="elevated-card rounded-xl p-3 text-xs">
                        <div class="flex justify-between text-[var(--text-muted)] mb-1">
                            <span class="font-semibold uppercase">{{ $log->event_type }}</span>
                            <span>{{ $log->created_at?->format('H:i:s') }}</span>
                        </div>
                        <p>{{ $log->message }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const expiredAt = @json($transaction->expired_at?->toIso8601String());
        const currentStatus = @json($transaction->status);
        const timerEl = document.getElementById('countdown-timer');

        if (timerEl && expiredAt) {
            const target = new Date(expiredAt).getTime();
            setInterval(() => {
                const diff = Math.max(0, Math.floor((target - Date.now()) / 1000));
                const h = String(Math.floor(diff / 3600)).padStart(2, '0');
                const m = String(Math.floor((diff % 3600) / 60)).padStart(2, '0');
                const s = String(diff % 60).padStart(2, '0');
                timerEl.textContent = `${h}:${m}:${s}`;
            }, 1000);
        }

        if (['Pending', 'Dibayar', 'Diproses'].includes(currentStatus)) {
            setInterval(async () => {
                try {
                    const res = await fetch('{{ route("api.invoice.status", $transaction->invoice_no) }}');
                    const data = await res.json();
                    if (data.status && data.status !== currentStatus) {
                        window.location.reload();
                    }
                } catch (e) {}
            }, 10000);
        }
    })();
</script>
@endpush
