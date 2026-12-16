@extends('layouts.app')

@section('content')
@if ($errors->any())
    <div class="alert alert-danger py-2 small">
        <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $pesan)
                <li>{{ $pesan }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if (session('status'))
    <div class="alert alert-success py-2 small">{{ session('status') }}</div>
@endif

<form id="formInputJob" action="{{ route('input-job.store') }}" method="POST">
    @csrf

    <section class="panel-card">
        <div class="panel-header">
            <div>
                <h3>Informasi Tanggal</h3>
                <p>Jeda sandar ke PIB, hari PIB, dan bulan PIB dihitung otomatis.</p>
            </div>
            <i class="bi bi-calendar-range fs-4 text-primary"></i>
        </div>
        <div class="panel-body">
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="field-label" for="id_job_asli">ID Job Asli Perusahaan (opsional)</label>
                    <input class="form-control" id="id_job_asli" name="id_job_asli" maxlength="100" placeholder="Nomor pekerjaan asli (jika ada)" value="{{ old('id_job_asli') }}">
                    <small class="text-muted">Jika kosong, sistem membuat kode internal unik (tidak menggantikan nomor asli).</small>
                </div>
                <div class="col-md-6">
                    <label class="field-label" for="sumber_data">Jenis Data</label>
                    <select class="form-select" id="sumber_data" name="sumber_data" required>
                        <option value="menunggu_verifikasi" @selected(old('sumber_data','menunggu_verifikasi')==='menunggu_verifikasi')>Menunggu Verifikasi</option>
                        <option value="actual" @selected(old('sumber_data')==='actual')>ACTUAL (terverifikasi)</option>
                        <option value="demo" @selected(old('sumber_data')==='demo')>DEMO (simulasi/pengujian)</option>
                    </select>
                </div>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="field-label" for="tgl_sandar">Tanggal sandar kapal</label>
                    <input type="date" class="form-control" id="tgl_sandar" name="tgl_sandar" value="{{ old('tgl_sandar') }}">
                    <small class="text-muted">Tampilan: <span id="tglSandarDisplay">-</span></small>
                </div>
                <div class="col-md-6">
                    <label class="field-label" for="tgl_pib">Tanggal pengajuan PIB</label>
                    <input type="date" class="form-control" id="tgl_pib" name="tgl_pib" value="{{ old('tgl_pib') }}">
                    <small class="text-muted">Tampilan: <span id="tglPibDisplay">-</span></small>
                </div>
            </div>

            <div class="note-box mt-4">
                <div class="row g-3">
                    <div class="col-md-4">
                        <span class="text-muted" style="font-size: 11px;">Jeda sandar ke PIB</span>
                        <div class="fw-bold" id="jedaDisplay">-</div>
                    </div>
                    <div class="col-md-4">
                        <span class="text-muted" style="font-size: 11px;">Hari PIB</span>
                        <div class="fw-bold" id="hariDisplay">-</div>
                    </div>
                    <div class="col-md-4">
                        <span class="text-muted" style="font-size: 11px;">Bulan PIB</span>
                        <div class="fw-bold" id="bulanDisplay">-</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="panel-card">
        <div class="panel-header">
            <div>
                <h3>Karakteristik Impor</h3>
                <p>Isi sesuai data pada titik prediksi (saat PIB).</p>
            </div>
            <i class="bi bi-boxes fs-4 text-primary"></i>
        </div>
        <div class="panel-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="field-label" for="jenis_barang">Jenis barang</label>
                    <input class="form-control" list="daftarJenisBarang" id="jenis_barang" name="jenis_barang" placeholder="Ketik jenis barang" value="{{ old('jenis_barang') }}">
                    <datalist id="daftarJenisBarang">
                        @foreach ($kategori['jenis_barang'] as $item)
                            <option value="{{ $item }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div class="col-md-6">
                    <label class="field-label" for="kode_importir">Kode importir</label>
                    <input class="form-control" list="daftarImportir" id="kode_importir" name="kode_importir" placeholder="Ketik kode importir" value="{{ old('kode_importir') }}">
                    <datalist id="daftarImportir">
                        @foreach ($kategori['kode_importir'] as $item)
                            <option value="{{ $item }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div class="col-md-6">
                    <label class="field-label" for="pelayaran">Perusahaan pelayaran</label>
                    <input class="form-control" list="daftarPelayaran" id="pelayaran" name="pelayaran" placeholder="Ketik perusahaan pelayaran" value="{{ old('pelayaran') }}">
                    <datalist id="daftarPelayaran">
                        @foreach ($kategori['pelayaran'] as $item)
                            <option value="{{ $item }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div class="col-md-6">
                    <label class="field-label" for="pelabuhan">Pelabuhan</label>
                    <input class="form-control" list="daftarPelabuhan" id="pelabuhan" name="pelabuhan" placeholder="Ketik pelabuhan" value="{{ old('pelabuhan') }}">
                    <datalist id="daftarPelabuhan">
                        @foreach ($kategori['pelabuhan'] as $item)
                            <option value="{{ $item }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div class="col-md-6">
                    <label class="field-label" for="jumlah_kontainer">Jumlah kontainer</label>
                    <input type="number" min="1" class="form-control" id="jumlah_kontainer" name="jumlah_kontainer" placeholder="0" value="{{ old('jumlah_kontainer') }}">
                </div>
                <div class="col-md-6">
                    <label class="field-label" for="jenis_kontainer">Jenis kontainer</label>
                    <input class="form-control" list="daftarJenisKontainer" id="jenis_kontainer" name="jenis_kontainer" placeholder="Ketik jenis kontainer" value="{{ old('jenis_kontainer') }}">
                    <datalist id="daftarJenisKontainer">
                        @foreach ($kategori['jenis_kontainer'] as $item)
                            <option value="{{ $item }}"></option>
                        @endforeach
                    </datalist>
                </div>
            </div>
        </div>
    </section>

    <section class="panel-card">
        <div class="panel-header">
            <div>
                <h3>Pilih Algoritma Model</h3>
                <p>Prediksi dijalankan oleh model yang sudah dilatih.</p>
            </div>
            <i class="bi bi-cpu fs-4 text-primary"></i>
        </div>
        <div class="panel-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-6">
                    <label class="field-label" for="algoritma">Algoritma</label>
                    <select class="form-select" id="algoritma" name="algorithm">
                        <option value="random_forest" @selected(old('algorithm', 'random_forest') === 'random_forest')>Random Forest</option>
                        <option value="xgboost" @selected(old('algorithm') === 'xgboost')>XGBoost</option>
                    </select>
                </div>
                <div class="col-md-6 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-magic"></i> Prediksi Risiko
                    </button>
                    <button type="reset" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-counterclockwise"></i> Reset Form
                    </button>
                </div>
            </div>
            <p class="text-muted mt-3 mb-0" style="font-size: 11px;">
                Mode saat ini: {{ strtoupper(config('emkl.ml_mode')) }}. Hasil DEMO (model_version=DEMO) hanya untuk uji alur.
            </p>
        </div>
    </section>

    <div class="note-box">
        <strong>Pencegahan data leakage</strong>
        <ul>
            <li>Tanggal SPPB dan durasi PIB ke SPPB tidak digunakan.</li>
            <li>Tanggal billing dan status penerbitan SPPB tidak digunakan.</li>
            <li>Informasi yang baru tersedia setelah titik prediksi tidak digunakan.</li>
            <li>ID Job/kode sistem bukan fitur model.</li>
        </ul>
    </div>
</form>
@endsection
