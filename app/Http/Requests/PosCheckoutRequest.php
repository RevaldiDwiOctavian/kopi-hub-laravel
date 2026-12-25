<?php

namespace App\Http\Requests;

class PosCheckoutRequest extends GuestCheckoutRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'payment_flow' => ['prohibited'],
            'table_id' => ['required', 'ulid'],
            'quote_token' => [$this->routeIs('pos.orders.store') ? 'required' : 'prohibited', 'string', 'max:4096'],
        ];
    }
}
