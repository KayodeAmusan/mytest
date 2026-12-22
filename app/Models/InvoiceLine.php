<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceLine extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['price_snapshot' => 'array'];
    }
}
