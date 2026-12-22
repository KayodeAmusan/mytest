<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssessmentProviderSetting extends Model
{
    protected $guarded = [];

    protected $hidden = ['api_key'];

    protected function casts(): array
    {
        return ['api_key' => 'encrypted', 'enabled' => 'boolean'];
    }

    public function isConfigured(): bool
    {
        return filled($this->api_key) && filled($this->base_url);
    }
}
