<?php

namespace App\Http\Controllers;

use App\Models\Prediction;
use App\Services\ShapFormatter;
use Illuminate\Contracts\View\View;

class HasilPrediksiController extends Controller
{
    public function index(ShapFormatter $shapFormatter, ?Prediction $prediction = null): View
    {
        $prediksiTerpilih = $prediction ?? Prediction::with(['jobImpor', 'shapResults'])
            ->orderByDesc('id')
            ->first();

        $prediksiTerpilih?->loadMissing(['jobImpor', 'shapResults']);

        $shapLokal = $prediksiTerpilih
            ? $shapFormatter->ringkasLokal($prediksiTerpilih->shapResults)
            : ['fiturUtama' => [], 'detailTeratas' => []];

        return view('hasil-prediksi.index', [
            'title' => 'Hasil Prediksi & SHAP Lokal',
            'subtitle' => 'Detail prediksi dan interpretasi kontribusi fitur untuk satu pekerjaan impor.',
            'prediksiTerpilih' => $prediksiTerpilih,
            'shapLokal' => $shapLokal,
            'riwayat' => Prediction::with('jobImpor')->orderByDesc('id')->take(10)->get(),
        ]);
    }
}
