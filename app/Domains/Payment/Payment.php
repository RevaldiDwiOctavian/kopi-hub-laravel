<?php

namespace App\Domains\Payment;

use App\Domains\Ordering\Order;
use App\Domains\Shift\CashDrawerShift;
use App\Support\HasPublicId;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property CarbonImmutable|null $qris_expires_at
 * @property CarbonImmutable|null $provider_paid_at
 * @property CarbonImmutable $initiated_at
 */
class Payment extends Model
{
    use HasPublicId;

    public $timestamps = false;

    protected $guarded = ['id', 'public_id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'initiated_at' => 'immutable_datetime',
            'qris_expires_at' => 'immutable_datetime',
            'review_resolved_at' => 'immutable_datetime',
            'provider_paid_at' => 'immutable_datetime',
            'confirmed_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return HasMany<Refund, $this> */
    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    /** @return BelongsTo<CashDrawerShift, $this> */
    public function cashShift(): BelongsTo
    {
        return $this->belongsTo(CashDrawerShift::class, 'cash_shift_id');
    }

    /** @return HasOne<Receipt, $this> */
    public function receipt(): HasOne
    {
        return $this->hasOne(Receipt::class);
    }
}
