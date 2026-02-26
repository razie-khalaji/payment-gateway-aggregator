<?php

namespace Database\Factories;

use App\Enums\TransactionStatus;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Transaction>
 */
class TransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    protected $model = Transaction::class;

    public function definition(): array
    {
        return [
            'uuid' => $this->faker->uuid(),
            'amount' => $this->faker->numberBetween(50000, 10000000),
            'gateway' => null,
            'status' => TransactionStatus::INITIATED,
            'idempotency_key' => $this->faker->uuid(),
            'refunded_amount' => 0,
            'paid_at' => null,
        ];
    }
}
