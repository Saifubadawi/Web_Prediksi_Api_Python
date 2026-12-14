<?php

namespace App\Http\Controllers;

use App\Models\Prediction;
use Illuminate\Contracts\View\View;

class HasilPrediksiController extends Controller
{
    public function index(?Prediction $prediction = null): View
    {
        if ($prediction !== null) {
            $prediction->loadMissing(['jobImpor', 'shapResults']);
        }

        return view('hasil-prediksi.index', [
            'title' => 'Hasil Prediksi & SHAP Lokal',
            'subtitle' => 'Detail prediksi dan interpretasi kontribusi fitur untuk satu pekerjaan impor.',
            'prediksiTerpilih' => $prediction,
            'riwayat' => Prediction::with('jobImpor')->orderByDesc('id')->take(10)->get(),
        ]);
    }
}
