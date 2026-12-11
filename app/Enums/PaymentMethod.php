<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cod = 'cod';
    case OnlineDemo = 'online_demo';
    case VnPay = 'vnpay';
    case VietQr = 'vietqr';

    public function label(): string
    {
        return match ($this) {
            self::Cod => 'Thanh toán khi nhận hàng',
            self::OnlineDemo => 'Thanh toán online (mô phỏng)',
            self::VnPay => 'VNPay',
            self::VietQr => 'VietQR',
        };
    }

    public function isOnline(): bool
    {
        return $this !== self::Cod;
    }
}
