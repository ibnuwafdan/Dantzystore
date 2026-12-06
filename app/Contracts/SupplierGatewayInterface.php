<?php

namespace App\Contracts;

use App\Models\Game;
use App\Models\Supplier;
use App\Models\Transaction;

interface SupplierGatewayInterface
{
    /**
     * @return array{valid: bool, nickname: ?string, message: ?string}
     */
    public function checkNickname(Game $game, string $targetId, ?string $targetZone = null): array;

    /**
     * @return array{status: string, supplier_ref: ?string, http_status: int, message: string, raw: array}
     */
    public function sendOrder(Transaction $transaction, int $attempt = 1, string $forceOutcome = 'auto'): array;

    /**
     * @return array{status: string, supplier_ref: ?string, http_status: int, message: string, raw: array}
     */
    public function checkStatus(Transaction $transaction): array;

    public function getBalance(Supplier $supplier): int;
}
