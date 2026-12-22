<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccessRequest extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['exam_bodies' => 'array', 'subjects' => 'array', 'requested_at' => 'datetime', 'decided_at' => 'datetime'];
    }
}
