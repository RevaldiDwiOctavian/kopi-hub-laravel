<?php

namespace App\Domains\Payment;

use App\Domains\Shift\CashDrawerShift;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Refund extends Model
{
    use HasPublicId;

    const UPDATED_AT = null;

    protected $guarded = ['id', 'public_id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'disbursement_started_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /** @return BelongsTo<CashDrawerShift, $this> */
    public function cashShift(): BelongsTo
    {
        return $this->belongsTo(CashDrawerShift::class, 'cash_shift_id');
    }
}
