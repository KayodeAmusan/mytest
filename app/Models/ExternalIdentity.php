<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExternalIdentity extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['attributes' => 'array', 'last_seen_at' => 'datetime'];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function entitlements(): HasMany
    {
        return $this->hasMany(Entitlement::class, 'learner_identity_id');
    }
}
