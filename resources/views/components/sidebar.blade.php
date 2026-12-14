@php
    $menuItems = [
        ['route' => 'dashboard.index', 'label' => 'Beranda & Unggah Data', 'icon' => 'bi-grid-1x2'],
        ['route' => 'input-job.index', 'label' => 'Input Job Manual', 'icon' => 'bi-input-cursor-text'],
        ['route' => 'hasil-prediksi.index', 'label' => 'Hasil Prediksi & SHAP Lokal', 'icon' => 'bi-bar-chart-line'],
        ['route' => 'evaluasi-model.index', 'label' => 'Evaluasi Model & SHAP Global', 'icon' => 'bi-diagram-3'],
    ];
@endphp

<aside class="app-sidebar" id="appSidebar">
    <div class="sidebar-brand">
        <span class="sidebar-brand-icon"><i class="bi bi-box-seam"></i></span>
        <div>
            <strong>EMKL Import Delay</strong>
            <span>Risk Prediction</span>
        </div>
    </div>

    <p class="sidebar-section-label">MENU NAVIGASI UTAMA</p>
    <nav class="sidebar-nav" aria-label="Navigasi utama">
        @foreach ($menuItems as $menuItem)
            <a href="{{ route($menuItem['route']) }}"
               class="sidebar-link {{ request()->routeIs($menuItem['route']) ? 'is-active' : '' }}">
                <i class="bi {{ $menuItem['icon'] }}"></i>
                <span>{{ $menuItem['label'] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="sidebar-footer">
        <strong>PT. Global Andalas Cargotama</strong>
        <span>Sistem Analisis Risiko Logistik</span>
    </div>
</aside>
