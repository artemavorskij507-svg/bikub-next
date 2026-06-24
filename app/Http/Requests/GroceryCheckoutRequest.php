<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GroceryCheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cart' => ['required', 'array', 'min:1', 'max:50'],
            'cart.*.name' => ['required', 'string', 'max:255'],
            'cart.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'cart.*.price' => ['required', 'numeric', 'min:0', 'max:99999'],
            'cart.*.ean' => ['nullable', 'string', 'max:30'],
            'cart.*.id' => ['nullable'],
            'cart.*.store_name' => ['nullable', 'string', 'max:255'],
            'cart.*.store_code' => ['nullable', 'string', 'max:50'],
            'cart.*.source' => ['required', 'string', 'in:kassal,static'],
            'delivery_address' => ['nullable', 'string', 'max:500'],
            'delivery_notes' => ['nullable', 'string', 'max:1000'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:50'],
        ];
    }
}
