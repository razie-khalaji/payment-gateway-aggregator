<?php

namespace App\Repositories\Eloquent;

use App\Models\Refund;
use App\Repositories\Contracts\RefundRepositoryInterface;
use App\Data\RefundData;

class RefundRepository implements RefundRepositoryInterface
{
    public function create(RefundData $data): Refund
    {
        return Refund::create($data->toArray());
    }
}
