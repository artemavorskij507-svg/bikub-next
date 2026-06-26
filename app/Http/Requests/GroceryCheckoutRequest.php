<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class GroceryCheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Defensive normalization only — does not change pricing logic. The
     * controller still treats the Kassal-verified server price as the
     * source of truth; this just prevents a malformed but legitimate
     * frontend payload (e.g. "qty" instead of "quantity", or a formatted
     * price string like "22,90 kr") from failing validation outright.
     */
    protected function prepareForValidation(): void
    {
        $cart = $this->input('cart');

        if (! is_array($cart)) {
            return;
        }

        $normalized = array_map(function ($item) {
            if (! is_array($item)) {
                return $item;
            }

            if (! array_key_exists('quantity', $item) && array_key_exists('qty', $item)) {
                $item['quantity'] = $item['qty'];
            }

            if (array_key_exists('quantity', $item) && is_numeric($item['quantity'])) {
                $item['quantity'] = (int) $item['quantity'];
            }

            if (array_key_exists('price', $item)) {
                $item['price'] = $this->normalizePrice($item['price']);
            }

            return $item;
        }, $cart);

        $this->merge(['cart' => $normalized]);
    }

    private function normalizePrice(mixed $value): float
    {
        if (is_numeric($value)) {
            return (float) $value;
        }

        $cleaned = preg_replace('/[^\d,.\-]/', '', (string) $value);
        $cleaned = str_replace(',', '.', $cleaned ?? '');

        return is_numeric($cleaned) ? (float) $cleaned : 0.0;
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
            'delivery_address' => ['required', 'string', 'max:500'],
            'delivery_notes' => ['nullable', 'string', 'max:1000'],
            'delivery_for' => ['nullable', 'string', 'in:self,other'],
            'recipient_name' => ['nullable', 'string', 'max:255'],
            'recipient_phone' => ['nullable', 'string', 'max:50'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $user = $this->user();
            $profileName = trim((string) ($user?->name ?? ''));
            $profileEmail = trim((string) ($user?->email ?? ''));
            $manualName = trim((string) $this->input('customer_name', ''));
            $manualEmail = trim((string) $this->input('customer_email', ''));
            $manualPhone = trim((string) $this->input('customer_phone', ''));

            if ($profileName === '' && $manualName === '') {
                $validator->errors()->add('customer_name', 'Contact name is required.');
            }

            if ($profileEmail === '' && $manualEmail === '' && $manualPhone === '') {
                $validator->errors()->add('customer_contact', 'Email or phone is required before checkout.');
            }

            if (($this->input('delivery_for') ?: 'self') === 'other') {
                if (trim((string) $this->input('recipient_name', '')) === '') {
                    $validator->errors()->add('recipient_name', 'Recipient name is required when delivering to another person.');
                }

                if (trim((string) $this->input('recipient_phone', '')) === '') {
                    $validator->errors()->add('recipient_phone', 'Recipient phone is required when delivering to another person.');
                }
            }
        });
    }
}
