<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Transaction;
use App\Enums\TransactionStatus;
use App\Services\RefundService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

class RefundServiceTest extends TestCase
{
    use RefreshDatabase;

    private RefundService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(RefundService::class);
    }

    public function test_full_refund_succeeds(): void
    {
        $transaction = Transaction::factory()->create([
            'amount' => 100_000,
            'status' => TransactionStatus::SUCCESS,
            'refunded_amount' => 0,
            'paid_at' => now(),
        ]);

        $refund = $this->service->refund($transaction, 100_000);

        $this->assertEquals(100_000, $refund->amount);

        $fresh = $transaction->fresh();
        $this->assertEquals(TransactionStatus::REFUNDED, $fresh->status);
        $this->assertEquals(100_000, $fresh->refunded_amount);

        $this->assertDatabaseHas('refunds', [
            'transaction_id' => $transaction->id,
            'amount' => 100_000,
        ]);
    }

    public function test_partial_refund_succeeds(): void
    {
        $transaction = Transaction::factory()->create([
            'amount' => 100_000,
            'status' => TransactionStatus::SUCCESS,
            'refunded_amount' => 0,
            'paid_at' => now(),
        ]);

        $refund = $this->service->refund($transaction, 40_000);

        $this->assertEquals(40_000, $refund->amount);

        $fresh = $transaction->fresh();
        $this->assertEquals(TransactionStatus::SUCCESS, $fresh->status);
        $this->assertEquals(40_000, $fresh->refunded_amount);

        $this->assertDatabaseHas('refunds', [
            'transaction_id' => $transaction->id,
            'amount' => 40_000,
        ]);
    }

    public function test_refund_fails_if_transaction_not_success(): void
    {
        $transaction = Transaction::factory()->create([
            'amount' => 50_000,
            'status' => TransactionStatus::FAILED,
            'refunded_amount' => 0,
        ]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Only successful transactions can be refunded');

        $this->service->refund($transaction, 10_000);
    }

    public function test_refund_fails_if_window_expired(): void
    {
        // Make time deterministic
        Carbon::setTestNow(now());

        $transaction = Transaction::factory()->create([
            'amount' => 50_000,
            'status' => TransactionStatus::SUCCESS,
            'refunded_amount' => 0,
            // Service uses paid_at if present, else created_at
            'paid_at' => now()->subHours(100),
        ]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Refund window has expired');

        $this->service->refund($transaction, 10_000);

        Carbon::setTestNow(); // reset
    }

    public function test_refund_fails_if_exceeds_original_amount(): void
    {
        $transaction = Transaction::factory()->create([
            'amount' => 50_000,
            'status' => TransactionStatus::SUCCESS,
            'refunded_amount' => 30_000,
            'paid_at' => now(),
        ]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Refund exceeds original transaction amount');

        $this->service->refund($transaction, 30_000);
    }

    public function test_multiple_refunds_cannot_exceed_original_amount(): void
    {
        $transaction = Transaction::factory()->create([
            'amount' => 50_000,
            'status' => TransactionStatus::SUCCESS,
            'refunded_amount' => 0,
            'paid_at' => now(),
        ]);

        $this->service->refund($transaction, 30_000);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Refund exceeds original transaction amount');

        // pass a fresh model to ensure we read latest state
        $this->service->refund($transaction->fresh(), 30_000);
    }

    public function test_refund_amount_must_be_positive(): void
    {
        $transaction = Transaction::factory()->create([
            'amount' => 50_000,
            'status' => TransactionStatus::SUCCESS,
            'refunded_amount' => 0,
            'paid_at' => now(),
        ]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Refund amount must be greater than 0');

        $this->service->refund($transaction, 0);
    }
}
