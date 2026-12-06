@extends('layouts.app')

@section('title', 'Masuk Akun Pembeli — Dantzy Store')

@section('content')
<div class="max-w-md mx-auto px-4 pt-10">
    <div class="surface-card rounded-2xl p-6 sm:p-8 space-y-5">
        <div>
            <h1 class="text-xl font-extrabold">Masuk Akun Pembeli</h1>
            <p class="text-xs text-[var(--text-muted)] mt-1">Nikmati harga khusus Reseller/VIP, riwayat pesanan, dan bayar instan pakai Saldo.</p>
        </div>

        @if($errors->any())
            <div class="p-3 rounded-xl bg-rose-500/15 border border-rose-500/30 text-rose-700 dark:text-rose-400 text-xs">{{ $errors->first() }}</div>
        @endif

        <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-xs font-semibold mb-1.5">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required class="w-full px-3.5 py-2.5 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-sm">
            </div>
            <div>
                <label for="password" class="block text-xs font-semibold mb-1.5">Kata Sandi</label>
                <input type="password" id="password" name="password" placeholder="••••••••" required class="w-full px-3.5 py-2.5 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-sm">
            </div>
            <label class="inline-flex items-center gap-2 text-xs text-[var(--text-muted)]">
                <input type="checkbox" name="remember" class="accent-yellow-400"> Ingat saya
            </label>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-zinc-950 font-extrabold text-sm cursor-pointer transition">
                Masuk
            </button>
        </form>

        <div class="text-center text-xs text-[var(--text-muted)]">
            Belum punya akun? <a href="{{ route('register') }}" class="font-bold text-amber-700 dark:text-yellow-400 hover:underline">Daftar sekarang</a>
        </div>

        <div class="elevated-card rounded-xl p-3 text-xs text-[var(--text-muted)] space-y-1">
            <div class="font-bold text-amber-700 dark:text-yellow-400">Akun Member Reseller Siap Pakai:</div>
            <div>Email: <code>member@dantzystore.test</code> &bull; Sandi: <code>password</code></div>
        </div>
    </div>
</div>
@endsection
