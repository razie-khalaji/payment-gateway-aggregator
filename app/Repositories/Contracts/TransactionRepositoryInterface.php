<?php

namespace App\Repositories\Contracts;

use App\Data\CreateTransactionData;
use App\Data\UpdateTransactionData;
use App\Enums\TransactionStatus;
use App\Models\Transaction;
use Illuminate\Support\Carbon;

interface TransactionRepositoryInterface
{
    public function all();
    public function findForUpdate(string $uuid): Transaction;
    public function create(CreateTransactionData $data): Transaction;
    public function update(Transaction $transaction, UpdateTransactionData $data): Transaction;
}
