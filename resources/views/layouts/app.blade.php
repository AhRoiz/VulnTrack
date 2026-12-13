@php
    $appName = config('app.name', 'VulnTrack');
    $appVersion = config('vulntrack.version', '0.1.0-mvp');
    $pageTitle = trim($__env->yieldContent('title'));
    $fullTitle = $pageTitle !== '' ? $pageTitle . ' | ' . $appName : $appName;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $fullTitle }}</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'><path fill='%23f04e23' d='M8 0 1 3v5c0 4 3 7 7 8 4-1 7-4 7-8V3z'/></svg>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/2.1.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="{{ asset('assets/css/app.css') }}?v={{ $appVersion }}-v3" rel="stylesheet">
</head>
<body class="@yield('body_class')">
<a href="#main-content" class="vt-skip-link">Langsung ke konten utama</a>

<div class="vt-app-wrapper" id="appWrapper">
    @include('layouts.partials.sidebar')
    <div class="vt-sidebar-backdrop" id="sidebarBackdrop" hidden></div>

    <div class="vt-main-column">
        @include('layouts.partials.navbar')

        <main id="main-content" class="vt-content">
            @yield('content')
        </main>

        <footer class="vt-footer">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span>&copy; {{ date('Y') }} <strong>{{ $appName }}</strong></span>
                <div class="d-flex align-items-center gap-3">
                    <a href="{{ route('guide') }}" class="text-secondary text-decoration-none">Panduan</a>
                    <span class="vt-mono">v{{ $appVersion }}</span>
                </div>
            </div>
        </footer>
    </div>
</div>

@include('layouts.partials.toasts')

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.bootstrap5.min.js"></script>
@stack('vendor_scripts')
<script src="{{ asset('assets/js/app.js') }}?v={{ $appVersion }}-v3"></script>
@stack('scripts')
</body>
</html>
