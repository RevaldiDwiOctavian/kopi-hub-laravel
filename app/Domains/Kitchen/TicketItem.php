<?php

namespace App\Domains\Kitchen;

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
}
