<?php

namespace App\Http\Controllers;

use App\Models\JobImpor;
use App\Models\Prediction;
use App\Services\PrediksiQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index(Request $request, PrediksiQuery $prediksiQuery): View
    {
        $dataTersedia = Schema::hasTable('jobs_impor') && Schema::hasTable('predictions');

        $totalJobs = $dataTersedia ? JobImpor::actual()->count() : 0;
        $terlambat = $dataTersedia
            ? Prediction::whereHas('jobImpor', fn ($query) => $query->actual())
                ->where('predicted_class', true)
                ->count()
            : 0;
        $tidakTerlambat = $dataTersedia
            ? Prediction::whereHas('jobImpor', fn ($query) => $query->actual())
                ->where('predicted_class', false)
                ->count()
            : 0;
        $persentaseRisiko = $totalJobs > 0
            ? round(($terlambat / $totalJobs) * 100, 1)
            : 0.0;
        $daftarPrediksi = $dataTersedia
            ? $prediksiQuery->terfilter($request->only(['cari', 'status', 'algorithm']))->paginate(10)->withQueryString()
            : null;

        return view('dashboard.index', [
            'title' => 'Beranda & Unggah Data',
            'subtitle' => 'Dashboard analitik keterlambatan pengeluaran barang impor.',
            'totalJobs' => $totalJobs,
            'terlambat' => $terlambat,
            'tidakTerlambat' => $tidakTerlambat,
            'persentaseRisiko' => $persentaseRisiko,
            'dataTersedia' => $dataTersedia,
            'daftarPrediksi' => $daftarPrediksi,
            'filter' => $request->only(['cari', 'status', 'algorithm']),
        ]);
    }
}
