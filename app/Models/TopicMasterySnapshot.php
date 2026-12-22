<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TopicMasterySnapshot extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'attempted' => 'integer',
            'correct' => 'integer',
            'accuracy_percent' => 'decimal:2',
            'calculated_at' => 'datetime',
        ];
    }
}
