<?php

namespace App\Domains\Outlet;

use App\Support\HasPublicId;
use Database\Factories\OutletFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property bool $is_service_open */
class Outlet extends Model
{
    /** @use HasFactory<OutletFactory> */
    use HasFactory;

    use HasPublicId;

    protected $guarded = ['id', 'public_id'];

    protected static function newFactory(): OutletFactory
    {
        return OutletFactory::new();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_service_open' => 'boolean',
            'pay_later_enabled' => 'boolean',
            'service_status_changed_at' => 'immutable_datetime',
            'pay_at_outlet_extended_until' => 'immutable_datetime',
        ];
    }

    /** @return HasMany<Table, $this> */
    public function tables(): HasMany
    {
        return $this->hasMany(Table::class);
    }
}
