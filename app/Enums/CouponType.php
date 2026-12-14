<?php

namespace App\Enums;

enum CouponType: string
{
    case Ai = 'ai';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Ai => 'AI coupon',
            self::Manual => 'Manual coupon',
        };
    }
}
