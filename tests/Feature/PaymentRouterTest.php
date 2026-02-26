<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Transaction;
use App\Enums\TransactionStatus;
use App\Gateways\Contracts\PaymentGatewayInterface;
use App\Gateways\DTOs\GatewayResponse;
use App\Services\PaymentRouter;
use App\Services\CircuitBreakerService;
use App\Repositories\Contracts\TransactionRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;

class PaymentRouterTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_selects_correct_gateway_based_on_amount(): void
    {
        $transaction = Transaction::factory()->create([
            'amount' => 300_000,
            'status' => TransactionStatus::INITIATED,
        ]);

        $gatewayLow = Mockery::mock(PaymentGatewayInterface::class);
        $gatewayLow->shouldReceive('supports')->with(300_000)->andReturn(true);
        $gatewayLow->shouldReceive('name')->andReturn('gateway_low');
        $gatewayLow->shouldReceive('limit')->andReturn(500_000);
        $gatewayLow->shouldReceive('pay')
            ->once()
            ->andReturn(new GatewayResponse(true, 'ref-low', 'ok'));

        $gatewayHigh = Mockery::mock(PaymentGatewayInterface::class);
        $gatewayHigh->shouldReceive('supports')->with(300_000)->andReturn(true);
        $gatewayHigh->shouldReceive('name')->andReturn('gateway_high');
        $gatewayHigh->shouldReceive('limit')->andReturn(5_000_000);
        $gatewayHigh->shouldReceive('pay')->never();

        $circuitBreaker = Mockery::mock(CircuitBreakerService::class);
        $circuitBreaker->shouldReceive('isDisabled')->andReturn(false);
        $circuitBreaker->shouldReceive('resetFailures')->once()->with('gateway_low');

        $router = new PaymentRouter(
            [$gatewayHigh, $gatewayLow], // intentionally unsorted
            $circuitBreaker,
            app(TransactionRepositoryInterface::class)
        );

        $response = $router->pay($transaction->uuid);

        $this->assertTrue($response->success);
        $this->assertEquals('ref-low', $response->reference);
    }

    public function test_it_fails_over_to_next_gateway(): void
    {
        $transaction = Transaction::factory()->create([
            'amount' => 300_000,
            'status' => TransactionStatus::INITIATED,
        ]);

        $failedGateway = Mockery::mock(PaymentGatewayInterface::class);
        $failedGateway->shouldReceive('supports')->with(300_000)->andReturn(true);
        $failedGateway->shouldReceive('name')->andReturn('gateway_a');
        $failedGateway->shouldReceive('limit')->andReturn(500_000);
        $failedGateway->shouldReceive('pay')
            ->once()
            ->andReturn(new GatewayResponse(false, null, 'fail'));

        $successGateway = Mockery::mock(PaymentGatewayInterface::class);
        $successGateway->shouldReceive('supports')->with(300_000)->andReturn(true);
        $successGateway->shouldReceive('name')->andReturn('gateway_b');
        $successGateway->shouldReceive('limit')->andReturn(5_000_000);
        $successGateway->shouldReceive('pay')
            ->once()
            ->andReturn(new GatewayResponse(true, 'ref456', 'ok'));

        $circuitBreaker = Mockery::mock(CircuitBreakerService::class);
        $circuitBreaker->shouldReceive('isDisabled')->andReturn(false);
        $circuitBreaker->shouldReceive('recordFailure')->once()->with('gateway_a');
        $circuitBreaker->shouldReceive('resetFailures')->once()->with('gateway_b');

        $router = new PaymentRouter(
            [$successGateway, $failedGateway], // intentionally unsorted by limit
            $circuitBreaker,
            app(TransactionRepositoryInterface::class)
        );

        $response = $router->pay($transaction->uuid);

        $this->assertTrue($response->success);
        $this->assertEquals('ref456', $response->reference);

        $this->assertEquals(TransactionStatus::PENDING, $transaction->fresh()->status);
        $this->assertEquals('gateway_b', $transaction->fresh()->gateway);
    }

    public function test_gateway_is_skipped_when_circuit_breaker_disabled(): void
    {
        $transaction = Transaction::factory()->create([
            'amount' => 300_000,
            'status' => TransactionStatus::INITIATED,
        ]);

        $gateway = Mockery::mock(PaymentGatewayInterface::class);
        $gateway->shouldReceive('supports')->with(300_000)->andReturn(true);
        $gateway->shouldReceive('name')->andReturn('gateway_a');
        $gateway->shouldReceive('limit')->andReturn(500_000);
        $gateway->shouldReceive('pay')->never();

        $circuitBreaker = Mockery::mock(CircuitBreakerService::class);
        $circuitBreaker->shouldReceive('isDisabled')->with('gateway_a')->andReturn(true);

        $router = new PaymentRouter(
            [$gateway],
            $circuitBreaker,
            app(TransactionRepositoryInterface::class)
        );

        $response = $router->pay($transaction->uuid);

        $this->assertFalse($response->success);
        $this->assertEquals(TransactionStatus::FAILED, $transaction->fresh()->status);
    }

    public function test_it_rejects_transactions_below_min_amount(): void
    {
        $transaction = Transaction::factory()->create([
            'amount' => 10_000,
            'status' => TransactionStatus::INITIATED,
        ]);

        // Use a real router instance (from container) if your DI config provides gateways.
        // Otherwise build it manually; but this is fine if app(PaymentRouter::class) resolves.
        $router = app(PaymentRouter::class);

        $response = $router->pay($transaction->uuid);

        $this->assertFalse($response->success);
        $this->assertStringContainsString('below minimum', strtolower($response->message ?? ''));
        $this->assertEquals(TransactionStatus::INITIATED, $transaction->fresh()->status);
    }

    public function test_status_is_updated_to_pending_after_successful_pay(): void
    {
        $transaction = Transaction::factory()->create([
            'amount' => 300_000,
            'status' => TransactionStatus::INITIATED,
        ]);

        $gateway = Mockery::mock(PaymentGatewayInterface::class);
        $gateway->shouldReceive('supports')->with(300_000)->andReturn(true);
        $gateway->shouldReceive('name')->andReturn('gateway_a');
        $gateway->shouldReceive('limit')->andReturn(500_000);
        $gateway->shouldReceive('pay')->once()
            ->andReturn(new GatewayResponse(true, 'ref789', 'ok'));

        $circuitBreaker = Mockery::mock(CircuitBreakerService::class);
        $circuitBreaker->shouldReceive('isDisabled')->andReturn(false);
        $circuitBreaker->shouldReceive('resetFailures')->once()->with('gateway_a');

        $router = new PaymentRouter(
            [$gateway],
            $circuitBreaker,
            app(TransactionRepositoryInterface::class)
        );

        $router->pay($transaction->uuid);

        $fresh = $transaction->fresh();
        $this->assertEquals(TransactionStatus::PENDING, $fresh->status);
        $this->assertEquals('gateway_a', $fresh->gateway);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
