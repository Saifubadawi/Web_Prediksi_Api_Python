@extends('layouts.app')

@section('content')
<div class="page-intro">
    <h2>{{ $title }}</h2>
    <p>Ringkasan pekerjaan impor dan hasil prediksi risiko keterlambatan.</p>
</div>

@if (session('status'))
    <div class="alert alert-success py-2 small">{{ session('status') }}</div>
@endif

@if (session('peringatan'))
    <div class="alert alert-warning py-2 small">{{ session('peringatan') }}</div>
@endif

@if ($errors->any())
    <div class="alert alert-danger py-2 small">
        <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $pesan)
                <li>{{ $pesan }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if (session('detailDataset'))
    @php
        $detail = session('detailDataset');
    @endphp
    <div class="alert alert-light border py-2 small">
        <strong>Ringkasan dataset:</strong> total {{ $detail['total'] }} baris,
        valid {{ $detail['valid'] }}, tidak valid {{ $detail['invalid'] }},
        gagal disimpan {{ $detail['gagal'] }}.
        @if ($detail['errors'] !== [])
            <ul class="mb-0 ps-3 mt-1">
                @foreach ($detail['errors'] as $error)
                    <li>Baris {{ $error['baris'] }}: {{ $error['pesan'] }}</li>
                @endforeach
            </ul>
        @endif
    </div>
@endif

@if (! $dataTersedia)
    <div class="alert alert-info py-2 small">
        Tabel data belum tersedia. Angka akan dihitung otomatis setelah migrasi dijalankan.
    </div>
@else
    <div class="alert alert-info py-2 small">
        Statistik hanya menghitung data aktual. Baris hasil pengujian alur diberi label DEMO dan tidak dihitung.
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <x-stat-card label="Total pekerjaan impor" :value="$totalJobs" caption="Berasal dari tabel jobs_impor" icon="bi-briefcase" />
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <x-stat-card label="Prediksi terlambat" :value="$terlambat" caption="Jumlah status Terlambat" icon="bi-exclamation-triangle" tone="danger" />
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <x-stat-card label="Prediksi tidak terlambat" :value="$tidakTerlambat" caption="Jumlah status Tidak Terlambat" icon="bi-check2-circle" tone="success" />
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <x-stat-card label="Persentase risiko" :value="$persentaseRisiko.'%'" caption="Proporsi job terlambat" icon="bi-speedometer2" />
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-xl-4">
        <form action="{{ route('dataset.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <section class="panel-card">
                <div class="panel-header">
                    <div>
                        <h3>Unggah File Data Job Baru</h3>
                        <p>Proses prediksi risiko secara batch.</p>
                    </div>
                    <i class="bi bi-cloud-arrow-up fs-4 text-primary"></i>
                </div>
                <div class="panel-body">
                    <label class="field-label" for="datasetFile">Dataset (.csv atau .xlsx)</label>
                    <input type="file" id="datasetFile" name="dataset" class="d-none" accept=".csv,.xlsx">
                    <div class="upload-zone" id="uploadZone" role="button" tabindex="0">
                        <i class="bi bi-cloud-arrow-up"></i>
                        <strong>Drag &amp; drop file di sini, atau klik untuk memilih file</strong>
                        <small>Maksimum 50 MB · Maksimal {{ config('emkl.maksimal_baris') }} baris</small>
                    </div>
                    <div class="file-info" id="fileInfo"></div>

                    <div class="mt-4">
                        <label class="field-label" for="algoritmaBatch">Pilih algoritma model</label>
                        <select class="form-select" id="algoritmaBatch" name="algorithm">
                            <option value="random_forest">Random Forest</option>
                            <option value="xgboost">XGBoost</option>
                        </select>
                    </div>

                    <div class="d-grid gap-2 mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-cpu"></i> Proses Prediksi Batch
                        </button>
                        <a class="btn btn-outline-secondary btn-sm" href="{{ route('dataset.template') }}">
                            <i class="bi bi-download"></i> Unduh Template Excel (.xlsx)
                        </a>
                    </div>
                    <p class="text-muted mt-3 mb-0" style="font-size: 11px;">
                        Mode saat ini: {{ strtoupper(config('emkl.ml_mode')) }}. Hasil DEMO hanya untuk menguji alur, bukan hasil model.
                    </p>
                </div>
            </section>
        </form>
    </div>

    <div class="col-12 col-xl-8">
        <section class="panel-card">
            <div class="panel-header">
                <div>
                    <h3>Daftar Hasil Prediksi Risiko Job Impor</h3>
                    <p>Menampilkan hasil prediksi yang tersimpan di database.</p>
                </div>
                <div class="d-flex gap-2">
                    <x-status-badge status="terlambat" />
                    <x-status-badge status="tidak" />
                    <x-status-badge status="demo" />
                </div>
            </div>

            <form class="filter-bar" method="GET" action="{{ route('dashboard.index') }}">
                <input type="search" name="cari" class="form-control" placeholder="Cari ID Job atau importir" value="{{ $filter['cari'] ?? '' }}">
                <select class="form-select" name="status">
                    <option value="">Semua status</option>
                    <option value="terlambat" @selected(($filter['status'] ?? '') === 'terlambat')>Terlambat</option>
                    <option value="tidak_terlambat" @selected(($filter['status'] ?? '') === 'tidak_terlambat')>Tidak Terlambat</option>
                </select>
                <select class="form-select" name="algorithm">
                    <option value="">Semua algoritma</option>
                    <option value="random_forest" @selected(($filter['algorithm'] ?? '') === 'random_forest')>Random Forest</option>
                    <option value="xgboost" @selected(($filter['algorithm'] ?? '') === 'xgboost')>XGBoost</option>
                </select>
                <button type="submit" class="btn btn-outline-primary btn-sm">Terapkan</button>
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('ekspor.index', request()->only(['cari', 'status', 'algorithm'])) }}">
                    <i class="bi bi-file-earmark-arrow-down"></i> Ekspor
                </a>
            </form>

            <div class="table-responsive">
                <table class="table table-emkl align-middle">
                    <thead>
                        <tr>
                            <th>ID Job</th>
                            <th>Tanggal PIB</th>
                            <th>Importir</th>
                            <th>Algoritma</th>
                            <th>Probabilitas Risiko</th>
                            <th>Status Prediksi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($daftarPrediksi ?? [] as $item)
                            <tr>
                                <td class="fw-semibold">{{ $item->jobImpor->id_job }}</td>
                                <td>{{ $item->jobImpor->tgl_pib?->format('d-m-Y') ?? '—' }}</td>
                                <td>{{ $item->jobImpor->kode_importir }}</td>
                                <td>{{ $item->algorithm === 'xgboost' ? 'XGBoost' : 'Random Forest' }}</td>
                                <td>
                                    @if ($item->model_version === 'DEMO')
                                        <span class="text-muted">—</span>
                                    @else
                                        {{ number_format((float) $item->probability * 100, 1) }}%
                                    @endif
                                </td>
                                <td>
                                    <x-status-badge :status="$item->model_version === 'DEMO' ? 'demo' : ($item->predicted_class ? 'terlambat' : 'tidak')" />
                                </td>
                                <td>
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('hasil-prediksi.index', ['prediction' => $item->id]) }}">
                                        <i class="bi bi-eye"></i> Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <div class="empty-state">
                                        <i class="bi bi-inbox"></i>
                                        <strong>Belum ada hasil prediksi</strong>
                                        <p>Data akan muncul setelah prediksi batch atau input manual dijalankan.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="table-footer">
                @if ($daftarPrediksi)
                    <span>Menampilkan {{ $daftarPrediksi->count() }} dari {{ $daftarPrediksi->total() }} data</span>
                    {{ $daftarPrediksi->links('pagination::bootstrap-5') }}
                @else
                    <span>Menampilkan 0 dari 0 data</span>
                @endif
            </div>
        </section>
    </div>
</div>
@endsection
