<?php

namespace App\Http\Controllers;

use App\Models\Prediction;
use App\Services\ShapFormatter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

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

    public function destroy(Request $request, Prediction $prediction): RedirectResponse
    {
        $predictionId = $prediction->id;
        $job = $prediction->jobImpor;
        $prediction->delete();

        if ($job && ! $job->predictions()->exists()) {
            $job->delete();
        }

        $redirect = $request->string('redirect_to')->toString();
        $target = (str_starts_with($redirect, '/') && ! str_starts_with($redirect, '//'))
            ? $redirect
            : route('dashboard.index');

        $deletedDetailUrl = route('hasil-prediksi.index', $predictionId, false);
        if (str_contains($target, $deletedDetailUrl)) {
            $target = route('dashboard.index');
        }

        return redirect()->to($target)->with('status', 'Data prediksi berhasil dihapus.');
    }
}
