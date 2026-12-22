<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantClient extends Model
{
    protected $guarded = [];

    protected $hidden = ['signing_secret'];

    protected function casts(): array
    {
        return ['signing_secret' => 'encrypted', 'last_used_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
