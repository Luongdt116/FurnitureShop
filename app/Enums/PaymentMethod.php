<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cod = 'cod';
    case OnlineDemo = 'online_demo';
    case VnPay = 'vnpay';
    case VietQr = 'vietqr';

    /** @return list<self> */
    public static function checkoutOptions(): array
    {
        return [self::Cod, self::OnlineDemo];
    }

    /** @return list<string> */
    public static function checkoutValues(): array
    {
        return array_map(static fn (self $method): string => $method->value, self::checkoutOptions());
    }

    public function label(): string
    {
        return match ($this) {
            self::Cod => 'Thanh toán khi nhận hàng',
            self::OnlineDemo => 'Thanh toán online',
            self::VnPay => 'VNPay',
            self::VietQr => 'VietQR',
        };
    }

    public function isOnline(): bool
    {
        return $this !== self::Cod;
    }
}
