@extends('layouts.app')

@section('title', 'Laporkan Celah Baru')

@section('content')
<nav aria-label="Breadcrumb">
    <ol class="breadcrumb small mb-2">
        <li class="breadcrumb-item"><a href="{{ route('vulnerabilities.index') }}">Kerentanan</a></li>
        <li class="breadcrumb-item active" aria-current="page">Tiket Baru</li>
    </ol>
</nav>

<div class="vt-page-header">
    <h1 class="fw-bold mb-0">Tiket Baru</h1>
    <a href="{{ route('guide') }}#headingCvss" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-question-circle" aria-hidden="true"></i>
        <span>Panduan CVSS</span>
    </a>
</div>

<form method="post" action="{{ route('vulnerabilities.store') }}" enctype="multipart/form-data" id="ticketForm" novalidate>
    @csrf
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card vt-card mb-4">
                <div class="card-header vt-card-header">
                    <h2 class="vt-card-title">Detail Temuan</h2>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="title" class="form-label fw-semibold small">Judul Kerentanan <span class="text-danger">*</span></label>
                        <input type="text"
                               id="title"
                               name="title"
                               maxlength="150"
                               class="form-control @error('title') is-invalid @enderror"
                               value="{{ old('title', '') }}"
                               placeholder="Contoh: IDOR pada endpoint /api/orders/{id}"
                               required>
                        @error('title')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="asset_id" class="form-label fw-semibold small">Aset Terdampak <span class="text-danger">*</span></label>
                            <select id="asset_id" name="asset_id" class="form-select @error('asset_id') is-invalid @enderror" required>
                                <option value="">Pilih aset...</option>
                                @foreach ($assetList as $a)
                                    <option value="{{ $a->id }}" @selected((int) old('asset_id') === (int) $a->id)>
                                        {{ $a->asset_name }} ({{ $a->environment }})
                                    </option>
                                @endforeach
                            </select>
                            @error('asset_id')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="assignee_id" class="form-label fw-semibold small">Tugaskan ke Developer <span class="text-danger">*</span></label>
                            <select id="assignee_id" name="assignee_id" class="form-select @error('assignee_id') is-invalid @enderror" required>
                                <option value="">Pilih developer...</option>
                                @foreach ($developers as $d)
                                    <option value="{{ $d->id }}" @selected((int) old('assignee_id') === (int) $d->id)>
                                        {{ $d->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('assignee_id')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label fw-semibold small">Deskripsi &amp; Langkah Reproduksi <span class="text-danger">*</span></label>
                        <textarea id="description"
                                  name="description"
                                  rows="8"
                                  maxlength="5000"
                                  class="form-control @error('description') is-invalid @enderror"
                                  placeholder="Jelaskan dampak keamanan, endpoint terdampak, dan urutan langkah reproduksi..."
                                  required>{{ old('description', '') }}</textarea>
                        @error('description')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div>
                        <label for="poc_file" class="form-label fw-semibold small">Lampiran Proof of Concept (opsional)</label>
                        <input type="file"
                               id="poc_file"
                               name="poc_file"
                               class="form-control @error('poc_file') is-invalid @enderror"
                               accept=".png,.jpg,.jpeg,.pdf,.txt">
                        <div class="form-text">Format PNG, JPG, PDF, atau TXT. Ukuran maksimal 2 MB.</div>
                        @error('poc_file')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card vt-card vt-sticky">
                <div class="card-header vt-card-header d-flex justify-content-between align-items-center">
                    <h2 class="vt-card-title">Kalkulator CVSS v3.1</h2>
                    <a href="https://www.first.org/cvss/v3.1/specification-document" target="_blank" rel="noopener noreferrer" class="small text-decoration-none">
                        Spesifikasi FIRST
                    </a>
                </div>
                <div class="card-body">
                    <div class="vt-score-panel mb-3" id="scorePanel" aria-live="polite">
                        <div class="d-flex align-items-center gap-3">
                            <div class="vt-score-circle" id="scoreCircle"><span id="cvssScore">0.0</span></div>
                            <div class="flex-grow-1">
                                <div class="small text-secondary">Tingkat Keparahan</div>
                                <div class="mt-1"><span class="badge fs-6" id="cvssSeverity">None</span></div>
                                <div class="small mt-1">
                                    <i class="bi bi-stopwatch me-1" aria-hidden="true"></i>SLA: <strong id="cvssSla">Pilih dampak C/I/A</strong>
                                </div>
                            </div>
                        </div>
                        <div class="vt-mono small mt-3 text-break" id="cvssVector">CVSS:3.1/...</div>
                    </div>

                    @error('cvss')
                        <div class="alert alert-danger small py-2" role="alert">{{ $message }}</div>
                    @enderror

                    @foreach (\App\Services\CvssCalculator::METRICS as $key => [$label, $options])
                        <fieldset class="mb-2 border-0 p-0 m-0">
                            <legend class="small fw-semibold mb-1 float-none w-auto p-0">
                                {{ $label }} <span class="text-secondary vt-mono">({{ $key }})</span>
                            </legend>
                            <div class="d-flex vt-metric" role="radiogroup" aria-label="{{ $label }}">
                                @foreach ($options as $val => $optLabel)
                                    @php $inputId = 'cvss_' . $key . '_' . $val; @endphp
                                    <input type="radio"
                                           class="btn-check js-cvss"
                                           name="cvss[{{ $key }}]"
                                           id="{{ $inputId }}"
                                           value="{{ $val }}"
                                           data-metric="{{ $key }}"
                                           @checked(($cvssOld[$key] ?? '') === $val)
                                           autocomplete="off">
                                    <label class="btn btn-outline-secondary" for="{{ $inputId }}">{{ $optLabel }}</label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach
                </div>
                <div class="card-footer bg-white border-top py-3">
                    <button type="submit" class="btn btn-primary w-100" id="submitBtn">
                        <i class="bi bi-send" aria-hidden="true"></i>
                        <span>Simpan &amp; Buat Tiket</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

<script type="application/json" id="sla-config">@json(config('vulntrack.sla_hours'))</script>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/cvss.js') }}?v={{ config('vulntrack.version', '0.1.0-mvp') }}-v3"></script>
@endpush
