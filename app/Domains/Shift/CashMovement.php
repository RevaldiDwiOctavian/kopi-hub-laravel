<?php

namespace App\Domains\Shift;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashMovement extends Model
{
    const UPDATED_AT = null;

    protected $guarded = ['id'];

    /** @return BelongsTo<CashDrawerShift, $this> */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(CashDrawerShift::class, 'cash_shift_id');
    }
}
