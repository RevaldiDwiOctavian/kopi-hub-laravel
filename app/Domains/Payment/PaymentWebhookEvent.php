<?php

namespace App\Domains\Payment;

use Illuminate\Database\Eloquent\Model;

class PaymentWebhookEvent extends Model
{
    const UPDATED_AT = null;

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'signature_valid' => 'boolean',
            'processed_at' => 'immutable_datetime',
        ];
    }
}
