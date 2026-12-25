<?php

namespace App\Domains\Payment;

use App\Domains\Ordering\Order;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
}
