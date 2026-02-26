<?php

namespace App\Repositories\Contracts;

use App\Data\GatewayCallbackData;
use App\Models\Transaction;

interface PaymentCallbackRepositoryInterface
{
    public function create(GatewayCallbackData $data): Transaction;
}
