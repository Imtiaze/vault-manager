<?php

namespace App\Http\Requests\Attachment;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAttachmentRequest extends FormRequest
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
            'attachable_type' => ['required', 'string', Rule::in(['space', 'partner', 'entry', 'bank_account'])],
            'attachable_id' => ['required', 'integer', 'min:1'],
            'file' => [
                'required',
                'file',
                'max:20480',
                'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx,csv,txt,zip,pptx,ppt,sql',
            ],
            'category' => ['nullable', 'string', 'max:50'],
        ];
    }
}
