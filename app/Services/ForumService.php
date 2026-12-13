<?php

namespace App\Services;

use App\Models\ForumPost;
use App\Models\ForumSubscription;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ForumService
{
    public const CATEGORIES = [
        'general-updates' => [
            'slug' => 'general-updates',
            'name' => 'General Updates',
            'icon' => 'bi-megaphone',
            'description' => 'Pengumuman rilis, jadwal deployment staging, dan koordinasi umum lintas peran.',
        ],
        'patching-coordination' => [
            'slug' => 'patching-coordination',
            'name' => 'Patching Coordination',
            'icon' => 'bi-wrench-adjustable-circle',
            'description' => 'Sinkronisasi pull request perbaikan, konfigurasi uji, dan kesiapan re-test.',
        ],
        'sla-warnings' => [
            'slug' => 'sla-warnings',
            'name' => 'SLA Warnings',
            'icon' => 'bi-alarm',
            'description' => 'Eskalasi tiket prioritas tinggi yang mendekati atau melewati tenggat SLA.',
        ],
    ];

    public function categories(): array
    {
        return self::CATEGORIES;
    }

    public function findCategory(string $slug): ?array
    {
        return self::CATEGORIES[$slug] ?? null;
    }

    public function categoryCounts(): array
    {
        $counts = ['all' => 0];
        foreach (self::CATEGORIES as $slug => $_) {
            $counts[$slug] = 0;
        }

        $rows = ForumPost::threads()
            ->selectRaw('category, COUNT(*) AS total')
            ->groupBy('category')
            ->get();

        foreach ($rows as $row) {
            $cat = (string) $row->category;
            $cnt = (int) $row->total;
            if (isset($counts[$cat])) {
                $counts[$cat] = $cnt;
                $counts['all'] += $cnt;
            }
        }

        return $counts;
    }

    public function threads(?string $category = null): Collection
    {
        $query = ForumPost::threads()
            ->with(['user', 'subscriptions'])
            ->withCount('replies')
            ->orderByDesc('updated_at')
            ->orderByDesc('id');

        if ($category !== null && $category !== '' && isset(self::CATEGORIES[$category])) {
            $query->where('category', $category);
        }

        return $query->get();
    }

    public function findThread(int $id): ?ForumPost
    {
        return ForumPost::threads()
            ->with(['user', 'subscriptions', 'replies.user'])
            ->withCount('replies')
            ->find($id);
    }

    public function isSubscribed(ForumPost $thread, int $userId): bool
    {
        return $thread->subscriptions->contains('user_id', $userId);
    }

    public function createThread(array $data, User $user): ForumPost
    {
        return DB::transaction(function () use ($data, $user): ForumPost {
            $now = Carbon::now();

            $thread = ForumPost::create([
                'parent_id' => null,
                'user_id' => $user->id,
                'category' => trim((string) $data['category']),
                'subject' => trim((string) $data['subject']),
                'message' => trim((string) $data['message']),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if (! empty($data['subscribe'])) {
                ForumSubscription::create([
                    'post_id' => $thread->id,
                    'user_id' => $user->id,
                    'created_at' => $now,
                ]);
            }

            return $thread;
        });
    }

    public function addReply(ForumPost $thread, string $message, User $user): ForumPost
    {
        return DB::transaction(function () use ($thread, $message, $user): ForumPost {
            $now = Carbon::now();

            $reply = ForumPost::create([
                'parent_id' => $thread->id,
                'user_id' => $user->id,
                'category' => null,
                'subject' => null,
                'message' => trim($message),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $thread->updated_at = $now;
            $thread->save();

            return $reply;
        });
    }

    public function toggleSubscribe(ForumPost $thread, User $user): bool
    {
        return DB::transaction(function () use ($thread, $user): bool {
            $deleted = ForumSubscription::where('post_id', $thread->id)
                ->where('user_id', $user->id)
                ->delete();

            if ($deleted > 0) {
                return false;
            }

            ForumSubscription::create([
                'post_id' => $thread->id,
                'user_id' => $user->id,
                'created_at' => Carbon::now(),
            ]);

            return true;
        });
    }
}
