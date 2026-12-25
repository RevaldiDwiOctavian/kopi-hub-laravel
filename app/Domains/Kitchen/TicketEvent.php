<?php

namespace App\Domains\Kitchen;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketEvent extends Model
{
    const UPDATED_AT = null;

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    /** @return BelongsTo<ProductionTicket, $this> */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(ProductionTicket::class, 'production_ticket_id');
    }
}
