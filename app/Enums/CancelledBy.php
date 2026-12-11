<?php

namespace App\Enums;

enum CancelledBy: string
{
    case Customer = 'customer';
    case Admin = 'admin';
    case System = 'system';

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'Khách hàng',
            self::Admin => 'Quản trị viên',
            self::System => 'Hệ thống',
        };
    }
}
