<?php

namespace App\Jobs;

use App\Services\TransactionService;
use App\Models\Transaction;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessSupplierOrderJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [5, 15, 30];

    public function __construct(
        public int $transactionId,
        public string $forceOutcome = 'auto'
    ) {}

    public function handle(TransactionService $service): void
    {
        $transaction = Transaction::query()->find($this->transactionId);
        if (! $transaction) {
            return;
        }

        $attempt = $this->attempts();
        $result = $service->processSupplierOrder($transaction, $attempt, $this->forceOutcome);

        if ($result['status'] === 'network_error' && $attempt < $this->tries) {
            $this->release($this->backoff[$attempt - 1] ?? 10);
        }
    }
}
