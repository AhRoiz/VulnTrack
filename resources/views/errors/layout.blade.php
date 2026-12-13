@php
    $isAuthenticated = auth()->check();
    $errorLayout = $isAuthenticated ? 'layouts.app' : 'layouts.guest';
@endphp
@extends($errorLayout)

@section('title', $title)

@section('content')
@if (! $isAuthenticated)<main id="main-content" class="container py-5">@endif
<div class="d-flex align-items-center justify-content-center py-5">
    <div class="card vt-card p-4 p-md-5 text-center" style="max-width: 480px; width: 100%;">
        <div class="display-4 fw-bold text-secondary vt-mono mb-2">{{ (int) $code }}</div>
        <h1 class="h4 fw-bold mb-2">{{ $title }}</h1>
        <p class="text-secondary small mb-4">{{ $message }}</p>
        <div>
            <a href="{{ $isAuthenticated ? route('dashboard') : route('login') }}" class="btn btn-primary">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                <span>{{ $isAuthenticated ? 'Kembali ke Dashboard' : 'Ke Halaman Masuk' }}</span>
            </a>
        </div>
    </div>
</div>
@if (! $isAuthenticated)</main>@endif
@endsection
