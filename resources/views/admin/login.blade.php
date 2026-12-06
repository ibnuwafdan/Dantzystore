@extends('layouts.app')

@section('title', 'Login Admin — Dantzy Store')

@section('content')
<div class="max-w-md mx-auto px-4 pt-12">
    <div class="surface-card rounded-2xl p-6 sm:p-8 space-y-5">
        <div>
            <h1 class="text-xl font-extrabold">Masuk Dashboard Admin</h1>
            <p class="text-xs text-[var(--text-muted)] mt-1">Gunakan akun Super Admin atau Operator.</p>
        </div>

        @if($errors->any())
            <div class="p-3 rounded-xl bg-rose-500/15 border border-rose-500/30 text-rose-700 dark:text-rose-400 text-xs">{{ $errors->first() }}</div>
        @endif

        <form action="{{ route('admin.login.post') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold mb-1.5">Email</label>
                <input type="email" name="email" value="{{ old('email', 'admin@dantzystore.test') }}" required class="w-full px-3.5 py-2.5 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1.5">Kata Sandi</label>
                <input type="password" name="password" required placeholder="••••••••" class="w-full px-3.5 py-2.5 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-sm">
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-zinc-950 font-extrabold text-sm cursor-pointer">
                Masuk
            </button>
        </form>

        @if(config('topup.is_demo'))
            <div class="elevated-card rounded-xl p-3 text-xs text-[var(--text-muted)] space-y-1">
                <div class="font-bold text-amber-700 dark:text-yellow-400">Kredensial Demo:</div>
                <div>Admin: <code>admin@dantzystore.test</code> / <code>password</code></div>
                <div>Operator: <code>operator@dantzystore.test</code> / <code>password</code></div>
            </div>
        @endif
    </div>
</div>
@endsection
