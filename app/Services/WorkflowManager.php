<?php

namespace App\Services;

use App\Models\User;
use App\Models\Vulnerability;

final class WorkflowManager
{
    public const ACTIONS = [
        'triage' => [
            'label' => 'Triage & Tugaskan',
            'from' => ['Open'],
            'to' => 'Triaged',
            'roles' => ['admin', 'analyst'],
        ],
        'start_remediation' => [
            'label' => 'Mulai Perbaikan',
            'from' => ['Open', 'Triaged'],
            'to' => 'In Remediation',
            'roles' => ['developer'],
            'assignee_only' => true,
        ],
        'submit_patch' => [
            'label' => 'Submit Patch',
            'from' => ['Open', 'Triaged', 'In Remediation'],
            'to' => 'Re-test',
            'roles' => ['developer'],
            'assignee_only' => true,
        ],
        'verify_pass' => [
            'label' => 'Verifikasi Lulus',
            'from' => ['Re-test'],
            'to' => 'Closed',
            'roles' => ['admin', 'analyst'],
        ],
        'verify_fail' => [
            'label' => 'Verifikasi Gagal',
            'from' => ['Re-test'],
            'to' => 'In Remediation',
            'roles' => ['admin', 'analyst'],
        ],
    ];

    public static function exists(string $action): bool
    {
        return isset(self::ACTIONS[$action]);
    }

    public static function can(string $action, Vulnerability $vulnerability, User $user): bool
    {
        $def = self::ACTIONS[$action] ?? null;
        if ($def === null) {
            return false;
        }
        if (! in_array($user->role, $def['roles'], true)) {
            return false;
        }
        if (! in_array($vulnerability->status, $def['from'], true)) {
            return false;
        }
        if (! empty($def['assignee_only']) && (int) $vulnerability->assignee_id !== (int) $user->id) {
            return false;
        }

        return true;
    }

    /**
     * @return list<string>
     */
    public static function available(Vulnerability $vulnerability, User $user): array
    {
        return array_values(array_filter(
            array_keys(self::ACTIONS),
            fn (string $action): bool => self::can($action, $vulnerability, $user)
        ));
    }

    public static function target(string $action): string
    {
        return self::ACTIONS[$action]['to'];
    }
}
