<?php

namespace App\Http\Controllers;

use App\Repositories\Contracts\ReportRepositoryInterface;

class TransactionSummaryController extends Controller
{
    public function __construct(private ReportRepositoryInterface $repository) {}

    public function index()
    {
        return response()->json([
            'success' => true,
            'data' => $this->repository->transactionSummary()
        ]);
    }
}
