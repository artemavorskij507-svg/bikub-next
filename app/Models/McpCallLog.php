<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class McpCallLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'token_id', 'token_name', 'caller_type', 'caller_id',
        'route_name', 'resource_type', 'resource_id', 'status_code', 'ip_address', 'created_at',
    ];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function caller()
    {
        return $this->morphTo();
    }
}
