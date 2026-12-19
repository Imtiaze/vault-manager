<?php

namespace App\Http\Requests\Credential;

use App\Enums\CredentialType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCredentialRequest extends FormRequest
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
        $space = $this->route('space');
        $spaceId = $space?->id;
        $allowedTypes = $space
            ? array_keys($space->allCredentialTypeOptions())
            : array_map(fn (CredentialType $t) => $t->value, CredentialType::cases());

        return [
            'entry_id' => [
                'nullable',
                'integer',
                Rule::exists('entries', 'id')->where('space_id', $spaceId),
            ],
            'label' => ['required', 'string', 'max:255'],
            'credential_type' => ['required', 'string', 'max:50', Rule::in($allowedTypes)],
            'host_or_url' => ['nullable', 'string', 'max:2048'],
            'database_name' => ['nullable', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:500'],
            'password' => ['nullable', 'string', 'max:1000'],
            'extra_data' => ['nullable', 'array'],
        ];
    }
}
