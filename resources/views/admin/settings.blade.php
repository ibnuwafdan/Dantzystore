@extends('layouts.admin')

@section('title', 'Pengaturan & Audit Log — Dantzy Admin')

@section('content')
<h1 class="text-2xl font-extrabold tracking-tight">Pengaturan Sistem &amp; Audit Log</h1>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-6 surface-card rounded-2xl p-5">
        <h2 class="font-bold text-base mb-4">Konfigurasi Operasional</h2>
        <form action="{{ route('admin.settings.update') }}" method="POST" class="space-y-4 text-xs">
            @csrf
            <div>
                <label class="block font-semibold mb-1">Batas Kedaluwarsa Invoice (Menit)</label>
                <input type="number" name="invoice_expiry_minutes" value="{{ $settings['invoice_expiry_minutes'] ?? 60 }}" required class="w-full px-3 py-2 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)]">
            </div>
            <div>
                <label class="block font-semibold mb-1">Ambang Peringatan Saldo Supplier (Rp)</label>
                <input type="number" name="low_balance_threshold" value="{{ $settings['low_balance_threshold'] ?? 500000 }}" required class="w-full px-3 py-2 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)]">
            </div>
            <div>
                <label class="block font-semibold mb-1">Template WA: Invoice Dibuat</label>
                <textarea name="wa_template_created" rows="2" class="w-full px-3 py-2 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)]">{{ $settings['wa_template_created'] ?? '' }}</textarea>
            </div>
            <div>
                <label class="block font-semibold mb-1">Template WA: Pembayaran Diterima</label>
                <textarea name="wa_template_paid" rows="2" class="w-full px-3 py-2 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)]">{{ $settings['wa_template_paid'] ?? '' }}</textarea>
            </div>
            <div>
                <label class="block font-semibold mb-1">Template WA: Transaksi Sukses</label>
                <textarea name="wa_template_success" rows="2" class="w-full px-3 py-2 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)]">{{ $settings['wa_template_success'] ?? '' }}</textarea>
            </div>
            <div>
                <label class="block font-semibold mb-1">Template WA: Transaksi Gagal</label>
                <textarea name="wa_template_failed" rows="2" class="w-full px-3 py-2 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)]">{{ $settings['wa_template_failed'] ?? '' }}</textarea>
            </div>
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-yellow-400 text-zinc-950 font-extrabold cursor-pointer">Simpan Pengaturan</button>
        </form>
    </div>

    <div class="lg:col-span-6 surface-card rounded-2xl p-5">
        <h2 class="font-bold text-base mb-4">Audit Log Aktivitas Admin</h2>
        <div class="space-y-2 max-h-[540px] overflow-y-auto text-xs">
            @forelse($auditLogs as $log)
                <div class="elevated-card rounded-xl p-3">
                    <div class="flex justify-between font-semibold">
                        <span class="text-amber-700 dark:text-yellow-400">{{ $log->action }}</span>
                        <span class="text-[var(--text-muted)]">{{ $log->created_at?->format('d M H:i') }}</span>
                    </div>
                    <div class="mt-0.5">{{ $log->subject }} — Oleh: {{ $log->user?->name ?? 'System' }}</div>
                    @if($log->old_value || $log->new_value)
                        <div class="text-[11px] text-[var(--text-muted)] mt-1">
                            {{ $log->old_value ?? '-' }} &rarr; {{ $log->new_value ?? '-' }}
                        </div>
                    @endif
                </div>
            @empty
                <p class="text-[var(--text-muted)]">Belum ada aktivitas admin tercatat.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
