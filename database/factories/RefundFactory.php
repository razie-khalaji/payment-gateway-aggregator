<?php

namespace Database\Factories;

use App\Models\Refund;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Refund>
 */
class RefundFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    protected $model = Refund::class;

    public function definition(): array
    {
        return [
            'transaction_id' => Transaction::factory(),
            'amount' => $this->faker->numberBetween(10000, 50000),
        ];
    }
}
