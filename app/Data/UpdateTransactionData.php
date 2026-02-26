<?php

namespace App\Data;

use App\Enums\TransactionStatus;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapInputName(SnakeCaseMapper::class)]
#[MapOutputName(SnakeCaseMapper::class)]
class UpdateTransactionData extends Data
{
    public function __construct(
        public TransactionStatus $status,
        public ?string $gateway = null,
        public ?Carbon $paidAt = null,
        public ?int $refundedAmount = null,
    ) {}
}
