<?php

namespace App\Gateways\Contracts;


use App\Gateways\DTOs\GatewayResponse;
use App\Models\Transaction;

interface PaymentGatewayInterface
{
    public function pay(Transaction $transaction): GatewayResponse;

    public function refund(Transaction $transaction, int $amount): GatewayResponse;

    public function name(): string;

    public function supports(int $amount): bool;

    public function limit(): int;
}
