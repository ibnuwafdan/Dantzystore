<?php

namespace App\Contracts;

use App\Models\Transaction;

interface PaymentGatewayInterface
{
    /**
     * @return array{payment_ref: string, instructions: array}
     */
    public function createInvoice(Transaction $transaction): array;

    public function signCallback(string $invoiceNo, string $eventKey, string $status): string;

    public function verifySignature(array $payload, ?string $signature): bool;
}
