<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ProsesDatasetRequest extends FormRequest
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'dataset' => [
                'required',
                'file',
                'mimes:csv,txt,xlsx',
                'extensions:csv,xlsx',
                'max:'.config('emkl.ukuran_maksimal_kb'),
            ],
            'algorithm' => ['required', 'in:random_forest,xgboost'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'dataset.required' => 'File dataset wajib diunggah.',
            'dataset.file' => 'Dataset harus berupa file.',
            'dataset.mimes' => 'Format dataset harus CSV atau XLSX.',
            'dataset.extensions' => 'Format dataset harus CSV atau XLSX.',
            'dataset.max' => 'Ukuran dataset maksimal 50 MB.',
            'algorithm.required' => 'Algoritma wajib dipilih.',
            'algorithm.in' => 'Algoritma tidak dikenali.',
        ];
    }
}
