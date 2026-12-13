<?php

namespace App\Services;

use App\Models\Vulnerability;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

final class SlaCalculator
{
    public static function hours(string $severity): int
    {
        $map = config('vulntrack.sla_hours', [
            'Critical' => 24,
            'High' => 72,
            'Medium' => 168,
            'Low' => 336,
        ]);

        return (int) ($map[$severity] ?? $map['Low']);
    }

    public static function deadline(string $severity, ?CarbonInterface $from = null): Carbon
    {
        $base = $from ? Carbon::instance($from) : Carbon::now();

        return $base->copy()->addHours(self::hours($severity));
    }

    /**
     * @return array{key:string,label:string,class:string,remaining:string,seconds:int}
     */
    public static function status(Vulnerability $vulnerability): array
    {
        $deadline = $vulnerability->sla_deadline->getTimestamp();
        $created = $vulnerability->created_at->getTimestamp();

        if ($vulnerability->status === 'Closed') {
            $closed = ($vulnerability->closed_at ?? $vulnerability->updated_at)->getTimestamp();

            return $closed <= $deadline
                ? ['key' => 'met', 'label' => 'SLA Terpenuhi', 'class' => 'success', 'remaining' => 'Ditutup tepat waktu', 'seconds' => PHP_INT_MAX]
                : ['key' => 'breached', 'label' => 'SLA Terlewati', 'class' => 'secondary', 'remaining' => 'Ditutup terlambat ' . self::human($closed - $deadline), 'seconds' => PHP_INT_MAX];
        }

        $remaining = $deadline - time();
        $window = max(1, $deadline - $created);

        if ($remaining < 0) {
            return ['key' => 'overdue', 'label' => 'Overdue', 'class' => 'danger', 'remaining' => 'Terlambat ' . self::human(-$remaining), 'seconds' => $remaining];
        }
        if ($remaining / $window <= 0.25) {
            return ['key' => 'due_soon', 'label' => 'Segera Jatuh Tempo', 'class' => 'warning', 'remaining' => 'Sisa ' . self::human($remaining), 'seconds' => $remaining];
        }

        return ['key' => 'on_track', 'label' => 'On Track', 'class' => 'success', 'remaining' => 'Sisa ' . self::human($remaining), 'seconds' => $remaining];
    }

    public static function human(int $seconds): string
    {
        $d = intdiv($seconds, 86400);
        $h = intdiv($seconds % 86400, 3600);
        $m = intdiv($seconds % 3600, 60);

        if ($d > 0) {
            return "{$d} hari {$h} jam";
        }
        if ($h > 0) {
            return "{$h} jam {$m} mnt";
        }

        return max(1, $m) . ' mnt';
    }
}
