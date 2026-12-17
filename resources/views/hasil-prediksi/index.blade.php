@extends('layouts.app')

@section('content')
@if (session('status'))
    <div class="alert alert-success py-2 small">{{ session('status') }}</div>
@endif

@php
    $demo = $prediksiTerpilih?->model_version === 'DEMO';
@endphp

<section class="panel-card">
    <div class="panel-header">
        <div>
            <h3>Pilih Riwayat Prediksi</h3>
            <p>Pilih satu job untuk melihat detail prediksi dan SHAP lokal.</p>
        </div>
        @if ($riwayat->isNotEmpty())
            <select class="form-select" style="max-width: 300px;" onchange="if (this.value) window.location.href = this.value">
                <option value="">Pilih prediksi...</option>
                @foreach ($riwayat as $item)
                    <option value="{{ route('hasil-prediksi.index', ['prediction' => $item->id]) }}" @selected($prediksiTerpilih?->id === $item->id)>
                        {{ $item->jobImpor->id_job }} · {{ $item->created_at?->format('d-m-Y H:i') }}
                    </option>
                @endforeach
            </select>
        @endif
    </div>
    @if ($riwayat->isEmpty())
        <div class="empty-state">
            <i class="bi bi-search"></i>
            <strong>Belum ada riwayat prediksi</strong>
            <p>
                <a href="{{ route('input-job.index') }}">Input job manual</a> atau
                <a href="{{ route('dashboard.index') }}">proses dataset batch</a> untuk menghasilkan prediksi.
            </p>
        </div>
    @endif
</section>

