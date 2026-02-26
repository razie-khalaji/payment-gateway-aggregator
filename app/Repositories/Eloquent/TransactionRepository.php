<?php

namespace App\Repositories\Eloquent;

use App\Data\CreateTransactionData;
use App\Data\UpdateTransactionData;
use App\Enums\TransactionStatus;
use App\Models\Transaction;
use App\Repositories\Contracts\TransactionRepositoryInterface;

class TransactionRepository implements TransactionRepositoryInterface
{
    public function all()
    {
        return Transaction::all();
    }

    public function findForUpdate(string $uuid): Transaction
    {
        return Transaction::where('uuid', $uuid)
            ->lockForUpdate()
            ->firstOrFail();
    }

    public function create(CreateTransactionData $data): Transaction
    {
        try {
            return Transaction::create($data->toArray());
        } catch (\Illuminate\Database\QueryException $e) {
            if ($this->isDuplicateKey($e)) {
                return Transaction::where('idempotency_key', $data->idempotencyKey)->firstOrFail();
            }

            throw $e;
        }
    }

    private function isDuplicateKey($e): bool
    {
        return str_contains($e->getMessage(), 'idempotency_key');
    }

    public function update(Transaction $transaction, UpdateTransactionData $data): Transaction
    {
        $transaction->update(
            array_filter($data->toArray(), fn($v) => !is_null($v))
        );
        return $transaction;
    }
}
