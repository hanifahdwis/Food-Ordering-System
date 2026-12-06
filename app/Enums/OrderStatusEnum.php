<?php

namespace App\Enums;

enum OrderStatusEnum : string
{
    case Preparing = 'Preparing';
    case Completed = 'Completed';

    /**
     * Allowed next statuses for each status.
     * Completed is final: a finished order can not go back to the kitchen.
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Preparing => [self::Completed],
            self::Completed => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    public function isFinal(): bool
    {
        return $this->allowedTransitions() === [];
    }

    /**
     * Text shown on the status badge.
     */
    public function label(): string
    {
        return match ($this) {
            self::Preparing => 'Sedang Disiapkan',
            self::Completed => 'Selesai',
        };
    }

    /**
     * CSS modifier for the status badge (see public/css/staff-order-queue.css).
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Preparing => 'badge--preparing',
            self::Completed => 'badge--completed',
        };
    }
}