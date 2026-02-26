<?php

namespace App\Services;

use App\Data\UpdateTransactionData;
use App\Enums\LogEvent;
use App\Enums\TransactionStatus;
use App\Gateways\Contracts\PaymentGatewayInterface;
use App\Gateways\DTOs\GatewayResponse;
use App\Repositories\Contracts\TransactionRepositoryInterface;

class PaymentRouter
{
    protected int $minAmount;

    public function __construct(protected array $gateways, protected CircuitBreakerService $circuitBreaker, protected TransactionRepositoryInterface $transactions)
    {
        $this->minAmount = config('gateways.min_amount', 50000);
    }

    public function pay(string $transactionId): GatewayResponse
    {
        $transaction = $this->transactions->findForUpdate($transactionId);

        if ($transaction->status !== TransactionStatus::INITIATED) {
            return new GatewayResponse(false, null, 'Invalid transaction state');
        }

        if ($transaction->amount < $this->minAmount) {
            return new GatewayResponse(false, null, "Amount below minimum allowed ({$this->minAmount})");
        }

        $availableGateways = array_values(array_filter($this->gateways, fn(PaymentGatewayInterface $g) => $g->supports($transaction->amount) && !$this->circuitBreaker->isDisabled($g->name())));

        if (empty($availableGateways)) {
            $this->transactions->update($transaction, new UpdateTransactionData(status: TransactionStatus::FAILED));

            TransactionLogger::log($transaction, [
                'event' => LogEvent::PAYMENT_FAILED_NO_GATEWAY,
            ]);

            return new GatewayResponse(false, null, 'No gateway supports this amount or all are disabled');
        }

        usort($availableGateways, fn($a, $b) => $a->limit() <=> $b->limit());

        foreach ($availableGateways as $gateway) {
            $response = $gateway->pay($transaction);

            TransactionLogger::log($transaction, [
                'event'             => LogEvent::PAYMENT_ATTEMPT,
                'gateway'           => $gateway->name(),
                'success'           => (bool)$response->success,
                'gateway_reference' => $response->reference,
                'message'           => $response->message,
            ]);

            if ($response->success) {
                $this->circuitBreaker->resetFailures($gateway->name());

                $this->transactions->update($transaction, new UpdateTransactionData(status: TransactionStatus::PENDING, gateway: $gateway->name(),));

                return $response;
            }

            $this->circuitBreaker->recordFailure($gateway->name());
        }

        $this->transactions->update($transaction, new UpdateTransactionData(status: TransactionStatus::FAILED,));

        TransactionLogger::log($transaction, [
            'event' => LogEvent::PAYMENT_FAILED_ALL_GATEWAYS,
        ]);

        return new GatewayResponse(false, null, 'All gateways failed or disabled');
    }
}
