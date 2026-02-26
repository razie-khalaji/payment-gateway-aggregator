<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\PaymentController;
use App\Http\Controllers\RefundController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\PaymentCallbackController;
use App\Http\Controllers\TransactionSummaryController;
use App\Http\Controllers\GatewaySuccessRateController;

Route::apiResource('transactions', TransactionController::class)->only(['index','store','show']);

Route::post('transactions/{transaction}/pay', [PaymentController::class, 'store'])
    ->middleware('throttle:30,1');

Route::post('transactions/{transaction}/refund', [RefundController::class, 'store'])
    ->middleware('throttle:10,1');

Route::post('/payments/callback', [PaymentCallbackController::class, 'store'])
    ->middleware('throttle:120,1');

Route::get('/report/transactions', [TransactionSummaryController::class, 'index']);
Route::get('/report/gateways', [GatewaySuccessRateController::class, 'index']);
