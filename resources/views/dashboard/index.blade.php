@extends('layouts.app')

@section('content')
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
        @if (!empty($detail['errors']))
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
        Tabel data belum tersedia. Jalankan migrasi terlebih dahulu.
    </div>
@else
    <div class="alert alert-info py-2 small">
        Statistik "aktual" hanya menghitung data <strong>ACTUAL</strong> yang <strong>valid</strong>. Data DEMO/menunggu verifikasi tidak dicampur ke statistik aktual.
    </div>
@endif

<!-- <div class="row g-3 mb-3">
    <div class="col-12 col-sm-6 col-xl-3"><x-stat-card label="Total pekerjaan ACTUAL" :value="$totalActual" caption="Status data ACTUAL" icon="bi-briefcase" /></div>
    <div class="col-12 col-sm-6 col-xl-3"><x-stat-card label="Total pekerjaan DEMO" :value="$totalDemo" caption="Data simulasi/pengujian" icon="bi-flask" /></div>
    <div class="col-12 col-sm-6 col-xl-3"><x-stat-card label="Menunggu verifikasi" :value="$totalMenungguVerifikasi" caption="Sumber belum diverifikasi" icon="bi-hourglass-split" tone="warning" /></div>
    <div class="col-12 col-sm-6 col-xl-3"><x-stat-card label="Punya hasil prediksi" :value="$jumlahBerprediksi" caption="Job unik yang diprediksi" icon="bi-cpu" /></div>
</div> -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3"><x-stat-card label="Data valid" :value="$totalValid" caption="Status validasi valid" icon="bi-check2-circle" tone="success" /></div>
    <div class="col-12 col-sm-6 col-xl-3"><x-stat-card label="Data tidak valid" :value="$totalTidakValid" caption="Status validasi tidak valid" icon="bi-x-circle" tone="danger" /></div>
    <div class="col-12 col-sm-6 col-xl-3"><x-stat-card label="Terlambat (ACTUAL valid)" :value="$terlambat" caption="Prediksi terbaru per job" icon="bi-exclamation-triangle" tone="danger" /></div>
    <div class="col-12 col-sm-6 col-xl-3"><x-stat-card label="Tidak terlambat (ACTUAL valid)" :value="$tidakTerlambat" caption="Prediksi terbaru per job" icon="bi-check-circle" tone="success" /></div>
</div>
<div class="alert alert-light border py-2 small mb-4">
    <strong>Persentase risiko (ACTUAL valid):</strong> {{ $persentaseRisiko }}% &nbsp;|&nbsp; Total ACTUAL valid: {{ $totalActualValid }}
</div>

