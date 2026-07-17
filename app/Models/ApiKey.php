<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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
        // Provider-managed credential fields
        'provider',
        'credential_type',
        'environment',
        'encrypted_secret',
        'secret_masked',
        'public_id',
        'purpose',
        'metadata',
        'base_url',
        'cache_ttl',
        'rotated_at',
        'last_health_status',
        'last_health_at',
        'last_health_error',
    ];

    protected $hidden = [
        'key_hash',
        'encrypted_secret',
        'last_health_error',
    ];

    protected function casts(): array
    {
        return [
            'is_live' => 'boolean',
            'scopes' => 'array',
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'rotated_at' => 'datetime',
            'last_health_at' => 'datetime',
            'cache_ttl' => 'integer',
            'metadata' => 'array',
        ];
    }

    /**
     * Scope: the active managed provider credential for a given provider.
     * Mirrors the resolver's availability rule (not revoked, not expired).
     */
    public function scopeActiveProvider(Builder $query, string $provider): Builder
    {
        return $query->where('provider', $provider)
            ->where('environment', 'production')
            ->whereNull('revoked_at')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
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
