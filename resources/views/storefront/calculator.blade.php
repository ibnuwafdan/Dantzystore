@extends('layouts.app')

@section('title', 'Kalkulator Harga — Dantzy Store')

@section('content')
<div class="max-w-3xl mx-auto px-3 sm:px-6 pt-6">
    <div class="surface-card rounded-2xl p-5 sm:p-6 space-y-5">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight">Kalkulator Estimasi Top Up</h1>
            <p class="text-xs sm:text-sm text-[var(--text-muted)] mt-1">Hitung total biaya termasuk biaya metode pembayaran sebelum checkout.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold mb-1.5">Pilih Game</label>
                <select id="calc-game" class="w-full px-3.5 py-2.5 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-sm">
                    @foreach($games as $g)
                        <option value="{{ $g->id }}">{{ $g->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1.5">Pilih Nominal</label>
                <select id="calc-product" class="w-full px-3.5 py-2.5 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-sm"></select>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold mb-1.5">Metode Pembayaran</label>
                <select id="calc-method" class="w-full px-3.5 py-2.5 rounded-xl bg-[var(--bg-elevated)] border border-[var(--border-subtle)] text-sm">
                    @foreach($paymentMethods as $m)
                        <option value="{{ $m->code }}" data-flat="{{ $m->fee_flat }}" data-pct="{{ $m->fee_percent }}">{{ $m->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="elevated-card rounded-xl p-4 space-y-2 text-sm">
            <div class="flex justify-between"><span class="text-[var(--text-muted)]">Harga Nominal</span><span id="c-price" class="font-semibold">Rp 0</span></div>
            <div class="flex justify-between"><span class="text-[var(--text-muted)]">Biaya Layanan</span><span id="c-fee" class="font-semibold">Rp 0</span></div>
            <div class="flex justify-between pt-2 border-t border-[var(--border-subtle)] font-extrabold text-base">
                <span>Estimasi Total</span>
                <span id="c-total" class="text-amber-700 dark:text-yellow-400">Rp 0</span>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const gamesData = @json($games->mapWithKeys(fn($g) => [$g->id => $g->activeProducts->map(fn($p) => ['id' => $p->id, 'name' => $p->name, 'price' => $p->sell_price])]));
        const gameSel = document.getElementById('calc-game');
        const prodSel = document.getElementById('calc-product');
        const methSel = document.getElementById('calc-method');

        function fmt(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }

        function populateProducts() {
            const list = gamesData[gameSel.value] || [];
            prodSel.innerHTML = list.map(p => `<option value="${p.id}" data-price="${p.price}">${p.name} — ${fmt(p.price)}</option>`).join('');
            calc();
        }

        function calc() {
            const optP = prodSel.options[prodSel.selectedIndex];
            const optM = methSel.options[methSel.selectedIndex];
            const price = optP ? parseInt(optP.dataset.price || '0', 10) : 0;
            const flat = optM ? parseInt(optM.dataset.flat || '0', 10) : 0;
            const pct = optM ? parseFloat(optM.dataset.pct || '0') : 0;
            const fee = flat + Math.ceil(price * (pct / 100));
            document.getElementById('c-price').textContent = fmt(price);
            document.getElementById('c-fee').textContent = fmt(fee);
            document.getElementById('c-total').textContent = fmt(price + fee);
        }

        gameSel.addEventListener('change', populateProducts);
        prodSel.addEventListener('change', calc);
        methSel.addEventListener('change', calc);
        populateProducts();
    })();
</script>
@endpush
