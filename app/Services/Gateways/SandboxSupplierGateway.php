<?php

namespace App\Services\Gateways;

use App\Contracts\SupplierGatewayInterface;
use App\Models\Game;
use App\Models\Supplier;
use App\Models\SupplierLog;
use App\Models\Transaction;
use Illuminate\Support\Str;

class SandboxSupplierGateway implements SupplierGatewayInterface
{
    public function checkNickname(Game $game, string $targetId, ?string $targetZone = null): array
    {
        $cleanId = trim($targetId);
        $cleanZone = $targetZone !== null ? trim($targetZone) : null;

        if ($cleanId === '' || str_contains(strtolower($cleanId), 'invalid') || preg_match('/^0+$/', $cleanId)) {
            return [
                'valid' => false,
                'nickname' => null,
                'message' => 'ID akun tidak ditemukan. Periksa kembali ID Anda.',
            ];
        }

        if ($game->slug === 'valorant') {
            if (! preg_match('/^.{2,16}#[A-Za-z0-9]{2,6}$/', $cleanId)) {
                return [
                    'valid' => false,
                    'nickname' => null,
                    'message' => 'Format Riot ID harus menyertakan #Tag (contoh: Player#ID1).',
                ];
            }
            $name = explode('#', $cleanId)[0];

            return [
                'valid' => true,
                'nickname' => $name . ' (Riot Verified)',
                'message' => 'Akun ditemukan.',
            ];
        }

        if ($game->slug === 'roblox') {
            if (strlen($cleanId) < 3) {
                return [
                    'valid' => false,
                    'nickname' => null,
                    'message' => 'Username Roblox minimal 3 karakter.',
                ];
            }

            return [
                'valid' => true,
                'nickname' => $cleanId,
                'message' => 'Akun ditemukan.',
            ];
        }

        if ($game->input_fields === 'id_zone' && ($cleanZone === null || $cleanZone === '')) {
            return [
                'valid' => false,
                'nickname' => null,
                'message' => 'Zone / Server wajib diisi untuk game ini.',
            ];
        }

        if (! preg_match('/^[0-9]{5,15}$/', $cleanId)) {
            return [
                'valid' => false,
                'nickname' => null,
                'message' => 'ID game harus berupa angka 5-15 digit.',
            ];
        }

        $prefixes = ['Dantzy', 'Kage', 'Aether', 'Zephyr', 'Nova', 'Ryu', 'Sora', 'Valkyrie'];
        $suffixes = ['Pro', 'ID', 'Gaming', 'MVP', '99', 'X', 'Legends', 'Sky'];
        $hash = crc32($game->slug . '|' . $cleanId . '|' . ($cleanZone ?? ''));
        $nickname = $prefixes[$hash % count($prefixes)] . $suffixes[($hash >> 4) % count($suffixes)];

        return [
            'valid' => true,
            'nickname' => $nickname,
            'message' => 'Akun ditemukan.',
        ];
    }

    public function sendOrder(Transaction $transaction, int $attempt = 1, string $forceOutcome = 'auto'): array
    {
        $transaction->loadMissing(['product', 'supplier']);
        $sku = $transaction->product?->supplier_sku ?? 'SKU-UNKNOWN';

        $requestPayload = [
            'ref_id' => $transaction->invoice_no,
            'buyer_sku_code' => $sku,
            'customer_no' => $transaction->target_id . ($transaction->target_zone ? $transaction->target_zone : ''),
            'testing' => true,
        ];

        $outcome = $forceOutcome;
        if ($outcome === 'auto') {
            if (str_ends_with($transaction->target_id, '999')) {
                $outcome = 'pending';
            } elseif (str_ends_with($transaction->target_id, '000')) {
                $outcome = 'failed';
            } else {
                $outcome = 'success';
            }
        }

        $supplierRef = $transaction->supplier_ref ?: 'SBX-SUP-' . strtoupper(Str::random(8));

        if ($outcome === 'network_error') {
            $response = [
                'data' => [
                    'ref_id' => $transaction->invoice_no,
                    'status' => 'Error',
                    'rc' => '503',
                    'message' => 'Sandbox upstream timeout / 5xx error',
                ],
            ];
            $httpStatus = 503;
            $status = 'network_error';
            $message = 'Koneksi ke supplier timeout (503).';
        } elseif ($outcome === 'pending') {
            $response = [
                'data' => [
                    'ref_id' => $transaction->invoice_no,
                    'sn' => null,
                    'status' => 'Pending',
                    'rc' => '03',
                    'message' => 'Transaksi sedang diproses oleh supplier.',
                ],
            ];
            $httpStatus = 200;
            $status = 'pending';
            $message = 'Pesanan sedang diproses oleh supplier.';
        } elseif ($outcome === 'failed') {
            $response = [
                'data' => [
                    'ref_id' => $transaction->invoice_no,
                    'status' => 'Gagal',
                    'rc' => '07',
                    'message' => 'Produk sedang gangguan atau ID tujuan ditolak supplier.',
                ],
            ];
            $httpStatus = 200;
            $status = 'failed';
            $message = 'Supplier mengembalikan status Gagal.';
        } else {
            if ($transaction->supplier && $transaction->supplier->balance >= $transaction->cost_price) {
                $transaction->supplier->decrement('balance', $transaction->cost_price);
            }
            $response = [
                'data' => [
                    'ref_id' => $transaction->invoice_no,
                    'sn' => $supplierRef . '/NICK:' . ($transaction->nickname ?? $transaction->target_id),
                    'status' => 'Sukses',
                    'rc' => '00',
                    'message' => 'Transaksi sukses.',
                ],
            ];
            $httpStatus = 200;
            $status = 'success';
            $message = 'Item berhasil dikirim ke akun game.';
        }

        SupplierLog::query()->create([
            'transaction_id' => $transaction->id,
            'request' => $requestPayload,
            'response' => $response,
            'http_status' => $httpStatus,
            'attempt' => $attempt,
            'created_at' => now(),
        ]);

        return [
            'status' => $status,
            'supplier_ref' => $supplierRef,
            'http_status' => $httpStatus,
            'message' => $message,
            'raw' => $response,
        ];
    }

    public function checkStatus(Transaction $transaction): array
    {
        return $this->sendOrder($transaction, 1, 'success');
    }

    public function getBalance(Supplier $supplier): int
    {
        return (int) $supplier->balance;
    }
}
