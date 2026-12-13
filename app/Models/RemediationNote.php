<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RemediationNote extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'vulnerability_id',
        'user_id',
        'patch_summary',
        'commit_url',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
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
}
