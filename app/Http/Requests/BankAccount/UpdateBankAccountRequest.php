<?php

namespace App\Http\Requests\BankAccount;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBankAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'institution_name' => ['required', 'string', 'max:255'],
            'account_type' => ['required', 'string', Rule::in(['bank', 'mobile_wallet', 'global_payment', 'card'])],
            'account_holder' => ['nullable', 'string', 'max:255'],
            'account_number' => ['required', 'string', 'max:100'],
            'branch_name' => ['nullable', 'string', 'max:255'],
            'routing_number' => ['nullable', 'string', 'max:50'],
            'swift_code' => ['nullable', 'string', 'max:50'],
            'currency' => ['nullable', 'string', 'max:20'],
            'ibanking_username' => ['nullable', 'string', 'max:255'],
            'ibanking_password' => ['nullable', 'string', 'max:500'],
            'card_number' => ['nullable', 'string', 'max:50'],
            'card_expiry' => ['nullable', 'string', 'max:20'],
            'pin_or_tpin' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
