<?php

namespace App\Http\Controllers;

use App\Data\GatewayCallbackData;
use App\Http\Requests\GatewayCallbackRequest;
use App\Repositories\Contracts\PaymentCallbackRepositoryInterface;
use Illuminate\Http\JsonResponse;

class PaymentCallbackController extends Controller
{
    public function __construct(
        private PaymentCallbackRepositoryInterface $repository
    ) {}

    public function store(GatewayCallbackRequest $request): JsonResponse
    {
        try {
            $data = GatewayCallbackData::from($request->validated());
            $transaction = $this->repository->create($data);

            return response()->json([
                'success' => true,
                'status' => $transaction->status->value,
            ]);

        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }
}
