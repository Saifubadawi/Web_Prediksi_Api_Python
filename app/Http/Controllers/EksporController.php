<?php

namespace App\Http\Controllers;

use App\Services\PrediksiQuery;
use App\SumberData;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EksporController extends Controller
{
    public function index(Request $request, PrediksiQuery $prediksiQuery): StreamedResponse
    {
        $nama = 'riwayat-prediksi-'.now()->format('Ymd-His').'.csv';
        $filter = $request->only(['cari', 'status', 'algorithm', 'status_data', 'jenis_barang', 'pelabuhan', 'periode_dari', 'periode_sampai']);

        return response()->streamDownload(function () use ($filter, $prediksiQuery): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'ID Job Asli', 'Kode Job Sistem', 'Tanggal Sandar', 'Tanggal PIB', 'Jenis Barang', 'Kode Importir',
                'Pelayaran', 'Pelabuhan', 'Jumlah Kontainer', 'Jenis Kontainer',
                'Algoritma', 'Probabilitas', 'Status Prediksi', 'Status Data', 'Status Validasi', 'Sumber Data', 'Waktu Prediksi',
            ]);

            $prediksiQuery->terfilter($filter)->chunk(200, function ($data) use ($handle): void {
                foreach ($data as $prediksi) {
                    $demo = $prediksi->model_version === 'DEMO';
                    $job = $prediksi->jobImpor;
                    $statusData = $job->status_data?->value ?? ($job->sumber_data instanceof SumberData ? $job->sumber_data->value : (string) $job->sumber_data);

                    fputcsv($handle, [
                        $job->id_job_asli ?? '',
                        $job->kode_job_sistem ?? $job->id_job,
                        $job->tgl_sandar?->toDateString(),
                        $job->tgl_pib?->toDateString(),
                        $job->jenis_barang,
                        $job->kode_importir,
                        $job->pelayaran,
                        $job->pelabuhan,
                        $job->jumlah_kontainer,
                        $job->jenis_kontainer,
                        $prediksi->algorithm,
                        $demo ? 'DEMO' : number_format((float) $prediksi->probability, 6, '.', ''),
                        $demo ? 'DEMO' : ($prediksi->predicted_class ? 'Terlambat' : 'Tidak Terlambat'),
                        $statusData,
                        $job->status_validasi?->value ?? 'valid',
                        $job->sumber_dokumen ?? '',
                        $prediksi->created_at?->format('Y-m-d H:i:s'),
                    ]);
                }
            });

            fclose($handle);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
