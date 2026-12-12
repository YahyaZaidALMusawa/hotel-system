<?php

namespace App\BLL\Enums;

enum CancelChannel: string
{
    case IN_PERSON = 'in_person';
    case PHONE = 'phone';
    case WHATSAPP = 'whatsapp';

    public function labelAr(): string
    {
        return match ($this) {
            self::IN_PERSON => 'حضور شخصي',
            self::PHONE => 'هاتف',
            self::WHATSAPP => 'واتساب',
        };
    }
}
