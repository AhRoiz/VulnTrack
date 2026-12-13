@extends('layouts.app')

@section('title', $ticket->ticket_code)

@section('content')
@php
    $statuses = config('vulntrack.statuses', ['Open', 'Triaged', 'In Remediation', 'Re-test', 'Closed']);
    $can = fn (string $a): bool => in_array($a, $actions, true);
    $notes = $ticket->remediationNotes;
    $logs = $ticket->auditLogs;
@endphp
<nav aria-label="Breadcrumb">
    <ol class="breadcrumb small mb-2">
        <li class="breadcrumb-item"><a href="{{ route('vulnerabilities.index') }}">Kerentanan</a></li>
        <li class="breadcrumb-item active" aria-current="page">{{ $ticket->ticket_code }}</li>
    </ol>
</nav>

<div class="card vt-card mb-4">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between gap-3">
            <div>
                <div class="vt-mono text-secondary small mb-1">{{ $ticket->ticket_code }} | Dilaporkan {{ \App\Support\UiHelper::fmtDate($ticket->created_at) }}</div>
                <h1 class="h4 fw-bold mb-2">{{ $ticket->title }}</h1>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    {{ \App\Support\UiHelper::severityBadge($ticket->severity) }}
                    {{ \App\Support\UiHelper::statusBadge($ticket->status) }}
                    {{ \App\Support\UiHelper::slaBadge($ticket) }}
                    <span class="small text-secondary">{{ $sla['remaining'] }}</span>
                </div>
            </div>
            <div class="text-end">
                <div class="vt-score-circle vt-score-lg {{ \App\Support\UiHelper::severityClass($ticket->severity) }}">
                    <span>{{ number_format((float) $ticket->cvss_score, 1) }}</span>
                </div>
                <div class="small text-secondary mt-1">CVSS v3.1</div>
            </div>
        </div>

        <div class="vt-stepper mt-4" aria-label="Tahap workflow tiket">
            @foreach ($statuses as $i => $s)
                <div class="vt-step {{ $i < $stepIndex ? 'done' : ($i === $stepIndex ? 'current' : '') }}">
                    <div class="vt-step-dot" aria-hidden="true">
                        @if ($i < $stepIndex)
                            <i class="bi bi-check-lg"></i>
                        @else
                            {{ $i + 1 }}
                        @endif
                    </div>
                    <div class="vt-step-label">{{ $s }}</div>
                </div>
            @endforeach
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        @if (! empty($actions))
            <div class="card vt-card mb-4">
                <div class="card-header vt-card-header vt-action-header">
                    <h2 class="vt-card-title text-reset">Tindakan Workflow</h2>
                </div>
                <div class="card-body">
                    @if ($can('triage'))
                        <form method="post" action="{{ route('vulnerabilities.action', $ticket) }}" class="row g-2 align-items-end">
                            @csrf
                            <input type="hidden" name="action" value="triage">
                            <div class="col-md-7">
                                <label class="form-label small fw-semibold" for="triage_assignee">Konfirmasi Developer Penanggung Jawab</label>
                                <select name="assignee_id" id="triage_assignee" class="form-select @error('assignee_id') is-invalid @enderror">
                                    @foreach ($developers as $d)
                                        <option value="{{ $d->id }}" @selected((int) old('assignee_id', $ticket->assignee_id) === (int) $d->id)>{{ $d->name }}</option>
                                    @endforeach
                                </select>
                                @error('assignee_id')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-5">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-person-check" aria-hidden="true"></i>
                                    <span>Triage &amp; Tugaskan</span>
                                </button>
                            </div>
                        </form>
                    @endif

                    @if ($can('start_remediation'))
                        <form method="post" action="{{ route('vulnerabilities.action', $ticket) }}" class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-3 border-bottom">
                            @csrf
                            <input type="hidden" name="action" value="start_remediation">
                            <div class="small text-secondary">Tandai bahwa Anda mulai mengerjakan perbaikan celah ini.</div>
                            <button type="submit" class="btn btn-outline-primary btn-sm">
                                <i class="bi bi-play-fill" aria-hidden="true"></i>
                                <span>Mulai Perbaikan</span>
                            </button>
                        </form>
                    @endif

                    @if ($can('submit_patch'))
                        <h3 class="h6 fw-bold mb-3">Catatan Perbaikan &amp; Pengajuan Patch</h3>
                        <form method="post" action="{{ route('vulnerabilities.action', $ticket) }}" novalidate>
                            @csrf
                            <input type="hidden" name="action" value="submit_patch">
                            <div class="mb-3">
                                <label for="patch_summary" class="form-label small fw-semibold">Ringkasan Patch <span class="text-danger">*</span></label>
                                <textarea name="patch_summary"
                                          id="patch_summary"
                                          rows="4"
                                          maxlength="3000"
                                          class="form-control @error('patch_summary') is-invalid @enderror"
                                          placeholder="Jelaskan akar masalah dan perubahan kode yang diterapkan...">{{ old('patch_summary', '') }}</textarea>
                                @error('patch_summary')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-3">
                                <label for="commit_url" class="form-label small fw-semibold">Tautan Commit / Pull Request <span class="text-danger">*</span></label>
                                <input type="url"
                                       name="commit_url"
                                       id="commit_url"
                                       class="form-control @error('commit_url') is-invalid @enderror"
                                       value="{{ old('commit_url', '') }}"
                                       placeholder="https://github.com/org/repo/pull/123">
                                @error('commit_url')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                            <button type="submit" class="btn btn-success">
                                <i class="bi bi-upload" aria-hidden="true"></i>
                                <span>Kirim Patch untuk Re-test</span>
                            </button>
                        </form>
                    @endif

                    @if ($can('verify_pass') || $can('verify_fail'))
                        <p class="small text-secondary mb-3">
                            Developer telah mengirimkan patch. Lakukan pengujian ulang (re-test) lalu tentukan status verifikasi.
                        </p>
                        <div class="d-flex flex-wrap gap-2">
                            @if ($can('verify_pass'))
                                <form method="post" action="{{ route('vulnerabilities.action', $ticket) }}" class="js-confirm" data-confirm="Tutup tiket ini? Tindakan akan tercatat permanen di audit log.">
                                    @csrf
                                    <input type="hidden" name="action" value="verify_pass">
                                    <button type="submit" class="btn btn-success">
                                        <i class="bi bi-shield-check" aria-hidden="true"></i>
                                        <span>Verifikasi Lulus &amp; Tutup</span>
                                    </button>
                                </form>
                            @endif
                            @if ($can('verify_fail'))
                                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#failModal">
                                    <i class="bi bi-shield-x" aria-hidden="true"></i>
                                    <span>Verifikasi Gagal</span>
                                </button>
                            @endif
                        </div>
                        @error('reason')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    @endif
                </div>
            </div>
        @elseif ($ticket->status !== 'Closed')
            <div class="alert alert-light border d-flex gap-2 align-items-center small mb-4" role="status">
                <i class="bi bi-hourglass-split text-secondary" aria-hidden="true"></i>
                <span>
                    @switch($ticket->status)
                        @case('Open') Menunggu triage oleh Security Analyst. @break
                        @case('Triaged') Menunggu developer memulai perbaikan. @break
                        @case('In Remediation') Developer sedang melakukan perbaikan. Menunggu patch dikirim. @break
                        @case('Re-test') Patch telah dikirim. Menunggu verifikasi ulang oleh Security Analyst. @break
                    @endswitch
                </span>
            </div>
        @endif

        <div class="card vt-card mb-4">
            <div class="card-header vt-card-header">
                <h2 class="vt-card-title">Deskripsi &amp; Langkah Reproduksi</h2>
            </div>
            <div class="card-body">
                <div class="vt-description">{!! nl2br(e($ticket->description)) !!}</div>
                @if ($ticket->poc_file)
                    <hr>
                    <a href="{{ route('vulnerabilities.poc', $ticket) }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-paperclip" aria-hidden="true"></i>
                        <span>Unduh PoC: {{ $ticket->poc_original }}</span>
                    </a>
                @endif
            </div>
        </div>

        <div class="card vt-card mb-4">
            <div class="card-header vt-card-header d-flex align-items-center justify-content-between">
                <h2 class="vt-card-title">Catatan Remediasi</h2>
                <span class="badge st-open">{{ $notes->count() }} catatan</span>
            </div>
            <div class="card-body">
                @if ($notes->isEmpty())
                    <p class="text-secondary small mb-0">Belum ada catatan patch yang dikirim developer.</p>
                @endif
                @foreach ($notes as $n)
                    <div class="vt-note mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <strong>{{ $n->user?->name ?? 'Tidak diketahui' }}</strong>
                            <span class="text-secondary">{{ \App\Support\UiHelper::fmtDate($n->created_at) }}</span>
                        </div>
                        <div class="mb-2">{!! nl2br(e($n->patch_summary)) !!}</div>
                        <a href="{{ $n->commit_url }}" target="_blank" rel="noopener noreferrer" class="small vt-mono text-break">
                            <i class="bi bi-git me-1" aria-hidden="true"></i>{{ $n->commit_url }}
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card vt-card mb-4">
            <div class="card-header vt-card-header">
                <h2 class="vt-card-title">Informasi Tiket</h2>
            </div>
            <ul class="list-group list-group-flush small">
                <li class="list-group-item d-flex justify-content-between">
                    <span class="text-secondary">Aset</span>
                    <span class="text-end">{{ $ticket->asset?->asset_name ?? '-' }}<br>{!! $ticket->asset ? \App\Support\UiHelper::envBadge($ticket->asset->environment) : '' !!}</span>
                </li>
                <li class="list-group-item d-flex justify-content-between">
                    <span class="text-secondary">Pelapor</span>
                    <span>{{ $ticket->reporter?->name ?? '-' }}</span>
                </li>
                <li class="list-group-item d-flex justify-content-between">
                    <span class="text-secondary">Assignee</span>
                    <span>{{ $ticket->assignee?->name ?? '-' }}</span>
                </li>
                <li class="list-group-item d-flex justify-content-between">
                    <span class="text-secondary">Tenggat SLA</span>
                    <span class="fw-semibold">{{ \App\Support\UiHelper::fmtDate($ticket->sla_deadline) }}</span>
                </li>
                <li class="list-group-item d-flex justify-content-between">
                    <span class="text-secondary">Dibuat</span>
                    <span>{{ \App\Support\UiHelper::fmtDate($ticket->created_at) }}</span>
                </li>
                <li class="list-group-item d-flex justify-content-between">
                    <span class="text-secondary">Diperbarui</span>
                    <span>{{ \App\Support\UiHelper::fmtDate($ticket->updated_at) }}</span>
                </li>
                @if ($ticket->closed_at)
                    <li class="list-group-item d-flex justify-content-between">
                        <span class="text-secondary">Ditutup</span>
                        <span>{{ \App\Support\UiHelper::fmtDate($ticket->closed_at) }}</span>
                    </li>
                @endif
            </ul>
        </div>

        <div class="card vt-card mb-4">
            <div class="card-header vt-card-header">
                <h2 class="vt-card-title">Rincian Metrik CVSS</h2>
            </div>
            <div class="card-body">
                <div class="vt-mono small text-break mb-3 p-2 bg-light border rounded">{{ $ticket->cvss_vector }}</div>
                <table class="table table-sm small mb-0">
                    <tbody>
                    @foreach (\App\Services\CvssCalculator::METRICS as $k => [$label, $options])
                        <tr>
                            <td class="text-secondary">{{ $label }}</td>
                            <td class="text-end fw-medium">{{ $options[$metrics[$k] ?? ''] ?? '-' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card vt-card">
            <div class="card-header vt-card-header">
                <h2 class="vt-card-title">Riwayat Audit</h2>
            </div>
            <div class="card-body">
                @if ($logs->isEmpty())
                    <p class="text-secondary small mb-0">Belum ada riwayat perubahan status.</p>
                @else
                    <ul class="vt-timeline list-unstyled mb-0">
                        @foreach ($logs as $l)
                            <li>
                                <div class="small fw-semibold">{{ $l->action }}</div>
                                <div class="small text-secondary">
                                    {{ $l->user?->name ?? '-' }} | {{ \App\Support\UiHelper::fmtDate($l->timestamp) }}
                                </div>
                                @if ($l->old_status !== null)
                                    <div class="small mt-1">
                                        {{ \App\Support\UiHelper::statusBadge($l->old_status) }}
                                        <i class="bi bi-arrow-right mx-1" aria-hidden="true"></i>
                                        {{ \App\Support\UiHelper::statusBadge($l->new_status) }}
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</div>

@if ($can('verify_fail'))
    <div class="modal fade" id="failModal" tabindex="-1" aria-labelledby="failModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="post" action="{{ route('vulnerabilities.action', $ticket) }}" class="modal-content">
                @csrf
                <input type="hidden" name="action" value="verify_fail">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="failModalLabel">Kembalikan ke Tahap Perbaikan</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup dialog"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-secondary">Tiket akan dikembalikan ke status <strong>In Remediation</strong>. Jelaskan hasil pengujian ulang agar developer dapat menindaklanjutinya.</p>
                    <label for="reason" class="form-label small fw-semibold">Temuan Re-test <span class="text-danger">*</span></label>
                    <textarea name="reason" id="reason" rows="4" class="form-control" maxlength="1000" required minlength="5"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Kembalikan ke Developer</button>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection
