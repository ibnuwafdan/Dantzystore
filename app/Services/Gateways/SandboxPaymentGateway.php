<?php

namespace App\Services\Gateways;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Transaction;
use Illuminate\Support\Str;

class SandboxPaymentGateway implements PaymentGatewayInterface
{
    public function createInvoice(Transaction $transaction): array
    {
        $ref = 'SBX-PAY-' . strtoupper(Str::random(8));

        $instructions = match (true) {
            $transaction->payment_method === 'SALDO' => [
                'type' => 'Saldo Akun',
                'code' => $transaction->payment_ref ?? ('SALDO-' . $transaction->invoice_no),
                'steps' => [
                    'Pembayaran telah otomatis dipotong dari Saldo Akun Dantzy Anda.',
                    'Pesanan sedang diproses oleh sistem dan akan selesai dalam beberapa detik.',
                ],
            ],
            $transaction->payment_method === 'QRIS' => [
                'type' => 'QRIS',
                'code' => '00020101021226620014ID.DANTZY.STORE.' . $transaction->invoice_no,
                'steps' => [
                    'Buka aplikasi e-wallet (DANA, OVO, GoPay, ShopeePay) atau mobile banking yang mendukung QRIS.',
                    'Pindai kode QR di bawah ini atau salin kode pembayaran.',
                    'Pastikan nominal pembayaran sesuai hingga digit terakhir, lalu tekan Konfirmasi Pembayaran.',
                ],
            ],
            str_contains($transaction->payment_method, 'VA') => [
                'type' => 'Virtual Account',
                'code' => '8808' . str_pad((string) $transaction->id, 10, '0', STR_PAD_LEFT),
                'steps' => [
                    'Buka mobile banking atau ATM sesuai bank pilihan Anda.',
                    'Pilih menu Transfer > Virtual Account dan masukkan nomor VA di atas.',
                    'Konfirmasi tagihan atas nama Dantzy Store Official.',
                ],
            ],
            in_array($transaction->payment_method, ['ALFAMART', 'INDOMARET'], true) => [
                'type' => 'Gerai Retail',
                'code' => 'DTZ-' . substr($transaction->invoice_no, -8),
                'steps' => [
                    'Kunjungi gerai ' . $transaction->payment_method . ' terdekat.',
                    'Sampaikan kepada kasir untuk melakukan pembayaran Dantzy Store dengan kode bayar di atas.',
                    'Simpan struk fisik hingga status transaksi berubah menjadi Sukses.',
                ],
            ],
            default => [
                'type' => 'E-Wallet',
                'code' => 'EW-' . $transaction->payment_method . '-' . substr($transaction->invoice_no, -6),
                'steps' => [
                    'Buka aplikasi ' . $transaction->payment_method . ' Anda.',
                    'Konfirmasi permintaan pembayaran instan dari Dantzy Store.',
                    'Status pesanan akan diperbarui otomatis dalam beberapa detik.',
                ],
            ],
        };

        return [
            'payment_ref' => $ref,
            'instructions' => $instructions,
        ];
    }

    public function signCallback(string $invoiceNo, string $eventKey, string $status): string
    {
        $secret = (string) config('topup.payment.callback_secret');

        return hash_hmac('sha256', $invoiceNo . '|' . $eventKey . '|' . $status, $secret);
    }

    public function verifySignature(array $payload, ?string $signature): bool
    {
        if (! $signature) {
            return false;
        }

        $invoiceNo = (string) ($payload['invoice_no'] ?? '');
        $eventKey = (string) ($payload['event_key'] ?? '');
        $status = (string) ($payload['status'] ?? '');

        if ($invoiceNo === '' || $eventKey === '' || $status === '') {
            return false;
        }

        $expected = $this->signCallback($invoiceNo, $eventKey, $status);

        return hash_equals($expected, $signature);
    }
}
