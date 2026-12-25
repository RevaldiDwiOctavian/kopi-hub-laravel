<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuestCheckoutRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'list', 'min:1', 'max:50'],
            'items.*' => ['required', 'array:product_id,quantity,notes,modifier_option_ids'],
            'items.*.product_id' => ['required', 'ulid'],
            'items.*.quantity' => ['required', 'integer', 'between:1,99'],
            'items.*.notes' => ['nullable', 'string', 'max:250'],
            'items.*.modifier_option_ids' => ['present', 'array', 'list', 'max:100'],
            'items.*.modifier_option_ids.*' => ['required', 'string', 'regex:/\A[1-9][0-9]{0,18}\z/'],
            'payment_flow' => ['required', Rule::in(['PAY_AT_OUTLET_PREPAID', 'PAY_LATER_POSTPAID', 'QRIS_PREPAID'])],
            'quote_token' => [$this->routeIs('guest.orders.store') ? 'required' : 'prohibited', 'string', 'max:4096'],
        ];
    }

    /** @return list<array{product_id: string, quantity: int, notes: ?string, modifier_option_ids: list<string>}> */
    public function cart(): array
    {
        $cart = [];

        foreach ($this->validated('items') as $item) {
            $options = $item['modifier_option_ids'];
            sort($options, SORT_STRING);

            $cart[] = [
                'product_id' => $item['product_id'],
                'quantity' => (int) $item['quantity'],
                'notes' => $item['notes'] ?? null,
                'modifier_option_ids' => $options,
            ];
        }

        return $cart;
    }
}
