<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Transaction;
use App\Enums\TransactionStatus;
use App\Data\CreateTransactionData;
use App\Data\GatewayCallbackData;
use App\Repositories\Contracts\TransactionRepositoryInterface;
use App\Repositories\Contracts\PaymentCallbackRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;

class IdempotencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_transaction_with_same_idempotency_key_returns_same_transaction(): void
    {
        $repo = app(TransactionRepositoryInterface::class);

        $data = new CreateTransactionData(
            amount: 100_000,
            idempotencyKey: 'idem-key-123'
        );

        $t1 = $repo->create($data);
        $t2 = $repo->create($data);

        $this->assertEquals($t1->id, $t2->id);
        $this->assertEquals($t1->uuid, $t2->uuid);
        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseHas('transactions', [
            'id' => $t1->id,
            'idempotency_key' => 'idem-key-123',
            'amount' => 100_000,
        ]);
    }

    public function test_callback_is_idempotent_when_transaction_not_pending(): void
    {
        $transaction = Transaction::factory()->create([
            'amount' => 100_000,
            'status' => TransactionStatus::PENDING,
            'gateway' => 'gateway_a',
        ]);

        $callbackRepo = app(PaymentCallbackRepositoryInterface::class);

        $payload = new GatewayCallbackData(
            transactionUuid: $transaction->uuid, status: TransactionStatus::SUCCESS, gateway: 'gateway_a', amount: 100_000
        );

        // first callback: should move to SUCCESS
        $callbackRepo->create($payload);
        $this->assertEquals(TransactionStatus::SUCCESS, $transaction->fresh()->status);

        // second callback (same payload): should be idempotent and stay SUCCESS
        $callbackRepo->create($payload);
        $this->assertEquals(TransactionStatus::SUCCESS, $transaction->fresh()->status);
    }

    public function test_payment_router_rejects_pay_when_transaction_not_initiated(): void
    {
        $transaction = Transaction::factory()->create([
            'amount' => 100_000,
            'status' => TransactionStatus::SUCCESS,
        ]);

        $router = app(\App\Services\PaymentRouter::class);

        $response = $router->pay($transaction->uuid);

        $this->assertFalse($response->success);
        $this->assertEquals('Invalid transaction state', $response->message);
    }
}
