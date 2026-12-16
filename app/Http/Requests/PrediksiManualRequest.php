<?php

namespace App\Http\Requests;

use App\StatusData;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PrediksiManualRequest extends FormRequest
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
            'id_job_asli' => ['nullable', 'string', 'max:100'],
            'tgl_sandar' => ['required', 'date_format:Y-m-d'],
            'tgl_pib' => ['required', 'date_format:Y-m-d', 'after_or_equal:tgl_sandar'],
            'jenis_barang' => ['required', 'string', 'max:150'],
            'kode_importir' => ['required', 'string', 'max:100'],
            'pelayaran' => ['required', 'string', 'max:150'],
            'pelabuhan' => ['required', 'string', 'max:150'],
            'jumlah_kontainer' => ['required', 'integer', 'min:1'],
            'jenis_kontainer' => ['required', 'string', 'max:100'],
            'algorithm' => ['required', 'in:random_forest,xgboost'],
            'sumber_data' => ['required', Rule::in(array_column(StatusData::cases(), 'value'))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_job_asli.max' => 'ID Job Asli maksimal 100 karakter.',
            'tgl_sandar.required' => 'Tanggal sandar wajib diisi.',
            'tgl_sandar.date_format' => 'Tanggal sandar harus berformat YYYY-MM-DD.',
            'tgl_pib.required' => 'Tanggal PIB wajib diisi.',
            'tgl_pib.date_format' => 'Tanggal PIB harus berformat YYYY-MM-DD.',
            'tgl_pib.after_or_equal' => 'Tanggal PIB tidak boleh sebelum tanggal sandar.',
            'jumlah_kontainer.min' => 'Jumlah kontainer minimal 1.',
            'algorithm.required' => 'Algoritma wajib dipilih.',
            'algorithm.in' => 'Algoritma tidak dikenali.',
            'sumber_data.required' => 'Jenis data wajib dipilih.',
            'sumber_data.in' => 'Jenis data tidak dikenali.',
        ];
    }
}
