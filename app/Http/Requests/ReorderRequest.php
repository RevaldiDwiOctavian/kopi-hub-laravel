<?php

namespace App\Http\Requests;

class ReorderRequest extends GuestCheckoutRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'payment_flow' => ['prohibited'],
            'quote_token' => [$this->routeIs('guest.orders.reorder', 'pos.orders.reorder', 'pos.orders.replacement') ? 'required' : 'prohibited', 'string', 'max:4096'],
        ];
    }
}
