<?php

namespace App\Domains\Outlet;

class AcceptNewOrders
{
    public function authorize(Outlet $outlet): void
    {
        abort_unless($outlet->is_service_open, 409, 'OUTLET_PAUSED');
    }
}
