@extends('layouts.app')

@section('title', match($page) {
    'kontak' => 'Hubungi Kami — Dantzy Store',
    'syarat-ketentuan' => 'Syarat & Ketentuan — Dantzy Store',
    default => 'Kebijakan Privasi — Dantzy Store',
})

@section('content')
<div class="max-w-4xl mx-auto px-3 sm:px-6 pt-6">
    <div class="surface-card rounded-2xl p-6 sm:p-8 space-y-4">
        @if($page === 'kontak')
            <h1 class="text-2xl font-extrabold">Hubungi Kami</h1>
            <p class="text-sm text-[var(--text-muted)] leading-relaxed">
                Tim layanan pelanggan Dantzy Store siap membantu kendala transaksi Anda selama 24 jam penuh setiap hari.
            </p>
            <div class="elevated-card rounded-xl p-4 text-sm space-y-2">
                <div><strong>Email Dukungan:</strong> support@dantzystore.id</div>
                <div><strong>WhatsApp Layanan Pelanggan:</strong> +62 812-8800-2424</div>
                <div><strong>Jam Operasional:</strong> 24 Jam (Proses Otomatis)</div>
            </div>
        @elseif($page === 'syarat-ketentuan')
            <h1 class="text-2xl font-extrabold">Syarat &amp; Ketentuan</h1>
            <div class="text-sm text-[var(--text-muted)] space-y-3 leading-relaxed">
                <p>1. Pembeli wajib memastikan ID akun dan Zone/Server yang dimasukkan sudah sesuai dengan nickname yang tampil sebelum menekan tombol beli.</p>
                <p>2. Invoice yang tidak dibayar melewati batas waktu (default 60 menit) akan otomatis berubah status menjadi Kedaluwarsa.</p>
                <p>3. Pesanan berstatus Diproses akan dipantau secara berkala hingga berstatus final Sukses atau Gagal.</p>
                <p>4. Pengembalian dana (Refund) hanya dilakukan untuk transaksi berstatus Gagal final.</p>
            </div>
        @else
            <h1 class="text-2xl font-extrabold">Kebijakan Privasi</h1>
            <div class="text-sm text-[var(--text-muted)] space-y-3 leading-relaxed">
                <p>1. Nomor WhatsApp dan ID game yang Anda masukkan hanya digunakan untuk memproses pesanan dan mengirimkan notifikasi status transaksi.</p>
                <p>2. Data pribadi dilindungi serta disamarkan pada catatan log aktivitas internal sistem.</p>
                <p>3. Dantzy Store tidak pernah meminta kata sandi akun game atau PIN dompet digital Anda.</p>
            </div>
        @endif
    </div>
</div>
@endsection
