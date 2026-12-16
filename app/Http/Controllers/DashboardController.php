<?php

namespace App\Http\Controllers;

use App\Models\JobImpor;
use App\Models\Prediction;
use App\Services\PrediksiQuery;
use App\StatusData;
use App\StatusValidasi;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index(Request $request, PrediksiQuery $prediksiQuery): View
    {
        $dataTersedia = Schema::hasTable('jobs_impor') && Schema::hasTable('predictions');

        $totalActual = $dataTersedia ? JobImpor::where('status_data', StatusData::Actual)->count() : 0;
        $totalDemo = $dataTersedia ? JobImpor::where('status_data', StatusData::Demo)->count() : 0;
        $totalMenungguVerifikasi = $dataTersedia ? JobImpor::where('status_data', StatusData::MenungguVerifikasi)->count() : 0;
        $totalValid = $dataTersedia ? JobImpor::where('status_validasi', StatusValidasi::Valid)->count() : 0;
        $totalTidakValid = $dataTersedia ? JobImpor::where('status_validasi', StatusValidasi::TidakValid)->count() : 0;

        $actualValid = $dataTersedia ? JobImpor::query()->actualValid() : null;
        $totalActualValid = $actualValid ? (clone $actualValid)->count() : 0;
        $terlambat = $dataTersedia
            ? Prediction::query()
                ->whereHas('jobImpor', fn ($query) => $query->actualValid())
                ->where('predicted_class', true)
                ->whereIn('id', function ($q): void {
                    $q->selectRaw('MAX(id)')->from('predictions')->groupBy('job_id');
                })
                ->count()
            : 0;
        $tidakTerlambat = $dataTersedia
            ? Prediction::query()
                ->whereHas('jobImpor', fn ($query) => $query->actualValid())
                ->where('predicted_class', false)
                ->whereIn('id', function ($q): void {
                    $q->selectRaw('MAX(id)')->from('predictions')->groupBy('job_id');
                })
                ->count()
            : 0;
        $jumlahBerprediksi = $dataTersedia
            ? Prediction::query()->whereHas('jobImpor')->distinct('job_id')->count('job_id')
            : 0;

        $persentaseRisiko = $totalActualValid > 0
            ? round(($terlambat / $totalActualValid) * 100, 1)
            : 0.0;

        $daftarPrediksi = $dataTersedia
            ? $prediksiQuery->terfilter($request->only(['cari', 'status', 'algorithm', 'status_data', 'jenis_barang', 'pelabuhan', 'periode_dari', 'periode_sampai']))
                ->paginate(10)
                ->withQueryString()
            : null;

        $opsiJenisBarang = $dataTersedia ? JobImpor::query()->whereNotNull('jenis_barang')->distinct()->orderBy('jenis_barang')->limit(100)->pluck('jenis_barang') : collect();
        $opsiPelabuhan = $dataTersedia ? JobImpor::query()->whereNotNull('pelabuhan')->distinct()->orderBy('pelabuhan')->limit(100)->pluck('pelabuhan') : collect();

        return view('dashboard.index', [
            'title' => 'Beranda & Unggah Data',
            'subtitle' => 'Dashboard analitik keterlambatan pengeluaran barang impor.',
            'totalActual' => $totalActual,
            'totalDemo' => $totalDemo,
            'totalMenungguVerifikasi' => $totalMenungguVerifikasi,
            'totalValid' => $totalValid,
            'totalTidakValid' => $totalTidakValid,
            'totalActualValid' => $totalActualValid,
            'terlambat' => $terlambat,
            'tidakTerlambat' => $tidakTerlambat,
            'jumlahBerprediksi' => $jumlahBerprediksi,
            'persentaseRisiko' => $persentaseRisiko,
            'dataTersedia' => $dataTersedia,
            'daftarPrediksi' => $daftarPrediksi,
            'opsiJenisBarang' => $opsiJenisBarang,
            'opsiPelabuhan' => $opsiPelabuhan,
            'filter' => $request->only(['cari', 'status', 'algorithm', 'status_data', 'jenis_barang', 'pelabuhan', 'periode_dari', 'periode_sampai']),
        ]);
    }
}
