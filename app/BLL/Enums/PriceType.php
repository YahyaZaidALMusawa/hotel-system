<?php

namespace App\BLL\Enums;

enum PriceType: string
{
    case NORMAL = 'normal';
    case SEASONAL = 'seasonal';
    case PEAK = 'peak';

    public function labelAr(): string
    {
        return match ($this) {
            self::NORMAL => 'عادي',
            self::SEASONAL => 'موسمي',
            self::PEAK => 'ذروة',
        };
    }
}
