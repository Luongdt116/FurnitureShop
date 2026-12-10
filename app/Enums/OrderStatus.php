<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Preparing = 'preparing';
    case AwaitingShipment = 'awaiting_shipment';
    case Shipping = 'shipping';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Preparing => 'Đang chuẩn bị',
            self::AwaitingShipment => 'Đang chờ vận chuyển',
            self::Shipping => 'Đang giao',
            self::Delivered => 'Đã giao thành công',
            self::Cancelled => 'Đã hủy',
        };
    }

    /** @return list<self> Normal fulfillment transitions; cancellation stays in CancellationService. */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Preparing => [self::AwaitingShipment],
            self::AwaitingShipment => [self::Shipping],
            self::Shipping => [self::Delivered],
            self::Delivered, self::Cancelled => [],
        };
    }
}
