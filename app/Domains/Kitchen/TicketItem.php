<?php

namespace App\Domains\Kitchen;

use App\Domains\Ordering\OrderItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketItem extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    /** @return BelongsTo<ProductionTicket, $this> */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(ProductionTicket::class, 'production_ticket_id');
    }

    /** @return BelongsTo<OrderItem, $this> */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }
}
