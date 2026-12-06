@extends('layouts.app')

@section('title', 'Deposit Saldo — Dantzy Store')

@section('content')
<div class="max-w-5xl mx-auto px-3 sm:px-6 pt-6 space-y-6">
    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-700 dark:text-emerald-400 text-sm font-semibold">
            {{ session('success') }}
        </div>
    @endif
    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-500/15 border border-rose-500/30 text-rose-700 dark:text-rose-400 text-sm">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-6 surface-card rounded-2xl p-5 sm:p-6 space-y-4">
            <div>
                <a href="{{ route('member.dashboard') }}" class="text-xs font-semibold text-amber-700 dark:text-yellow-400 hover:underline">&larr; Kembali ke Akun Saya</a>
                <h1 class="text-xl font-extrabold mt-2">Deposit Saldo Akun</h1>
                <p class="text-xs text-[var(--text-muted)] mt-1">Saldo saat ini: <strong class="text-amber-700 dark:text-yellow-400">Rp {{ number_format($user->balance, 0, ',', '.') }}</strong></p>
            </div>

            <form action="{{ route('member.deposit.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold mb-2">Nominal Cepat</label>
                    <div class="grid grid-cols-3 gap-2 mb-3">
                        @foreach([50000, 100000, 250000, 500000, 1000000, 2000000] as $preset)
                            <button type="button" data-preset="{{ $preset }}" onclick="selectDepositPreset({{ $preset }}, this)" class="deposit-preset py-2 rounded-xl elevated-card hover:border-amber-500 dark:hover:border-yellow-400 active:scale-95 text-xs font-bold cursor-pointer transition {{ $preset === 100000 ? 'border-amber-500 bg-amber-100 text-amber-950 dark:border-yellow-400 dark:bg-yellow-400/15 dark:text-yellow-400 ring-2 ring-amber-500 dark:ring-yellow-400' : '' }}">
                                Rp {{ number_format($preset, 0, ',', '.') }}
                            </button>
                        @endforeach
                    </div>
                    <label for="deposit-amount" class="block text-xs font-semibold mb-1.5">Atau Masukkan Nominal (Rp)</label>
                    <input type="number" id="deposit-amount" name="amount" min="10000" max="10000000" step="1000" value="{{ old('amount', 100000) }}" required class="w-full px-3.5 py-2.5 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-sm font-bold">
                </div>

                <div>
                    <label for="method" class="block text-xs font-semibold mb-1.5">Metode Deposit</label>
                    <select id="method" name="method" class="w-full px-3.5 py-2.5 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-sm">
                        <option value="QRIS">QRIS Instan (Tanpa Biaya)</option>
                        <option value="BCAVA">BCA Virtual Account</option>
                        <option value="DANA">DANA</option>
                        <option value="OVO">OVO</option>
                        <option value="GOPAY">GoPay</option>
                    </select>
                </div>

                <button type="submit" class="w-full py-3 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-zinc-950 font-extrabold text-sm cursor-pointer transition">
                    Top Up Saldo Sekarang
                </button>
            </form>
        </div>

        <div class="lg:col-span-6 surface-card rounded-2xl p-5 sm:p-6">
            <h2 class="font-bold text-base mb-4">Riwayat Mutasi Saldo</h2>
            <div class="space-y-2.5 max-h-[420px] overflow-y-auto">
                @forelse($mutations as $mut)
                    <div class="elevated-card rounded-xl p-3 text-xs space-y-1">
                        <div class="flex justify-between font-bold">
                            <span class="uppercase">{{ $mut->type }} &bull; <span class="font-mono font-normal">{{ $mut->reference }}</span></span>
                            <span class="{{ $mut->amount >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400' }}">
                                {{ $mut->amount >= 0 ? '+' : '' }}Rp {{ number_format($mut->amount, 0, ',', '.') }}
                            </span>
                        </div>
                        <p class="text-[var(--text-muted)]">{{ $mut->description }}</p>
                        <div class="text-[11px] text-[var(--text-muted)]">
                            Saldo akhir: Rp {{ number_format($mut->balance_after, 0, ',', '.') }} &bull; {{ $mut->created_at?->format('d M Y H:i') }}
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-[var(--text-muted)]">Belum ada riwayat deposit atau pemakaian saldo.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function selectDepositPreset(amount, btn) {
        document.getElementById('deposit-amount').value = amount;
        document.querySelectorAll('.deposit-preset').forEach(el => {
            el.classList.remove('border-amber-500', 'bg-amber-100', 'text-amber-950', 'dark:border-yellow-400', 'dark:bg-yellow-400/15', 'dark:text-yellow-400', 'ring-2', 'ring-amber-500', 'dark:ring-yellow-400');
        });
        btn.classList.add('border-amber-500', 'bg-amber-100', 'text-amber-950', 'dark:border-yellow-400', 'dark:bg-yellow-400/15', 'dark:text-yellow-400', 'ring-2', 'ring-amber-500', 'dark:ring-yellow-400');
    }
</script>
@endpush
