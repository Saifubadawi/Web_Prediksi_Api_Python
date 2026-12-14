<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — EMKL Import Delay Risk Prediction</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('emkl.css') }}">
    @stack('styles')
</head>
<body>
    <div class="app-shell" id="appShell">
        <x-sidebar />
        <div class="app-main">
            <x-navbar :title="$title" :subtitle="$subtitle" />
            <main class="app-body">
                @yield('content')
            </main>
        </div>
    </div>
    <div class="sidebar-backdrop" data-sidebar-close></div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script src="{{ asset('emkl.js') }}"></script>
    @stack('scripts')
</body>
</html>
