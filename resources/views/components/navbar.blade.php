@props(['title', 'subtitle'])

<header class="app-navbar">
    <div class="navbar-left">
        <button type="button" class="sidebar-toggle" data-sidebar-toggle aria-label="Buka menu">
            <i class="bi bi-list"></i>
        </button>
        <div>
            <h1 class="navbar-title">{{ $title }}</h1>
            <p class="navbar-subtitle">{{ $subtitle }}</p>
        </div>
    </div>
    <div class="navbar-right">
        <span class="preview-badge"><i class="bi bi-eye"></i> Pratinjau UI</span>
        <button type="button" class="btn btn-sm btn-refresh" data-refresh>
            <i class="bi bi-arrow-clockwise"></i> Segarkan
        </button>
        <span class="navbar-user"><i class="bi bi-person-badge"></i> Operator</span>
    </div>
</header>
