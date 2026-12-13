@extends('layouts.app')

@section('title', 'Manajemen Aset')

@section('content')
<div class="vt-page-header">
    <h1 class="fw-bold mb-0">Manajemen Aset</h1>
    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#assetModal">
        <i class="bi bi-plus-lg" aria-hidden="true"></i>
        <span>Tambah Aset</span>
    </button>
</div>

<div class="card vt-card">
    <div class="card-body">
        @if ($assetList->isEmpty())
            <div class="vt-empty-state">
                <div class="vt-empty-icon"><i class="bi bi-hdd-network" aria-hidden="true"></i></div>
                <h2 class="h6 fw-semibold mb-1">Belum ada aset terdaftar</h2>
                <p class="small mb-3">Tambahkan aset sistem terlebih dahulu sebelum membuat laporan kerentanan.</p>
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#assetModal">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    <span>Tambah Aset Pertama</span>
                </button>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle js-datatable vt-table w-100" data-order-col="0" data-order-dir="asc">
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Aset</th>
                        <th>Environment</th>
                        <th>Deskripsi</th>
                        <th class="text-center">Temuan Aktif</th>
                        <th class="text-center">Total Temuan</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($assetList as $a)
                        <tr>
                            <td class="vt-mono">{{ $a->id }}</td>
                            <td class="fw-semibold">{{ $a->asset_name }}</td>
                            <td>{{ \App\Support\UiHelper::envBadge($a->environment) }}</td>
                            <td class="small text-secondary">{{ $a->description }}</td>
                            <td class="text-center">
                                <span class="badge {{ $a->open_findings_count > 0 ? 'sev-critical' : 'sev-none' }}">
                                    {{ (int) $a->open_findings_count }}
                                </span>
                            </td>
                            <td class="text-center vt-mono">{{ (int) $a->total_findings_count }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<div class="modal fade" id="assetModal" tabindex="-1" aria-labelledby="assetModalLabel" aria-hidden="true" data-open-on-load="{{ $errors->any() ? '1' : '0' }}">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" action="{{ route('assets.store') }}" class="modal-content" novalidate>
            @csrf
            <div class="modal-header">
                <h2 class="modal-title h5" id="assetModalLabel">Tambah Aset Baru</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup dialog"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="asset_name" class="form-label small fw-semibold">Nama Aset <span class="text-danger">*</span></label>
                    <input type="text"
                           name="asset_name"
                           id="asset_name"
                           maxlength="100"
                           class="form-control @error('asset_name') is-invalid @enderror"
                           placeholder="Contoh: Payment API Gateway"
                           value="{{ old('asset_name', '') }}">
                    @error('asset_name')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-3">
                    <label for="environment" class="form-label small fw-semibold">Environment <span class="text-danger">*</span></label>
                    <select name="environment" id="environment" class="form-select @error('environment') is-invalid @enderror">
                        @foreach (\App\Models\Asset::ENVIRONMENTS as $env)
                            <option value="{{ $env }}" @selected(old('environment') === $env)>{{ ucfirst($env) }}</option>
                        @endforeach
                    </select>
                    @error('environment')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
                <div>
                    <label for="asset_desc" class="form-label small fw-semibold">Deskripsi</label>
                    <textarea name="description"
                              id="asset_desc"
                              rows="3"
                              maxlength="500"
                              class="form-control @error('description') is-invalid @enderror"
                              placeholder="Fungsi layanan atau domain terkait...">{{ old('description', '') }}</textarea>
                    @error('description')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Aset</button>
            </div>
        </form>
    </div>
</div>
@endsection
