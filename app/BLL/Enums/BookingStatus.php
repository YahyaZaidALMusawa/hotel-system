<?php

namespace App\BLL\Enums;

enum BookingStatus: string
{
    case PENDING = 'pending';
    case CONFIRMED = 'confirmed';
    case CHECKED_IN = 'checked_in';
    case CHECKED_OUT = 'checked_out';
    case CANCELLED = 'cancelled';

    public function labelAr(): string
    {
        return match ($this) {
            self::PENDING => 'مبدئي (بانتظار التأكيد)',
            self::CONFIRMED => 'مؤكد',
            self::CHECKED_IN => 'تم تسجيل الوصول (مقيم)',
            self::CHECKED_OUT => 'تمت المغادرة',
            self::CANCELLED => 'ملغى',
        };
    }
}
