<?php

namespace App\Models;

use App\SumberData;
use Database\Factories\JobImporFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobImpor extends Model
{
    /** @use HasFactory<JobImporFactory> */
    use HasFactory;

    protected $table = 'jobs_impor';

    protected $fillable = [
        'id_job',
        'tgl_sandar',
        'tgl_pib',
        'jenis_barang',
        'kode_importir',
        'pelayaran',
        'pelabuhan',
        'jumlah_kontainer',
        'jenis_kontainer',
        'jeda_sandar_pib',
        'hari_pib',
        'bulan_pib',
        'sumber_data',
    ];

    protected function casts(): array
    {
        return [
            'tgl_sandar' => 'date:Y-m-d',
            'tgl_pib' => 'date:Y-m-d',
            'jumlah_kontainer' => 'integer',
            'jeda_sandar_pib' => 'integer',
            'hari_pib' => 'integer',
            'bulan_pib' => 'integer',
            'sumber_data' => SumberData::class,
        ];
    }

    #[Scope]
    protected function actual(Builder $query): Builder
    {
        return $query->where('sumber_data', SumberData::Actual);
    }

    public function predictions(): HasMany
    {
        return $this->hasMany(Prediction::class, 'job_id');
    }
}
