<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Entitlement extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'approval_snapshot' => 'array'];
    }

    public function isUsable(): bool
    {
        return $this->status === 'active' && $this->starts_at->lte(now()) && $this->ends_at->gt(now()) && $this->provider_credits_used < $this->provider_credit_limit;
    }

    public function priceVersion(): BelongsTo
    {
        return $this->belongsTo(PriceVersion::class);
    }

    public function learner(): BelongsTo
    {
        return $this->belongsTo(ExternalIdentity::class, 'learner_identity_id');
    }
}
