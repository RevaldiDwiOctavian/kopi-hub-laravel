<?php

namespace App\Domains\Payment;

use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Receipt extends Model
{
    use HasPublicId;

    public $timestamps = false;

    protected $guarded = ['id', 'public_id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'receipt_snapshot' => 'array',
            'issued_at' => 'immutable_datetime',
            'last_printed_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
