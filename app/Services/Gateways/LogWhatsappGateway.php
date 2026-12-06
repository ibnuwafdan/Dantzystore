<?php

namespace App\Services\Gateways;

use App\Contracts\WhatsappGatewayInterface;
use App\Models\Transaction;
use App\Models\WhatsappLog;
use Illuminate\Support\Facades\Log;

class LogWhatsappGateway implements WhatsappGatewayInterface
{
    public function send(string $recipient, string $message, string $eventType, ?Transaction $transaction = null): void
    {
        $driver = (string) config('topup.whatsapp.driver', 'log');

        WhatsappLog::query()->create([
            'transaction_id' => $transaction?->id,
            'recipient' => $this->maskPhone($recipient),
            'event_type' => $eventType,
            'message' => $message,
            'driver' => $driver,
            'status' => 'sent',
            'created_at' => now(),
        ]);

        Log::info('WhatsApp notification dispatched', [
            'event_type' => $eventType,
            'invoice_no' => $transaction?->invoice_no,
            'recipient' => $this->maskPhone($recipient),
            'driver' => $driver,
        ]);
    }

    private function maskPhone(string $phone): string
    {
        $len = strlen($phone);
        if ($len <= 6) {
            return str_repeat('*', $len);
        }

        return substr($phone, 0, 4) . str_repeat('*', $len - 7) . substr($phone, -3);
    }
}
