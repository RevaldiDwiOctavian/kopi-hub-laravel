<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Gate;

foreach (['kds' => 'operateBar', 'pos' => 'operatePos', 'delivery' => 'deliver', 'manager' => 'manage'] as $screen => $ability) {
    Broadcast::channel('outlet.{outletId}.'.$screen, function (User $actor, string $outletId) use ($ability): bool {
        if ((string) $actor->outlet_id !== $outletId || request()->session()->get('token_version') !== $actor->token_version) {
            return false;
        }

        $outlet = $actor->outlet()->first();

        return $outlet !== null && Gate::forUser($actor)->allows($ability, $outlet);
    });
}
