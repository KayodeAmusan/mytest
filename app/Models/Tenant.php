<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['past_questions_enabled' => 'boolean', 'settings' => 'array'];
    }

    public function clients(): HasMany
    {
        return $this->hasMany(TenantClient::class);
    }

    public function identities(): HasMany
    {
        return $this->hasMany(ExternalIdentity::class);
    }
}
