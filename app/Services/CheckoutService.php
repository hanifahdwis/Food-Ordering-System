<?php

namespace App\Services;

use App\Enums\OrderStatusEnum;
use App\Models\CustomerOrder;
use App\Models\DiningTable;
use App\Repositories\OrderRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(
        private readonly CartService $cart,
        private readonly OrderRepository $orders,
    ) {
    }

    /**
     * Turn the cart into an order for the given table.
     *
     * Updating the table, saving the order and saving its details run in ONE
     * transaction: if any step fails, everything is rolled back.
     *
     * @throws ValidationException when the cart is empty or the table is invalid / taken
     */
    public function checkout(string $tableNumber, ?string $contact = null): CustomerOrder
    {
        $items = $this->cart->items();

        if (empty($items)) {
            throw ValidationException::withMessages([
                'cart' => 'Your cart is empty. Please add at least one item.',
            ]);
        }

        $order = DB::transaction(function () use ($items, $tableNumber, $contact) {
            $table = DiningTable::where('table_name', $tableNumber)->lockForUpdate()->first();

            if (!$table) {
                throw ValidationException::withMessages([
                    'table_number' => 'Table does not exist. Please choose a valid table number.',
                ]);
            }

            if ($table->isOccupied) {
                throw ValidationException::withMessages([
                    'table_number' => 'Table is taken. Please choose another table number.',
                ]);
            }

            $table->update(['isOccupied' => true]);

            $order = $this->orders->createOrder([
                'dining_table_id' => $table->id,
                'order_total_price' => $this->cart->subtotal($items),
                'isPaid' => false,
                'order_status' => OrderStatusEnum::Preparing,
                'customer_contact' => $contact,
            ]);

            $this->orders->createOrderDetails($order, array_map(fn (array $item) => [
                'food_id' => $item['id'],
                'quantity' => $item['quantity'],
                'total_price' => $item['subtotal'],
            ], $items));

            return $order->load(['diningTable', 'customerOrderDetail.foodMenu']);
        });

        // Only after the order is saved
        $this->cart->clear();

        return $order;
    }
}