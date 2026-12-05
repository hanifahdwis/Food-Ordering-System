<?php

namespace App\Services;

use App\Enums\OrderStatusEnum;
use App\Models\CustomerOrder;
use App\Models\CustomerOrderDetail;
use App\Models\DiningTable;
use App\Models\FoodMenu;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Session based cart.
 *
 * Only "menu id => quantity" is stored in the session. Name, image and price are
 * always read from the database, so a customer can never change a price by
 * tampering with the request.
 */
class CartService
{
    private const SESSION_KEY = 'cart';

    public const MAX_QUANTITY = 99;

    /**
     * Cart content for the frontend: items, total quantity and subtotal.
     */
    public function summary(): array
    {
        $items = $this->items();

        return [
            'items' => $items,
            'count' => array_sum(array_column($items, 'quantity')),
            'total' => $this->subtotal($items),
        ];
    }

    /**
     * Cart items hydrated from the database.
     */
    public function items(): array
    {
        $cart = $this->raw();

        if (empty($cart)) {
            return [];
        }

        $menus = FoodMenu::whereIn('id', array_keys($cart))->get()->keyBy('id');

        $items = [];

        foreach ($cart as $menuId => $quantity) {
            $menu = $menus->get($menuId);

            // Menu was deleted by admin while it was still in a cart
            if (!$menu) {
                unset($cart[$menuId]);
                continue;
            }

            $price = (float) $menu->price;

            $items[] = [
                'id' => $menu->id,
                'name' => $menu->name,
                'image' => asset($menu->image),
                'price' => $price,
                'quantity' => $quantity,
                'subtotal' => round($price * $quantity, 2),
            ];
        }

        $this->save($cart);

        return $items;
    }

    public function add(int $menuId, int $quantity = 1): void
    {
        $cart = $this->raw();

        $cart[$menuId] = min(($cart[$menuId] ?? 0) + $quantity, self::MAX_QUANTITY);

        $this->save($cart);
    }

    public function updateQuantity(int $menuId, int $quantity): void
    {
        $cart = $this->raw();

        if (!isset($cart[$menuId])) {
            return;
        }

        $cart[$menuId] = max(1, min($quantity, self::MAX_QUANTITY));

        $this->save($cart);
    }

    public function remove(int $menuId): void
    {
        $cart = $this->raw();

        unset($cart[$menuId]);

        $this->save($cart);
    }

    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    public function subtotal(?array $items = null): float
    {
        $items ??= $this->items();

        return round(array_sum(array_column($items, 'subtotal')), 2);
    }

    /**
     * Turn the cart into an order for the given table.
     *
     * @throws DomainException when the cart is empty or the table is invalid / taken
     */
    public function checkout(string $tableNumber, ?string $contact = null): CustomerOrder
    {
        $items = $this->items();

        if (empty($items)) {
            throw new DomainException('Your cart is empty.');
        }

        $order = DB::transaction(function () use ($items, $tableNumber, $contact) {
            $table = DiningTable::where('table_name', $tableNumber)->lockForUpdate()->first();

            if (!$table) {
                throw new DomainException('Table does not exists. Plese enter a correct table number.');
            }

            if ($table->isOccupied) {
                throw new DomainException('Table is taken. Please enter another table number.');
            }

            $table->update(['isOccupied' => true]);

            $order = CustomerOrder::create([
                'dining_table_id' => $table->id,
                'order_total_price' => $this->subtotal($items),
                'isPaid' => false,
                'order_status' => OrderStatusEnum::Preparing,
                'customer_contact' => $contact,
            ]);

            foreach ($items as $item) {
                CustomerOrderDetail::create([
                    'order_id' => $order->id,
                    'food_id' => $item['id'],
                    'quantity' => $item['quantity'],
                    'total_price' => $item['subtotal'],
                ]);
            }

            return $order;
        });

        $this->clear();

        return $order;
    }

    /**
     * @return array<int, int> menu id => quantity
     */
    private function raw(): array
    {
        return session(self::SESSION_KEY, []);
    }

    private function save(array $cart): void
    {
        session()->put(self::SESSION_KEY, $cart);
    }
}
