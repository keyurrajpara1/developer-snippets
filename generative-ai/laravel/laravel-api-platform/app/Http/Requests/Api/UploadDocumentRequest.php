<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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

            'document_type' => [
                'required',
                'string',
                Rule::in([
                    'invoice',
                    'contract',
                    'form',
                    'general',
                ]),
            ],

            'processing_type' => [
                'required',
                'string',
                Rule::in([
                    'extraction',
                    'summarization',
                    'classification',
                    'question_answering',
                ]),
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

            'document_type.required' => 'Please select a document type.',
            'document_type.in' => 'The selected document type is invalid.',

            'processing_type.required' => 'Please select a processing type.',
            'processing_type.in' => 'The selected processing type is invalid.',
        ];
    }

    protected function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $documentType = $this->input('document_type');
            $processingType = $this->input('processing_type');

            $isSupported =
                $processingType === 'extraction' &&
                in_array($documentType, ['invoice', 'contract', 'form'], true);

            if (!$isSupported) {
                $validator->errors()->add(
                    'processing_type',
                    'The selected document and processing type combination is not currently supported.'
                );
            }
        });
    }
}
