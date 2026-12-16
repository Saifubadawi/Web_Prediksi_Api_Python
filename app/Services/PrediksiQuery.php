<?php

namespace App\Services;

use App\Models\Prediction;
use Illuminate\Database\Eloquent\Builder;

class PrediksiQuery
{
    /**
     * @param  array<string, mixed>  $filter
     */
    public function terfilter(array $filter): Builder
    {
        $cari = trim((string) ($filter['cari'] ?? ''));
        $status = (string) ($filter['status'] ?? '');
        $algorithm = (string) ($filter['algorithm'] ?? '');
        $statusData = (string) ($filter['status_data'] ?? '');
        $jenisBarang = trim((string) ($filter['jenis_barang'] ?? ''));
        $pelabuhan = trim((string) ($filter['pelabuhan'] ?? ''));
        $periodeDari = trim((string) ($filter['periode_dari'] ?? ''));
        $periodeSampai = trim((string) ($filter['periode_sampai'] ?? ''));

        return Prediction::query()
            ->with('jobImpor')
            ->when($cari !== '', function (Builder $query) use ($cari): void {
                $query->whereHas('jobImpor', function (Builder $query) use ($cari): void {
                    $query->where('id_job', 'like', '%'.$cari.'%')
                        ->orWhere('id_job_asli', 'like', '%'.$cari.'%')
                        ->orWhere('kode_job_sistem', 'like', '%'.$cari.'%')
                        ->orWhere('kode_importir', 'like', '%'.$cari.'%');
                });
            })
            ->when($status !== '', fn (Builder $query): Builder => $query->where('predicted_class', $status === 'terlambat'))
            ->when($algorithm !== '', fn (Builder $query): Builder => $query->where('algorithm', $algorithm))
            ->when($statusData !== '', fn (Builder $query): Builder => $query->whereHas('jobImpor', fn (Builder $q) => $q->where('status_data', $statusData)))
            ->when($jenisBarang !== '', fn (Builder $query): Builder => $query->whereHas('jobImpor', fn (Builder $q) => $q->where('jenis_barang', $jenisBarang)))
            ->when($pelabuhan !== '', fn (Builder $query): Builder => $query->whereHas('jobImpor', fn (Builder $q) => $q->where('pelabuhan', $pelabuhan)))
            ->when($periodeDari !== '', fn (Builder $query): Builder => $query->whereHas('jobImpor', fn (Builder $q) => $q->whereDate('tgl_pib', '>=', $periodeDari)))
            ->when($periodeSampai !== '', fn (Builder $query): Builder => $query->whereHas('jobImpor', fn (Builder $q) => $q->whereDate('tgl_pib', '<=', $periodeSampai)))
            ->orderByDesc('id');
    }
}
