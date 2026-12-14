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

        return Prediction::with('jobImpor')
            ->when($cari !== '', function (Builder $query) use ($cari): void {
                $query->whereHas('jobImpor', function (Builder $query) use ($cari): void {
                    $query->where('id_job', 'like', '%'.$cari.'%')
                        ->orWhere('kode_importir', 'like', '%'.$cari.'%');
                });
            })
            ->when($status !== '', fn (Builder $query): Builder => $query->where('predicted_class', $status === 'terlambat'))
            ->when($algorithm !== '', fn (Builder $query): Builder => $query->where('algorithm', $algorithm))
            ->orderByDesc('id');
    }
}