@if ($prediksiTerpilih)
    <div class="row g-3 mt-1">
        <div class="col-12 col-xl-5">
            <section class="panel-card h-100">
                <div class="panel-header">
                    <div>
                        <h3>Identitas Job</h3>
                        <p>Informasi pekerjaan impor yang dianalisis.</p>
                    </div>
                </div>
                <div class="panel-body">
                    <table class="table table-sm table-emkl mb-0">
                        <tbody>
                            <tr><th style="width: 45%;">ID Job Asli</th><td>{{ $prediksiTerpilih->jobImpor->id_job_asli ?? '-' }}</td></tr>
                            <tr><th>Kode Job Sistem</th><td>{{ $prediksiTerpilih->jobImpor->kode_job_sistem ?? $prediksiTerpilih->jobImpor->id_job }}</td></tr>
                            <tr><th>Tanggal sandar</th><td>{{ $prediksiTerpilih->jobImpor->tgl_sandar?->format('d-m-Y') ?? '—' }}</td></tr>
                            <tr><th>Tanggal PIB</th><td>{{ $prediksiTerpilih->jobImpor->tgl_pib?->format('d-m-Y') ?? '—' }}</td></tr>
                            <tr><th>Importir</th><td>{{ $prediksiTerpilih->jobImpor->kode_importir }}</td></tr>
                            <tr><th>Pelabuhan</th><td>{{ $prediksiTerpilih->jobImpor->pelabuhan }}</td></tr>
                            <tr><th>Algoritma</th><td>{{ $prediksiTerpilih->algorithm === 'xgboost' ? 'XGBoost' : 'Random Forest' }}</td></tr>
                            <tr><th>Sumber data</th><td>{{ strtoupper($prediksiTerpilih->jobImpor->sumber_data->value) }}</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <div class="col-12 col-xl-7">
            <section class="panel-card h-100">
                <div class="panel-header">
                    <div>
                        <h3>Hasil Prediksi</h3>
                        <p>Probabilitas risiko dan status klasifikasi.</p>
                    </div>
                    @if ($demo)
                        <x-status-badge status="demo" />
                    @else
                        <x-status-badge :status="$prediksiTerpilih->predicted_class ? 'terlambat' : 'tidak'" />
                    @endif
                </div>
                <div class="panel-body">
                    @if ($demo)
                        <div class="alert alert-info py-2 small">
                            Hasil pengujian alur. Probabilitas dan status tidak ditampilkan karena model belum terhubung.
                        </div>
                    @endif
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted" style="font-size: 12px;">Probabilitas risiko</span>
                        <strong style="font-size: 20px;">{{ $demo ? '—' : number_format((float) $prediksiTerpilih->probability * 100, 1).'%' }}</strong>
                    </div>
                    <div class="risk-track">
                        <div class="risk-track-bar" style="width: {{ $demo ? 0 : (float) $prediksiTerpilih->probability * 100 }}%"></div>
                    </div>
                    <div class="d-flex justify-content-between mt-2 text-muted" style="font-size: 11px;">
                        <span>0%</span>
                        <span>Versi model: {{ $prediksiTerpilih->model_version }}</span>
                        <span>100%</span>
                    </div>
                    <div class="note-box mt-4">
                        @if ($demo)
                            Hubungkan model melalui API pada Tahap 6 untuk menggantikan hasil DEMO ini.
                        @else
                            Ambang keputusan: {{ number_format((float) $prediksiTerpilih->threshold, 3) }}.
                        @endif
                    </div>
                </div>
            </section>
        </div>
    </div>

    <section class="panel-card mt-3">
        <div class="panel-header">
            <div>
                <h3>Analisis Faktor Keterlambatan (SHAP Lokal)</h3>
                <p>Kontribusi setiap fitur terhadap output model untuk satu pekerjaan.</p>
            </div>
        </div>
        <div class="panel-body">
            @if ($shapLokal['fiturUtama'] !== [])
                <div class="shap-legend">
                    <span class="status-badge status-badge-late"><i class="bi bi-arrow-up-right"></i> SHAP &gt; 0: Mendorong Terlambat</span>
                    <span class="status-badge status-badge-safe"><i class="bi bi-arrow-down-right"></i> SHAP &lt; 0: Menurunkan Risiko</span>
                </div>
                <div class="shap-chart-box">
                    <canvas id="chartShapLokal"></canvas>
                </div>

                @if ($shapLokal['detailTeratas'] !== [])
                    <div class="table-responsive mt-4">
                        <table class="table table-sm table-emkl align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Fitur Spesifik (Top 10)</th>
                                    <th class="text-end">Nilai SHAP</th>
                                    <th>Arah Pengaruh</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($shapLokal['detailTeratas'] as $shap)
                                    @php
                                        $positif = $shap['shap_value'] >= 0;
                                    @endphp
                                    <tr>
                                        <td>{{ $shap['label'] }}</td>
                                        <td class="text-end fw-semibold {{ $positif ? 'text-danger' : 'text-success' }}">
                                            {{ ($positif ? '+' : '').number_format($shap['shap_value'], 6) }}
                                        </td>
                                        <td>
                                            <span class="status-badge {{ $positif ? 'status-badge-late' : 'status-badge-safe' }}">
                                                {{ $positif ? 'Mendorong Terlambat' : 'Menurunkan Risiko' }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @push('scripts')
                    <script>
                        (function () {
                            const canvas = document.getElementById('chartShapLokal');
                            if (!canvas || typeof Chart === 'undefined') {
                                return;
                            }
                            const labels = @json(array_column($shapLokal['fiturUtama'], 'label'));
                            const values = @json(array_column($shapLokal['fiturUtama'], 'shap_value'));
                            const colors = values.map((v) => v >= 0 ? 'rgba(217, 45, 59, 0.85)' : 'rgba(20, 133, 91, 0.85)');

                            new Chart(canvas, {
                                type: 'bar',
                                data: {
                                    labels,
                                    datasets: [{
                                        label: 'Kontribusi SHAP',
                                        data: values,
                                        backgroundColor: colors,
                                        borderRadius: 6,
                                    }],
                                },
                                options: {
                                    indexAxis: 'y',
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    plugins: {
                                        legend: { display: false },
                                        tooltip: {
                                            callbacks: {
                                                label: (ctx) => {
                                                    const val = Number(ctx.raw);
                                                    const arah = val >= 0 ? 'Mendorong risiko terlambat' : 'Menurunkan risiko terlambat';
                                                    return ` ${val >= 0 ? '+' : ''}${val.toFixed(6)} (${arah})`;
                                                },
                                            },
                                        },
                                    },
                                    scales: {
                                        x: {
                                            grid: { color: '#eef2f9' },
                                            title: { display: true, text: 'Nilai SHAP (negatif = aman, positif = berisiko terlambat)' },
                                        },
                                        y: {
                                            grid: { display: false },
                                        },
                                    },
                                },
                            });
                        })();
                    </script>
                @endpush
            @else
                <div class="chart-wrapper">
                    <div class="empty-state">
                        <i class="bi bi-bar-chart"></i>
                        <strong>Belum ada visualisasi SHAP</strong>
                        <p>
                            @if ($demo)
                                Mode DEMO tidak menghitung SHAP. Jalankan prediksi dalam mode API untuk melihat kontribusi fitur.
                            @else
                                Nilai SHAP belum tersedia untuk prediksi ini. Pastikan layanan FastAPI endpoint <code>/shap/local</code> aktif.
                            @endif
                        </p>
                    </div>
                </div>
            @endif
        </div>
    </section>
@else
    <div class="alert alert-info py-2 small mt-3">
        Pilih salah satu riwayat untuk menampilkan detail prediksi. Belum ada prediksi yang dipilih.
    </div>
@endif

<section class="panel-card mt-3">
    <div class="panel-header">
        <div>
            <h3>Riwayat Prediksi</h3>
            <p>Akses kembali hasil prediksi yang pernah dijalankan.</p>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-emkl align-middle mb-0">
            <thead>
                <tr>
                    <th>ID Job</th>
                    <th>Algoritma</th>
                    <th>Probabilitas</th>
                    <th>Status</th>
                    <th>Waktu</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($riwayat as $item)
                    <tr>
                        <td class="fw-semibold">{{ $item->jobImpor->id_job }}</td>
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
                        <td>{{ $item->created_at?->format('d-m-Y H:i') ?? '—' }}</td>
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
                        <td colspan="6">
                            <div class="empty-state">
                                <i class="bi bi-clock-history"></i>
                                <strong>Riwayat masih kosong</strong>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
