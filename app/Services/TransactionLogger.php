<?php

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Support\Facades\Log;

class TransactionLogger
{
    public static function log(Transaction $transaction, array $context = [])
    {
        Log::channel('transactions')->info('Transaction Event', array_merge([
            'transaction_id' => $transaction->id,
            'uuid' => $transaction->uuid,
            'amount' => $transaction->amount,
            'status' => $transaction->status->value,
            'gateway' => $transaction->gateway,
            'idempotency_key' => $transaction->idempotency_key,
            'refunded_amount' => $transaction->refunded_amount,
            'paid_at' => $transaction->paid_at?->toDateTimeString(),
        ], $context));
    }
}
