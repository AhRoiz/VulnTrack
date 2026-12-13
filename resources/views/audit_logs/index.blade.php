@extends('layouts.app')

@section('title', 'Audit Log')

@section('content')
<div class="vt-page-header">
    <h1 class="fw-bold mb-0">Audit Log</h1>
    <span class="badge st-open"><i class="bi bi-lock-fill me-1" aria-hidden="true"></i>Append-only</span>
</div>

<div class="card vt-card">
    <div class="card-body">
        @if ($logs->isEmpty())
            <div class="vt-empty-state">
                <div class="vt-empty-icon"><i class="bi bi-journal-text" aria-hidden="true"></i></div>
                <h2 class="h6 fw-semibold mb-1">Belum ada aktivitas audit</h2>
                <p class="small mb-0">Perubahan status tiket akan tercatat otomatis di halaman ini.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle js-datatable vt-table w-100" data-order-col="0" data-order-dir="desc">
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Waktu</th>
                        <th>Tiket</th>
                        <th>Pelaksana</th>
                        <th>Tindakan</th>
                        <th>Transisi Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($logs as $l)
                        <tr>
                            <td class="vt-mono text-secondary">{{ $l->id }}</td>
                            <td class="small text-nowrap" data-order="{{ $l->timestamp?->format('Y-m-d H:i:s') }}">{{ \App\Support\UiHelper::fmtDate($l->timestamp, 'd M Y, H:i:s') }}</td>
                            <td>
                                <a href="{{ route('vulnerabilities.show', $l->vulnerability_id) }}" class="vt-mono fw-semibold text-decoration-none">
                                    {{ \App\Support\UiHelper::ticketCode($l->vulnerability_id) }}
                                </a>
                                <div class="small text-secondary text-truncate" style="max-width: 260px">{{ $l->vulnerability?->title ?? '' }}</div>
                            </td>
                            <td class="small">
                                <div class="fw-medium">{{ $l->user?->name ?? '-' }}</div>
                                <div class="mt-1">{!! $l->user ? \App\Support\UiHelper::roleBadge($l->user->role) : '' !!}</div>
                            </td>
                            <td class="small">{{ $l->action }}</td>
                            <td class="text-nowrap">
                                @if ($l->old_status !== null)
                                    {{ \App\Support\UiHelper::statusBadge($l->old_status) }}
                                    <i class="bi bi-arrow-right mx-1 text-secondary" aria-hidden="true"></i>
                                @endif
                                {{ \App\Support\UiHelper::statusBadge((string) $l->new_status) }}
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
