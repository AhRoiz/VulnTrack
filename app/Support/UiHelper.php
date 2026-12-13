<?php

namespace App\Support;

use App\Models\User;
use App\Models\Vulnerability;
use App\Services\SlaCalculator;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;

final class UiHelper
{
    public static function fmtDate(CarbonInterface|string|null $date, string $format = 'd M Y, H:i'): string
    {
        if ($date === null || $date === '') {
            return '-';
        }

        $carbon = $date instanceof CarbonInterface ? $date : Carbon::parse($date);

        return $carbon->format($format);
    }

    public static function fmtForumTime(CarbonInterface|string|null $date): string
    {
        if ($date === null || $date === '') {
            return '-';
        }

        $carbon = $date instanceof CarbonInterface ? $date : Carbon::parse($date);

        if ($carbon->isToday()) {
            return 'Hari ini, ' . $carbon->format('H:i') . ' WIB';
        }
        if ($carbon->isYesterday()) {
            return 'Kemarin, ' . $carbon->format('H:i') . ' WIB';
        }

        return $carbon->format('d M Y, H:i') . ' WIB';
    }

    public static function ticketCode(int $id): string
    {
        return 'VT-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    }

    public static function filterUrl(array $overrides = [], ?array $base = null): string
    {
        $base ??= request()->query();
        $merged = array_merge($base, $overrides);
        $clean = [];
        foreach ($merged as $k => $v) {
            if ($v !== '' && $v !== null && $v !== false) {
                $clean[$k] = (string) $v;
            }
        }

        $url = route('vulnerabilities.index');

        return empty($clean) ? $url : $url . '?' . http_build_query($clean);
    }

    public static function severityClass(string $severity): string
    {
        return match ($severity) {
            'Critical' => 'sev-critical',
            'High' => 'sev-high',
            'Medium' => 'sev-medium',
            default => 'sev-low',
        };
    }

    public static function severityBadge(string $severity): HtmlString
    {
        $cls = self::severityClass($severity);

        return new HtmlString('<span class="badge ' . $cls . '">' . e($severity) . '</span>');
    }

    public static function statusBadge(string $status): HtmlString
    {
        $cls = match ($status) {
            'Open' => 'st-open',
            'Triaged' => 'st-triaged',
            'In Remediation' => 'st-remediation',
            'Re-test' => 'st-retest',
            'Closed' => 'st-closed',
            default => 'bg-secondary',
        };

        return new HtmlString('<span class="badge ' . $cls . '">' . e($status) . '</span>');
    }

    public static function slaBadge(Vulnerability $vulnerability): HtmlString
    {
        $s = SlaCalculator::status($vulnerability);
        $cls = match ($s['key']) {
            'overdue' => 'sla-overdue',
            'due_soon' => 'sla-due-soon',
            'on_track' => 'sla-on-track',
            'met' => 'sla-met',
            default => 'sla-breached',
        };

        return new HtmlString('<span class="badge ' . $cls . '" title="' . e($s['remaining']) . '">' . e($s['label']) . '</span>');
    }

    public static function roleBadge(string $role): HtmlString
    {
        $cls = match ($role) {
            'admin' => 'role-admin',
            'analyst' => 'role-analyst',
            default => 'role-developer',
        };

        return new HtmlString('<span class="badge ' . $cls . '">' . e(User::roleLabelFor($role)) . '</span>');
    }

    public static function envBadge(string $env): HtmlString
    {
        $cls = match ($env) {
            'production' => 'env-production',
            'staging' => 'env-staging',
            default => 'env-development',
        };

        return new HtmlString('<span class="badge ' . $cls . '">' . e(ucfirst($env)) . '</span>');
    }

    public static function forumCategoryBadge(string $slug, string $name): HtmlString
    {
        $cls = match ($slug) {
            'patching-coordination' => 'cat-patching',
            'sla-warnings' => 'cat-sla',
            default => 'cat-general',
        };

        return new HtmlString('<span class="badge ' . $cls . '">' . e($name) . '</span>');
    }
}
