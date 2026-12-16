<?php

namespace App\Http\Requests;

use App\StatusData;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'sumber_data' => ['required', Rule::in(array_column(StatusData::cases(), 'value'))],
            'mode' => ['nullable', Rule::in(['preview', 'commit'])],
            'mapping' => ['nullable', 'array'],
            'mapping.*' => ['nullable', 'string', 'max:150'],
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
            'sumber_data.required' => 'Jenis data wajib dipilih (ACTUAL/DEMO/Menunggu Verifikasi).',
            'sumber_data.in' => 'Jenis data tidak dikenali.',
        ];
    }
}
