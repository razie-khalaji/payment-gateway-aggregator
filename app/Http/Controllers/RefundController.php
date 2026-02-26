<?php

namespace App\Http\Controllers;

use App\Data\RefundData;
use App\Http\Requests\RefundRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\RefundService;
use App\Models\Transaction;

class RefundController extends Controller
{
    protected RefundService $refundService;

    public function __construct(RefundService $refundService)
    {
        $this->refundService = $refundService;
    }

    public function store(RefundRequest $request, Transaction $transaction): JsonResponse
    {
        $data = RefundData::from($request->validated());

        try {
            $refund = $this->refundService->refund($transaction, $data->amount);

            return response()->json([
                'success' => true,
                'refund_id' => $refund->id,
                'amount' => $refund->amount,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }
}
