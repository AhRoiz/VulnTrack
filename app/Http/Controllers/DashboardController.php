<?php

namespace App\Http\Controllers;

use App\Models\Vulnerability;
use App\Services\VulnerabilityService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private VulnerabilityService $vulnerabilityService)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        $tickets = Vulnerability::visibleTo($user)
            ->with(['asset', 'assignee'])
            ->orderByDesc('id')
            ->get();

        $stats = $this->vulnerabilityService->stats($tickets);

        $kpis = [
            [
                'label' => 'Total Tiket',
                'value' => $stats['total'],
                'icon' => 'bi-folder2-open',
                'cls' => 'vt-kpi-box-primary',
                'href' => route('vulnerabilities.index'),
                'caption' => $stats['active'] . ' aktif',
            ],
            [
                'label' => 'Open',
                'value' => $stats['by_status']['Open'],
                'icon' => 'bi-exclamation-circle',
                'cls' => '',
                'href' => route('vulnerabilities.index', ['status' => 'Open']),
                'caption' => 'Antrean triage',
            ],
            [
                'label' => 'Triaged',
                'value' => $stats['by_status']['Triaged'],
                'icon' => 'bi-person-check',
                'cls' => '',
                'href' => route('vulnerabilities.index', ['status' => 'Triaged']),
                'caption' => 'Siap dikerjakan',
            ],
            [
                'label' => 'In Remediation',
                'value' => $stats['by_status']['In Remediation'],
                'icon' => 'bi-wrench-adjustable',
                'cls' => '',
                'href' => route('vulnerabilities.index', ['status' => 'In Remediation']),
                'caption' => 'Dalam perbaikan',
            ],
            [
                'label' => 'Re-test',
                'value' => $stats['by_status']['Re-test'],
                'icon' => 'bi-arrow-repeat',
                'cls' => '',
                'href' => route('vulnerabilities.index', ['status' => 'Re-test']),
                'caption' => 'Siap diuji ulang',
            ],
            [
                'label' => 'Closed',
                'value' => $stats['by_status']['Closed'],
                'icon' => 'bi-check2-square',
                'cls' => '',
                'href' => route('vulnerabilities.index', ['status' => 'Closed']),
                'caption' => 'Selesai',
            ],
        ];

        $chartData = [
            'severity' => [
                'labels' => array_keys($stats['by_severity']),
                'data' => array_values($stats['by_severity']),
            ],
            'status' => [
                'labels' => array_keys($stats['by_status']),
                'data' => array_values($stats['by_status']),
            ],
        ];

        return view('dashboard', compact('user', 'tickets', 'stats', 'kpis', 'chartData'));
    }
}
