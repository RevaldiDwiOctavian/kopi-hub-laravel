<?php

namespace App\Domains\Shift;

use App\Models\User;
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

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
