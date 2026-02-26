<?php

namespace App\Enums;

enum TransactionStatus: int
{
    case INITIATED = 1;
    case PENDING = 2;
    case SUCCESS = 3;
    case FAILED = 4;
    case REFUNDED = 5;
}
