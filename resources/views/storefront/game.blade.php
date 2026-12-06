@extends('layouts.app')

@section('title', "Top Up {$game->name} — Dantzy Store")

@section('content')
<div class="max-w-7xl mx-auto px-3 sm:px-6 pt-6">
    <!-- Game Header Banner -->
    <div class="surface-card rounded-2xl p-4 sm:p-6 mb-6 flex flex-col sm:flex-row items-start sm:items-center gap-4">
        <img src="{{ $game->image }}" alt="{{ $game->name }}" class="w-24 h-28 sm:w-28 sm:h-32 object-cover object-top rounded-xl border border-[var(--border-subtle)] shrink-0">
        <div class="flex-1">
            <div class="flex flex-wrap items-center gap-2 mb-1">
                <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-yellow-400 text-zinc-950">{{ $game->category }}</span>
                <span class="text-xs text-[var(--text-muted)]">{{ $game->publisher }}</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight">{{ $game->name }}</h1>
            <p class="text-xs sm:text-sm text-[var(--text-muted)] mt-1">
                Proses otomatis 24 jam. Masukkan ID akun, pilih nominal, bayar, dan item langsung masuk.
            </p>
        </div>
    </div>

    @if($errors->any())
        <div class="mb-6 rounded-xl bg-rose-500/15 border border-rose-500/30 p-4 text-sm text-rose-700 dark:text-rose-300">
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('checkout') }}" method="POST" id="checkout-form" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        @csrf
        <input type="hidden" name="game_id" value="{{ $game->id }}">

        <!-- Left Column: 4 Numbered Steps -->
        <div class="lg:col-span-8 space-y-6">
            <!-- Step 1: ID Akun & Nickname Check -->
            <section class="surface-card rounded-2xl p-4 sm:p-6">
                <div class="flex items-center gap-3 mb-4">
                    <span class="w-8 h-8 rounded-lg bg-yellow-400 text-zinc-950 font-extrabold text-sm flex items-center justify-center shrink-0">1</span>
                    <div>
                        <h2 class="font-bold text-base">Masukkan ID Akun</h2>
                        <p class="text-xs text-[var(--text-muted)]">Nickname akan dicek otomatis setelah Anda selesai mengetik.</p>
                    </div>
                </div>

                @php
                    $cfg = $game->input_config ?? [];
                    $idLabel = $cfg['id_label'] ?? 'User ID';
                    $zoneLabel = $cfg['zone_label'] ?? 'Zone ID';
                    $zoneOptions = $cfg['zone_options'] ?? null;
                @endphp

                <div class="grid grid-cols-1 {{ $game->input_fields === 'id_zone' ? 'sm:grid-cols-2' : '' }} gap-3">
                    <div>
                        <label for="target_id" class="block text-xs font-semibold mb-1.5">{{ $idLabel }}</label>
                        <input
                            type="text"
                            id="target_id"
                            name="target_id"
                            value="{{ old('target_id') }}"
                            placeholder="{{ $cfg['id_placeholder'] ?? 'Masukkan ID' }}"
                            required
                            class="w-full px-3.5 py-2.5 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-sm focus:outline-none focus:border-yellow-400"
                        >
                    </div>

                    @if($game->input_fields === 'id_zone')
                        <div>
                            <label for="target_zone" class="block text-xs font-semibold mb-1.5">{{ $zoneLabel }}</label>
                            @if($zoneOptions)
                                <select id="target_zone" name="target_zone" required class="w-full px-3.5 py-2.5 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-sm focus:outline-none focus:border-yellow-400">
                                    <option value="">Pilih {{ $zoneLabel }}</option>
                                    @foreach($zoneOptions as $opt)
                                        <option value="{{ $opt }}" {{ old('target_zone') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input
                                    type="text"
                                    id="target_zone"
                                    name="target_zone"
                                    value="{{ old('target_zone') }}"
                                    placeholder="{{ $cfg['zone_placeholder'] ?? 'Masukkan Zone' }}"
                                    required
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-sm focus:outline-none focus:border-yellow-400"
                                >
                            @endif
                        </div>
                    @endif
                </div>

                <!-- Nickname Feedback Box -->
                <div id="nickname-status" class="mt-3 text-xs hidden rounded-lg px-3 py-2 border"></div>
                <p class="mt-2 text-[11px] text-[var(--text-muted)]">
                    Masukkan ID akun Anda dengan benar (contoh: <code class="font-semibold text-amber-700 dark:text-yellow-400">12345678</code>) untuk verifikasi nickname otomatis sebelum checkout.
                </p>
            </section>

            <!-- Step 2: Nominal -->
            <section class="surface-card rounded-2xl p-4 sm:p-6">
                <div class="flex items-center gap-3 mb-4">
                    <span class="w-8 h-8 rounded-lg bg-yellow-400 text-zinc-950 font-extrabold text-sm flex items-center justify-center shrink-0">2</span>
                    <div>
                        <h2 class="font-bold text-base">Pilih Nominal Top Up</h2>
                        <p class="text-xs text-[var(--text-muted)]">Harga sudah termasuk pajak dan diperbarui otomatis.</p>
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    @foreach($game->activeProducts as $idx => $product)
                        @php $effectivePrice = $product->priceForUser($user ?? null); @endphp
                        <label class="cursor-pointer block">
                            <input
                                type="radio"
                                name="product_id"
                                value="{{ $product->id }}"
                                data-name="{{ $product->name }}"
                                data-price="{{ $effectivePrice }}"
                                class="peer sr-only product-radio"
                                {{ old('product_id') == $product->id || ($idx === 0 && !old('product_id')) ? 'checked' : '' }}
                            >
                            <div class="selectable-card relative p-3.5 rounded-xl elevated-card hover:border-amber-500 dark:hover:border-yellow-400 active:scale-[0.98] transition h-full flex flex-col justify-between">
                                <span class="selected-check opacity-0 scale-75 transition absolute -top-2 -right-2 w-5 h-5 rounded-full bg-amber-500 dark:bg-yellow-400 text-zinc-950 flex items-center justify-center shadow-sm" aria-hidden="true">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                                </span>
                                <div class="flex items-start justify-between gap-2">
                                    <span class="text-xs sm:text-sm font-bold leading-snug">{{ $product->name }}</span>
                                    <svg class="w-4 h-4 shrink-0 text-amber-500 dark:text-yellow-400 mt-0.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                        <path d="M6 3h12l4 6-10 12L2 9l4-6z"/>
                                    </svg>
                                </div>
                                <div class="mt-2">
                                    @if($effectivePrice < $product->sell_price)
                                        <span class="block text-[11px] line-through text-[var(--text-muted)]">Rp {{ number_format($product->sell_price, 0, ',', '.') }}</span>
                                    @endif
                                    <span class="text-sm font-extrabold text-amber-700 dark:text-yellow-400">
                                        Rp {{ number_format($effectivePrice, 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>
                        </label>
                    @endforeach
                </div>
            </section>

            <!-- Step 3: Metode Pembayaran -->
            <section class="surface-card rounded-2xl p-4 sm:p-6">
                <div class="flex items-center gap-3 mb-4">
                    <span class="w-8 h-8 rounded-lg bg-yellow-400 text-zinc-950 font-extrabold text-sm flex items-center justify-center shrink-0">3</span>
                    <div>
                        <h2 class="font-bold text-base">Pilih Metode Pembayaran</h2>
                        <p class="text-xs text-[var(--text-muted)]">Verifikasi pembayaran instan 24 jam otomatis.</p>
                    </div>
                </div>

                @php
                    $groupLabels = [
                        'saldo' => 'Saldo Akun Member',
                        'qris' => 'QRIS',
                        'ewallet' => 'E-Wallet',
                        'va' => 'Virtual Account',
                        'minimarket' => 'Gerai Retail',
                    ];
                    $firstMethod = true;
                @endphp

                <div class="space-y-4">
                    @guest
                        <div class="elevated-card rounded-xl p-3 flex items-center justify-between gap-3 text-xs">
                            <span class="text-[var(--text-muted)]">Punya akun member? Masuk untuk bayar instan pakai <strong>Saldo Akun</strong> &amp; harga lebih murah.</span>
                            <a href="{{ route('login') }}" class="px-3 py-1.5 rounded-lg bg-yellow-400 text-zinc-950 font-bold shrink-0">Masuk</a>
                        </div>
                    @endguest
                    @foreach($paymentMethods as $group => $methods)
                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-[var(--text-muted)] mb-2">{{ $groupLabels[$group] ?? strtoupper($group) }}</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                @foreach($methods as $method)
                                    <label class="cursor-pointer block">
                                        <input
                                            type="radio"
                                            name="payment_method"
                                            value="{{ $method->code }}"
                                            data-name="{{ $method->name }}"
                                            data-fee-flat="{{ $method->fee_flat }}"
                                            data-fee-percent="{{ $method->fee_percent }}"
                                            class="peer sr-only method-radio"
                                            {{ old('payment_method') === $method->code || ($firstMethod && !old('payment_method')) ? 'checked' : '' }}
                                        >
                                        @php $firstMethod = false; @endphp
                                        <div class="selectable-card relative p-3 rounded-xl elevated-card hover:border-amber-500 dark:hover:border-yellow-400 active:scale-[0.99] transition flex items-center justify-between gap-2">
                                            <span class="selected-check opacity-0 scale-75 transition absolute -top-2 -right-2 w-5 h-5 rounded-full bg-amber-500 dark:bg-yellow-400 text-zinc-950 flex items-center justify-center shadow-sm" aria-hidden="true">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                                            </span>
                                            <div>
                                                <span class="text-xs sm:text-sm font-semibold block">{{ $method->name }}</span>
                                                @if($method->code === 'SALDO' && isset($user))
                                                    <span class="text-[11px] text-emerald-700 dark:text-emerald-400 font-semibold">Tersedia: Rp {{ number_format($user->balance, 0, ',', '.') }}</span>
                                                @endif
                                            </div>
                                            <span class="text-xs font-bold text-amber-700 dark:text-yellow-400 shrink-0 method-fee-preview" data-code="{{ $method->code }}">-</span>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            <!-- Step 4: Kontak & Promo -->
            <section class="surface-card rounded-2xl p-4 sm:p-6">
                <div class="flex items-center gap-3 mb-4">
                    <span class="w-8 h-8 rounded-lg bg-yellow-400 text-zinc-950 font-extrabold text-sm flex items-center justify-center shrink-0">4</span>
                    <div>
                        <h2 class="font-bold text-base">Konfirmasi &amp; Kontak WhatsApp</h2>
                        <p class="text-xs text-[var(--text-muted)]">Struk dan notifikasi status transaksi dikirim ke nomor ini.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="buyer_whatsapp" class="block text-xs font-semibold mb-1.5">Nomor WhatsApp</label>
                        <input
                            type="tel"
                            id="buyer_whatsapp"
                            name="buyer_whatsapp"
                            value="{{ old('buyer_whatsapp') }}"
                            placeholder="Contoh: 081234567890"
                            required
                            class="w-full px-3.5 py-2.5 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-sm focus:outline-none focus:border-yellow-400"
                        >
                    </div>

                    <div>
                        <label for="promo_code" class="block text-xs font-semibold mb-1.5">Kode Promo (Opsional)</label>
                        <div class="flex gap-2">
                            <input
                                type="text"
                                id="promo_code"
                                name="promo_code"
                                value="{{ old('promo_code') }}"
                                placeholder="DANTZY10 / HEMAT5K"
                                class="flex-1 px-3.5 py-2.5 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-sm uppercase focus:outline-none focus:border-yellow-400"
                            >
                            <button type="button" id="apply-promo-btn" class="px-4 py-2.5 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] hover:border-yellow-400 text-xs font-bold cursor-pointer">
                                Terapkan
                            </button>
                        </div>
                        <p id="promo-feedback" class="text-[11px] mt-1.5 hidden"></p>
                    </div>
                </div>
            </section>
        </div>

        <!-- Right Column: Sticky Ringkasan Total -->
        <div class="lg:col-span-4">
            <div class="surface-card rounded-2xl p-5 sticky top-28 space-y-4">
                <h2 class="font-extrabold text-base border-b border-[var(--border-subtle)] pb-3">Ringkasan Pesanan</h2>

                <div class="space-y-2.5 text-sm">
                    <div class="flex justify-between gap-2">
                        <span class="text-[var(--text-muted)]">Game</span>
                        <span class="font-semibold text-right">{{ $game->name }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-[var(--text-muted)]">Nickname</span>
                        <span id="summary-nickname" class="font-semibold text-right text-[var(--text-muted)]">Menunggu ID...</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-[var(--text-muted)]">Item</span>
                        <span id="summary-product" class="font-semibold text-right">-</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-[var(--text-muted)]">Metode Bayar</span>
                        <span id="summary-method" class="font-semibold text-right">-</span>
                    </div>
                </div>

                <div class="border-t border-[var(--border-subtle)] pt-3 space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-[var(--text-muted)]">Harga Item</span>
                        <span id="summary-price" class="font-semibold">Rp 0</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-[var(--text-muted)]">Diskon Promo</span>
                        <span id="summary-discount" class="font-semibold text-emerald-700 dark:text-emerald-400">- Rp 0</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-[var(--text-muted)]">Biaya Layanan</span>
                        <span id="summary-fee" class="font-semibold">Rp 0</span>
                    </div>
                    <div class="flex justify-between items-center pt-2 border-t border-[var(--border-subtle)]">
                        <span class="font-bold">Total Pembayaran</span>
                        <span id="summary-total" class="text-lg font-extrabold text-amber-700 dark:text-yellow-400">Rp 0</span>
                    </div>
                </div>

                <button
                    type="submit"
                    id="submit-order-btn"
                    disabled
                    class="w-full py-3 px-4 rounded-xl bg-yellow-400 hover:bg-yellow-300 disabled:bg-slate-200 dark:disabled:bg-zinc-700 disabled:text-slate-400 dark:disabled:text-zinc-400 disabled:cursor-not-allowed text-zinc-950 font-extrabold text-sm transition cursor-pointer"
                >
                    Beli Sekarang
                </button>
                <p id="submit-hint" class="text-[11px] text-center text-[var(--text-muted)]">
                    Tombol aktif otomatis setelah ID akun terverifikasi valid.
                </p>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const csrf = document.querySelector('meta[name="csrf-token"]').content;
        const gameId = {{ $game->id }};
        const needsZone = @json($game->input_fields === 'id_zone');

        const targetIdInput = document.getElementById('target_id');
        const targetZoneInput = document.getElementById('target_zone');
        const nickBox = document.getElementById('nickname-status');
        const summaryNick = document.getElementById('summary-nickname');
        const submitBtn = document.getElementById('submit-order-btn');
        const submitHint = document.getElementById('submit-hint');

        let isAccountValid = false;
        let currentDiscount = 0;
        let debounceTimer = null;

        function fmtRp(n) {
            return 'Rp ' + Math.round(n).toLocaleString('id-ID');
        }

        function updateSummary() {
            const prod = document.querySelector('.product-radio:checked');
            const meth = document.querySelector('.method-radio:checked');
            if (!prod || !meth) return;

            const price = parseInt(prod.dataset.price || '0', 10);
            const afterDiscount = Math.max(0, price - currentDiscount);

            document.querySelectorAll('.method-radio').forEach(r => {
                const flat = parseInt(r.dataset.feeFlat || '0', 10);
                const pct = parseFloat(r.dataset.feePercent || '0');
                const fee = flat + Math.ceil(afterDiscount * (pct / 100));
                const preview = document.querySelector(`.method-fee-preview[data-code="${r.value}"]`);
                if (preview) preview.textContent = fmtRp(afterDiscount + fee);
            });

            const mFlat = parseInt(meth.dataset.feeFlat || '0', 10);
            const mPct = parseFloat(meth.dataset.feePercent || '0');
            const fee = mFlat + Math.ceil(afterDiscount * (mPct / 100));
            const total = afterDiscount + fee;

            document.getElementById('summary-product').textContent = prod.dataset.name;
            document.getElementById('summary-method').textContent = meth.dataset.name;
            document.getElementById('summary-price').textContent = fmtRp(price);
            document.getElementById('summary-discount').textContent = '- ' + fmtRp(currentDiscount);
            document.getElementById('summary-fee').textContent = fmtRp(fee);
            document.getElementById('summary-total').textContent = fmtRp(total);

            submitBtn.disabled = !isAccountValid;
        }

        async function runNicknameCheck() {
            const targetId = targetIdInput.value.trim();
            const targetZone = targetZoneInput ? targetZoneInput.value.trim() : '';

            if (!targetId || (needsZone && !targetZone)) {
                isAccountValid = false;
                nickBox.classList.add('hidden');
                summaryNick.textContent = 'Menunggu ID...';
                summaryNick.className = 'font-semibold text-right text-[var(--text-muted)]';
                updateSummary();
                return;
            }

            nickBox.classList.remove('hidden');
            nickBox.className = 'mt-3 text-xs rounded-lg px-3 py-2 border border-[var(--border-subtle)] bg-[var(--bg-elevated)] text-[var(--text-muted)]';
            nickBox.textContent = 'Mengecek nickname akun...';

            try {
                const res = await fetch('{{ route("api.check-nickname") }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    body: JSON.stringify({ game_id: gameId, target_id: targetId, target_zone: targetZone || null })
                });

                if (res.status === 429) {
                    isAccountValid = false;
                    nickBox.className = 'mt-3 text-xs rounded-lg px-3 py-2 border border-rose-500/30 bg-rose-500/10 text-rose-700 dark:text-rose-400';
                    nickBox.textContent = 'Terlalu banyak permintaan cek nickname. Tunggu sebentar.';
                    updateSummary();
                    return;
                }

                const data = await res.json();
                if (data.valid) {
                    isAccountValid = true;
                    nickBox.className = 'mt-3 text-xs rounded-lg px-3 py-2 border border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 font-semibold';
                    nickBox.textContent = 'Nickname valid: ' + data.nickname;
                    summaryNick.textContent = data.nickname;
                    summaryNick.className = 'font-bold text-right text-emerald-700 dark:text-emerald-400';
                    submitHint.textContent = 'Pastikan nickname sudah sesuai sebelum melanjutkan.';
                } else {
                    isAccountValid = false;
                    nickBox.className = 'mt-3 text-xs rounded-lg px-3 py-2 border border-rose-500/30 bg-rose-500/10 text-rose-700 dark:text-rose-400 font-semibold';
                    nickBox.textContent = data.message || 'ID akun tidak ditemukan.';
                    summaryNick.textContent = 'Tidak valid';
                    summaryNick.className = 'font-semibold text-right text-rose-700 dark:text-rose-400';
                }
            } catch (e) {
                isAccountValid = false;
                nickBox.className = 'mt-3 text-xs rounded-lg px-3 py-2 border border-rose-500/30 bg-rose-500/10 text-rose-700 dark:text-rose-400';
                nickBox.textContent = 'Gagal menghubungi server cek nickname.';
            }
            updateSummary();
        }

        function scheduleCheck() {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(runNicknameCheck, 500);
        }

        targetIdInput?.addEventListener('input', scheduleCheck);
        targetZoneInput?.addEventListener('input', scheduleCheck);
        targetZoneInput?.addEventListener('change', scheduleCheck);

        document.querySelectorAll('.product-radio, .method-radio').forEach(el => {
            el.addEventListener('change', updateSummary);
        });

        document.getElementById('apply-promo-btn')?.addEventListener('click', async () => {
            const code = document.getElementById('promo_code').value.trim();
            const prod = document.querySelector('.product-radio:checked');
            const feedback = document.getElementById('promo-feedback');
            if (!code || !prod) return;

            const res = await fetch('{{ route("api.check-promo") }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ code, product_id: prod.value })
            });
            const data = await res.json();
            feedback.classList.remove('hidden');
            if (data.valid) {
                currentDiscount = data.discount;
                feedback.className = 'text-[11px] mt-1.5 text-emerald-700 dark:text-emerald-400 font-semibold';
            } else {
                currentDiscount = 0;
                feedback.className = 'text-[11px] mt-1.5 text-rose-700 dark:text-rose-400';
            }
            feedback.textContent = data.message;
            updateSummary();
        });

        updateSummary();
        if (targetIdInput.value.trim()) {
            runNicknameCheck();
        }
    })();
</script>
@endpush
