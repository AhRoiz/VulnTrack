@php
    $compact = $compact ?? false;
    $severities = config('vulntrack.severities', ['Critical', 'High', 'Medium', 'Low']);
    $statuses = config('vulntrack.statuses', ['Open', 'Triaged', 'In Remediation', 'Re-test', 'Closed']);
@endphp
<div class="table-responsive">
    <table id="{{ $tableId ?? 'ticketTable' }}" class="table table-hover align-middle js-datatable vt-table w-100" data-order-col="0" data-order-dir="desc">
        <thead>
        <tr>
            <th>ID</th>
            <th>Judul</th>
            @if (! $compact)
                <th>Aset</th>
            @endif
            <th>Severity</th>
            <th>CVSS</th>
            <th>Status</th>
            <th>SLA</th>
            @if (! $compact)
                <th>Assignee</th>
            @endif
        </tr>
        </thead>
        <tbody>
        @foreach ($tickets as $t)
            @php
                $sla = \App\Services\SlaCalculator::status($t);
                $sevRank = array_search($t->severity, $severities, true);
                $statusRank = array_search($t->status, $statuses, true);
            @endphp
            <tr>
                <td data-order="{{ $t->id }}">
                    <a href="{{ route('vulnerabilities.show', $t) }}" class="vt-mono fw-semibold text-decoration-none">{{ $t->ticket_code }}</a>
                </td>
                <td>
                    <a href="{{ route('vulnerabilities.show', $t) }}" class="text-decoration-none fw-medium vt-title-cell">{{ $t->title }}</a>
                </td>
                @if (! $compact)
                    <td class="small text-secondary">{{ $t->asset?->asset_name ?? '-' }}</td>
                @endif
                <td data-order="{{ 10 - (int) $sevRank }}">{{ \App\Support\UiHelper::severityBadge($t->severity) }}</td>
                <td class="vt-mono">{{ number_format((float) $t->cvss_score, 1) }}</td>
                <td data-order="{{ (int) $statusRank }}">{{ \App\Support\UiHelper::statusBadge($t->status) }}</td>
                <td data-order="{{ $sla['seconds'] === PHP_INT_MAX ? PHP_INT_MAX : (int) $sla['seconds'] }}">
                    {{ \App\Support\UiHelper::slaBadge($t) }}
                    <div class="small text-secondary mt-1">{{ $sla['remaining'] }}</div>
                </td>
                @if (! $compact)
                    <td class="small text-secondary">{{ $t->assignee?->name ?? '-' }}</td>
                @endif
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
