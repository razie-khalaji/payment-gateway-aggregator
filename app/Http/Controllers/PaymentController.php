<?php

namespace App\Http\Controllers;

use App\Services\PaymentRouter;
use App\Models\Transaction;

class PaymentController extends Controller
{
    protected PaymentRouter $router;

    public function __construct(PaymentRouter $router)
    {
        $this->router = $router;
    }

    public function store(Transaction $transaction)
    {
        $response = $this->router->pay($transaction->uuid);

        return response()->json([
            'success' => $response->success,
            'reference' => $response->reference,
            'message' => $response->message,
        ], $response->success ? 200 : 400);
    }
}
