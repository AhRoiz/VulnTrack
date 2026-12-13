@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="vt-page-header">
    <h1 class="fw-bold mb-0">Dashboard</h1>
    <div class="small text-secondary d-flex align-items-center gap-1">
        <i class="bi bi-clock" aria-hidden="true"></i>
        <span>{{ now()->format('d M Y, H:i') }} WIB</span>
    </div>
</div>

@if ($stats['overdue'] > 0)
    <div class="vt-alert-overdue d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4" role="alert">
        <div class="d-flex align-items-center gap-2 small fw-semibold">
            <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
            <span>{{ (int) $stats['overdue'] }} tiket melewati tenggat SLA.</span>
        </div>
        <a href="{{ route('vulnerabilities.index', ['sla' => 'overdue']) }}" class="btn btn-danger btn-sm">
            Lihat Overdue
        </a>
    </div>
@endif

<section aria-label="Metrik tiket" class="mb-4">
    <div class="vt-kpi-grid">
        @foreach ($kpis as $kpi)
            <a href="{{ $kpi['href'] }}" class="vt-kpi-box {{ $kpi['cls'] }}">
                <span class="vt-kpi-stamp" aria-hidden="true">
                    <i class="bi {{ $kpi['icon'] }}"></i>
                </span>
                <span class="vt-kpi-body">
                    <span class="vt-kpi-label">{{ $kpi['label'] }}</span>
                    <span class="vt-kpi-value">{{ (int) $kpi['value'] }}</span>
                    <span class="vt-kpi-action">{{ $kpi['caption'] }}</span>
                </span>
            </a>
        @endforeach
    </div>
</section>

<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="card vt-card h-100">
            <div class="card-header vt-card-header">
                <h2 class="vt-card-title">Tiket per Severity</h2>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center">
                @if ($stats['total'] === 0)
                    <div class="vt-empty-state">
                        <div class="vt-empty-icon"><i class="bi bi-pie-chart" aria-hidden="true"></i></div>
                        <div class="fw-semibold text-body">Belum ada data severity</div>
                        <div class="small">Data tampil setelah tiket pertama dibuat.</div>
                    </div>
                @else
                    <div class="vt-chart-wrap">
                        <canvas id="severityChart" role="img" aria-label="Diagram proporsi tiket per tingkat keparahan"></canvas>
                        <p id="severityChartError" class="vt-empty-state small mb-0" hidden>
                            Grafik gagal dimuat. Lihat rincian pada tabel tiket di bawah.
                        </p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card vt-card h-100">
            <div class="card-header vt-card-header">
                <h2 class="vt-card-title">Tiket per Tahap Workflow</h2>
            </div>
            <div class="card-body">
                @if ($stats['total'] === 0)
                    <div class="vt-empty-state">
                        <div class="vt-empty-icon"><i class="bi bi-bar-chart" aria-hidden="true"></i></div>
                        <div class="fw-semibold text-body">Belum ada data workflow</div>
                        <div class="small">Distribusi status tampil saat tiket tersedia.</div>
                    </div>
                @else
                    <div class="vt-chart-wrap">
                        <canvas id="statusChart" role="img" aria-label="Diagram batang jumlah tiket per tahap workflow"></canvas>
                        <p id="statusChartError" class="vt-empty-state small mb-0" hidden>
                            Grafik gagal dimuat. Gunakan filter status pada halaman Kerentanan.
                        </p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="card vt-card">
    <div class="card-header vt-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h2 class="vt-card-title">Tiket Terbaru</h2>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('vulnerabilities.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-funnel" aria-hidden="true"></i>
                <span>Filter</span>
            </a>
            @if ($user->hasRole('admin', 'analyst'))
                <a href="{{ route('vulnerabilities.create') }}" class="btn btn-sm btn-primary">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    <span>Tiket Baru</span>
                </a>
            @endif
        </div>
    </div>
    <div class="card-body">
        @if ($tickets->isEmpty())
            <div class="vt-empty-state">
                <div class="vt-empty-icon"><i class="bi bi-inbox" aria-hidden="true"></i></div>
                <div class="fw-semibold text-body mb-1">Belum ada tiket</div>
                @if ($user->role === 'developer')
                    <p class="small mb-0">Tidak ada tiket yang ditugaskan ke akun Anda.</p>
                @else
                    <p class="small mb-3">Buat tiket pertama untuk mulai melacak remediasi.</p>
                    <a href="{{ route('vulnerabilities.create') }}" class="btn btn-sm btn-primary">
                        <i class="bi bi-plus-lg" aria-hidden="true"></i>
                        <span>Tiket Baru</span>
                    </a>
                @endif
            </div>
        @else
            @include('partials.ticket_table', ['tableId' => 'dashboardTable', 'compact' => false, 'tickets' => $tickets])
        @endif
    </div>
</div>

<script type="application/json" id="dashboard-data">@json($chartData)</script>
@endsection

@push('vendor_scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
@endpush

@push('scripts')
<script src="{{ asset('assets/js/dashboard.js') }}?v={{ config('vulntrack.version', '0.1.0-mvp') }}-v3"></script>
@endpush
