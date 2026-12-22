<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PracticeSession extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime', 'started_at' => 'datetime', 'completed_at' => 'datetime',
            'topic_summary' => 'array', 'provider_sections' => 'array',
            'difficulty_breakdown' => 'array', 'topics_covered' => 'array',
        ];
    }

    public function learner(): BelongsTo
    {
        return $this->belongsTo(ExternalIdentity::class, 'learner_identity_id');
    }

    public function entitlement(): BelongsTo
    {
        return $this->belongsTo(Entitlement::class);
    }
}
