<?php

namespace App\Domains\Ordering;

use App\Domains\Outlet\Table;
use App\Domains\Payment\Payment;
use App\Domains\Payment\Receipt;
use App\Support\HasPublicId;
use Carbon\CarbonImmutable;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property CarbonImmutable $placed_at
 * @property CarbonImmutable|null $payment_expires_at
 * @property array<string, mixed> $pricing_snapshot
 */
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    use HasPublicId;

    public $timestamps = false;

    protected $guarded = ['id', 'public_id'];

    protected static function newFactory(): OrderFactory
    {
        return OrderFactory::new();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'pricing_snapshot' => 'array',
            'placed_at' => 'immutable_datetime',
            'closed_at' => 'immutable_datetime',
            'payment_expires_at' => 'immutable_datetime',
        ];
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** @return BelongsTo<Table, $this> */
    public function table(): BelongsTo
    {
        return $this->belongsTo(Table::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasOne<Payment, $this> */
    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    /** @return HasOne<Receipt, $this> */
    public function receipt(): HasOne
    {
        return $this->hasOne(Receipt::class);
    }

    /** @return BelongsTo<Order, $this> */
    public function replacedFrom(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'replaced_from_order_id');
    }
}
