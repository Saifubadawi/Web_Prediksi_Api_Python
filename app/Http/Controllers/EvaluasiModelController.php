<?php

namespace App\Http\Controllers;

use App\Models\ModelEvaluation;
use Illuminate\Contracts\View\View;

class EvaluasiModelController extends Controller
{
    public function index(): View
    {
        $evaluasi = ModelEvaluation::orderBy('algorithm')->get();

        return view('evaluasi-model.index', [
            'title' => 'Evaluasi Model & SHAP Global',
            'subtitle' => 'Perbandingan performa model dan interpretasi fitur secara global.',
            'evaluasi' => $evaluasi,
            'terbaik' => $evaluasi->sortByDesc('roc_auc')->first(),
        ]);
    }
}
