<?php

namespace App\Gateways;

use App\Gateways\DTOs\GatewayResponse;
use App\Models\Transaction;

class GatewayC extends BaseGateway
{
    public function __construct()
    {
        parent::__construct('C');
    }

    public function pay(Transaction $transaction): GatewayResponse
    {
        if (!$this->supports($transaction->amount)) {
            return new GatewayResponse(false, null, 'Amount exceeds limit');
        }

        if (!$this->simulatePayment()) {
            return new GatewayResponse(false, null, "{$this->name()} failed");
        }

        return new GatewayResponse(true, uniqid('C_'));
    }

    public function refund(Transaction $transaction, int $amount): GatewayResponse
    {
        return new GatewayResponse(true, uniqid('RA_'));
    }
}
