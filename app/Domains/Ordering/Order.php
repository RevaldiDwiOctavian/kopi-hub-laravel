<?php

namespace App\Domains\Ordering;

use App\Support\HasPublicId;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    /** @return BelongsTo<Order, $this> */
    public function replacedFrom(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'replaced_from_order_id');
    }
}
