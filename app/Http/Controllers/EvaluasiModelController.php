<?php

namespace App\Http\Controllers;

use App\Models\ModelEvaluation;
use App\Services\ShapFormatter;
use Illuminate\Contracts\View\View;

class EvaluasiModelController extends Controller
{
    public function index(ShapFormatter $shapFormatter): View
    {
        $evaluasi = ModelEvaluation::orderBy('algorithm')->get();
        $shapGlobal = $shapFormatter->muatGlobal(base_path((string) config('emkl.shap_global_file')));

        return view('evaluasi-model.index', [
            'title' => 'Evaluasi Model & SHAP Global',
            'subtitle' => 'Perbandingan performa model dan interpretasi fitur secara global.',
            'evaluasi' => $evaluasi,
            'terbaik' => $evaluasi->sortByDesc('roc_auc')->first(),
            'shapGlobal' => $shapGlobal,
        ]);
    }
}
