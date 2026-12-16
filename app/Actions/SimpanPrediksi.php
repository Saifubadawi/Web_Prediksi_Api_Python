<?php

namespace App\Actions;

use App\Models\JobImpor;
use App\Models\Prediction;
use App\PredictionClient;
use App\StatusData;
use App\StatusValidasi;
use App\SumberData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SimpanPrediksi
{
    public function __construct(private PredictionClient $predictionClient) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): Prediction
    {
        $statusData = $this->resolveStatusData($data);
        $statusValidasi = StatusValidasi::Valid;
        $kodeJobSistem = $this->generateKodeJobSistem();
        $idJobAsli = $this->normalisasiIdJobAsli($data['id_job_asli'] ?? $data['id_job'] ?? null);

        return DB::transaction(function () use ($data, $statusData, $statusValidasi, $kodeJobSistem, $idJobAsli): Prediction {
            $job = JobImpor::create([
                'id_job' => $kodeJobSistem,
                'id_job_asli' => $idJobAsli,
                'kode_job_sistem' => $kodeJobSistem,
                'tgl_sandar' => $data['tgl_sandar'],
                'tgl_pib' => $data['tgl_pib'],
                'jenis_barang' => $data['jenis_barang'],
                'kode_importir' => $data['kode_importir'],
                'pelayaran' => $data['pelayaran'],
                'pelabuhan' => $data['pelabuhan'],
                'jumlah_kontainer' => $data['jumlah_kontainer'],
                'jenis_kontainer' => $data['jenis_kontainer'],
                'jeda_sandar_pib' => $data['jeda_sandar_pib'],
                'hari_pib' => $data['hari_pib'],
                'bulan_pib' => $data['bulan_pib'],
                'sumber_data' => $statusData === StatusData::Demo ? SumberData::Demo : SumberData::Actual,
                'status_data' => $statusData,
                'status_validasi' => $statusValidasi,
                'catatan_validasi' => $data['catatan_validasi'] ?? null,
                'sumber_dokumen' => $data['sumber_dokumen'] ?? null,
                'uploaded_by' => $data['uploaded_by'] ?? null,
                'uploaded_at' => $data['uploaded_at'] ?? now(),
            ]);

            try {
                $hasil = $this->predictionClient->predict($this->payloadPrediksi($data, $kodeJobSistem), $data['algorithm']);
            } catch (\Throwable $e) {
                Log::error('Gagal memanggil API prediksi.', [
                    'job_id' => $job->id,
                    'kode_job_sistem' => $kodeJobSistem,
                    'algorithm' => $data['algorithm'] ?? null,
                    'error' => $e->getMessage(),
                ]);
                throw $e;
            }

            $prediksi = $job->predictions()->create([
                'algorithm' => $hasil['algorithm'],
                'probability' => $hasil['probability'],
                'predicted_class' => $hasil['predicted_class'],
                'threshold' => $hasil['threshold'],
                'model_version' => $hasil['model_version'],
            ]);

            foreach ($hasil['shap'] ?? [] as $nilaiShap) {
                $prediksi->shapResults()->create($nilaiShap);
            }

            return $prediksi;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolveStatusData(array $data): StatusData
    {
        $value = $data['status_data'] ?? null;
        if ($value instanceof StatusData) {
            return $value;
        }
        if (is_string($value) && $value !== '') {
            return StatusData::tryFrom($value) ?? StatusData::MenungguVerifikasi;
        }

        // fallback aman: jangan paksa DEMO/ACTUAL tanpa kepastian
        return StatusData::MenungguVerifikasi;
    }

    private function normalisasiIdJobAsli(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        return preg_replace('/\s+/', ' ', $value) ?: $value;
    }

    private function generateKodeJobSistem(): string
    {
        do {
            $kode = 'SYS-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (JobImpor::where('kode_job_sistem', $kode)->exists());

        return $kode;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function payloadPrediksi(array $data, string $kodeJobSistem): array
    {
        return [
            'id_job' => $data['id_job_asli'] ?? $kodeJobSistem,
            'tgl_sandar' => $data['tgl_sandar'],
            'tgl_pib' => $data['tgl_pib'],
            'jenis_barang' => $data['jenis_barang'],
            'kode_importir' => $data['kode_importir'],
            'pelayaran' => $data['pelayaran'],
            'pelabuhan' => $data['pelabuhan'],
            'jumlah_kontainer' => $data['jumlah_kontainer'],
            'jenis_kontainer' => $data['jenis_kontainer'],
        ];
    }
}
