<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransactionStoreRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'amount' => 'required|integer|min:50000',
            'idempotency_key' => 'required|string|max:255',
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
