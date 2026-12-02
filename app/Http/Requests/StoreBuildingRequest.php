<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBuildingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'bulding_no' => 'required|string|max:100',
            'ploat_no' => 'nullable|string|max:100',
            'name' => 'required|string|max:255',
            'address' => 'required|string',
            'description' => 'nullable|string',
            'remarks1' => 'nullable|string|max:255',
            'remarks2' => 'nullable|string|max:255',
            'latitude' => 'nullable|string|max:100',
            'longitute' => 'nullable|string|max:100',
            'landmark' => 'nullable|string|max:255',
            'status' => 'required|in:0,1',

            'doc_type' => 'nullable|array',
            'doc_type.*' => 'nullable|exists:doc_type,id',
            'doc_number' => 'nullable|array',
            'doc_number.*' => 'nullable|string|max:255',
            'doc_issue_date' => 'nullable|array',
            'doc_issue_date.*' => 'nullable|date',
            'doc_expiry_date' => 'nullable|array',
            'doc_expiry_date.*' => 'nullable|date|after_or_equal:doc_issue_date.*',
            'document' => 'nullable|array',
            'document.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:5120',
        ];
    }

    public function messages(): array
    {
        return [
            'bulding_no.required' => 'Building number is required.',
            'name.required' => 'Building name is required.',
            'address.required' => 'Address is required.',
            'status.required' => 'Building status is required.',
            'document.*.mimes' => 'Document must be pdf, jpg, jpeg, png, doc, or docx.',
            'document.*.max' => 'Each document must be less than 5MB.',
        ];
    }
}