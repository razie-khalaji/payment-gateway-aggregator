<?php

namespace App\Data;

use App\Enums\TransactionStatus;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapInputName(SnakeCaseMapper::class)]
#[MapOutputName(SnakeCaseMapper::class)]
class GatewayCallbackData extends Data
{
    public function __construct(
        public string $transactionUuid,
        public TransactionStatus $status,
        public string $gateway,
        public int $amount,
    ) {}
}
