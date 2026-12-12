<?php

namespace App\BLL\Enums;

enum PaymentStatus: string
{
    case COMPLETED = 'completed';
    case REVERSED = 'reversed';

    public function labelAr(): string
    {
        return match ($this) {
            self::COMPLETED => 'مكتمل',
            self::REVERSED => 'معكوس/مسترد',
        };
    }
}
