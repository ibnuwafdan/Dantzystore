<?php

namespace App\Console\Commands;

use App\Contracts\SupplierGatewayInterface;
use App\Models\Transaction;
use Illuminate\Console\Command;

class PollProcessingTransactionsCommand extends Command
{
    protected $signature = 'transactions:poll-pending';

    protected $description = 'Polling status transaksi yang masih Diproses oleh supplier';

    public function handle(SupplierGatewayInterface $supplierGateway): int
    {
        $transactions = Transaction::query()
            ->where('status', Transaction::STATUS_DIPROSES)
            ->where('updated_at', '<=', now()->subSeconds(30))
            ->get();

        $updated = 0;
        foreach ($transactions as $transaction) {
            $result = $supplierGateway->checkStatus($transaction);
            if ($result['status'] === 'success') {
                $transaction->update([
                    'status' => Transaction::STATUS_SUKSES,
                    'supplier_ref' => $result['supplier_ref'],
                    'completed_at' => now(),
                ]);
                $updated++;
            } elseif ($result['status'] === 'failed') {
                $transaction->update([
                    'status' => Transaction::STATUS_GAGAL,
                    'supplier_ref' => $result['supplier_ref'],
                    'completed_at' => now(),
                ]);
                $updated++;
            }
        }

        $this->info("Polled {$transactions->count()} transaction(s), finalized {$updated}.");

        return self::SUCCESS;
    }
}
