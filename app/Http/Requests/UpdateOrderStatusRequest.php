<?php

namespace App\Http\Requests;

use App\Enums\OrderStatusEnum;
use App\Models\CustomerOrder;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

/**
 * Validates a status change for one order.
 * Only transitions allowed by OrderStatusEnum::allowedTransitions() pass,
 * e.g. Preparing -> Completed. A completed order can not be changed again.
 */
class UpdateOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        // The route is already behind the 'auth' and 'isStaff' middleware.
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', new Enum(OrderStatusEnum::class)],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->has('status')) {
                return;
            }

            $order = $this->route('order');

            if (!$order instanceof CustomerOrder) {
                return;
            }

            $current = $order->order_status;
            $next = $this->status();

            if (!$current->canTransitionTo($next)) {
                $validator->errors()->add(
                    'status',
                    $current->isFinal()
                        ? 'Pesanan ini sudah selesai dan tidak bisa diubah lagi.'
                        : "Status pesanan tidak bisa diubah dari {$current->label()} ke {$next->label()}."
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status baru wajib diisi.',
            'status.Illuminate\Validation\Rules\Enum' => 'Status yang dipilih tidak dikenal.',
        ];
    }

    /**
     * The validated status as an enum.
     */
    public function status(): OrderStatusEnum
    {
        return OrderStatusEnum::from($this->input('status'));
    }
}