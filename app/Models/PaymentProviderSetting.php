<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentProviderSetting extends Model
{
    protected $guarded = [];

    protected $hidden = ['public_key', 'secret_key', 'webhook_secret'];

    protected function casts(): array
    {
        return [
            'public_key' => 'encrypted',
            'secret_key' => 'encrypted',
            'webhook_secret' => 'encrypted',
        ];
    }

    public function isConfigured(): bool
    {
        return filled($this->secret_key) && filled($this->webhook_secret);
    }
}
