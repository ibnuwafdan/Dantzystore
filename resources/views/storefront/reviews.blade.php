@extends('layouts.app')

@section('title', 'Ulasan Pembeli — Dantzy Store')

@section('content')
<div class="max-w-6xl mx-auto px-3 sm:px-6 pt-6 space-y-6">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-8 space-y-4">
            <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight">Ulasan Pembeli</h1>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach($reviews as $rev)
                    <div class="surface-card rounded-2xl p-4 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-sm">{{ $rev->reviewer_name }}</span>
                            <span class="text-xs font-bold text-amber-600 dark:text-yellow-400">{{ str_repeat('★', $rev->rating) }}{{ str_repeat('☆', 5 - $rev->rating) }}</span>
                        </div>
                        <span class="inline-block text-[11px] font-semibold px-2 py-0.5 rounded bg-amber-100 text-amber-800 dark:bg-yellow-400/10 dark:text-yellow-400">{{ $rev->game?->name }}</span>
                        <p class="text-xs sm:text-sm text-[var(--text-muted)] leading-relaxed">{{ $rev->comment }}</p>
                    </div>
                @endforeach
            </div>
            {{ $reviews->links() }}
        </div>

        <div class="lg:col-span-4">
            <div class="surface-card rounded-2xl p-5 space-y-4">
                <h2 class="font-bold text-base">Tulis Ulasan</h2>
                @if(session('success'))
                    <div class="p-3 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-700 dark:text-emerald-400 text-xs">{{ session('success') }}</div>
                @endif
                @if($errors->any())
                    <div class="p-3 rounded-xl bg-rose-500/15 border border-rose-500/30 text-rose-700 dark:text-rose-400 text-xs">{{ $errors->first() }}</div>
                @endif
                <form action="{{ route('reviews.store') }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold mb-1">Nomor Invoice (Status Sukses)</label>
                        <input type="text" name="invoice_no" required placeholder="INV..." class="w-full px-3 py-2 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-xs font-mono uppercase">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Nama Anda</label>
                        <input type="text" name="reviewer_name" required class="w-full px-3 py-2 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Rating</label>
                        <select name="rating" class="w-full px-3 py-2 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-xs">
                            <option value="5">5 - Sangat Puas</option>
                            <option value="4">4 - Puas</option>
                            <option value="3">3 - Cukup</option>
                            <option value="2">2 - Kurang</option>
                            <option value="1">1 - Buruk</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Komentar</label>
                        <textarea name="comment" rows="3" required class="w-full px-3 py-2 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-xs"></textarea>
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-yellow-400 text-zinc-950 font-extrabold text-xs cursor-pointer">Kirim Ulasan</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
