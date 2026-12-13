@extends('layouts.app')

@section('title', 'Kerentanan')

@section('content')
<div class="vt-page-header">
    <h1 class="fw-bold mb-0">Kerentanan</h1>
    @if ($user->hasRole('admin', 'analyst'))
        <a href="{{ route('vulnerabilities.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            <span>Tiket Baru</span>
        </a>
    @endif
</div>

@include('partials.vulnerability_filter')

<div class="card vt-card">
    <div class="card-body">
        @if ($totalAll === 0)
            <div class="vt-empty-state">
                <div class="vt-empty-icon"><i class="bi bi-inbox" aria-hidden="true"></i></div>
                <h2 class="h6 fw-semibold mb-1">Belum ada tiket kerentanan</h2>
                <p class="small mb-3">Belum ada temuan keamanan yang tercatat untuk hak akses akun Anda.</p>
                @if ($user->hasRole('admin', 'analyst'))
                    <a href="{{ route('vulnerabilities.create') }}" class="btn btn-sm btn-primary">
                        <i class="bi bi-plus-lg" aria-hidden="true"></i>
                        <span>Laporkan Celah Baru</span>
                    </a>
                @endif
            </div>
        @elseif ($tickets->isEmpty())
            <div class="vt-empty-state">
                <div class="vt-empty-icon"><i class="bi bi-search" aria-hidden="true"></i></div>
                <h2 class="h6 fw-semibold mb-1">Tidak ada tiket yang cocok dengan filter</h2>
                <p class="small mb-3">Ubah kata kunci pencarian atau hapus sebagian kriteria filter untuk menampilkan tiket lainnya.</p>
                <a href="{{ route('vulnerabilities.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                    <span>Reset Semua Filter</span>
                </a>
            </div>
        @else
            @include('partials.ticket_table', ['tableId' => 'vulnTable', 'compact' => false, 'tickets' => $tickets])
        @endif
    </div>
</div>
@endsection
