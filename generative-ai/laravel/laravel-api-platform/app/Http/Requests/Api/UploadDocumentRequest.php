<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class UploadDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'mimes:pdf',
                'max:10240',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Please select a PDF document.',
            'file.file' => 'The uploaded document is invalid.',
            'file.mimes' => 'Only PDF documents are allowed.',
            'file.max' => 'The document size cannot exceed 10 MB.',
        ];
    }
}
