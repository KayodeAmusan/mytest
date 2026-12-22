<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PublicPayment extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime'];
    }

    public function intent(): BelongsTo
    {
        return $this->belongsTo(PublicPaymentIntent::class, 'public_payment_intent_id');
    }
}
