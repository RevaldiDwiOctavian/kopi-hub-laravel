<?php

namespace App\Domains\Kitchen;

use App\Domains\Identity\ApprovalRequest;
use App\Domains\Ordering\Order;
use App\Domains\Outlet\Table;
use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductionTicket extends Model
{
    use HasPublicId;

    public $timestamps = false;

    protected $dateFormat = 'Y-m-d H:i:s.vP';

    protected $guarded = ['id', 'public_id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'has_issue' => 'boolean',
            'queued_at' => 'immutable_datetime',
            'brewing_started_at' => 'immutable_datetime',
            'ready_at' => 'immutable_datetime',
            'delivered_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Table, $this> */
    public function table(): BelongsTo
    {
        return $this->belongsTo(Table::class);
    }

    /** @return BelongsTo<ApprovalRequest, $this> */
    public function pendingCancellation(): BelongsTo
    {
        return $this->belongsTo(ApprovalRequest::class, 'pending_cancellation_approval_id');
    }

    /** @return HasMany<TicketItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(TicketItem::class);
    }

    /** @return HasMany<TicketEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(TicketEvent::class);
    }
}
