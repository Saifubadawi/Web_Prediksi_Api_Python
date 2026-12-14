<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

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
            'id_job' => ['nullable', 'string', 'max:50', 'unique:jobs_impor,id_job'],
            'tgl_sandar' => ['required', 'date_format:Y-m-d'],
            'tgl_pib' => ['required', 'date_format:Y-m-d', 'after_or_equal:tgl_sandar'],
            'jenis_barang' => ['required', 'string', 'max:150'],
            'kode_importir' => ['required', 'string', 'max:100'],
            'pelayaran' => ['required', 'string', 'max:150'],
            'pelabuhan' => ['required', 'string', 'max:150'],
            'jumlah_kontainer' => ['required', 'integer', 'min:1'],
            'jenis_kontainer' => ['required', 'string', 'max:100'],
            'algorithm' => ['required', 'in:random_forest,xgboost'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_job.unique' => 'ID Job sudah digunakan.',
            'tgl_sandar.required' => 'Tanggal sandar wajib diisi.',
            'tgl_sandar.date_format' => 'Tanggal sandar harus berformat YYYY-MM-DD.',
            'tgl_pib.required' => 'Tanggal PIB wajib diisi.',
            'tgl_pib.date_format' => 'Tanggal PIB harus berformat YYYY-MM-DD.',
            'tgl_pib.after_or_equal' => 'Tanggal PIB tidak boleh sebelum tanggal sandar.',
            'jumlah_kontainer.min' => 'Jumlah kontainer minimal 1.',
            'algorithm.required' => 'Algoritma wajib dipilih.',
            'algorithm.in' => 'Algoritma tidak dikenali.',
        ];
    }
}
