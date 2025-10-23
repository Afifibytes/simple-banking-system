<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransferRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'to_account_number' => ['required', 'string', 'size:10', 'exists:accounts,account_number'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:1000000'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'to_account_number.required' => 'Please enter the destination account number.',
            'to_account_number.size' => 'Account number must be exactly 10 digits.',
            'to_account_number.exists' => 'The destination account does not exist.',
            'amount.required' => 'Please enter an amount to transfer.',
            'amount.numeric' => 'The amount must be a valid number.',
            'amount.min' => 'The minimum transfer amount is $0.01.',
            'amount.max' => 'The maximum transfer amount is $1,000,000.00.',
        ];
    }
}

