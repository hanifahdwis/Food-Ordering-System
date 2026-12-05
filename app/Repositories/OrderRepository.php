<?php

namespace App\Repositories;

use App\Models\CustomerOrder;

class OrderRepository
{
    /**
     * Save one row to customer_orders.
     */
    public function createOrder(array $data): CustomerOrder
    {
        return CustomerOrder::create($data);
    }

    /**
     * Save all rows of an order to customer_order_details.
     *
     * @param  array<int, array{food_id: int, quantity: int, total_price: float}>  $details
     */
    public function createOrderDetails(CustomerOrder $order, array $details): void
    {
        $order->customerOrderDetail()->createMany($details);
    }
}