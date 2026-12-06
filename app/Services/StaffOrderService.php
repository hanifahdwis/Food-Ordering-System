<?php

namespace App\Services;

use App\Enums\OrderStatusEnum;
use App\Models\CustomerOrder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Business logic for the staff "Orders" page:
 * the order queue and changing an order's status.
 */
class StaffOrderService
{
    private const CARD_RELATIONS = ['orderDetails.foodMenu', 'diningTable'];

    /**
     * (first in, first out)
     */
    public function activeQueue(int $perPage = 12): LengthAwarePaginator
    {
        return CustomerOrder::with(self::CARD_RELATIONS)
            ->where('order_status', OrderStatusEnum::Preparing)
            ->oldest()
            ->paginate($perPage);
    }

    /**
     * Numbers for the summary boxes at the top of the page.
     */
    public function summary(): array
    {
        return [
            'completed_today' => CustomerOrder::where('order_status', OrderStatusEnum::Completed)
                ->whereDate('updated_at', today())
                ->count(),
            'pending' => CustomerOrder::where('order_status', OrderStatusEnum::Preparing)->count(),
        ];
    }

    /**
     * Move an order to a new status
     */
    public function changeStatus(CustomerOrder $order, OrderStatusEnum $next): CustomerOrder
    {
        return DB::transaction(function () use ($order, $next) {
            /** @var CustomerOrder $locked */
            $locked = CustomerOrder::whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if (!$locked->order_status->canTransitionTo($next)) {
                throw ValidationException::withMessages([
                    'status' => "Status pesanan tidak bisa diubah dari {$locked->order_status->label()} ke {$next->label()}.",
                ]);
            }

            $locked->update(['order_status' => $next]);

            if ($next->isFinal()) {
                $this->releaseTable($locked);
            }

            Log::info('Order status changed', [
                'order_id' => $locked->id,
                'status' => $next->value,
                'staff_id' => auth()->id(),
            ]);

            return $locked->load(self::CARD_RELATIONS);
        });
    }

    public function markAsCompleted(CustomerOrder $order): CustomerOrder
    {
        return $this->changeStatus($order, OrderStatusEnum::Completed);
    }

    /**
     * Free the dining table, but only when no other order on that table is
     * still being prepared.
     */
    private function releaseTable(CustomerOrder $order): void
    {
        $table = $order->diningTable;

        if (!$table) {
            return;
        }

        $stillBusy = CustomerOrder::where('dining_table_id', $table->id)
            ->where('order_status', OrderStatusEnum::Preparing)
            ->whereKeyNot($order->getKey())
            ->exists();

        if (!$stillBusy) {
            $table->update(['isOccupied' => false]);
        }
    }
}