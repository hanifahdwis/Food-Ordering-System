<?php

namespace App\Http\Requests;

use App\Services\CartService;
use Illuminate\Foundation\Http\FormRequest;

class CartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Routes like PATCH /cart/{menuId} carry the id in the URL, validate it the same way.
     */
    protected function prepareForValidation(): void
    {
        if ($this->route('menuId') !== null) {
            $this->merge(['menu_id' => $this->route('menuId')]);
        }
    }

    public function rules(): array
    {
        return [
            'menu_id' => ['required', 'integer', 'exists:food_menus,id'],
            'quantity' => [
                $this->isMethod('PATCH') ? 'required' : 'sometimes',
                'integer',
                'min:1',
                'max:' . CartService::MAX_QUANTITY,
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'menu_id.exists' => 'This menu is no longer available.',
            'quantity.min' => 'Quantity must be at least 1.',
            'quantity.max' => 'Quantity cannot be more than ' . CartService::MAX_QUANTITY . '.',
        ];
    }
}
