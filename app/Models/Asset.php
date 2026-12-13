<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Asset extends Model
{
    public const UPDATED_AT = null;

    public const ENVIRONMENTS = ['production', 'staging', 'development'];

    protected $fillable = [
        'asset_name',
        'environment',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function vulnerabilities(): HasMany
    {
        return $this->hasMany(Vulnerability::class, 'asset_id');
    }
}
