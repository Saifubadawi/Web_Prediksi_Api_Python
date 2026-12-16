@extends('layouts.app')

@section('content')
@php
    $formatAngka = static fn ($nilai): string => number_format((float) $nilai, 4);
@endphp

@if ($evaluasi->isEmpty())
    <div class="alert alert-info py-2 small">
        Metrik belum diisi agar tidak menampilkan angka eksperimen yang belum ada. Nilai diambil dari artefak hasil training.
    </div>
@else
    <div class="alert alert-success py-2 small">
        Metrik diambil dari <code>evaluation.json</code> hasil training, bukan data contoh.
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-2"><div class="metric-card"><span>ACCURACY</span><strong>{{ $terbaik ? $formatAngka($terbaik->accuracy) : '—' }}</strong><small>{{ $terbaik ? 'Model terbaik' : 'Belum tersedia' }}</small></div></div>
    <div class="col-6 col-xl-2"><div class="metric-card"><span>PRECISION</span><strong>{{ $terbaik ? $formatAngka($terbaik->precision) : '—' }}</strong><small>{{ $terbaik ? 'Model terbaik' : 'Belum tersedia' }}</small></div></div>
    <div class="col-6 col-xl-2"><div class="metric-card"><span>RECALL</span><strong>{{ $terbaik ? $formatAngka($terbaik->recall) : '—' }}</strong><small>{{ $terbaik ? 'Model terbaik' : 'Belum tersedia' }}</small></div></div>
    <div class="col-6 col-xl-2"><div class="metric-card"><span>F1-SCORE</span><strong>{{ $terbaik ? $formatAngka($terbaik->f1_score) : '—' }}</strong><small>{{ $terbaik ? 'Model terbaik' : 'Belum tersedia' }}</small></div></div>
    <div class="col-6 col-xl-2"><div class="metric-card"><span>ROC-AUC</span><strong>{{ $terbaik ? $formatAngka($terbaik->roc_auc) : '—' }}</strong><small>{{ $terbaik ? 'Model terbaik' : 'Belum tersedia' }}</small></div></div>
</div>

