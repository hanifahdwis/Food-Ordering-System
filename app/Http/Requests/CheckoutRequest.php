<?php

namespace App\Http\Requests;

use App\Services\CartService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'table_number' => ['required', 'string', 'exists:dining_tables,table_name'],
            'customer_contact' => ['nullable', 'regex:/^\+?[0-9]{8,15}$/'],
        ];
    }

    /**
     * The cart lives in the session, so "cart is not empty" is checked here too.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if (empty(app(CartService::class)->items())) {
                $validator->errors()->add('cart', 'Your cart is empty. Please add at least one item.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'table_number.required' => 'Please choose your table number.',
            'table_number.exists' => 'Table does not exist. Please choose a valid table number.',
            'customer_contact.regex' => 'Contact number must contain 8-15 digits (you may start with +).',
        ];
    }
}