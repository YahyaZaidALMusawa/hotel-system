<?php

namespace App\BLL\Enums;

enum PaymentType: string
{
    case DEPOSIT = 'deposit';
    case PARTIAL = 'partial';
    case FINAL = 'final';

    public function labelAr(): string
    {
        return match ($this) {
            self::DEPOSIT => 'عربون',
            self::PARTIAL => 'دفعة جزئية',
            self::FINAL => 'سداد نهائي',
        };
    }
}
