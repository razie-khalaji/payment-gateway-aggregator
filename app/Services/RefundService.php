<?php

namespace App\Services;

use App\Data\RefundData;
use App\Data\CreateTransactionData;
use App\Data\UpdateTransactionData;
use App\Enums\LogEvent;
use App\Enums\TransactionStatus;
use App\Models\Transaction;
use App\Models\Refund;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Repositories\Contracts\TransactionRepositoryInterface;
use App\Repositories\Contracts\RefundRepositoryInterface;

class RefundService
{
    protected int $refundWindowHours;

    public function __construct(protected TransactionRepositoryInterface $transactions, protected RefundRepositoryInterface $refunds)
    {
        $this->refundWindowHours = config('gateways.refund.window_hours', 72);
    }

    public function refund(Transaction $transaction, int $amount): Refund
    {
        if ($amount <= 0) {
            throw new \Exception('Refund amount must be greater than 0');
        }

        return DB::transaction(function () use ($transaction, $amount) {
            $tx = $this->transactions->findForUpdate($transaction->uuid);

            // 1️⃣ State validation (inside lock)
            if ($tx->status !== TransactionStatus::SUCCESS) {
                throw new \Exception('Only successful transactions can be refunded');
            }

            // 2️⃣ Refund window validation (inside lock)
            $baseTime = $tx->paid_at ?? $tx->created_at;
            $window = $baseTime->copy()->addHours($this->refundWindowHours);

            if (now()->gt($window)) {
                throw new \Exception('Refund window has expired');
            }

            // 3️⃣ Over-refund protection
            if ($tx->refunded_amount + $amount > $tx->amount) {
                throw new \Exception('Refund exceeds original transaction amount');
            }

            // 4️⃣ Create refund
            $refundData = new RefundData(transactionId: $tx->id, amount: $amount);

            $refund = $this->refunds->create($refundData);

            // 5️⃣ Update transaction refunded amount
            $tx->refunded_amount += $amount;

            if ($tx->refunded_amount === $tx->amount) {
                $tx->status = TransactionStatus::REFUNDED;
            }

            $updateData = new UpdateTransactionData(status: $tx->status, refundedAmount: $tx->refunded_amount,);

            $this->transactions->update($tx, $updateData);

            TransactionLogger::log($tx, [
                'event'         => LogEvent::REFUND_PROCESSED,
                'refund_id'     => $refund->id,
                'refund_amount' => $amount,
            ]);

            return $refund;
        });
    }
}
