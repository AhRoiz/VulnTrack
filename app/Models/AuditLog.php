<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'vulnerability_id',
        'user_id',
        'action',
        'old_status',
        'new_status',
        'timestamp',
    ];

    protected function casts(): array
    {
        return [
            'timestamp' => 'datetime',
        ];
    }

    public function vulnerability(): BelongsTo
    {
        return $this->belongsTo(Vulnerability::class, 'vulnerability_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->role === 'developer') {
            return $query->whereHas('vulnerability', fn (Builder $q) => $q->where('assignee_id', $user->id));
        }

        return $query;
    }
}