<section class="panel-card">
    <div class="panel-header">
        <div>
            <h3>Perbandingan Model</h3>
            <p>Hasil pengujian Random Forest dan XGBoost.</p>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-emkl align-middle mb-0">
            <thead>
                <tr>
                    <th>Algoritma</th>
                    <th>Versi</th>
                    <th>Accuracy</th>
                    <th>Precision</th>
                    <th>Recall</th>
                    <th>F1-score</th>
                    <th>ROC-AUC</th>
                    <th>Data latih/uji</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($evaluasi as $item)
                    <tr>
                        <td class="fw-semibold">{{ $item->algorithm === 'xgboost' ? 'XGBoost' : 'Random Forest' }}</td>
                        <td>{{ $item->model_version }}</td>
                        <td>{{ $formatAngka($item->accuracy) }}</td>
                        <td>{{ $formatAngka($item->precision) }}</td>
                        <td>{{ $formatAngka($item->recall) }}</td>
                        <td>{{ $formatAngka($item->f1_score) }}</td>
                        <td>{{ $formatAngka($item->roc_auc) }}</td>
                        <td>{{ $item->training_size }} / {{ $item->testing_size }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <div class="empty-state">
                                <i class="bi bi-inbox"></i>
                                <strong>Belum ada hasil evaluasi</strong>
                                <p>Jalankan notebook training lalu <code>php artisan emkl:sync-evaluasi</code>.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<div class="row g-3 mb-3">
    <div class="col-12 col-xl-7">
        <section class="panel-card h-100">
            <div class="panel-header">
                <div>
                    <h3>Grafik Perbandingan</h3>
                    <p>Visualisasi metrik kedua algoritma.</p>
                </div>
            </div>
            <div class="panel-body">
                <div class="chart-wrapper">
                    @if ($evaluasi->isNotEmpty())
                        <canvas id="chartEvaluasi" height="220"></canvas>
                        @push('scripts')
                            <script>
                                new Chart(document.getElementById('chartEvaluasi'), {
                                    type: 'bar',
                                    data: {
                                        labels: @json($evaluasi->map(fn ($item) => $item->algorithm === 'xgboost' ? 'XGBoost' : 'Random Forest')),
                                        datasets: [
                                            @foreach (['accuracy', 'precision', 'recall', 'f1_score', 'roc_auc'] as $kunci)
                                                {
                                                    label: '{{ strtoupper(str_replace('_', ' ', $kunci)) }}',
                                                    data: @json($evaluasi->map(fn ($item) => (float) $item->{$kunci})),
                                                }{{ $loop->last ? '' : ',' }}
                                            @endforeach
                                        ]
                                    },
                                    options: {
                                        responsive: true,
                                        maintainAspectRatio: false,
                                        scales: { y: { beginAtZero: true, max: 1 } }
                                    }
                                });
                            </script>
                        @endpush
                    @else
                        <div class="empty-state">
                            <i class="bi bi-bar-chart-line"></i>
                            <strong>Grafik belum tersedia</strong>
                            <p>Grafik akan dibuat dari data evaluasi sebenarnya.</p>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    </div>

    <div class="col-12 col-xl-5">
        <section class="panel-card h-100">
            <div class="panel-header">
                <div>
                    <h3>Confusion Matrix</h3>
                    <p>Kelas positif: Terlambat (<code>1</code>).</p>
                </div>
            </div>
            <div class="panel-body">
                <div class="matrix-grid">
                    <div class="matrix-cell"><span>True Positive</span><strong>—</strong><small>Terlambat terdeteksi</small></div>
                    <div class="matrix-cell"><span>False Negative</span><strong>—</strong><small>Terlambat terlewat</small></div>
                    <div class="matrix-cell"><span>False Positive</span><strong>—</strong><small>Peringatan palsu</small></div>
                    <div class="matrix-cell"><span>True Negative</span><strong>—</strong><small>Tidak terlambat tepat</small></div>
                </div>
                <p class="text-muted mt-3 mb-0" style="font-size: 11px;">
                    Jumlah TP/FP/FN/TN belum tersedia di metadata evaluasi.
                </p>
            </div>
        </section>
    </div>
</div>

<section class="panel-card">
    <div class="panel-header">
        <div>
            <h3>Global Feature Importance</h3>
            <p>Urutan fitur paling berpengaruh berdasarkan rata-rata nilai absolut SHAP (<code>mean|SHAP|</code>).</p>
        </div>
    </div>
    <div class="panel-body">
        @if ($shapGlobal !== [])
            <div class="row g-4">
                @foreach ($shapGlobal as $algo => $items)
                    @php
                        $namaAlgo = $algo === 'xgboost' ? 'XGBoost' : 'Random Forest';
                        $warnaBar = $algo === 'xgboost' ? 'rgba(27, 53, 102, 0.85)' : 'rgba(47, 111, 237, 0.85)';
                    @endphp
                    <div class="col-12 col-xl-6">
                        <h4 class="h6 fw-bold mb-3">{{ $namaAlgo }}</h4>
                        <div class="shap-chart-box">
                            <canvas id="chartShapGlobal_{{ $algo }}"></canvas>
                        </div>
                        <div class="table-responsive mt-3">
                            <table class="table table-sm table-emkl align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Fitur</th>
                                        <th class="text-end">Mean |SHAP|</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($items as $item)
                                        <tr>
                                            <td>{{ $item['label'] }}</td>
                                            <td class="text-end fw-semibold">{{ number_format($item['mean_abs_shap'], 4) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    @push('scripts')
                        <script>
                            (function () {
                                const canvas = document.getElementById('chartShapGlobal_{{ $algo }}');
                                if (!canvas || typeof Chart === 'undefined') {
                                    return;
                                }
                                const shortLabels = @json(array_column($items, 'short_label'));
                                const fullLabels = @json(array_column($items, 'label'));
                                const values = @json(array_column($items, 'mean_abs_shap'));

                                new Chart(canvas, {
                                    type: 'bar',
                                    data: {
                                        labels: shortLabels,
                                        datasets: [{
                                            label: 'Mean |SHAP| ({{ $namaAlgo }})',
                                            data: values,
                                            backgroundColor: '{{ $warnaBar }}',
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
                                                    title: (items) => fullLabels[items[0].dataIndex] || items[0].label,
                                                    label: (ctx) => ` Mean |SHAP|: ${Number(ctx.raw).toFixed(4)}`,
                                                },
                                            },
                                        },
                                        scales: {
                                            x: {
                                                beginAtZero: true,
                                                grid: { color: '#eef2f9' },
                                                title: { display: true, text: 'Rata-rata |SHAP|' },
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
                @endforeach
            </div>
        @else
            <div class="chart-wrapper">
                <div class="empty-state">
                    <i class="bi bi-list-check"></i>
                    <strong>Belum ada hasil SHAP global</strong>
                    <p>Nilai berasal dari artefak <code>shap_global.json</code> hasil analisis notebook, bukan angka contoh.</p>
                </div>
            </div>
        @endif
    </div>
</section>

<section class="panel-card">
    <div class="panel-header">
        <div>
            <h3>Informasi Model</h3>
            <p>Metadata model yang disimpan bersama artefak training.</p>
        </div>
    </div>
    <div class="panel-body">
        <table class="table table-sm table-emkl mb-0">
            <tbody>
                <tr><th style="width: 35%;">Nama algoritma</th><td>{{ $terbaik ? ($terbaik->algorithm === 'xgboost' ? 'XGBoost' : 'Random Forest') : '—' }}</td></tr>
                <tr><th>Versi model</th><td>{{ $terbaik?->model_version ?? '—' }}</td></tr>
                <tr><th>Tanggal training</th><td>{{ $terbaik?->created_at?->format('d-m-Y H:i') ?? '—' }}</td></tr>
                <tr><th>Jumlah data training</th><td>{{ $terbaik?->training_size ?? '—' }}</td></tr>
                <tr><th>Jumlah data testing</th><td>{{ $terbaik?->testing_size ?? '—' }}</td></tr>
                <tr><th>Ambang klasifikasi</th><td>Tersimpan pada artefak model</td></tr>
            </tbody>
        </table>
    </div>
</section>
@endsection
