<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class ApiKey extends Model
{
    use LogsActivity;

    protected $table = 'api_keys';

    protected $fillable = [
        'owner_type',
        'owner_id',
        'name',
        'key_hash',
        'key_prefix',
        'is_live',
        'scopes',
        'last_used_at',
        'expires_at',
        'revoked_at',
    ];

    protected $hidden = [
        'key_hash',
    ];

    protected function casts(): array
    {
        return [
            'is_live' => 'boolean',
            'scopes' => 'array',
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    // Key material is never stored in plaintext. Use ApiKeyService to generate
    // and display the plaintext key exactly once (immediately after creation/rotation).
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'owner_type', 'owner_id', 'is_live', 'scopes', 'expires_at', 'revoked_at'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
