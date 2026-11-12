<?php

namespace App\Console\Commands;

use App\Services\Transaction\TransactionService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:expire-transactions')]
#[Description('Expire pending transactions and their registrations')]
class ExpireTransactions extends Command
{
    public function __construct(private TransactionService $transactionService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $expiredCount = $this->transactionService->expirePendingTransactions();
        $this->info("Expired {$expiredCount} transaction(s).");

        return self::SUCCESS;
    }
}
