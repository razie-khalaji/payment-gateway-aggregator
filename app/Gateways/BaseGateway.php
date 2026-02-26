<?php

namespace App\Gateways;


use App\Gateways\Contracts\PaymentGatewayInterface;

abstract class BaseGateway implements PaymentGatewayInterface
{
    protected int $limit;
    protected string $gatewayName;

    public function __construct(string $key)
    {
        $cfg = config("gateways.$key");
        $this->limit = $cfg['limit'];
        $this->gatewayName = $cfg['name'];
    }

    public function supports(int $amount): bool
    {
        return $amount <= $this->limit;
    }

    protected function simulatePayment(): bool
    {
        $rate = (int) (config('gateways.mock_success_rate', 80));
        return random_int(1, 100) <= $rate;
    }

    public function name(): string
    {
        return $this->gatewayName;
    }

    public function limit(): int
    {
        return $this->limit;
    }
}
