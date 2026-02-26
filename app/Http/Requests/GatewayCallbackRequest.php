<?php

namespace App\Http\Requests;

use App\Enums\TransactionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GatewayCallbackRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'transaction_uuid' => ['required','uuid','exists:transactions,uuid'],
            'status'            => [
                'required',
                Rule::in([
                    TransactionStatus::SUCCESS->value,
                    TransactionStatus::FAILED->value,
                ])
            ],
            'gateway' => 'required|string',
            'amount'            => [
                'required',
                'integer',
                'min:50000',
            ],
        ];
    }
}
