<?php

namespace App\Support;

use App\Enums\OrderStatus;

/**
 * Presentation labels for persisted order status values.
 */
final class OrderStatusDisplay
{
    /** @return array<string, string> */
    public static function labels(): array
    {
        $labels = [];

        foreach (OrderStatus::cases() as $status) {
            $labels[$status->value] = $status->label();
        }

        return $labels;
    }
}
