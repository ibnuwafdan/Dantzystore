<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use Illuminate\Console\Command;

class ExpirePendingTransactionsCommand extends Command
{
    protected $signature = 'transactions:expire';

    protected $description = 'Tandai invoice Pending yang melewati batas waktu sebagai Kedaluwarsa';

    public function handle(): int
    {
        $count = Transaction::query()
            ->where('status', Transaction::STATUS_PENDING)
            ->whereNotNull('expired_at')
            ->where('expired_at', '<=', now())
            ->update(['status' => Transaction::STATUS_KEDALUWARSA]);

        $this->info("Expired {$count} pending transaction(s).");

        return self::SUCCESS;
    }
}
