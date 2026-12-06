<?php

namespace App\Services;

use App\Contracts\PaymentGatewayInterface;
use App\Contracts\SupplierGatewayInterface;
use App\Contracts\WhatsappGatewayInterface;
use App\Jobs\ProcessSupplierOrderJob;
use App\Models\AuditLog;
use App\Models\BalanceMutation;
use App\Models\PaymentCallback;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Promo;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransactionService
{
    public function __construct(
        private PaymentGatewayInterface $paymentGateway,
        private SupplierGatewayInterface $supplierGateway,
        private WhatsappGatewayInterface $whatsappGateway,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public function createTransaction(array $data, ?User $user = null): Transaction
    {
        /** @var Product $product */
        $product = Product::query()->with(['game', 'supplier'])->findOrFail($data['product_id']);
        /** @var PaymentMethod $paymentMethod */
        $paymentMethod = PaymentMethod::query()->where('code', $data['payment_method'])->where('is_active', true)->firstOrFail();

        $sellPrice = $product->priceForUser($user);
        $discountAmount = 0;
        $promoCode = null;

        if (! empty($data['promo_code'])) {
            $promo = Promo::query()->where('code', strtoupper(trim((string) $data['promo_code'])))->first();
            if ($promo && $promo->isAvailable()) {
                $discountAmount = $promo->calculateDiscount($sellPrice);
                $promoCode = $promo->code;
                $promo->increment('used_count');
            }
        }

        $afterDiscount = max(0, $sellPrice - $discountAmount);
        $paymentFee = $paymentMethod->calculateFee($afterDiscount);
        $total = $afterDiscount + $paymentFee;

        $expiryMinutes = (int) Setting::getValue('invoice_expiry_minutes', config('topup.invoice_expiry_minutes', 60));

        if ($paymentMethod->code === 'SALDO') {
            if (! $user) {
                throw ValidationException::withMessages([
                    'payment_method' => 'Silakan masuk ke akun pembeli terlebih dahulu untuk membayar dengan Saldo.',
                ]);
            }

            $transaction = DB::transaction(function () use ($user, $product, $data, $sellPrice, $paymentFee, $discountAmount, $promoCode, $total, $paymentMethod, $expiryMinutes) {
                /** @var User $lockedUser */
                $lockedUser = User::query()->where('id', $user->id)->lockForUpdate()->firstOrFail();
                if ($lockedUser->balance < $total) {
                    throw ValidationException::withMessages([
                        'payment_method' => 'Saldo akun Anda tidak mencukupi (Saldo: Rp ' . number_format($lockedUser->balance, 0, ',', '.') . ').',
                    ]);
                }

                $before = $lockedUser->balance;
                $after = $before - $total;
                $lockedUser->update(['balance' => $after]);

                $invoiceNo = Transaction::generateInvoiceNo();
                $tx = Transaction::query()->create([
                    'invoice_no' => $invoiceNo,
                    'user_id' => $lockedUser->id,
                    'game_id' => $product->game_id,
                    'product_id' => $product->id,
                    'supplier_id' => $product->supplier_id,
                    'target_id' => trim((string) $data['target_id']),
                    'target_zone' => isset($data['target_zone']) ? trim((string) $data['target_zone']) : null,
                    'nickname' => $data['nickname'] ?? null,
                    'buyer_whatsapp' => trim((string) $data['buyer_whatsapp']),
                    'cost_price' => $product->cost_price,
                    'sell_price' => $sellPrice,
                    'payment_fee' => $paymentFee,
                    'discount_amount' => $discountAmount,
                    'promo_code' => $promoCode,
                    'total' => $total,
                    'status' => Transaction::STATUS_DIBAYAR,
                    'payment_method' => $paymentMethod->code,
                    'payment_ref' => 'SALDO-' . $invoiceNo,
                    'expired_at' => now()->addMinutes($expiryMinutes),
                    'paid_at' => now(),
                ]);

                BalanceMutation::query()->create([
                    'user_id' => $lockedUser->id,
                    'type' => 'purchase',
                    'amount' => -$total,
                    'balance_before' => $before,
                    'balance_after' => $after,
                    'reference' => $invoiceNo,
                    'description' => "Pembelian {$product->name} ({$product->game?->name})",
                    'created_at' => now(),
                ]);

                return $tx;
            });

            $this->notifyWhatsapp($transaction, 'paid', 'wa_template_paid');
            ProcessSupplierOrderJob::dispatch($transaction->id, 'auto');

            return $transaction->fresh(['game', 'product', 'supplier']);
        }

        $transaction = Transaction::query()->create([
            'invoice_no' => Transaction::generateInvoiceNo(),
            'user_id' => $user?->id,
            'game_id' => $product->game_id,
            'product_id' => $product->id,
            'supplier_id' => $product->supplier_id,
            'target_id' => trim((string) $data['target_id']),
            'target_zone' => isset($data['target_zone']) ? trim((string) $data['target_zone']) : null,
            'nickname' => $data['nickname'] ?? null,
            'buyer_whatsapp' => trim((string) $data['buyer_whatsapp']),
            'cost_price' => $product->cost_price,
            'sell_price' => $sellPrice,
            'payment_fee' => $paymentFee,
            'discount_amount' => $discountAmount,
            'promo_code' => $promoCode,
            'total' => $total,
            'status' => Transaction::STATUS_PENDING,
            'payment_method' => $paymentMethod->code,
            'expired_at' => now()->addMinutes($expiryMinutes),
        ]);

        $invoiceData = $this->paymentGateway->createInvoice($transaction);
        $transaction->update(['payment_ref' => $invoiceData['payment_ref']]);

        $this->notifyWhatsapp($transaction, 'created', 'wa_template_created');

        return $transaction->fresh(['game', 'product', 'supplier']);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array{http_status: int, status: string, message: string}
     */
    public function handlePaymentCallback(
        array $payload,
        ?string $signature,
        ?string $ipAddress,
        string $forceSupplierOutcome = 'auto'
    ): array {
        $invoiceNo = (string) ($payload['invoice_no'] ?? '');
        $eventKey = (string) ($payload['event_key'] ?? '');
        $callbackStatus = strtoupper((string) ($payload['status'] ?? 'PAID'));

        $transaction = Transaction::query()->where('invoice_no', $invoiceNo)->first();

        $signatureValid = $this->paymentGateway->verifySignature($payload, $signature);
        $whitelist = config('topup.payment.whitelist_ips', []);
        $ipAllowed = empty($whitelist) || in_array($ipAddress, $whitelist, true);

        if (! $signatureValid || ! $ipAllowed) {
            if ($eventKey !== '') {
                PaymentCallback::query()->firstOrCreate(
                    ['event_key' => $eventKey],
                    [
                        'transaction_id' => $transaction?->id,
                        'source' => 'payment',
                        'payload' => $payload,
                        'signature_valid' => false,
                        'ip_address' => $ipAddress,
                        'status_message' => ! $signatureValid ? 'Signature tidak valid' : 'IP tidak ada di whitelist',
                        'processed_at' => null,
                    ]
                );
            }

            return [
                'http_status' => 403,
                'status' => 'rejected',
                'message' => 'Invalid callback signature or IP.',
            ];
        }

        if ($eventKey === '' || ! $transaction) {
            return [
                'http_status' => 404,
                'status' => 'not_found',
                'message' => 'Transaction or event_key not found.',
            ];
        }

        // Idempotency check & row-level lock
        $result = DB::transaction(function () use ($transaction, $eventKey, $payload, $ipAddress, $callbackStatus, $forceSupplierOutcome) {
            $existing = PaymentCallback::query()->where('event_key', $eventKey)->lockForUpdate()->first();
            if ($existing && $existing->processed_at !== null) {
                return [
                    'http_status' => 200,
                    'status' => 'duplicate_ignored',
                    'message' => 'Callback already processed (idempotent).',
                    'dispatch_job' => false,
                ];
            }

            /** @var Transaction $lockedTx */
            $lockedTx = Transaction::query()->where('id', $transaction->id)->lockForUpdate()->firstOrFail();

            if ($lockedTx->status === Transaction::STATUS_KEDALUWARSA) {
                PaymentCallback::query()->updateOrCreate(
                    ['event_key' => $eventKey],
                    [
                        'transaction_id' => $lockedTx->id,
                        'source' => 'payment',
                        'payload' => $payload,
                        'signature_valid' => true,
                        'ip_address' => $ipAddress,
                        'status_message' => 'Pembayaran diterima setelah kedaluwarsa; menunggu tindak lanjut admin.',
                        'processed_at' => now(),
                    ]
                );

                return [
                    'http_status' => 200,
                    'status' => 'expired_payment_logged',
                    'message' => 'Payment logged for expired invoice; manual admin review required.',
                    'dispatch_job' => false,
                ];
            }

            if ($lockedTx->status !== Transaction::STATUS_PENDING) {
                PaymentCallback::query()->updateOrCreate(
                    ['event_key' => $eventKey],
                    [
                        'transaction_id' => $lockedTx->id,
                        'source' => 'payment',
                        'payload' => $payload,
                        'signature_valid' => true,
                        'ip_address' => $ipAddress,
                        'status_message' => 'Status sudah ' . $lockedTx->status . ', diabaikan.',
                        'processed_at' => now(),
                    ]
                );

                return [
                    'http_status' => 200,
                    'status' => 'already_paid',
                    'message' => 'Transaction is already in status ' . $lockedTx->status,
                    'dispatch_job' => false,
                ];
            }

            if ($callbackStatus === 'EXPIRED') {
                $lockedTx->update(['status' => Transaction::STATUS_KEDALUWARSA]);
                PaymentCallback::query()->updateOrCreate(
                    ['event_key' => $eventKey],
                    [
                        'transaction_id' => $lockedTx->id,
                        'source' => 'payment',
                        'payload' => $payload,
                        'signature_valid' => true,
                        'ip_address' => $ipAddress,
                        'status_message' => 'Invoice kedaluwarsa dari callback gateway.',
                        'processed_at' => now(),
                    ]
                );

                return [
                    'http_status' => 200,
                    'status' => 'expired',
                    'message' => 'Transaction marked as Kedaluwarsa.',
                    'dispatch_job' => false,
                ];
            }

            // Valid PAID callback
            $lockedTx->update([
                'status' => Transaction::STATUS_DIBAYAR,
                'paid_at' => now(),
            ]);

            PaymentCallback::query()->updateOrCreate(
                ['event_key' => $eventKey],
                [
                    'transaction_id' => $lockedTx->id,
                    'source' => 'payment',
                    'payload' => $payload,
                    'signature_valid' => true,
                    'ip_address' => $ipAddress,
                    'status_message' => 'Pembayaran valid, pesanan dikirim ke antrean supplier.',
                    'processed_at' => now(),
                ]
            );

            return [
                'http_status' => 200,
                'status' => 'processed',
                'message' => 'Payment verified and queued for fulfillment.',
                'dispatch_job' => true,
                'transaction' => $lockedTx,
                'force_outcome' => $forceSupplierOutcome,
            ];
        });

        if (! empty($result['dispatch_job'])) {
            /** @var Transaction $tx */
            $tx = $result['transaction'];
            $this->notifyWhatsapp($tx, 'paid', 'wa_template_paid');
            ProcessSupplierOrderJob::dispatch($tx->id, $result['force_outcome']);
        }

        return [
            'http_status' => $result['http_status'],
            'status' => $result['status'],
            'message' => $result['message'],
        ];
    }

    /**
     * @return array{status: string, message: string}
     */
    public function processSupplierOrder(Transaction $transaction, int $attempt = 1, string $forceOutcome = 'auto'): array
    {
        $locked = DB::transaction(function () use ($transaction) {
            $tx = Transaction::query()->where('id', $transaction->id)->lockForUpdate()->first();
            if (! $tx) {
                return null;
            }
            if (! in_array($tx->status, [Transaction::STATUS_DIBAYAR, Transaction::STATUS_DIPROSES], true)) {
                return false;
            }
            $tx->update(['status' => Transaction::STATUS_DIPROSES]);

            return $tx;
        });

        if ($locked === null || $locked === false) {
            return ['status' => 'skipped', 'message' => 'Transaction not eligible for supplier fulfillment.'];
        }

        $response = $this->supplierGateway->sendOrder($locked, $attempt, $forceOutcome);

        if ($response['status'] === 'network_error') {
            if ($attempt >= config('topup.supplier.max_retries', 3)) {
                $locked->update([
                    'status' => Transaction::STATUS_GAGAL,
                    'completed_at' => now(),
                ]);
                $this->notifyWhatsapp($locked, 'failed', 'wa_template_failed');
            }

            return ['status' => 'network_error', 'message' => $response['message']];
        }

        if ($response['status'] === 'pending') {
            $locked->update([
                'status' => Transaction::STATUS_DIPROSES,
                'supplier_ref' => $response['supplier_ref'],
            ]);

            return ['status' => 'pending', 'message' => $response['message']];
        }

        if ($response['status'] === 'failed') {
            $locked->update([
                'status' => Transaction::STATUS_GAGAL,
                'supplier_ref' => $response['supplier_ref'],
                'completed_at' => now(),
            ]);
            $this->notifyWhatsapp($locked, 'failed', 'wa_template_failed');

            return ['status' => 'failed', 'message' => $response['message']];
        }

        $locked->update([
            'status' => Transaction::STATUS_SUKSES,
            'supplier_ref' => $response['supplier_ref'],
            'completed_at' => now(),
        ]);
        $this->notifyWhatsapp($locked, 'success', 'wa_template_success');

        return ['status' => 'success', 'message' => $response['message']];
    }

    public function retryTransaction(Transaction $transaction, User $actor, ?string $ip = null, string $forceOutcome = 'success'): bool
    {
        if (! in_array($transaction->status, [Transaction::STATUS_GAGAL, Transaction::STATUS_DIBAYAR, Transaction::STATUS_DIPROSES], true)) {
            return false;
        }

        $oldStatus = $transaction->status;
        $transaction->update(['status' => Transaction::STATUS_DIBAYAR]);

        AuditLog::query()->create([
            'user_id' => $actor->id,
            'action' => 'retry_transaction',
            'subject' => $transaction->invoice_no,
            'old_value' => $oldStatus,
            'new_value' => Transaction::STATUS_DIBAYAR,
            'ip' => $ip,
            'created_at' => now(),
        ]);

        ProcessSupplierOrderJob::dispatch($transaction->id, $forceOutcome);

        return true;
    }

    public function markRefund(Transaction $transaction, User $actor, ?string $ip = null): bool
    {
        if ($transaction->status !== Transaction::STATUS_GAGAL) {
            return false;
        }

        DB::transaction(function () use ($transaction, $actor, $ip) {
            $locked = Transaction::query()->where('id', $transaction->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== Transaction::STATUS_GAGAL) {
                return;
            }

            $locked->update([
                'status' => Transaction::STATUS_REFUND,
                'completed_at' => now(),
            ]);

            if ($locked->user_id) {
                /** @var User $member */
                $member = User::query()->where('id', $locked->user_id)->lockForUpdate()->firstOrFail();
                $before = $member->balance;
                $after = $before + $locked->total;
                $member->update(['balance' => $after]);

                BalanceMutation::query()->create([
                    'user_id' => $member->id,
                    'type' => 'refund',
                    'amount' => $locked->total,
                    'balance_before' => $before,
                    'balance_after' => $after,
                    'reference' => $locked->invoice_no,
                    'description' => "Refund transaksi gagal {$locked->invoice_no}",
                    'created_at' => now(),
                ]);
            }

            AuditLog::query()->create([
                'user_id' => $actor->id,
                'action' => 'refund_transaction',
                'subject' => $locked->invoice_no,
                'old_value' => Transaction::STATUS_GAGAL,
                'new_value' => Transaction::STATUS_REFUND,
                'ip' => $ip,
                'created_at' => now(),
            ]);
        });

        return true;
    }

    private function notifyWhatsapp(Transaction $transaction, string $eventType, string $settingKey): void
    {
        $transaction->loadMissing('product');
        $template = (string) Setting::getValue($settingKey, 'Invoice {invoice_no} status: ' . $transaction->status);

        $message = str_replace(
            ['{invoice_no}', '{total}', '{product}', '{target_id}', '{nickname}', '{expired_at}'],
            [
                $transaction->invoice_no,
                'Rp ' . number_format($transaction->total, 0, ',', '.'),
                $transaction->product?->name ?? '-',
                $transaction->target_id . ($transaction->target_zone ? " ({$transaction->target_zone})" : ''),
                $transaction->nickname ?? '-',
                $transaction->expired_at?->format('d M Y H:i') ?? '-',
            ],
            $template
        );

        $this->whatsappGateway->send($transaction->buyer_whatsapp, $message, $eventType, $transaction);
    }
}
