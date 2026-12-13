<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password_hash',
        'role',
        'is_active',
    ];

    protected $hidden = [
        'password_hash',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'password_hash' => 'hashed',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function getAuthPassword(): string
    {
        return (string) $this->password_hash;
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function roleLabel(): string
    {
        return self::roleLabelFor((string) $this->role);
    }

    public static function roleLabelFor(string $role): string
    {
        return match ($role) {
            'admin' => 'Admin',
            'analyst' => 'Security Analyst',
            'developer' => 'Developer',
            default => ucfirst($role),
        };
    }

    public function reportedVulnerabilities(): HasMany
    {
        return $this->hasMany(Vulnerability::class, 'reporter_id');
    }

    public function assignedVulnerabilities(): HasMany
    {
        return $this->hasMany(Vulnerability::class, 'assignee_id');
    }

    public function remediationNotes(): HasMany
    {
        return $this->hasMany(RemediationNote::class, 'user_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'user_id');
    }

    public function forumPosts(): HasMany
    {
        return $this->hasMany(ForumPost::class, 'user_id');
    }

    public function forumSubscriptions(): HasMany
    {
        return $this->hasMany(ForumSubscription::class, 'user_id');
    }

    public function subscribedThreads(): BelongsToMany
    {
        return $this->belongsToMany(ForumPost::class, 'forum_subscriptions', 'user_id', 'post_id')
            ->withPivot('created_at');
    }
}
