<?php

namespace App\BLL\Enums;

enum RoomStatusCode: string
{
    case AVAILABLE = 'AVAILABLE';
    case OCCUPIED = 'OCCUPIED';
    case RESERVED = 'RESERVED';
    case CLEANING = 'CLEANING';
    case MAINTENANCE = 'MAINTENANCE';
    case OUT_OF_SERVICE = 'OUT_OF_SERVICE';

    public function labelAr(): string
    {
        return match ($this) {
            self::AVAILABLE => 'متاحة - جاهزة',
            self::OCCUPIED => 'مشغولة',
            self::RESERVED => 'محجوزة (مؤكدة)',
            self::CLEANING => 'تحت التنظيف / الفحص',
            self::MAINTENANCE => 'صيانة',
            self::OUT_OF_SERVICE => 'خارج الخدمة',
        };
    }

    public function defaultColor(): string
    {
        return match ($this) {
            self::AVAILABLE => '#10B981',
            self::OCCUPIED => '#0284C7',
            self::RESERVED => '#EAB308',
            self::CLEANING => '#F97316',
            self::MAINTENANCE => '#EF4444',
            self::OUT_OF_SERVICE => '#334155',
        };
    }
}
