@extends('layouts.admin')

@section('title', 'CMS & Metode Bayar — Dantzy Admin')

@section('content')
<h1 class="text-2xl font-extrabold tracking-tight">CMS Banner &amp; Metode Pembayaran</h1>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Banners -->
    <div class="surface-card rounded-2xl p-5 space-y-4">
        <h2 class="font-bold text-base">Banner Beranda &amp; Pop-up Pengumuman</h2>
        <form action="{{ route('admin.cms.banners.store') }}" method="POST" class="space-y-3 elevated-card p-4 rounded-xl">
            @csrf
            <input type="text" name="title" placeholder="Judul Banner / Pengumuman" required class="w-full px-3 py-2 rounded-lg bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-xs">
            <input type="text" name="subtitle" placeholder="Keterangan singkat" class="w-full px-3 py-2 rounded-lg bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-xs">
            <label class="inline-flex items-center gap-2 text-xs">
                <input type="checkbox" name="is_popup" value="1" class="accent-yellow-400"> Tampilkan sebagai Pop-up Pengumuman
            </label>
            <button type="submit" class="block px-4 py-2 rounded-lg bg-yellow-400 text-zinc-950 font-bold text-xs cursor-pointer">Tambah Banner</button>
        </form>

        <div class="space-y-2">
            @foreach($banners as $b)
                <div class="elevated-card rounded-xl p-3 flex items-center justify-between gap-3 text-xs">
                    <div>
                        <div class="font-bold">{{ $b->title }} {!! $b->is_popup ? '<span class="text-amber-700 dark:text-yellow-400">(Pop-up)</span>' : '' !!}</div>
                        <div class="text-[var(--text-muted)]">{{ $b->subtitle }}</div>
                    </div>
                    <form action="{{ route('admin.cms.banners.toggle', $b) }}" method="POST">
                        @csrf
                        <button type="submit" class="px-3 py-1 rounded-lg font-bold cursor-pointer {{ $b->is_active ? 'bg-emerald-500/20 text-emerald-700 dark:text-emerald-400' : 'bg-slate-200 text-slate-700 dark:bg-zinc-700 dark:text-zinc-300' }}">
                            {{ $b->is_active ? 'Aktif' : 'Nonaktif' }}
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Payment Methods -->
    <div class="surface-card rounded-2xl p-5 space-y-3">
        <h2 class="font-bold text-base">Metode Pembayaran Aktif</h2>
        <div class="space-y-2">
            @foreach($paymentMethods as $pm)
                <div class="elevated-card rounded-xl p-3 flex items-center justify-between gap-3 text-xs">
                    <div>
                        <div class="font-bold">{{ $pm->name }}</div>
                        <div class="text-[var(--text-muted)]">Biaya: Rp {{ number_format($pm->fee_flat, 0, ',', '.') }} + {{ $pm->fee_percent }}%</div>
                    </div>
                    <form action="{{ route('admin.cms.payment-methods.toggle', $pm) }}" method="POST">
                        @csrf
                        <button type="submit" class="px-3 py-1 rounded-lg font-bold cursor-pointer {{ $pm->is_active ? 'bg-emerald-500/20 text-emerald-700 dark:text-emerald-400' : 'bg-slate-200 text-slate-700 dark:bg-zinc-700 dark:text-zinc-300' }}">
                            {{ $pm->is_active ? 'Aktif' : 'Nonaktif' }}
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
