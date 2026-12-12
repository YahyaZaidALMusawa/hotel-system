<?php

namespace App\BLL\Enums;

enum NotificationChannel: string
{
    case SMS = 'SMS';
    case EMAIL = 'Email';
    case WHATSAPP = 'WhatsApp';

    public function labelAr(): string
    {
        return match ($this) {
            self::SMS => 'رسالة نصية (SMS)',
            self::EMAIL => 'بريد إلكتروني',
            self::WHATSAPP => 'واتساب',
        };
    }
}