<div class="row g-3">
    <div class="col-12 col-xl-4">
        <form action="{{ route('dataset.preview') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <section class="panel-card">
                <div class="panel-header">
                    <div>
                        <h3>Unggah File Data Job Baru</h3>
                        <p>Upload -> Preview validasi -> Konfirmasi simpan.</p>
                    </div>
                    <i class="bi bi-cloud-arrow-up fs-4 text-primary"></i>
                </div>
                <div class="panel-body">
                    <label class="field-label" for="datasetFile">Dataset (.csv atau .xlsx)</label>
                    <input type="file" id="datasetFile" name="dataset" class="d-none" accept=".csv,.xlsx">
                    <div class="upload-zone" id="uploadZone" role="button" tabindex="0">
                        <i class="bi bi-cloud-arrow-up"></i>
                        <strong>Drag &amp; drop file di sini, atau klik untuk memilih file</strong>
                        <small>Maksimum 50 MB • Maksimal {{ config('emkl.maksimal_baris') }} baris</small>
                    </div>
                    <div class="file-info" id="fileInfo"></div>

                    <div class="mt-3">
                        <label class="field-label" for="sumber_data">Jenis data (wajib)</label>
                        <select class="form-select" id="sumber_data" name="sumber_data" required>
                            <option value="menunggu_verifikasi" selected>Menunggu Verifikasi (belum dipastikan)</option>
                            <option value="actual">ACTUAL (data perusahaan, terverifikasi)</option>
                            <option value="demo">DEMO (data simulasi/pengujian)</option>
                        </select>
                        <small class="text-muted">Data DEMO tidak masuk statistik aktual.</small>
                    </div>

                    <div class="mt-3">
                        <label class="field-label" for="algoritmaBatch">Pilih algoritma model</label>
                        <select class="form-select" id="algoritmaBatch" name="algorithm">
                            <option value="random_forest">Random Forest</option>
                            <option value="xgboost">XGBoost</option>
                        </select>
                    </div>

                    <details class="mt-3">
                        <summary class="small text-primary" style="cursor:pointer;">Pemetaan kolom (opsional)</summary>
                        <div class="small text-muted mt-2">Isi jika nama kolom file Anda berbeda. Kosongkan untuk deteksi otomatis.</div>
                        @foreach (['id_job_asli'=>'ID Job Asli (opsional)','tgl_sandar'=>'Tgl Sandar','tgl_pib'=>'Tgl PIB','jenis_barang'=>'Jenis Barang','kode_importir'=>'Kode Importir','pelayaran'=>'Pelayaran','pelabuhan'=>'Pelabuhan','jumlah_kontainer'=>'Jumlah Kontainer','jenis_kontainer'=>'Jenis Kontainer'] as $key=>$label)
                            <label class="field-label mt-2" for="map_{{ $key }}">{{ $label }}</label>
                            <input class="form-control form-control-sm" id="map_{{ $key }}" name="mapping[{{ $key }}]" placeholder="Nama kolom di file (mis. Tanggal PIB)">
                        @endforeach
                    </details>

                    <div class="d-grid gap-2 mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-eye"></i> Preview & Validasi
                        </button>
                        <a class="btn btn-outline-secondary btn-sm" href="{{ route('dataset.template') }}">
                            <i class="bi bi-download"></i> Unduh Template Excel (.xlsx)
                        </a>
                    </div>
                    <p class="text-muted mt-3 mb-0" style="font-size: 11px;">
                        Mode ML: {{ strtoupper(config('emkl.ml_mode')) }}. Jika mode demo, hasil prediksi bertanda DEMO (bukan hasil model).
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
            </div>

            <form class="filter-bar" method="GET" action="{{ route('dashboard.index') }}">
                <input type="search" name="cari" class="form-control" placeholder="Cari ID Job/Importir" value="{{ $filter['cari'] ?? '' }}">
                <select class="form-select" name="status">
                    <option value="">Semua status prediksi</option>
                    <option value="terlambat" @selected(($filter['status'] ?? '') === 'terlambat')>Terlambat</option>
                    <option value="tidak_terlambat" @selected(($filter['status'] ?? '') === 'tidak_terlambat')>Tidak Terlambat</option>
                </select>
                <select class="form-select" name="algorithm">
                    <option value="">Semua algoritma</option>
                    <option value="random_forest" @selected(($filter['algorithm'] ?? '') === 'random_forest')>Random Forest</option>
                    <option value="xgboost" @selected(($filter['algorithm'] ?? '') === 'xgboost')>XGBoost</option>
                </select>
                <select class="form-select" name="status_data">
                    <option value="">Semua jenis data</option>
                    <option value="actual" @selected(($filter['status_data'] ?? '') === 'actual')>ACTUAL</option>
                    <option value="demo" @selected(($filter['status_data'] ?? '') === 'demo')>DEMO</option>
                    <option value="menunggu_verifikasi" @selected(($filter['status_data'] ?? '') === 'menunggu_verifikasi')>Menunggu Verifikasi</option>
                </select>
                <select class="form-select" name="jenis_barang">
                    <option value="">Semua jenis barang</option>
                    @foreach ($opsiJenisBarang as $opt)
                        <option value="{{ $opt }}" @selected(($filter['jenis_barang'] ?? '') === $opt)>{{ $opt }}</option>
                    @endforeach
                </select>
                <select class="form-select" name="pelabuhan">
                    <option value="">Semua pelabuhan</option>
                    @foreach ($opsiPelabuhan as $opt)
                        <option value="{{ $opt }}" @selected(($filter['pelabuhan'] ?? '') === $opt)>{{ $opt }}</option>
                    @endforeach
                </select>
                <input type="date" name="periode_dari" class="form-control" value="{{ $filter['periode_dari'] ?? '' }}" title="Periode dari (Tgl PIB)">
                <input type="date" name="periode_sampai" class="form-control" value="{{ $filter['periode_sampai'] ?? '' }}" title="Periode sampai (Tgl PIB)">
                <button type="submit" class="btn btn-outline-primary btn-sm">Terapkan</button>
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('ekspor.index', request()->only(['cari','status','algorithm','status_data','jenis_barang','pelabuhan','periode_dari','periode_sampai'])) }}">
                    <i class="bi bi-file-earmark-arrow-down"></i> Ekspor
                </a>
            </form>

            <div class="table-responsive">
                <table class="table table-emkl align-middle">
                    <thead>
                        <tr>
                            <th>ID Job Asli</th>
                            <th>Kode Sistem</th>
                            <th>Tanggal PIB</th>
                            <th>Importir</th>
                            <th>Algoritma</th>
                            <th>Probabilitas</th>
                            <th>Status Prediksi</th>
                            <th>Jenis Data</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($daftarPrediksi ?? [] as $item)
                            <tr>
                                <td class="fw-semibold">{{ $item->jobImpor->id_job_asli ?? '-' }}</td>
                                <td class="text-muted small">{{ $item->jobImpor->kode_job_sistem ?? $item->jobImpor->id_job }}</td>
                                <td>{{ $item->jobImpor->tgl_pib?->format('d-m-Y') ?? '-' }}</td>
                                <td>{{ $item->jobImpor->kode_importir }}</td>
                                <td>{{ $item->algorithm === 'xgboost' ? 'XGBoost' : 'Random Forest' }}</td>
                                <td>
                                    @if ($item->model_version === 'DEMO')
                                        <span class="text-muted">-</span>
                                    @else
                                        {{ number_format((float) $item->probability * 100, 1) }}%
                                    @endif
                                </td>
                                <td>
                                    <x-status-badge :status="$item->model_version === 'DEMO' ? 'demo' : ($item->predicted_class ? 'terlambat' : 'tidak')" />
                                </td>
                                <td><span class="badge bg-light text-dark border">{{ strtoupper($item->jobImpor->status_data?->value ?? $item->jobImpor->sumber_data?->value ?? '-') }}</span></td>
                                <td class="text-nowrap">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('hasil-prediksi.index', ['prediction' => $item->id]) }}">
                                        <i class="bi bi-eye"></i> Detail
                                    </a>
                                    <form action="{{ route('prediksi.destroy', $item) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus data prediksi ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="redirect_to" value="{{ request()->fullUrl() }}">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-trash"></i> Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9">
                                    <div class="empty-state">
                                        <i class="bi bi-inbox"></i>
                                        <strong>Belum ada hasil prediksi</strong>
                                        <p>Data akan muncul setelah preview + konfirmasi simpan, atau input manual.</p>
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
