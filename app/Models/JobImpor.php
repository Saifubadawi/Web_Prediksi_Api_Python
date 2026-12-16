<?php

namespace App\Models;

use App\StatusData;
use App\StatusValidasi;
use App\SumberData;
use Database\Factories\JobImporFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobImpor extends Model
{
    /** @use HasFactory<JobImporFactory> */
    use HasFactory;

    protected $table = 'jobs_impor';

    protected $fillable = [
        'id_job',
        'id_job_asli',
        'kode_job_sistem',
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
        'status_data',
        'status_validasi',
        'catatan_validasi',
        'sumber_dokumen',
        'uploaded_by',
        'uploaded_at',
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
            'status_data' => StatusData::class,
            'status_validasi' => StatusValidasi::class,
            'uploaded_at' => 'datetime',
        ];
    }

    #[Scope]
    protected function actual(Builder $query): Builder
    {
        return $query->where('status_data', StatusData::Actual);
    }

    #[Scope]
    protected function actualValid(Builder $query): Builder
    {
        return $query->where('status_data', StatusData::Actual)
            ->where('status_validasi', StatusValidasi::Valid);
    }

    public function predictions(): HasMany
    {
        return $this->hasMany(Prediction::class, 'job_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getNomorJobTampilAttribute(): string
    {
        return $this->id_job_asli ?: $this->kode_job_sistem ?: $this->id_job;
    }
}
