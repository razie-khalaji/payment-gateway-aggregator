<?php

namespace App\Gateways\DTOs;

class GatewayResponse
{
    public function __construct(
        public bool $success,
        public ?string $reference = null,
        public ?string $message = null,
    ) {}
}
