<?php

namespace App\Contracts;

use App\Models\Transaction;

interface WhatsappGatewayInterface
{
    public function send(string $recipient, string $message, string $eventType, ?Transaction $transaction = null): void;
}
