<?php

namespace App\BLL\Enums;

enum DeliveryStatus: string
{
    case PENDING = 'pending';
    case SENT = 'sent';
    case DELIVERED = 'delivered';
    case FAILED = 'failed';

    public function labelAr(): string
    {
        return match ($this) {
            self::PENDING => 'قيد الإرسال',
            self::SENT => 'تم الإرسال',
            self::DELIVERED => 'تم التسليم',
            self::FAILED => 'فشل التسليم',
        };
    }
}
