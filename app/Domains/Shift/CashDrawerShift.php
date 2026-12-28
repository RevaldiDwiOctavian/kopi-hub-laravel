<?php

namespace App\Domains\Shift;

use App\Support\HasPublicId;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property CarbonImmutable $opened_at
 * @property CarbonImmutable|null $closed_at
 * @property array<string, mixed>|null $handover_snapshot
 */
class CashDrawerShift extends Model
{
    use HasPublicId;

    public $timestamps = false;

    protected $guarded = ['id', 'public_id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'handover_snapshot' => 'array',
            'opened_at' => 'immutable_datetime',
            'closed_at' => 'immutable_datetime',
        ];
    }

    /** @return HasMany<CashMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(CashMovement::class, 'cash_shift_id');
    }
}
