<?php

namespace App\Http\Controllers;

use App\Data\CreateTransactionData;
use App\Http\Requests\TransactionStoreRequest;
use App\Models\Transaction;
use App\Repositories\Contracts\TransactionRepositoryInterface;

class TransactionController extends Controller
{
    public function __construct(private TransactionRepositoryInterface $transactions)
    {
    }

    public function index()
    {
        return response()->json($this->transactions->all());
    }

    public function store(TransactionStoreRequest $request)
    {
        $data = CreateTransactionData::from($request->validated());

        $transaction = $this->transactions->create($data);

        return response()->json($transaction, 201);
    }

    public function show(Transaction $transaction)
    {
        return response()->json($transaction);
    }
}
