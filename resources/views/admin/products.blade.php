@extends('layouts.admin')

@section('title', 'Produk & Margin — Dantzy Admin')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-extrabold tracking-tight">Produk &amp; Pengaturan Margin</h1>
        <p class="text-xs text-[var(--text-muted)]">Harga jual otomatis dihitung: Modal + Margin % (dibulatkan ke atas kelipatan Rp100).</p>
    </div>
    <form action="{{ route('admin.products.sync') }}" method="POST">
        @csrf
        <button type="submit" class="px-4 py-2 rounded-xl bg-yellow-400 text-zinc-950 font-bold text-xs cursor-pointer">Sinkron Supplier</button>
    </form>
</div>

<!-- Bulk Margin Form -->
<div class="surface-card rounded-2xl p-5">
    <h2 class="font-bold text-sm mb-3">Ubah Margin Secara Massal</h2>
    <form action="{{ route('admin.products.bulk-margin') }}" method="POST" class="flex flex-wrap items-end gap-3">
        @csrf
        <div>
            <label class="block text-xs text-[var(--text-muted)] mb-1">Filter Game</label>
            <select name="game_id" class="px-3 py-2 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-xs">
                <option value="">Semua Game</option>
                @foreach($games as $g)
                    <option value="{{ $g->id }}">{{ $g->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs text-[var(--text-muted)] mb-1">Margin Baru (%)</label>
            <input type="number" step="0.1" min="0" max="100" name="margin_percent" required placeholder="6.5" class="w-28 px-3 py-2 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-xs">
        </div>
        <button type="submit" class="px-4 py-2 rounded-xl bg-yellow-400 text-zinc-950 font-bold text-xs cursor-pointer">Terapkan Massal</button>
    </form>
</div>

<!-- Products Table -->
<div class="surface-card rounded-2xl p-5">
    <div class="flex items-center justify-between gap-3 mb-4">
        <h2 class="font-bold text-base">Daftar Produk ({{ $products->count() }})</h2>
        <form method="GET" class="flex items-center gap-2">
            <select name="game_id" onchange="this.form.submit()" class="px-3 py-1.5 rounded-lg bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-xs">
                <option value="">Semua Game</option>
                @foreach($games as $g)
                    <option value="{{ $g->id }}" {{ $selectedGameId == $g->id ? 'selected' : '' }}>{{ $g->name }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs sm:text-sm">
            <thead class="text-[var(--text-muted)] border-b border-[var(--border-subtle)]">
                <tr>
                    <th class="py-2 pr-3">Game &amp; SKU</th>
                    <th class="py-2 pr-3">Produk</th>
                    <th class="py-2 pr-3">Modal</th>
                    <th class="py-2 pr-3">Margin (%)</th>
                    <th class="py-2 pr-3">Harga Jual</th>
                    <th class="py-2 pr-3">Aktif</th>
                    <th class="py-2">Simpan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[var(--border-subtle)]">
                @foreach($products as $product)
                    <tr>
                        <td class="py-2.5 pr-3">
                            <div class="font-semibold text-xs">{{ $product->game?->name }}</div>
                            <div class="font-mono text-[11px] text-[var(--text-muted)]">{{ $product->supplier_sku }}</div>
                        </td>
                        <td class="py-2.5 pr-3 font-medium">{{ $product->name }}</td>
                        <td class="py-2.5 pr-3">Rp {{ number_format($product->cost_price, 0, ',', '.') }}</td>
                        <form action="{{ route('admin.products.update', $product) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <td class="py-2.5 pr-3">
                                <input type="number" step="0.1" name="margin_percent" value="{{ $product->margin_percent }}" class="w-20 px-2 py-1 rounded-lg bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-xs">
                            </td>
                            <td class="py-2.5 pr-3 font-bold text-amber-700 dark:text-yellow-400">Rp {{ number_format($product->sell_price, 0, ',', '.') }}</td>
                            <td class="py-2.5 pr-3">
                                <input type="checkbox" name="is_active" value="1" {{ $product->is_active ? 'checked' : '' }} class="accent-yellow-400">
                            </td>
                            <td class="py-2.5">
                                <button type="submit" class="px-3 py-1 rounded-lg bg-amber-100 text-amber-800 dark:bg-yellow-400/15 dark:text-yellow-400 hover:bg-yellow-400 hover:text-zinc-950 font-bold text-xs cursor-pointer transition">Simpan</button>
                            </td>
                        </form>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
