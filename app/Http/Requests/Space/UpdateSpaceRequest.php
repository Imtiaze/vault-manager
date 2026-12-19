<?php

namespace App\Http\Requests\Space;

use App\Enums\EntryType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSpaceRequest extends FormRequest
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
        $spaceId = $this->route('space')?->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', Rule::unique('spaces', 'slug')->ignore($spaceId)],
            'color_code' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'icon' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'enabled_modules' => ['nullable', 'array'],
            'enabled_modules.*' => ['string', Rule::in(['entries', 'credentials', 'bank_accounts', 'partners'])],
            'enabled_entry_types' => ['nullable', 'array'],
            'enabled_entry_types.*' => ['string', Rule::enum(EntryType::class)],
            'custom_entry_types' => ['nullable', 'array'],
            'custom_credential_types' => ['nullable', 'array'],
            'field_templates' => ['nullable', 'array'],
        ];
    }
}
