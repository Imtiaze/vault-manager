<?php

namespace App\Http\Requests\Entry;

use App\Enums\EntryType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEntryRequest extends FormRequest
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
        $allowed = $space
            ? array_keys($space->allEntryTypeOptions())
            : array_map(fn (EntryType $t) => $t->value, EntryType::cases());

        return [
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'max:50', Rule::in($allowed)],
            'url' => ['nullable', 'url', 'max:2048'],
            'metadata' => ['nullable', 'array'],
            'notes' => ['nullable', 'string', 'max:10000'],
        ];
    }
}
