<?php

namespace App\Http\Controllers;

use App\Actions\SimpanPrediksi;
use App\Http\Requests\PrediksiManualRequest;
use App\StatusData;
use Carbon\Carbon;

class InputJobController extends Controller
{
    public function index()
    {
        return view('input-job.index', [
            'title' => 'Input Job Manual',
            'subtitle' => 'Formulir prediksi risiko keterlambatan untuk satu pekerjaan impor.',
            'kategori' => config('emkl'),
        ]);
    }

    public function store(PrediksiManualRequest $request, SimpanPrediksi $simpanPrediksi)
    {
        $data = $request->validated();
        $tanggalSandar = Carbon::parse($data['tgl_sandar'])->startOfDay();
        $tanggalPib = Carbon::parse($data['tgl_pib'])->startOfDay();

        $data['id_job_asli'] = filled($data['id_job_asli'] ?? null) ? trim((string) $data['id_job_asli']) : null;
        $data['jeda_sandar_pib'] = $tanggalSandar->diffInDays($tanggalPib, false);
        $data['hari_pib'] = (int) $tanggalPib->day;
        $data['bulan_pib'] = (int) $tanggalPib->month;
        $data['status_data'] = $data['sumber_data'] ?? StatusData::MenungguVerifikasi->value;
        $data['sumber_dokumen'] = 'input-manual';
        $data['uploaded_by'] = $request->user()?->id;
        $data['uploaded_at'] = now();

        $prediksi = $simpanPrediksi->handle($data);

        return redirect()->route('hasil-prediksi.index', ['prediction' => $prediksi->id])
            ->with('status', 'Prediksi berhasil disimpan.');
    }
}
