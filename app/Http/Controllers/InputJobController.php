<?php

namespace App\Http\Controllers;

use App\Actions\SimpanPrediksi;
use App\Http\Requests\PrediksiManualRequest;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class InputJobController extends Controller
{
    public function index(): View
    {
        return view('input-job.index', [
            'title' => 'Input Job Manual',
            'subtitle' => 'Formulir prediksi risiko keterlambatan untuk satu pekerjaan impor.',
            'kategori' => config('emkl'),
        ]);
    }

    public function store(PrediksiManualRequest $request, SimpanPrediksi $simpanPrediksi): RedirectResponse
    {
        $data = $request->validated();
        $tanggalSandar = Carbon::parse($data['tgl_sandar'])->startOfDay();
        $tanggalPib = Carbon::parse($data['tgl_pib'])->startOfDay();

        $data['id_job'] = filled($data['id_job'] ?? null)
            ? $data['id_job']
            : 'IMP-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        $data['jeda_sandar_pib'] = $tanggalSandar->diffInDays($tanggalPib, false);
        $data['hari_pib'] = (int) $tanggalPib->day;
        $data['bulan_pib'] = (int) $tanggalPib->month;

        $prediksi = $simpanPrediksi->handle($data);

        return redirect()->route('hasil-prediksi.index', ['prediction' => $prediksi->id])
            ->with('status', 'Prediksi berhasil disimpan.');
    }
}
