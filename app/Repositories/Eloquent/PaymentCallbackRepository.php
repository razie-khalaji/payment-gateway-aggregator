<?php

namespace App\Repositories\Eloquent;

use App\Data\GatewayCallbackData;
use App\Data\UpdateTransactionData;
use App\Enums\LogEvent;
use App\Enums\TransactionStatus;
use App\Models\Transaction;
use App\Repositories\Contracts\PaymentCallbackRepositoryInterface;
use App\Repositories\Contracts\TransactionRepositoryInterface;
use App\Services\TransactionLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PaymentCallbackRepository implements PaymentCallbackRepositoryInterface
{
    public function __construct(
        private TransactionRepositoryInterface $transactions
    ) {}

    public function create(GatewayCallbackData $data): Transaction
    {
        return DB::transaction(function () use ($data) {

            $transaction = $this->transactions->findForUpdate($data->transactionUuid); // uuid

            // Idempotent callback
            if ($transaction->status !== TransactionStatus::PENDING) {
                TransactionLogger::log($transaction, [
                    'event' => LogEvent::CALLBACK_IDEMPOTENT,
                    'callback_status' => $data->status->value,
                    'callback_amount' => $data->amount,
                ]);
                return $transaction;
            }

            // Optional but recommended: gateway match
            if (!empty($data->gateway) && $transaction->gateway !== $data->gateway) {
                TransactionLogger::log($transaction, [
                    'event' => LogEvent::CALLBACK_GATEWAY_MISMATCH,
                    'callback_gateway' => $data->gateway,
                    'tx_gateway' => $transaction->gateway,
                ]);
                throw new \Exception('Gateway mismatch');
            }

            if ($transaction->amount !== $data->amount) {
                TransactionLogger::log($transaction, [
                    'event' => LogEvent::CALLBACK_AMOUNT_MISMATCH,
                    'callback_status' => $data->status->value,
                    'callback_amount' => $data->amount,
                ]);
                throw new \Exception('Amount mismatch');
            }

            $newStatus = $data->status === TransactionStatus::SUCCESS
                ? TransactionStatus::SUCCESS
                : TransactionStatus::FAILED;

            $updateDto = new UpdateTransactionData(
                status: $newStatus,
                paidAt: $newStatus === TransactionStatus::SUCCESS ? now() : null,
            );

            $this->transactions->update($transaction, $updateDto);

            TransactionLogger::log($transaction, [
                'event' => LogEvent::CALLBACK_PROCESSED,
                'callback_status' => $data->status->value,
                'callback_amount' => $data->amount,
                'new_status' => $newStatus->value,
            ]);

            return $transaction->fresh();
        });
    }
}
