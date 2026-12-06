@extends('layouts.app')

@section('title', 'Daftar Akun Pembeli — Dantzy Store')

@section('content')
<div class="max-w-md mx-auto px-4 pt-10">
    <div class="surface-card rounded-2xl p-6 sm:p-8 space-y-5">
        <div>
            <h1 class="text-xl font-extrabold">Daftar Akun Baru</h1>
            <p class="text-xs text-[var(--text-muted)] mt-1">Buat akun gratis untuk menyimpan riwayat transaksi dan mengisi saldo dompet.</p>
        </div>

        @if($errors->any())
            <div class="p-3 rounded-xl bg-rose-500/15 border border-rose-500/30 text-rose-700 dark:text-rose-400 text-xs">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('register.post') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="name" class="block text-xs font-semibold mb-1.5">Nama Lengkap</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" required class="w-full px-3.5 py-2.5 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-sm">
            </div>
            <div>
                <label for="email" class="block text-xs font-semibold mb-1.5">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required class="w-full px-3.5 py-2.5 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-sm">
            </div>
            <div>
                <label for="password" class="block text-xs font-semibold mb-1.5">Kata Sandi</label>
                <input type="password" id="password" name="password" required class="w-full px-3.5 py-2.5 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-sm">
            </div>
            <div>
                <label for="password_confirmation" class="block text-xs font-semibold mb-1.5">Ulangi Kata Sandi</label>
                <input type="password" id="password_confirmation" name="password_confirmation" required class="w-full px-3.5 py-2.5 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-sm">
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-zinc-950 font-extrabold text-sm cursor-pointer transition">
                Daftar Sekarang
            </button>
        </form>

        <div class="text-center text-xs text-[var(--text-muted)]">
            Sudah punya akun? <a href="{{ route('login') }}" class="font-bold text-amber-700 dark:text-yellow-400 hover:underline">Masuk di sini</a>
        </div>
    </div>
</div>
@endsection
