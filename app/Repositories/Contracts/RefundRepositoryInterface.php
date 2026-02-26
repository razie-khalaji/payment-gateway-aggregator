<?php

namespace App\Repositories\Contracts;

use App\Models\Refund;
use App\Data\RefundData;

interface RefundRepositoryInterface
{
    public function create(RefundData $data): Refund;
}
