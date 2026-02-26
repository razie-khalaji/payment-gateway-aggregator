<?php

namespace App\Repositories\Contracts;

use App\Data\GatewayCallbackData;
use App\Models\Refund;
use App\Data\RefundData;
use App\Models\Transaction;
use Illuminate\Pagination\LengthAwarePaginator;

interface ReportRepositoryInterface
{
    public function transactionSummary(): array;
    public function gatewaySuccessRate(): array;
}
