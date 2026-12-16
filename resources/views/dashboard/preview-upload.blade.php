@extends('layouts.app')

@section('content')
<div class="alert alert-warning py-2 small">
    <strong>Penting:</strong> Data yang disimpan hanya baris <strong>valid</strong>. Baris tidak valid tidak disimpan.
    Pastikan jenis data (ACTUAL/DEMO/Menunggu Verifikasi) sudah benar sebelum konfirmasi.
</div>

<section class="panel-card">
    <div class="panel-header">
        <div>
            <h3>Ringkasan Validasi</h3>
            <p>File: {{ $originalName }}</p>
        </div>
    </div>
    <div class="panel-body">
        <div class="row g-3">
            <div class="col-md-3"><div class="note-box"><strong>Total baris</strong><div>{{ $hasil['total'] }}</div></div></div>
            <div class="col-md-3"><div class="note-box"><strong>Valid</strong><div>{{ $hasil['validCount'] }}</div></div></div>
            <div class="col-md-3"><div class="note-box"><strong>Tidak valid</strong><div>{{ $hasil['invalidCount'] }}</div></div></div>
            <div class="col-md-3"><div class="note-box"><strong>Jenis data</strong><div>{{ strtoupper($statusData) }}</div></div></div>
        </div>

        <form action="{{ route('dataset.store') }}" method="POST" class="mt-3">
            @csrf
            <input type="hidden" name="preview_token" value="{{ $token }}">
            <input type="hidden" name="algorithm" value="{{ $algorithm }}">
            <input type="hidden" name="sumber_data" value="{{ $statusData }}">
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary" @disabled($hasil['validCount'] === 0)>
                    <i class="bi bi-check2-circle"></i> Konfirmasi Simpan {{ $hasil['validCount'] }} Baris Valid
                </button>
                <a href="{{ route('dashboard.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</section>

@if (!empty($hasil['errors']))
<section class="panel-card">
    <div class="panel-header">
        <div>
            <h3>Detail Kesalahan (maks. ditampilkan 50)</h3>
            <p>Perbaiki baris ini di file sumber lalu unggah ulang.</p>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-emkl align-middle mb-0">
            <thead><tr><th>Baris</th><th>Alasan</th></tr></thead>
            <tbody>
                @foreach (array_slice($hasil['errors'], 0, 50) as $err)
                    <tr>
                        <td>{{ $err['baris'] }}</td>
                        <td class="text-danger">{{ $err['pesan'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@endif

@if (!empty($hasil['valid']))
<section class="panel-card">
    <div class="panel-header">
        <div>
            <h3>Preview Baris Valid (maks. 20)</h3>
            <p>Contoh data yang akan disimpan.</p>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-emkl align-middle mb-0">
            <thead>
                <tr>
                    <th>ID Job Asli</th><th>Tgl Sandar</th><th>Tgl PIB</th><th>Jenis Barang</th><th>Importir</th><th>Pelayaran</th><th>Pelabuhan</th><th>Jml</th><th>Jenis Kontainer</th>
                </tr>
            </thead>
            <tbody>
                @foreach (array_slice($hasil['valid'], 0, 20) as $row)
                    <tr>
                        <td>{{ $row['id_job_asli'] ?? '-' }}</td>
                        <td>{{ $row['tgl_sandar'] }}</td>
                        <td>{{ $row['tgl_pib'] }}</td>
                        <td>{{ $row['jenis_barang'] }}</td>
                        <td>{{ $row['kode_importir'] }}</td>
                        <td>{{ $row['pelayaran'] }}</td>
                        <td>{{ $row['pelabuhan'] }}</td>
                        <td>{{ $row['jumlah_kontainer'] }}</td>
                        <td>{{ $row['jenis_kontainer'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@endif
@endsection
