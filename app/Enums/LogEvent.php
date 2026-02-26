<?php

namespace App\Enums;

enum LogEvent: string
{
    case REFUND_PROCESSED = 'refund_processed';
    case PAYMENT_ATTEMPT = 'payment_attempt';
    case PAYMENT_FAILED_NO_GATEWAY = 'payment_failed_no_gateway';
    case PAYMENT_FAILED_ALL_GATEWAYS = 'payment_failed_all_gateways';
    case CALLBACK_IDEMPOTENT = 'callback_idempotent';
    case CALLBACK_AMOUNT_MISMATCH = 'callback_amount_mismatch';
    case CALLBACK_PROCESSED = 'callback_processed';
    case CALLBACK_GATEWAY_MISMATCH='callback_gateway_mismatch';
}
