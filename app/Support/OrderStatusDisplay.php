<?php

namespace App\Support;

/**
 * Presentation labels for persisted order status values.
 * Replace the value source with TV2's OrderStatus enum once it is available.
 */
final class OrderStatusDisplay
{
    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            'preparing' => 'Đang chuẩn bị',
            'awaiting_shipment' => 'Đang chờ vận chuyển',
            'shipping' => 'Đang giao',
            'delivered' => 'Đã giao thành công',
            'cancelled' => 'Đã hủy',
        ];
    }
}
